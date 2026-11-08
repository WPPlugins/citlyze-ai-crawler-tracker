<?php
/**
 * Keep watching: a daily check of the robots.txt crawlers receive, a notice
 * when something starts keeping AI search, AI assistants or search engines
 * out, and the same answer in Site Health.
 *
 * The check runs on the server, so it can run without anyone on our screen.
 * It reads the robots.txt crawlers get (a file on the server, else the site's
 * own address, else what WordPress generates) and asks one question per
 * crawler: may it read the home page? The answer comes from a PHP port of
 * the rule matching in @citlyze/audit-core, which the screen uses (the
 * parser is citlyze_ai_robots_parse() in crawler-policy.php); both are run
 * against integrations/wordpress/ui/tests/fixtures/robots-root.json so they
 * cannot drift apart.
 *
 * The first check only records how things are. Later checks raise an alert
 * when a crawler that could read the site no longer can, robots.txt starts
 * failing, or the site starts asking search engines not to index it. Rules
 * the owner chose on the AI crawler access screen never raise one. The alert
 * clears itself once the change is undone.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_MONITOR_OPTION = 'citlyze_monitor_state';
const CITLYZE_MONITOR_HOOK = 'citlyze_monitor_check';
const CITLYZE_MONITOR_DISMISSED_META = 'citlyze_monitor_dismissed';
/** Fewer hours than this since the last email and the next one waits. */
const CITLYZE_MONITOR_EMAIL_GAP = 6;

/* --------------------------- Rule matching ---------------------------- */

/** Length in UTF-16 units, the way JavaScript counts a string. */
function citlyze_monitor_js_length($text) {
    if ($text === '' || !preg_match('//u', $text)) {
        return strlen($text);
    }
    return preg_match_all('/./us', $text) + preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $text);
}

function citlyze_monitor_specificity($pattern) {
    $pattern = str_replace('*', '', $pattern);
    if (substr($pattern, -1) === '$') {
        $pattern = substr($pattern, 0, -1);
    }
    return citlyze_monitor_js_length($pattern);
}

/** rulePatternMatches() in audit-core: `*` matches anything, `$` ends the path. */
function citlyze_monitor_rule_matches($path, $pattern) {
    if ($pattern === '') {
        return true;
    }
    $anchored = substr($pattern, -1) === '$';
    $core = $anchored ? substr($pattern, 0, -1) : $pattern;
    if ($core === '') {
        return $path === '';
    }
    if (strpos($core, '*') === false) {
        return $anchored ? $path === $core : strpos($path, $core) === 0;
    }
    $parts = array_values(array_filter(explode('*', $core), 'strlen'));
    $cursor = 0;
    if ($core[0] !== '*') {
        $first = array_shift($parts);
        if (strpos($path, $first) !== 0) {
            return false;
        }
        $cursor = strlen($first);
    }
    // With `$`, the last literal must sit at the very end. Matching it at its
    // first occurrence missed `/a.php.php` for `/*.php$`.
    $tail = null;
    if ($anchored && substr($core, -1) !== '*' && count($parts) > 0) {
        $tail = array_pop($parts);
    }
    foreach ($parts as $part) {
        $index = strpos($path, $part, $cursor);
        if ($index === false) {
            return false;
        }
        $cursor = $index + strlen($part);
    }
    if ($tail !== null) {
        $start = strlen($path) - strlen($tail);
        return $start >= $cursor && substr($path, $start) === $tail;
    }
    if (!$anchored || substr($core, -1) === '*') {
        return true;
    }
    return $cursor === strlen($path);
}

/**
 * evaluateRobots() in audit-core: whether a robots.txt token may read a
 * path. Among the rules of the groups the token follows, the longest
 * matching one wins, Allow on a tie.
 */
function citlyze_monitor_robots_allows($groups, $token, $path) {
    $selection = citlyze_ai_robots_groups_for($groups, $token);
    $winner = null;
    foreach ($selection['groups'] as $group) {
        foreach ($group['rules'] as $rule) {
            if (!citlyze_monitor_rule_matches($path, $rule['path'])) {
                continue;
            }
            if ($winner === null) {
                $winner = $rule;
                continue;
            }
            $difference = citlyze_monitor_specificity($rule['path']) - citlyze_monitor_specificity($winner['path']);
            if ($difference > 0
                || ($difference === 0 && $rule['allow'] !== $winner['allow'] && $rule['allow'])
                || ($difference === 0 && $rule['allow'] === $winner['allow'] && $rule['order'] < $winner['order'])) {
                $winner = $rule;
            }
        }
    }
    if ($winner === null || (!$winner['allow'] && $winner['path'] === '')) {
        return true;
    }
    return $winner['allow'];
}

/* ------------------------------ The check ------------------------------ */

/** On a subdirectory network only the main site's robots.txt exists. */
function citlyze_monitor_enabled() {
    return !citlyze_ai_is_subdirectory_subsite();
}

function citlyze_monitor_stored() {
    $stored = get_option(CITLYZE_MONITOR_OPTION);
    $stored = is_array($stored) ? $stored : array();
    return array_merge(array(
        'email' => false,
        'snapshot' => null,
        'baseline' => null,
        'alert' => null,
        'emailed_at' => 0,
    ), $stored);
}

function citlyze_monitor_store($stored) {
    update_option(CITLYZE_MONITOR_OPTION, $stored, false);
}

/** The path crawlers start from: the home page, in a subfolder or not. */
function citlyze_monitor_home_path() {
    $path = wp_parse_url(home_url('/'), PHP_URL_PATH);
    return is_string($path) && $path !== '' ? $path : '/';
}

/**
 * The robots.txt crawlers receive, read the way the screen reads it
 * (RFC 9309): a 4xx answer or a web page holds no rules, a 5xx answer keeps
 * crawlers out of everything. When the site cannot reach itself, the rules
 * WordPress generates stand in.
 */
function citlyze_monitor_served_robots() {
    $physical = citlyze_ai_physical_robots();
    if ($physical['exists']) {
        return array('source' => 'file', 'reachability' => 'ok', 'status' => null, 'text' => $physical['content']);
    }
    $response = wp_remote_get(citlyze_ai_robots_url(), array(
        'timeout' => 6,
        'redirection' => 3,
        // Google reads the first 500 KiB of a robots.txt.
        'limit_response_size' => 512000,
        // Same choice WordPress makes for its own loopback requests.
        'sslverify' => apply_filters('https_local_ssl_verify', false), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
    ));
    if (!is_wp_error($response)) {
        $status = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        if ($status >= 200 && $status < 300) {
            if (substr(citlyze_ai_robots_trim($body), 0, 1) === '<') {
                return array('source' => 'served', 'reachability' => 'missing', 'status' => $status, 'text' => '');
            }
            return array('source' => 'served', 'reachability' => 'ok', 'status' => $status, 'text' => $body);
        }
        if ($status >= 500) {
            return array('source' => 'served', 'reachability' => 'failing', 'status' => $status, 'text' => "User-agent: *\nDisallow: /\n");
        }
        if ($status >= 400) {
            return array('source' => 'served', 'reachability' => 'missing', 'status' => $status, 'text' => '');
        }
    }
    return array('source' => 'generated', 'reachability' => 'unknown', 'status' => null, 'text' => citlyze_ai_virtual_robots());
}

/** Watch groups: AI answers (search and assistants), search engines, the rest. */
function citlyze_monitor_group($agent) {
    if (!empty($agent['web_search'])) {
        return 'search';
    }
    if ($agent['category'] === 'search-index' || $agent['category'] === 'assistant-fetch') {
        return 'answers';
    }
    return $agent['category'] === 'training' ? 'training' : 'other';
}

/** Ids of the crawlers the text keeps off a path; any blocked token counts. */
function citlyze_monitor_blocked_ids($text, $path) {
    $groups = citlyze_ai_robots_parse($text);
    $blocked = array();
    foreach (citlyze_ai_agents() as $agent) {
        foreach ($agent['tokens'] as $token) {
            if (!citlyze_monitor_robots_allows($groups, $token, $path)) {
                $blocked[] = $agent['id'];
                break;
            }
        }
    }
    return $blocked;
}

/**
 * Crawlers the owner's own choices keep off the path: the ones the policy
 * names, plus any the plugin's block catches beyond them. A group the owner
 * wrote for Diffbot also matches Diffbot-User by name, and a section rule can
 * reach the home page; neither is a reason to raise an alert.
 */
function citlyze_monitor_owner_ids($policy, $text, $path, $blocked) {
    $without_block = citlyze_monitor_blocked_ids(citlyze_ai_policy_strip_block($text), $path);
    return array_values(array_unique(array_merge(
        citlyze_ai_policy_blocked_ids($policy),
        array_diff($blocked, $without_block)
    )));
}

/** How things stand right now. */
function citlyze_monitor_snapshot() {
    $robots = citlyze_monitor_served_robots();
    $policy = citlyze_ai_policy_active();
    $path = citlyze_monitor_home_path();
    $blocked = citlyze_monitor_blocked_ids($robots['text'], $path);
    return array(
        'checked_at' => time(),
        'source' => $robots['source'],
        'reachability' => $robots['reachability'],
        'status' => $robots['status'],
        'discouraged' => (string) get_option('blog_public') === '0',
        'permalinks' => (bool) get_option('permalink_structure'),
        'policy_mode' => $policy['mode'],
        'blocked' => $blocked,
        // Chosen on our screen: never a reason to raise an alert.
        'owner' => citlyze_monitor_owner_ids($policy, $robots['text'], $path, $blocked),
    );
}

/** Watched crawlers a snapshot shows blocked by something other than the owner's rules. */
function citlyze_monitor_watched($snapshot, $group) {
    $by_id = citlyze_ai_agents_by_id();
    $ids = array();
    foreach ((array) $snapshot['blocked'] as $id) {
        if (isset($by_id[$id]) && citlyze_monitor_group($by_id[$id]) === $group && !in_array($id, (array) $snapshot['owner'], true)) {
            $ids[] = $id;
        }
    }
    return $ids;
}

/**
 * What got worse between the baseline and now, as alert items: crawler ids,
 * "failing" and "discouraged". While robots.txt fails every crawler is
 * blocked, so the failure is the one item reported.
 */
function citlyze_monitor_changes($baseline, $snapshot) {
    $items = array();
    if ($snapshot['reachability'] === 'failing') {
        if ($baseline['reachability'] !== 'failing') {
            $items[] = 'failing';
        }
    } elseif ($baseline['reachability'] !== 'failing') {
        foreach (array('search', 'answers') as $group) {
            foreach (array_diff(citlyze_monitor_watched($snapshot, $group), citlyze_monitor_watched($baseline, $group)) as $id) {
                $items[] = 'crawler:' . $id;
            }
        }
    }
    if ($snapshot['discouraged'] && !$baseline['discouraged']) {
        $items[] = 'discouraged';
    }
    return $items;
}

/**
 * Run the check, update the alert, and email the administrator when the
 * owner asked for that and the alert gained something new.
 */
function citlyze_monitor_run() {
    if (!citlyze_monitor_enabled()) {
        return citlyze_monitor_stored();
    }
    $stored = citlyze_monitor_stored();
    $snapshot = citlyze_monitor_snapshot();
    $stored['snapshot'] = $snapshot;
    if (!is_array($stored['baseline'])) {
        $stored['baseline'] = $snapshot;
        $stored['alert'] = null;
        citlyze_monitor_store($stored);
        return $stored;
    }
    $items = citlyze_monitor_changes($stored['baseline'], $snapshot);
    if (empty($items)) {
        // Nothing got worse: this is the new normal to compare against.
        $stored['baseline'] = $snapshot;
        $stored['alert'] = null;
        citlyze_monitor_store($stored);
        return $stored;
    }
    $alert = is_array($stored['alert']) ? $stored['alert'] : array('since' => $snapshot['checked_at'], 'seen' => array(), 'emailed' => array());
    $alert['items'] = $items;
    $alert['status'] = $snapshot['status'];
    $alert['seen'] = array_values(array_unique(array_merge($alert['seen'], $items)));
    // Dismissing hides this alert until it gains something new.
    $alert['key'] = md5($alert['since'] . '|' . implode(',', $alert['seen']));
    $stored['alert'] = $alert;
    // Each change is emailed once; one held back by the gap goes out with the next check.
    $unsent = array_diff($items, $alert['emailed']);
    if ($stored['email'] && !empty($unsent) && time() - (int) $stored['emailed_at'] >= CITLYZE_MONITOR_EMAIL_GAP * HOUR_IN_SECONDS) {
        if (citlyze_monitor_send_email($alert)) {
            $stored['emailed_at'] = time();
            $stored['alert']['emailed'] = array_values(array_unique(array_merge($alert['emailed'], $items)));
        }
    }
    citlyze_monitor_store($stored);
    return $stored;
}

function citlyze_monitor_cron() {
    citlyze_monitor_run();
}
add_action(CITLYZE_MONITOR_HOOK, 'citlyze_monitor_cron');

function citlyze_monitor_schedule() {
    $scheduled = wp_next_scheduled(CITLYZE_MONITOR_HOOK);
    if (citlyze_monitor_enabled() && !$scheduled) {
        wp_schedule_event(time() + 120, 'daily', CITLYZE_MONITOR_HOOK);
    } elseif (!citlyze_monitor_enabled() && $scheduled) {
        wp_clear_scheduled_hook(CITLYZE_MONITOR_HOOK);
    }
}
add_action('init', 'citlyze_monitor_schedule');

/**
 * Check again shortly after something that can change robots.txt: the
 * owner's rules, the discourage setting, a plugin turned on or off. It runs
 * in the background so saving stays fast.
 */
function citlyze_monitor_check_soon($plugin = '') {
    if (!citlyze_monitor_enabled() || (is_string($plugin) && $plugin === plugin_basename(CITLYZE_PLUGIN_FILE))) {
        return;
    }
    if (!wp_next_scheduled(CITLYZE_MONITOR_HOOK, array('soon'))) {
        wp_schedule_single_event(time() + 30, CITLYZE_MONITOR_HOOK, array('soon'));
    }
}
add_action('add_option_' . CITLYZE_AI_POLICY_OPTION, 'citlyze_monitor_check_soon', 10, 0);
add_action('update_option_' . CITLYZE_AI_POLICY_OPTION, 'citlyze_monitor_check_soon', 10, 0);
add_action('update_option_blog_public', 'citlyze_monitor_check_soon', 10, 0);
add_action('activated_plugin', 'citlyze_monitor_check_soon');
add_action('deactivated_plugin', 'citlyze_monitor_check_soon');

/** Stop checking. The email choice stays; the next activation starts a new baseline. */
function citlyze_monitor_deactivate() {
    wp_clear_scheduled_hook(CITLYZE_MONITOR_HOOK);
    wp_clear_scheduled_hook(CITLYZE_MONITOR_HOOK, array('soon'));
    $stored = citlyze_monitor_stored();
    citlyze_monitor_store(array('email' => (bool) $stored['email']));
    delete_metadata('user', 0, CITLYZE_MONITOR_DISMISSED_META, '', true);
}
register_deactivation_hook(CITLYZE_PLUGIN_FILE, 'citlyze_monitor_deactivate');

/* ------------------------------- Wording ------------------------------- */

/** "GPTBot, ClaudeBot and 3 more" from crawler ids. */
function citlyze_monitor_names($ids) {
    $by_id = citlyze_ai_agents_by_id();
    $names = array();
    foreach ($ids as $id) {
        if (isset($by_id[$id])) {
            $names[] = $by_id[$id]['name'];
        }
    }
    if (count($names) > 5) {
        $more = count($names) - 4;
        $names = array_slice($names, 0, 4);
        /* translators: %d: number of further crawlers, at the end of a list of crawler names. */
        $names[] = sprintf(_n('%d more', '%d more', $more, 'citlyze-ai-crawler-tracker'), $more);
    }
    return wp_sprintf('%l', $names);
}

/** One sentence per kind of change in an alert. */
function citlyze_monitor_alert_lines($alert) {
    $by_group = array('search' => array(), 'answers' => array());
    $by_id = citlyze_ai_agents_by_id();
    $lines = array();
    foreach ((array) $alert['items'] as $item) {
        if (strpos($item, 'crawler:') === 0) {
            $id = substr($item, 8);
            if (isset($by_id[$id])) {
                $by_group[citlyze_monitor_group($by_id[$id]) === 'search' ? 'search' : 'answers'][] = $id;
            }
        }
    }
    if (in_array('failing', (array) $alert['items'], true)) {
        $lines[] = $alert['status']
            /* translators: %d: HTTP status code, for example 503. */
            ? sprintf(__('Your robots.txt fails to load (HTTP %d). Crawlers treat that as a request to stay out of the whole site.', 'citlyze-ai-crawler-tracker'), (int) $alert['status'])
            : __('Your robots.txt fails to load. Crawlers treat that as a request to stay out of the whole site.', 'citlyze-ai-crawler-tracker');
    }
    if (!empty($by_group['search'])) {
        $lines[] = sprintf(
            /* translators: %s: list of search engine crawler names, for example "Googlebot and Bingbot". */
            _n(
                'Your robots.txt now blocks %s, which removes the site from that search engine\'s ordinary results.',
                'Your robots.txt now blocks %s, which removes the site from those search engines\' ordinary results.',
                count($by_group['search']),
                'citlyze-ai-crawler-tracker'
            ),
            citlyze_monitor_names($by_group['search'])
        );
    }
    if (!empty($by_group['answers'])) {
        $lines[] = sprintf(
            /* translators: %s: list of AI crawler names, for example "OAI-SearchBot and PerplexityBot". */
            _n(
                'Your robots.txt now blocks %s, so AI answers cannot cite pages it used to read.',
                'Your robots.txt now blocks %s, so AI answers cannot cite pages they used to read.',
                count($by_group['answers']),
                'citlyze-ai-crawler-tracker'
            ),
            citlyze_monitor_names($by_group['answers'])
        );
    }
    if (in_array('discouraged', (array) $alert['items'], true)) {
        $lines[] = __('WordPress now asks search engines not to index this site (Settings > Reading).', 'citlyze-ai-crawler-tracker');
    }
    return $lines;
}

/* ------------------------------- Notices ------------------------------- */

function citlyze_monitor_notice_screen() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) {
        return false;
    }
    // Our own screens end in page_citlyze or page_citlyze-<slug>.
    return in_array($screen->id, array('dashboard', 'plugins'), true) || preg_match('/(^|_)page_citlyze(-[a-z0-9-]+)?$/', $screen->id) === 1;
}

function citlyze_monitor_notice() {
    if (!current_user_can('manage_options') || !citlyze_monitor_notice_screen()) {
        return;
    }
    $stored = citlyze_monitor_stored();
    $alert = $stored['alert'];
    if (!is_array($alert) || empty($alert['items'])) {
        return;
    }
    if (get_user_meta(get_current_user_id(), CITLYZE_MONITOR_DISMISSED_META, true) === $alert['key']) {
        return;
    }
    $dismiss = wp_nonce_url(admin_url('admin-post.php?action=citlyze_dismiss_monitor'), 'citlyze_dismiss_monitor');
    $severe = array_intersect((array) $alert['items'], array('failing', 'discouraged')) || citlyze_monitor_alert_has_search($alert);
    ?>
    <div class="notice <?php echo esc_attr($severe ? 'notice-error' : 'notice-warning'); ?> citlyze-monitor-notice">
        <p><strong>
            <?php
            /* translators: %s: date the change was first found. */
            echo esc_html(sprintf(__('The daily crawler check found a change on %s.', 'citlyze-ai-crawler-tracker'), wp_date(get_option('date_format'), (int) $alert['since'])));
            ?>
        </strong></p>
        <?php foreach (citlyze_monitor_alert_lines($alert) as $line) : ?>
            <p><?php echo esc_html($line); ?></p>
        <?php endforeach; ?>
        <p>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=citlyze')); ?>"><?php echo esc_html__('See what causes it', 'citlyze-ai-crawler-tracker'); ?></a>
            <a class="button-link" href="<?php echo esc_url($dismiss); ?>"><?php echo esc_html__('Dismiss', 'citlyze-ai-crawler-tracker'); ?></a>
        </p>
    </div>
    <?php
}
add_action('admin_notices', 'citlyze_monitor_notice');

function citlyze_monitor_alert_has_search($alert) {
    $by_id = citlyze_ai_agents_by_id();
    foreach ((array) $alert['items'] as $item) {
        $id = strpos($item, 'crawler:') === 0 ? substr($item, 8) : '';
        if ($id !== '' && isset($by_id[$id]) && !empty($by_id[$id]['web_search'])) {
            return true;
        }
    }
    return false;
}

function citlyze_monitor_dismiss() {
    check_admin_referer('citlyze_dismiss_monitor');
    if (current_user_can('manage_options')) {
        $stored = citlyze_monitor_stored();
        if (is_array($stored['alert'])) {
            update_user_meta(get_current_user_id(), CITLYZE_MONITOR_DISMISSED_META, $stored['alert']['key']);
        }
    }
    wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url());
    exit;
}
add_action('admin_post_citlyze_dismiss_monitor', 'citlyze_monitor_dismiss');

/** One plain-text email to the administration address. */
function citlyze_monitor_send_email($alert) {
    $site = wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES);
    /* translators: %s: site title. */
    $subject = sprintf(__('[%s] The daily crawler check found a change', 'citlyze-ai-crawler-tracker'), $site);
    $lines = array();
    foreach (citlyze_monitor_alert_lines($alert) as $line) {
        $lines[] = '- ' . $line;
    }
    $body = sprintf(
        /* translators: 1: site address, 2: date, 3: list of changes, one per line, 4: link to the AI crawler access screen. */
        __("The daily crawler check on %1\$s found a change on %2\$s:\n\n%3\$s\n\nSee what causes it: %4\$s\n\nYou get this email because alert emails are turned on under Citlyze > AI crawler access. You can turn them off there.", 'citlyze-ai-crawler-tracker'),
        home_url('/'),
        wp_date(get_option('date_format'), (int) $alert['since']),
        implode("\n", $lines),
        admin_url('admin.php?page=citlyze')
    );
    return wp_mail((string) get_option('admin_email'), $subject, $body);
}

/* ----------------------------- Site Health ----------------------------- */

/** The stored snapshot, refreshed first when it is missing or a day old. */
function citlyze_monitor_fresh_snapshot() {
    $stored = citlyze_monitor_stored();
    if (!is_array($stored['snapshot']) || time() - (int) $stored['snapshot']['checked_at'] > DAY_IN_SECONDS) {
        $stored = citlyze_monitor_run();
    }
    return $stored['snapshot'];
}

/** Allowed and total crawler counts for one watch group. */
function citlyze_monitor_counts($snapshot, $group) {
    $total = 0;
    $allowed = 0;
    foreach (citlyze_ai_agents() as $agent) {
        if (citlyze_monitor_group($agent) !== $group) {
            continue;
        }
        $total++;
        if (!in_array($agent['id'], (array) $snapshot['blocked'], true)) {
            $allowed++;
        }
    }
    return array('allowed' => $allowed, 'total' => $total);
}

function citlyze_monitor_site_health_tests($tests) {
    if (citlyze_monitor_enabled()) {
        $tests['direct']['citlyze_ai_crawlers'] = array(
            'label' => __('AI crawlers can read your site', 'citlyze-ai-crawler-tracker'),
            'test' => 'citlyze_monitor_site_health_test',
        );
    }
    return $tests;
}
add_filter('site_status_tests', 'citlyze_monitor_site_health_tests');

function citlyze_monitor_site_health_test() {
    $snapshot = citlyze_monitor_fresh_snapshot();
    $status = 'good';
    $label = __('AI crawlers can read your site', 'citlyze-ai-crawler-tracker');
    $paragraphs = array();
    $raise = function ($level, $text) use (&$status, &$label) {
        $rank = array('good' => 0, 'recommended' => 1, 'critical' => 2);
        if ($rank[$level] > $rank[$status]) {
            $status = $level;
            $label = $text;
        }
    };

    if ($snapshot['reachability'] === 'failing') {
        $raise('critical', __('Your robots.txt fails to load', 'citlyze-ai-crawler-tracker'));
        $paragraphs[] = $snapshot['status']
            /* translators: %d: HTTP status code, for example 503. */
            ? sprintf(__('Your robots.txt answers with HTTP %d. Crawlers treat a failing robots.txt as a request to stay out of the whole site until it loads again.', 'citlyze-ai-crawler-tracker'), (int) $snapshot['status'])
            : __('Your robots.txt fails to load. Crawlers treat a failing robots.txt as a request to stay out of the whole site until it loads again.', 'citlyze-ai-crawler-tracker');
    } else {
        $search = citlyze_monitor_watched($snapshot, 'search');
        if (!empty($search)) {
            $raise('critical', __('Search engines are blocked from your site', 'citlyze-ai-crawler-tracker'));
            $paragraphs[] = sprintf(
                /* translators: %s: list of search engine crawler names. */
                __('Your robots.txt blocks %s. Blocking a search engine removes the site from its ordinary search results, not only from AI answers.', 'citlyze-ai-crawler-tracker'),
                citlyze_monitor_names($search)
            );
        }
        $answers = citlyze_monitor_watched($snapshot, 'answers');
        if (!empty($answers)) {
            $raise('recommended', __('Some AI search and assistant crawlers are blocked', 'citlyze-ai-crawler-tracker'));
            $paragraphs[] = sprintf(
                /* translators: %s: list of AI crawler names. */
                __('Your robots.txt blocks %s. ChatGPT search, Perplexity and other AI answers cannot cite pages their crawlers cannot read.', 'citlyze-ai-crawler-tracker'),
                citlyze_monitor_names($answers)
            );
        }
    }
    if ($snapshot['discouraged']) {
        $raise('recommended', __('WordPress asks search engines not to index this site', 'citlyze-ai-crawler-tracker'));
        $paragraphs[] = __('Search engine visibility is turned off under Settings > Reading. Search engines and AI crawlers that respect it leave the site out of their results.', 'citlyze-ai-crawler-tracker');
    }
    if (!$snapshot['permalinks'] && $snapshot['policy_mode'] !== 'off' && $snapshot['source'] !== 'file') {
        $raise('recommended', __('Your AI crawler rules are not served', 'citlyze-ai-crawler-tracker'));
        $paragraphs[] = __('WordPress only serves robots.txt when a permalink structure is set, so the AI crawler rules you chose do not reach crawlers. Choose one under Settings > Permalinks.', 'citlyze-ai-crawler-tracker');
    }
    if ($status === 'good') {
        $paragraphs[] = empty($snapshot['owner'])
            ? __('Your robots.txt lets AI search and assistant crawlers and search engines read the site.', 'citlyze-ai-crawler-tracker')
            : __('Your robots.txt lets AI search and assistant crawlers and search engines read the site, apart from the AI crawlers you chose to block.', 'citlyze-ai-crawler-tracker');
    }
    if ($snapshot['reachability'] === 'unknown') {
        $paragraphs[] = __('The site could not load its own robots.txt, so this check used the rules WordPress generates. A firewall, a CDN or a plugin printing its own robots.txt could still change what crawlers get.', 'citlyze-ai-crawler-tracker');
    }
    /* translators: %s: date and time of the last check. */
    $paragraphs[] = sprintf(__('Last checked %s.', 'citlyze-ai-crawler-tracker'), wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $snapshot['checked_at']));

    $description = '';
    foreach ($paragraphs as $paragraph) {
        $description .= '<p>' . esc_html($paragraph) . '</p>';
    }
    return array(
        'label' => $label,
        'status' => $status,
        'badge' => array('label' => __('AI crawlers', 'citlyze-ai-crawler-tracker'), 'color' => 'blue'),
        'description' => $description,
        'actions' => '<p><a href="' . esc_url(admin_url('admin.php?page=citlyze')) . '">' . esc_html__('See AI crawler access', 'citlyze-ai-crawler-tracker') . '</a></p>',
        'test' => 'citlyze_ai_crawlers',
    );
}

/** A short section under Site Health > Info, for support threads. */
function citlyze_monitor_debug_information($info) {
    $stored = citlyze_monitor_stored();
    $snapshot = $stored['snapshot'];
    $policy = citlyze_ai_policy_active();
    $modes = array(
        'off' => array(__('None', 'citlyze-ai-crawler-tracker'), 'none'),
        'block-training' => array(__('Block AI training, stay in AI search', 'citlyze-ai-crawler-tracker'), 'block-training'),
        'block-ai' => array(__('Block all AI crawlers', 'citlyze-ai-crawler-tracker'), 'block-ai'),
        'custom' => array(__('Custom', 'citlyze-ai-crawler-tracker'), 'custom'),
    );
    $mode = isset($modes[$policy['mode']]) ? $modes[$policy['mode']] : $modes['off'];
    $fields = array(
        'rules' => array('label' => __('AI crawler rules', 'citlyze-ai-crawler-tracker'), 'value' => $mode[0], 'debug' => $mode[1]),
        'email' => array(
            'label' => __('Alert emails', 'citlyze-ai-crawler-tracker'),
            'value' => $stored['email'] ? __('On', 'citlyze-ai-crawler-tracker') : __('Off', 'citlyze-ai-crawler-tracker'),
            'debug' => $stored['email'] ? 'on' : 'off',
        ),
    );
    if (is_array($snapshot)) {
        $sources = array(
            'file' => array(__('A robots.txt file on the server', 'citlyze-ai-crawler-tracker'), 'file'),
            'served' => array(__('The site\'s own address', 'citlyze-ai-crawler-tracker'), 'served'),
            'generated' => array(__('WordPress\'s generated rules (the site could not reach itself)', 'citlyze-ai-crawler-tracker'), 'generated'),
        );
        $states = array(
            'ok' => array(__('Loads', 'citlyze-ai-crawler-tracker'), 'ok'),
            'missing' => array(__('Missing (no rules)', 'citlyze-ai-crawler-tracker'), 'missing'),
            'failing' => array(__('Fails to load', 'citlyze-ai-crawler-tracker'), 'failing'),
            'unknown' => array(__('Not reachable from the site', 'citlyze-ai-crawler-tracker'), 'unknown'),
        );
        $source = isset($sources[$snapshot['source']]) ? $sources[$snapshot['source']] : $sources['generated'];
        $state = isset($states[$snapshot['reachability']]) ? $states[$snapshot['reachability']] : $states['unknown'];
        $code = $snapshot['status'] ? ' (HTTP ' . (int) $snapshot['status'] . ')' : '';
        $fields['robots_source'] = array('label' => __('robots.txt read from', 'citlyze-ai-crawler-tracker'), 'value' => $source[0], 'debug' => $source[1]);
        $fields['robots_status'] = array('label' => __('robots.txt status', 'citlyze-ai-crawler-tracker'), 'value' => $state[0] . $code, 'debug' => $state[1] . $code);
        $groups = array(
            'answers' => __('AI search and assistant crawlers allowed', 'citlyze-ai-crawler-tracker'),
            'training' => __('AI training crawlers allowed', 'citlyze-ai-crawler-tracker'),
            'search' => __('Search engines allowed', 'citlyze-ai-crawler-tracker'),
        );
        foreach ($groups as $group => $label) {
            $counts = citlyze_monitor_counts($snapshot, $group);
            $fields['allowed_' . $group] = array(
                'label' => $label,
                /* translators: 1: crawlers allowed, 2: crawlers in the group. */
                'value' => sprintf(__('%1$d of %2$d', 'citlyze-ai-crawler-tracker'), $counts['allowed'], $counts['total']),
                'debug' => $counts['allowed'] . '/' . $counts['total'],
            );
        }
        $fields['checked'] = array(
            'label' => __('Last checked', 'citlyze-ai-crawler-tracker'),
            'value' => wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $snapshot['checked_at']),
            'debug' => gmdate('c', (int) $snapshot['checked_at']),
        );
    }
    $info['citlyze-ai-crawler-control'] = array(
        'label' => __('AI Crawler Control', 'citlyze-ai-crawler-tracker'),
        'fields' => $fields,
    );
    return $info;
}
add_filter('debug_information', 'citlyze_monitor_debug_information');

/* --------------------------------- REST --------------------------------- */

/** What the AI crawler access screen shows on its Keep watching card. */
function citlyze_monitor_public_state() {
    $stored = citlyze_monitor_stored();
    $snapshot = $stored['snapshot'];
    $alert = $stored['alert'];
    return array(
        'enabled' => citlyze_monitor_enabled(),
        'email' => (bool) $stored['email'],
        'email_to' => (string) get_option('admin_email'),
        'checked' => is_array($snapshot)
            ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $snapshot['checked_at'])
            : '',
        'alert' => is_array($alert) && !empty($alert['items']) ? citlyze_monitor_alert_lines($alert) : array(),
        'site_health_url' => admin_url('site-health.php'),
    );
}

function citlyze_monitor_rest_routes() {
    register_rest_route('citlyze/v1', '/monitor', array(
        'methods' => 'POST',
        'callback' => 'citlyze_monitor_rest_save',
        'permission_callback' => 'citlyze_ai_policy_rest_permission',
        'args' => array(
            'email' => array('type' => 'boolean', 'required' => true),
        ),
    ));
}
add_action('rest_api_init', 'citlyze_monitor_rest_routes');

function citlyze_monitor_rest_save($request) {
    $stored = citlyze_monitor_stored();
    $stored['email'] = (bool) $request->get_param('email');
    citlyze_monitor_store($stored);
    return rest_ensure_response(citlyze_monitor_public_state());
}
