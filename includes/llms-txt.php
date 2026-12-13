<?php
/**
 * llms.txt: check the one the site already has, or serve a simple one when
 * nothing else does.
 *
 * Many SEO plugins generate llms.txt already, so this module steps aside
 * whenever another source is present: a file on disk, or a known generator
 * with its llms.txt feature turned on. It only serves its own file when the
 * site owner turns it on and nothing else provides one.
 *
 * No major AI engine has documented reading llms.txt. The screen says so.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_LLMS_OPTION = 'citlyze_llms_txt_settings';
const CITLYZE_LLMS_CACHE = 'citlyze_llms_txt_cache';
const CITLYZE_LLMS_CAP_CHARS = 20000;

function citlyze_llms_defaults() {
    return array(
        'enabled' => false,
        'include_pages' => true,
        'post_count' => 20,
        'intro' => '',
    );
}

function citlyze_llms_settings() {
    $stored = get_option(CITLYZE_LLMS_OPTION);
    return citlyze_llms_sanitize(is_array($stored) ? $stored : array());
}

function citlyze_llms_sanitize($input) {
    $input = is_array($input) ? $input : array();
    $settings = citlyze_llms_defaults();
    $settings['enabled'] = !empty($input['enabled']);
    $settings['include_pages'] = !isset($input['include_pages']) || !empty($input['include_pages']);
    if (isset($input['post_count'])) {
        $settings['post_count'] = max(0, min(100, (int) $input['post_count']));
    }
    if (isset($input['intro'])) {
        $settings['intro'] = sanitize_textarea_field((string) $input['intro']);
        $settings['intro'] = function_exists('mb_substr') ? mb_substr($settings['intro'], 0, 600) : substr($settings['intro'], 0, 600);
    }
    return $settings;
}

/* ------------------------------ Detection ------------------------------- */

function citlyze_llms_physical_file() {
    if (!function_exists('get_home_path')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    return is_file(trailingslashit(get_home_path()) . 'llms.txt');
}

/**
 * Other llms.txt generators that are active. `enabled` is true when the
 * generator is known to have its llms.txt feature on, false when it is known
 * to be off, and null when the plugin offers llms.txt but its setting could
 * not be read.
 */
function citlyze_llms_other_generators() {
    $found = array();

    $yoast = get_option('wpseo');
    if (defined('WPSEO_VERSION')) {
        $found[] = array(
            'id' => 'yoast',
            'name' => 'Yoast SEO',
            'enabled' => is_array($yoast) && array_key_exists('enable_llms_txt', $yoast) ? !empty($yoast['enable_llms_txt']) : null,
        );
    }

    if (class_exists('RankMath\\Helper') && is_callable(array('RankMath\\Helper', 'is_module_active'))) {
        $found[] = array(
            'id' => 'rank-math',
            'name' => 'Rank Math',
            'enabled' => (bool) call_user_func(array('RankMath\\Helper', 'is_module_active'), 'llms-txt'),
        );
    }

    if (defined('AIOSEO_VERSION')) {
        $enabled = null;
        $options = get_option('aioseo_options');
        $options = is_string($options) ? json_decode($options, true) : $options;
        if (is_array($options) && isset($options['sitemap']['llms']['enable'])) {
            $enabled = !empty($options['sitemap']['llms']['enable']);
        }
        $found[] = array('id' => 'aioseo', 'name' => 'All in One SEO', 'enabled' => $enabled);
    }

    // Plugins whose main purpose is llms.txt: active means it is generating one.
    $dedicated = array(
        'website-llms-txt' => 'Website LLMs.txt',
        'llms-full-txt-generator' => 'LLMs.txt and LLMs-Full.txt Generator',
        'llms-txt-generator' => 'LLMs.txt Generator',
        'better-robots-txt' => 'Better Robots.txt',
        'hostinger' => 'Hostinger Tools',
    );
    $enabled_by_default = array('website-llms-txt', 'llms-full-txt-generator', 'llms-txt-generator');
    foreach ($dedicated as $folder => $name) {
        if (function_exists('citlyze_ai_active_plugin_in_folder') && citlyze_ai_active_plugin_in_folder($folder) !== '') {
            $found[] = array(
                'id' => $folder,
                'name' => $name,
                'enabled' => in_array($folder, $enabled_by_default, true) ? true : null,
            );
        }
    }
    return $found;
}

/** Whether something other than this plugin provides llms.txt. */
function citlyze_llms_provided_elsewhere() {
    if (citlyze_llms_physical_file()) {
        return true;
    }
    foreach (citlyze_llms_other_generators() as $generator) {
        if ($generator['enabled'] === true) {
            return true;
        }
    }
    return false;
}

function citlyze_llms_url() {
    return home_url('/llms.txt');
}

const CITLYZE_LLMS_PROBE_ARG = 'citlyze_llms_probe';

/**
 * Whether something other than this plugin answers /llms.txt right now, as
 * a visitor would see it. Detection above only knows the generators it names;
 * this asks the site itself, with this plugin's own handler stepped aside.
 * Returns null when the site cannot be reached from itself (some hosts block
 * loopback requests), so callers can tell "no" from "could not check".
 */
function citlyze_llms_served_elsewhere() {
    $url = add_query_arg(CITLYZE_LLMS_PROBE_ARG, wp_generate_password(12, false, false), citlyze_llms_url());
    $response = wp_remote_get($url, array(
        'timeout' => 6,
        'redirection' => 3,
        'limit_response_size' => 65536,
        // Same choice WordPress makes for its own loopback requests.
        'sslverify' => apply_filters('https_local_ssl_verify', false), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    ));
    if (is_wp_error($response)) {
        return null;
    }
    if ((int) wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }
    $body = ltrim((string) wp_remote_retrieve_body($response));
    // A theme's 404 page answered with 200 is HTML, not an llms.txt.
    return $body !== '' && $body[0] === '#';
}

/** Whether this plugin is the one answering /llms.txt right now. */
function citlyze_llms_serving() {
    $settings = citlyze_llms_settings();
    return $settings['enabled'] && !citlyze_llms_provided_elsewhere();
}

/* ------------------------------ Generation ------------------------------ */

/** One line of text for a markdown link list: no newlines, no brackets. */
function citlyze_llms_clean($text) {
    $text = wp_strip_all_tags((string) $text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim(str_replace(array('[', ']'), array('(', ')'), (string) $text));
}

/** True when an SEO plugin marks the post noindex. */
function citlyze_llms_post_noindex($post_id) {
    if (get_post_meta($post_id, '_yoast_wpseo_meta-robots-noindex', true) === '1') {
        return true;
    }
    $rank_math = get_post_meta($post_id, 'rank_math_robots', true);
    if (is_array($rank_math) && in_array('noindex', $rank_math, true)) {
        return true;
    }
    if (get_post_meta($post_id, '_seopress_robots_index', true) === 'yes') {
        return true;
    }
    if (function_exists('aioseo')) {
        try {
            $aioseo = aioseo();
            if (isset($aioseo->meta->metaData) && is_callable(array($aioseo->meta->metaData, 'getMetaData'))) {
                $meta = $aioseo->meta->metaData->getMetaData(get_post($post_id));
                if (is_object($meta) && !empty($meta->robots_noindex)) {
                    return true;
                }
            }
        } catch (Throwable $e) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
            // AIOSEO changed its internals; treat the post as indexable.
        }
    }
    return false;
}

/**
 * A summary the author wrote for public display: the SEO plugin's meta
 * description when it is plain text, else a hand-written excerpt, else
 * nothing. Never text taken from the post body: membership and paywall
 * plugins restrict the body through the_content, and a published llms.txt
 * would otherwise expose the opening of every restricted post.
 */
function citlyze_llms_description($post) {
    $candidates = array(
        get_post_meta($post->ID, '_yoast_wpseo_metadesc', true),
        get_post_meta($post->ID, 'rank_math_description', true),
        get_post_meta($post->ID, '_seopress_titles_desc', true),
        get_post_meta($post->ID, '_aioseo_description', true),
    );
    foreach ($candidates as $candidate) {
        // Descriptions holding template variables (%%title%%, #post_title)
        // only make sense after the SEO plugin expands them.
        if (is_string($candidate) && $candidate !== '' && strpos($candidate, '%') === false && strpos($candidate, '#') === false) {
            return citlyze_llms_clean($candidate);
        }
    }
    return has_excerpt($post) ? citlyze_llms_clean(wp_trim_words($post->post_excerpt, 40, '…')) : '';
}

function citlyze_llms_link_lines($posts) {
    $lines = array();
    foreach ($posts as $post) {
        if ($post->post_password !== '' || citlyze_llms_post_noindex($post->ID)) {
            continue;
        }
        $title = citlyze_llms_clean(get_the_title($post));
        if ($title === '') {
            continue;
        }
        $line = '- [' . $title . '](' . esc_url_raw(get_permalink($post)) . ')';
        $description = citlyze_llms_description($post);
        if ($description !== '') {
            $line .= ': ' . $description;
        }
        $lines[] = $line;
    }
    return $lines;
}

/**
 * The llms.txt document: site name, a one-line summary, then links to the
 * site's pages and recent posts. Capped at 20,000 characters on a line
 * boundary.
 */
function citlyze_llms_build($settings = null) {
    $settings = $settings === null ? citlyze_llms_settings() : citlyze_llms_sanitize($settings);
    $name = citlyze_llms_clean(get_bloginfo('name'));
    $lines = array('# ' . ($name !== '' ? $name : wp_parse_url(home_url(), PHP_URL_HOST)));
    $tagline = citlyze_llms_clean(get_bloginfo('description'));
    if ($tagline !== '') {
        $lines[] = '';
        $lines[] = '> ' . $tagline;
    }
    if ($settings['intro'] !== '') {
        $lines[] = '';
        $lines[] = $settings['intro'];
    }
    if ($settings['include_pages']) {
        $pages = get_posts(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'numberposts' => 50,
            'orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'),
            'has_password' => false,
            'suppress_filters' => false,
        ));
        $page_lines = citlyze_llms_link_lines($pages);
        if (!empty($page_lines)) {
            $lines[] = '';
            $lines[] = '## ' . __('Pages', 'citlyze-ai-crawler-tracker');
            $lines[] = '';
            $lines = array_merge($lines, $page_lines);
        }
    }
    if ($settings['post_count'] > 0) {
        $posts = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => $settings['post_count'],
            'orderby' => 'date',
            'order' => 'DESC',
            'has_password' => false,
            'suppress_filters' => false,
        ));
        $post_lines = citlyze_llms_link_lines($posts);
        if (!empty($post_lines)) {
            $lines[] = '';
            $lines[] = '## ' . __('Recent posts', 'citlyze-ai-crawler-tracker');
            $lines[] = '';
            $lines = array_merge($lines, $post_lines);
        }
    }
    $document = '';
    foreach ($lines as $line) {
        if (strlen($document) + strlen($line) + 1 > CITLYZE_LLMS_CAP_CHARS) {
            break;
        }
        $document .= $line . "\n";
    }
    /**
     * Filters the llms.txt document before it is served.
     *
     * @param string $document The generated llms.txt.
     * @param array  $settings The llms.txt settings.
     */
    return (string) apply_filters('citlyze_llms_txt_content', $document, $settings);
}

function citlyze_llms_cached() {
    $cached = get_transient(CITLYZE_LLMS_CACHE);
    if (is_string($cached) && $cached !== '') {
        return $cached;
    }
    // Built as a logged-out visitor. The queries keep other plugins' filters
    // on (so a translation plugin can pick the language), and a membership
    // plugin filters by who is asking: a member or an editor who happened to
    // load /llms.txt first left their view of the site in the cache, served to
    // everyone for the next 12 hours.
    $previous_user = get_current_user_id();
    wp_set_current_user(0);
    try {
        $document = citlyze_llms_build();
    } finally {
        wp_set_current_user($previous_user);
    }
    set_transient(CITLYZE_LLMS_CACHE, $document, 12 * HOUR_IN_SECONDS);
    return $document;
}

function citlyze_llms_flush_cache() {
    delete_transient(CITLYZE_LLMS_CACHE);
}
add_action('save_post', 'citlyze_llms_flush_cache');
add_action('deleted_post', 'citlyze_llms_flush_cache');
add_action('trashed_post', 'citlyze_llms_flush_cache');
add_action('update_option_blogname', 'citlyze_llms_flush_cache');
add_action('update_option_blogdescription', 'citlyze_llms_flush_cache');
// Every link in the document changes with the permalink structure or address.
add_action('update_option_permalink_structure', 'citlyze_llms_flush_cache');
add_action('update_option_home', 'citlyze_llms_flush_cache');

/* -------------------------------- Serving ------------------------------- */

function citlyze_llms_request_is_llms_txt() {
    if (!isset($_SERVER['REQUEST_URI'])) {
        return false;
    }
    $path = wp_parse_url(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH);
    $expected = wp_parse_url(citlyze_llms_url(), PHP_URL_PATH);
    return is_string($path) && is_string($expected) && untrailingslashit($path) === $expected;
}

/**
 * Answer /llms.txt before WordPress looks for a post. Runs only when the
 * owner turned it on and no other source provides the file.
 */
function citlyze_llms_serve() {
    if (is_admin() || !citlyze_llms_request_is_llms_txt() || !citlyze_llms_serving()) {
        return;
    }
    // citlyze_llms_served_elsewhere() asks the site what else would answer.
    if (isset($_GET[CITLYZE_LLMS_PROBE_ARG])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }
    $document = citlyze_llms_cached();
    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex');
    header('X-Content-Type-Options: nosniff');
    header('X-Citlyze-Llms-Txt: 1');
    echo $document; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text document.
    exit;
}
add_action('parse_request', 'citlyze_llms_serve', 0);

/* --------------------------------- REST --------------------------------- */

/**
 * Everything the llms.txt screen shows. $probe also asks the site whether
 * another source answers /llms.txt (one loopback request), which only the
 * screen needs.
 */
function citlyze_llms_state($probe = false) {
    $settings = citlyze_llms_settings();
    return array(
        'settings' => $settings,
        'url' => citlyze_llms_url(),
        'physical_file' => citlyze_llms_physical_file(),
        'generators' => citlyze_llms_other_generators(),
        'provided_elsewhere' => citlyze_llms_provided_elsewhere(),
        'served_elsewhere' => $probe ? citlyze_llms_served_elsewhere() : null,
        'serving' => citlyze_llms_serving(),
        'preview' => citlyze_llms_build($settings),
        'permalinks' => (bool) get_option('permalink_structure'),
    );
}

function citlyze_llms_rest_permission() {
    return current_user_can('manage_options');
}

function citlyze_llms_rest_routes() {
    register_rest_route('citlyze/v1', '/llms-txt', array(
        array(
            'methods' => 'GET',
            'callback' => 'citlyze_llms_rest_get',
            'permission_callback' => 'citlyze_llms_rest_permission',
        ),
        array(
            'methods' => 'POST',
            'callback' => 'citlyze_llms_rest_save',
            'permission_callback' => 'citlyze_llms_rest_permission',
            'args' => array(
                'enabled' => array('type' => 'boolean', 'default' => false),
                'include_pages' => array('type' => 'boolean', 'default' => true),
                'post_count' => array('type' => 'integer', 'minimum' => 0, 'maximum' => 100, 'default' => 20),
                'intro' => array('type' => 'string', 'default' => ''),
            ),
        ),
    ));
}
add_action('rest_api_init', 'citlyze_llms_rest_routes');

function citlyze_llms_rest_get() {
    return rest_ensure_response(citlyze_llms_state(true));
}

function citlyze_llms_rest_save($request) {
    $settings = citlyze_llms_sanitize(array(
        'enabled' => $request->get_param('enabled'),
        'include_pages' => $request->get_param('include_pages'),
        'post_count' => $request->get_param('post_count'),
        'intro' => $request->get_param('intro'),
    ));
    if ($settings['enabled'] && (citlyze_llms_provided_elsewhere() || citlyze_llms_served_elsewhere() === true)) {
        return new WP_Error(
            'citlyze_llms_provided_elsewhere',
            __('Your site already has an llms.txt from another source, so this plugin will not serve a second one.', 'citlyze-ai-crawler-tracker'),
            array('status' => 409)
        );
    }
    update_option(CITLYZE_LLMS_OPTION, $settings, false);
    citlyze_llms_flush_cache();
    return rest_ensure_response(citlyze_llms_state(true));
}

/* ------------------------------ Admin page ------------------------------ */

function citlyze_llms_txt_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    // With WordPress in a subfolder, this screen checks the llms.txt inside that
    // folder, which is also where this plugin serves one, while the editor's AI
    // readiness check reads the one at the domain root. The notice sits outside the screen's script container,
    // which replaces everything inside it.
    $in_subfolder = function_exists('citlyze_ai_home_in_subfolder') && citlyze_ai_home_in_subfolder()
        && function_exists('citlyze_editor_root_url');
    ?>
    <div class="wrap citlyze-wrap">
        <h1><?php echo esc_html__('llms.txt', 'citlyze-ai-crawler-tracker'); ?></h1>
        <?php if ($in_subfolder) : ?>
            <div class="notice notice-warning inline"><p><?php
                echo esc_html(sprintf(
                    /* translators: 1: the llms.txt address inside the subfolder, which this screen checks. 2: the llms.txt address at the domain root. */
                    __('WordPress runs in a subfolder, so this screen checks %1$s. Most tools that read llms.txt look for it at your domain root, %2$s, and so does the AI readiness check in the editor. Put a copy at that address so they can find it.', 'citlyze-ai-crawler-tracker'),
                    citlyze_llms_url(),
                    citlyze_editor_root_url('/llms.txt')
                ));
            ?></p></div>
        <?php endif; ?>
        <div id="citlyze-llms-txt" class="citlyze-app">
            <p class="citlyze-loading"><?php echo esc_html__('Looking for your llms.txt…', 'citlyze-ai-crawler-tracker'); ?></p>
        </div>
        <?php citlyze_admin_footer(); ?>
    </div>
    <?php
}

function citlyze_llms_enqueue($hook_suffix) {
    if (!function_exists('citlyze_admin_page_hook') || $hook_suffix !== citlyze_admin_page_hook('citlyze-llms-txt')) {
        return;
    }
    citlyze_admin_enqueue_bundle('llms-txt', 'citlyzeLlmsTxt', array(
        'accessUrl' => admin_url('admin.php?page=citlyze'),
        'connectUrl' => admin_url('admin.php?page=citlyze-ai-crawler-tracker'),
        'evidenceUrl' => 'https://citlyze.com/blog/does-llms-txt-work?utm_source=wordpress&utm_medium=plugin&utm_campaign=llms-txt',
    ));
}
add_action('admin_enqueue_scripts', 'citlyze_llms_enqueue');
