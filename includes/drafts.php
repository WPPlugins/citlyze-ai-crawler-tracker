<?php
/**
 * Drafts from Citlyze.
 *
 * A connected Citlyze workspace can send a content draft to this site. The
 * site asks Citlyze for its waiting drafts, once an hour or when an
 * administrator presses the button, with a request signed by the site's key,
 * and saves each one as a WordPress draft.
 *
 * Every request starts here: Citlyze holds no password for this site and
 * cannot reach it. Nothing is published, a published post is never changed,
 * and the content passes through wp_kses_post() like anything an author
 * without unfiltered_html would save.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_DRAFTS_HOOK = 'citlyze_drafts_fetch';
const CITLYZE_DRAFTS_STATE_OPTION = 'citlyze_drafts_state';
const CITLYZE_DRAFTS_ENABLED_OPTION = 'citlyze_drafts_enabled';
const CITLYZE_DRAFTS_LOCK = 'citlyze_drafts_lock';
// Signed under its own schema line, so a tracker signature can never be
// replayed as a draft request, nor one of these as a tracker batch.
const CITLYZE_DRAFTS_SCHEMA = 'citlyze-drafts-1';
const CITLYZE_DRAFTS_META_DRAFT = '_citlyze_draft_id';
const CITLYZE_DRAFTS_META_HASH = '_citlyze_content_hash';
// One run asks for at most this many batches (Citlyze hands over five drafts
// per batch), and reads at most this much of a response.
const CITLYZE_DRAFTS_MAX_ROUNDS = 4;
const CITLYZE_DRAFTS_MAX_RESPONSE_BYTES = 4194304;
const CITLYZE_DRAFTS_MAX_HTML_BYTES = 500000;
const CITLYZE_DRAFTS_RECENT = 10;

/** On unless an administrator turned it off on the Connect Citlyze screen. */
function citlyze_drafts_enabled() {
    $enabled = get_option(CITLYZE_DRAFTS_ENABLED_OPTION, '1') !== '0';
    return (bool) apply_filters('citlyze_drafts_enabled', $enabled);
}

function citlyze_drafts_state() {
    $state = get_option(CITLYZE_DRAFTS_STATE_OPTION, array());
    $state = wp_parse_args(
        is_array($state) ? $state : array(),
        array('last_checked_at' => 0, 'last_result' => '', 'recent' => array())
    );
    if (!is_array($state['recent'])) {
        $state['recent'] = array();
    }
    return $state;
}

/**
 * One signed request to Citlyze. Returns array('code' => int, 'data' => array)
 * or false when the request could not be made at all.
 */
function citlyze_drafts_call($settings, $payload) {
    $signing_key = citlyze_crawler_signing_key($settings);
    $body = wp_json_encode($payload, JSON_UNESCAPED_SLASHES);
    if ($signing_key === false || !is_string($body)) {
        return false;
    }
    $timestamp = (string) time();
    $nonce = str_replace('-', '', wp_generate_uuid4());
    $signed = CITLYZE_DRAFTS_SCHEMA . "\n" . $timestamp . "\n" . $nonce . "\n" . hash('sha256', $body);
    $response = citlyze_crawler_remote_request('POST', rtrim($settings['endpoint'], '/') . '/api/track/drafts', array(
        'blocking' => true,
        'timeout' => 20,
        'redirection' => 0,
        'sslverify' => true,
        'limit_response_size' => CITLYZE_DRAFTS_MAX_RESPONSE_BYTES,
        'headers' => array(
            'content-type' => 'application/json',
            'x-aeo-schema' => CITLYZE_DRAFTS_SCHEMA,
            'x-aeo-key-id' => $settings['site_key_id'],
            'x-aeo-ts' => $timestamp,
            'x-aeo-nonce' => $nonce,
            'x-aeo-signature' => hash_hmac('sha256', $signed, $signing_key),
        ),
        'body' => $body,
    ));
    if (is_wp_error($response)) {
        return false;
    }
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    return array(
        'code' => (int) wp_remote_retrieve_response_code($response),
        'data' => is_array($data) ? $data : array(),
    );
}

/** A draft from the response with every field checked, or null. */
function citlyze_drafts_clean($draft) {
    if (!is_array($draft)) {
        return null;
    }
    $text = static function ($key) use ($draft) {
        return isset($draft[$key]) && is_string($draft[$key]) ? $draft[$key] : '';
    };
    $delivery_id = strtolower($text('delivery_id'));
    $draft_id = $text('draft_id');
    $title = trim($text('title'));
    $html = $text('html');
    if (
        !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $delivery_id) ||
        !preg_match('/^[A-Za-z0-9_-]{1,100}$/', $draft_id) ||
        $title === '' ||
        trim($html) === '' ||
        strlen($html) > CITLYZE_DRAFTS_MAX_HTML_BYTES
    ) {
        return null;
    }
    $post_id = isset($draft['post_id']) && is_scalar($draft['post_id']) ? (string) $draft['post_id'] : '';
    $hash = $text('content_hash');
    return array(
        'delivery_id' => $delivery_id,
        'draft_id' => $draft_id,
        'title' => $title,
        'html' => $html,
        'excerpt' => $text('excerpt'),
        'slug' => $text('slug'),
        'post_id' => preg_match('/^[0-9]{1,18}$/', $post_id) ? (int) $post_id : 0,
        'content_hash' => preg_match('/^[0-9a-f]{8,64}$/', $hash) ? $hash : '',
    );
}

function citlyze_drafts_post_type() {
    $type = (string) apply_filters('citlyze_drafts_post_type', 'post');
    return post_type_exists($type) ? $type : 'post';
}

/** Whoever pressed the button; on the schedule, the site's first administrator. */
function citlyze_drafts_author_id() {
    $author = get_current_user_id();
    if (!$author) {
        $admins = get_users(array(
            'role' => 'administrator',
            'number' => 1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ID',
        ));
        $author = $admins ? (int) $admins[0] : 0;
    }
    return (int) apply_filters('citlyze_drafts_post_author', $author);
}

/** Whether a post is one this Citlyze draft created and is still unpublished. */
function citlyze_drafts_owns_post($post_id, $draft_id) {
    $post = $post_id > 0 ? get_post($post_id) : null;
    return $post
        && in_array($post->post_status, array('draft', 'pending'), true)
        && (string) get_post_meta($post->ID, CITLYZE_DRAFTS_META_DRAFT, true) === $draft_id;
}

/**
 * The unpublished post this draft created before, or 0. Citlyze names the
 * post when it knows it; when an earlier confirmation never arrived, the
 * post is found by the draft it carries, so a retry never leaves a copy.
 */
function citlyze_drafts_existing_post($draft) {
    if (citlyze_drafts_owns_post($draft['post_id'], $draft['draft_id'])) {
        return $draft['post_id'];
    }
    $found = get_posts(array(
        'post_type' => citlyze_drafts_post_type(),
        'post_status' => array('draft', 'pending'),
        'meta_key' => CITLYZE_DRAFTS_META_DRAFT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        'meta_value' => $draft['draft_id'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        'fields' => 'ids',
        'posts_per_page' => 1,
        'orderby' => 'ID',
        'order' => 'DESC',
        'no_found_rows' => true,
    ));
    return $found ? (int) $found[0] : 0;
}

/** Saves one draft as a WordPress draft. Returns the post ID, or 0. */
function citlyze_drafts_save_post($draft) {
    $existing = citlyze_drafts_existing_post($draft);
    if (
        $existing &&
        $draft['content_hash'] !== '' &&
        (string) get_post_meta($existing, CITLYZE_DRAFTS_META_HASH, true) === $draft['content_hash']
    ) {
        return $existing;
    }
    $post = array(
        'post_title' => sanitize_text_field($draft['title']),
        'post_content' => wp_kses_post($draft['html']),
        'post_excerpt' => sanitize_textarea_field($draft['excerpt']),
    );
    if ($existing) {
        // Sent again from Citlyze: the same draft is updated. WordPress keeps
        // the earlier text as a revision.
        $post['ID'] = $existing;
        $post_id = wp_update_post(wp_slash($post), true);
    } else {
        $post['post_type'] = citlyze_drafts_post_type();
        $post['post_status'] = 'draft';
        $post['post_author'] = citlyze_drafts_author_id();
        $slug = sanitize_title($draft['slug']);
        if ($slug !== '') {
            $post['post_name'] = $slug;
        }
        $post_id = wp_insert_post(wp_slash($post), true);
    }
    if (is_wp_error($post_id) || !$post_id) {
        return 0;
    }
    update_post_meta((int) $post_id, CITLYZE_DRAFTS_META_DRAFT, $draft['draft_id']);
    update_post_meta((int) $post_id, CITLYZE_DRAFTS_META_HASH, $draft['content_hash']);
    return (int) $post_id;
}

/**
 * One fetch at a time. The hourly run and the button can start together, and
 * two runs that both find no post for a draft would each create one.
 * WordPress's own updater lock is a single insert, so only one run gets it;
 * a lock left behind by a run that died is taken over after two minutes.
 */
function citlyze_drafts_lock() {
    if (!class_exists('WP_Upgrader')) {
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    }
    return WP_Upgrader::create_lock(CITLYZE_DRAFTS_LOCK, 2 * MINUTE_IN_SECONDS);
}

function citlyze_drafts_unlock() {
    if (class_exists('WP_Upgrader')) {
        WP_Upgrader::release_lock(CITLYZE_DRAFTS_LOCK);
    }
}

/**
 * Fetch waiting drafts and save them. Returns array('result' => 'ok' |
 * 'no_key' | 'unreachable' | 'rejected' | 'error' | 'busy' | 'off',
 * 'received' => int).
 */
function citlyze_drafts_fetch() {
    $settings = citlyze_crawler_settings();
    if (!citlyze_drafts_enabled() || !citlyze_crawler_is_configured($settings)) {
        return array('result' => 'off', 'received' => 0);
    }
    if (citlyze_crawler_signing_key($settings) === false) {
        return array('result' => 'no_key', 'received' => 0);
    }
    if (!citlyze_drafts_lock()) {
        return array('result' => 'busy', 'received' => 0);
    }

    $result = 'ok';
    $saved = array();
    for ($round = 0; $round < CITLYZE_DRAFTS_MAX_ROUNDS; $round++) {
        $listed = citlyze_drafts_call($settings, array(
            'action' => 'list',
            'collector' => 'wordpress/' . CITLYZE_CRAWLER_VERSION,
        ));
        if ($listed === false) {
            $result = 'unreachable';
            break;
        }
        if ($listed['code'] === 401 || $listed['code'] === 403 || $listed['code'] === 404) {
            $result = 'rejected';
            break;
        }
        if ($listed['code'] !== 200 || !isset($listed['data']['drafts']) || !is_array($listed['data']['drafts'])) {
            $result = 'error';
            break;
        }
        $confirmed = 0;
        foreach ($listed['data']['drafts'] as $raw) {
            $draft = citlyze_drafts_clean($raw);
            if ($draft === null) {
                continue;
            }
            $post_id = citlyze_drafts_save_post($draft);
            if (!$post_id) {
                continue;
            }
            $saved[$post_id] = time();
            $acknowledged = citlyze_drafts_call($settings, array(
                'action' => 'ack',
                'delivery_id' => $draft['delivery_id'],
                'post_id' => (string) $post_id,
                'edit_url' => admin_url('post.php?post=' . $post_id . '&action=edit'),
                // Which version of the text was saved: if the draft changed in
                // Citlyze meanwhile, it stays queued and comes again.
                'content_hash' => $draft['content_hash'],
            ));
            if ($acknowledged !== false && $acknowledged['code'] === 200 && !empty($acknowledged['data']['recorded'])) {
                $confirmed++;
            }
        }
        // Nothing waiting, or nothing could be confirmed: asking again would
        // only return the same drafts.
        if ($confirmed === 0) {
            break;
        }
    }

    $state = citlyze_drafts_state();
    $recent = $state['recent'];
    foreach ($saved as $post_id => $at) {
        $recent = array_values(array_filter($recent, static function ($entry) use ($post_id) {
            return !is_array($entry) || !isset($entry['post_id']) || (int) $entry['post_id'] !== (int) $post_id;
        }));
        array_unshift($recent, array('post_id' => (int) $post_id, 'at' => (int) $at));
    }
    update_option(CITLYZE_DRAFTS_STATE_OPTION, array(
        'last_checked_at' => time(),
        'last_result' => $result,
        'recent' => array_slice($recent, 0, CITLYZE_DRAFTS_RECENT),
    ), false);
    citlyze_drafts_unlock();
    return array('result' => $result, 'received' => count($saved));
}
add_action(CITLYZE_DRAFTS_HOOK, 'citlyze_drafts_fetch');

/** Hourly, and only while the site is connected and drafts are switched on. */
function citlyze_drafts_schedule() {
    $wanted = citlyze_drafts_enabled() && citlyze_crawler_is_configured(citlyze_crawler_settings());
    $scheduled = wp_next_scheduled(CITLYZE_DRAFTS_HOOK);
    if ($wanted && !$scheduled) {
        wp_schedule_event(time() + 2 * MINUTE_IN_SECONDS, 'hourly', CITLYZE_DRAFTS_HOOK);
    } elseif (!$wanted && $scheduled) {
        wp_clear_scheduled_hook(CITLYZE_DRAFTS_HOOK);
    }
}
add_action('init', 'citlyze_drafts_schedule');

function citlyze_drafts_deactivate() {
    wp_clear_scheduled_hook(CITLYZE_DRAFTS_HOOK);
}
register_deactivation_hook(CITLYZE_PLUGIN_FILE, 'citlyze_drafts_deactivate');

function citlyze_drafts_admin_return($args) {
    $args['page'] = 'citlyze-ai-crawler-tracker';
    $args['_wpnonce'] = wp_create_nonce('citlyze_drafts_status');
    wp_safe_redirect(add_query_arg($args, admin_url('admin.php')) . '#citlyze-drafts');
    exit;
}

function citlyze_drafts_admin_fetch() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to fetch drafts.', 'citlyze-ai-crawler-tracker'));
    }
    check_admin_referer('citlyze_drafts_fetch');
    $outcome = citlyze_drafts_fetch();
    citlyze_drafts_admin_return(array(
        'citlyze_drafts' => $outcome['result'],
        'citlyze_drafts_received' => (int) $outcome['received'],
    ));
}
add_action('admin_post_citlyze_drafts_fetch', 'citlyze_drafts_admin_fetch');

function citlyze_drafts_admin_toggle() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to change this setting.', 'citlyze-ai-crawler-tracker'));
    }
    check_admin_referer('citlyze_drafts_toggle');
    update_option(CITLYZE_DRAFTS_ENABLED_OPTION, empty($_POST['citlyze_drafts_enabled']) ? '0' : '1', false);
    citlyze_drafts_schedule();
    citlyze_drafts_admin_return(array('citlyze_drafts' => 'saved'));
}
add_action('admin_post_citlyze_drafts_toggle', 'citlyze_drafts_admin_toggle');

/** What the last button press did, as a notice inside the section. */
function citlyze_drafts_admin_notice() {
    if (!isset($_GET['citlyze_drafts'], $_GET['_wpnonce'])) {
        return;
    }
    if (!wp_verify_nonce(sanitize_key(wp_unslash($_GET['_wpnonce'])), 'citlyze_drafts_status')) {
        return;
    }
    $status = sanitize_key(wp_unslash($_GET['citlyze_drafts']));
    $received = isset($_GET['citlyze_drafts_received']) ? absint(wp_unslash($_GET['citlyze_drafts_received'])) : 0;
    $class = 'notice-error';
    if ($status === 'ok') {
        $class = 'notice-success';
        $message = $received > 0
            ? sprintf(
                /* translators: %d: number of drafts saved. */
                _n('%d draft saved. It is listed below.', '%d drafts saved. They are listed below.', $received, 'citlyze-ai-crawler-tracker'),
                $received
            )
            : __('No drafts are waiting in Citlyze.', 'citlyze-ai-crawler-tracker');
    } elseif ($status === 'saved') {
        $class = 'notice-success';
        $message = __('Setting saved.', 'citlyze-ai-crawler-tracker');
    } elseif ($status === 'rejected') {
        $message = __('Citlyze did not accept the request: check the key ID and signing secret.', 'citlyze-ai-crawler-tracker');
    } elseif ($status === 'no_key') {
        $message = __('Signing secret unreadable. Paste it again: tracking is paused until it is replaced.', 'citlyze-ai-crawler-tracker');
    } elseif ($status === 'unreachable') {
        $message = __('Citlyze could not be reached: check the tracker URL and outbound HTTP access.', 'citlyze-ai-crawler-tracker');
    } elseif ($status === 'busy') {
        $class = 'notice-info';
        $message = __('A check is already running. Try again in a minute.', 'citlyze-ai-crawler-tracker');
    } elseif ($status === 'off') {
        $class = 'notice-info';
        $message = __('Receiving drafts is switched off.', 'citlyze-ai-crawler-tracker');
    } else {
        $message = __('The check did not finish. It runs again within the hour.', 'citlyze-ai-crawler-tracker');
    }
    echo '<div class="notice inline ' . esc_attr($class) . '"><p>' . esc_html($message) . '</p></div>';
}

/** The "Drafts from Citlyze" section of the Connect Citlyze screen. */
function citlyze_drafts_settings_section() {
    if (!current_user_can('manage_options') || !citlyze_crawler_is_configured(citlyze_crawler_settings())) {
        return;
    }
    $enabled = citlyze_drafts_enabled();
    $state = citlyze_drafts_state();
    $posts = array();
    foreach ($state['recent'] as $entry) {
        $post = is_array($entry) && isset($entry['post_id']) ? get_post((int) $entry['post_id']) : null;
        if ($post && $post->post_status !== 'trash') {
            $posts[] = array('post' => $post, 'at' => isset($entry['at']) ? (int) $entry['at'] : 0);
        }
    }
    ?>
    <hr />
    <h2 id="citlyze-drafts"><?php echo esc_html__('Drafts from Citlyze', 'citlyze-ai-crawler-tracker'); ?></h2>
    <?php citlyze_drafts_admin_notice(); ?>
    <p><?php echo esc_html__('When someone in your Citlyze workspace sends a content draft to this site, it is saved here as a WordPress draft for you to review. Nothing is published, and a published post is never changed. This site asks Citlyze for waiting drafts once an hour.', 'citlyze-ai-crawler-tracker'); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="citlyze_drafts_toggle" />
        <?php wp_nonce_field('citlyze_drafts_toggle'); ?>
        <p>
            <label for="citlyze_drafts_enabled">
                <input type="checkbox" name="citlyze_drafts_enabled" id="citlyze_drafts_enabled" value="1" <?php checked($enabled); ?> />
                <?php echo esc_html__('Receive drafts from Citlyze', 'citlyze-ai-crawler-tracker'); ?>
            </label>
        </p>
        <?php submit_button(__('Save', 'citlyze-ai-crawler-tracker'), 'secondary', 'submit', false); ?>
    </form>
    <?php if ($enabled) : ?>
        <p><?php
            if ((int) $state['last_checked_at'] > 0) {
                echo esc_html(sprintf(
                    /* translators: %s: how long ago, for example "5 mins". */
                    __('Last checked %s ago.', 'citlyze-ai-crawler-tracker'),
                    human_time_diff((int) $state['last_checked_at'])
                ));
            } else {
                echo esc_html__('Not checked yet.', 'citlyze-ai-crawler-tracker');
            }
        ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="citlyze_drafts_fetch" />
            <?php wp_nonce_field('citlyze_drafts_fetch'); ?>
            <?php submit_button(__('Check for drafts now', 'citlyze-ai-crawler-tracker'), 'secondary', 'submit', false); ?>
        </form>
    <?php endif; ?>
    <?php if ($posts) : ?>
        <h3><?php echo esc_html__('Recently received', 'citlyze-ai-crawler-tracker'); ?></h3>
        <ul class="ul-disc">
            <?php foreach ($posts as $row) : ?>
                <li>
                    <a href="<?php echo esc_url(admin_url('post.php?post=' . (int) $row['post']->ID . '&action=edit')); ?>"><?php echo esc_html(get_the_title($row['post'])); ?></a>
                    <?php
                    // Two posts can share a title once the first is published
                    // and the draft is sent again, so each says what it is.
                    $status = get_post_status_object($row['post']->post_status);
                    echo ' ' . esc_html(sprintf(
                        /* translators: 1: post status, for example "Draft". 2: how long ago, for example "5 mins". */
                        __('(%1$s, received %2$s ago)', 'citlyze-ai-crawler-tracker'),
                        $status ? $status->label : $row['post']->post_status,
                        human_time_diff($row['at'])
                    ));
                    ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php
}
