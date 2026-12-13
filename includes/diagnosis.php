<?php
/**
 * "What's blocking AI crawlers?" — the facts the AI crawler access screen
 * needs to explain why a crawler is allowed or blocked:
 *
 * - which plugin, theme or setting contributed each robots.txt rule, found
 *   by running every robots.txt filter on its own and comparing the output
 *   (output printed on do_robotstxt is named, not run; see
 *   citlyze_ai_robots_printers());
 * - whether a robots.txt file on disk overrides WordPress entirely;
 * - whether the site asks search engines not to index it;
 * - hosting platforms and plugins that can turn crawlers away before
 *   robots.txt is ever read.
 *
 * The screen itself evaluates the rules in the browser against the robots.txt
 * visitors actually receive, so a page cache or CDN that rewrites the file is
 * caught too. It never sends requests pretending to be a crawler: CDNs verify
 * real crawlers by their network address, so a disguised request would be
 * turned away and report a block that real crawlers never see.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Callbacks attached to a hook, in the order WordPress runs them. */
function citlyze_ai_hook_callbacks($hook) {
    global $wp_filter;
    if (!isset($wp_filter[$hook]) || !($wp_filter[$hook] instanceof WP_Hook)) {
        return array();
    }
    $by_priority = $wp_filter[$hook]->callbacks;
    ksort($by_priority, SORT_NUMERIC);
    $callbacks = array();
    foreach ($by_priority as $list) {
        foreach ($list as $callback) {
            $callbacks[] = $callback;
        }
    }
    return $callbacks;
}

/** Whether a plugin folder (or single-file plugin) is active here or network-wide. */
function citlyze_ai_active_plugin_basenames() {
    $active = (array) get_option('active_plugins', array());
    if (is_multisite()) {
        $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', array())));
    }
    return array_values(array_unique(array_filter($active, 'is_string')));
}

function citlyze_ai_plugin_names() {
    static $names = null;
    if ($names === null) {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $names = array();
        foreach (get_plugins() as $basename => $data) {
            $names[$basename] = isset($data['Name']) && $data['Name'] !== '' ? $data['Name'] : $basename;
        }
    }
    return $names;
}

/** Active plugin basename for a folder slug, or ''. */
function citlyze_ai_active_plugin_in_folder($folder) {
    foreach (citlyze_ai_active_plugin_basenames() as $basename) {
        if (strpos($basename, $folder . '/') === 0 || $basename === $folder . '.php') {
            return $basename;
        }
    }
    return '';
}

/** Who owns a PHP file: a plugin, a theme, a must-use plugin, or WordPress. */
function citlyze_ai_file_source($file) {
    if (!is_string($file) || $file === '') {
        return array('kind' => 'unknown', 'name' => '');
    }
    $file = wp_normalize_path($file);
    $self = wp_normalize_path(dirname(__DIR__));
    if (strpos($file, $self . '/') === 0) {
        return array('kind' => 'citlyze', 'name' => 'Citlyze');
    }
    $plugins_dir = wp_normalize_path(WP_PLUGIN_DIR);
    if (strpos($file, $plugins_dir . '/') === 0) {
        $relative = substr($file, strlen($plugins_dir) + 1);
        $folder = strpos($relative, '/') !== false ? substr($relative, 0, strpos($relative, '/')) : '';
        foreach (citlyze_ai_plugin_names() as $basename => $name) {
            if ($basename === $relative || ($folder !== '' && strpos($basename, $folder . '/') === 0)) {
                return array('kind' => 'plugin', 'name' => $name);
            }
        }
        return array('kind' => 'plugin', 'name' => $folder !== '' ? $folder : basename($relative));
    }
    if (defined('WPMU_PLUGIN_DIR')) {
        $mu_dir = wp_normalize_path(WPMU_PLUGIN_DIR);
        if (strpos($file, $mu_dir . '/') === 0) {
            return array('kind' => 'mu-plugin', 'name' => basename($file));
        }
    }
    foreach ((array) search_theme_directories() as $slug => $theme) {
        $root = isset($theme['theme_root']) ? wp_normalize_path($theme['theme_root']) : '';
        $dir = $root !== '' ? $root . '/' . (isset($theme['theme_file']) ? dirname($theme['theme_file']) : $slug) : '';
        if ($dir !== '' && strpos($file, $dir . '/') === 0) {
            $data = wp_get_theme($slug);
            return array('kind' => 'theme', 'name' => $data->exists() ? $data->get('Name') : $slug);
        }
    }
    $core = array(wp_normalize_path(ABSPATH . WPINC), wp_normalize_path(ABSPATH . 'wp-admin'));
    foreach ($core as $dir) {
        if (strpos($file, $dir . '/') === 0) {
            return array('kind' => 'core', 'name' => 'WordPress');
        }
    }
    if (strpos($file, wp_normalize_path(WP_CONTENT_DIR) . '/') === 0) {
        return array('kind' => 'dropin', 'name' => basename($file));
    }
    return array('kind' => 'unknown', 'name' => basename($file));
}

function citlyze_ai_callback_source($callback) {
    try {
        if (is_string($callback) && strpos($callback, '::') !== false) {
            // Two arguments: the one-string form is deprecated in PHP 8.4.
            $parts = explode('::', $callback, 2);
            $reflection = new ReflectionMethod($parts[0], $parts[1]);
        } elseif (is_array($callback) && count($callback) === 2) {
            $reflection = new ReflectionMethod($callback[0], $callback[1]);
        } elseif ($callback instanceof Closure || is_string($callback)) {
            $reflection = new ReflectionFunction($callback);
        } elseif (is_object($callback) && method_exists($callback, '__invoke')) {
            $reflection = new ReflectionMethod($callback, '__invoke');
        } else {
            return array('kind' => 'unknown', 'name' => '');
        }
        return citlyze_ai_file_source($reflection->getFileName());
    } catch (ReflectionException $e) {
        return array('kind' => 'unknown', 'name' => '');
    }
}

/** Lines a filter added: the new text with the old text taken out once. */
function citlyze_ai_added_text($old, $new) {
    $position = $old === '' ? false : strpos($new, $old);
    if ($position !== false) {
        return substr($new, 0, $position) . substr($new, $position + strlen($old));
    }
    $remaining = array_count_values(explode("\n", $old));
    $added = array();
    foreach (explode("\n", $new) as $line) {
        if (isset($remaining[$line]) && $remaining[$line] > 0) {
            $remaining[$line]--;
            continue;
        }
        $added[] = $line;
    }
    return implode("\n", $added);
}

/** True when a filter dropped lines the output had before it ran. */
function citlyze_ai_removed_lines($old, $new) {
    if ($old === '' || strpos($new, $old) !== false) {
        return false;
    }
    $remaining = array_count_values(explode("\n", $new));
    foreach (explode("\n", $old) as $line) {
        if (trim($line) === '') {
            continue;
        }
        if (!isset($remaining[$line]) || $remaining[$line] === 0) {
            return true;
        }
        $remaining[$line]--;
    }
    return false;
}

/**
 * Every contribution to the robots.txt rules WordPress serves, in order:
 * core's defaults, then each robots_txt filter applied on its own to the
 * output so far. Returns the contributions and the final text, which is the
 * same text applying the whole filter at once produces.
 */
function citlyze_ai_robots_trace() {
    $output = citlyze_ai_core_robots_default();
    $sources = array(array('kind' => 'core', 'name' => 'WordPress', 'text' => $output, 'replaced' => false));
    $public = (bool) get_option('blog_public');
    foreach (citlyze_ai_hook_callbacks('robots_txt') as $callback) {
        $args = array_slice(array($output, $public), 0, max(1, (int) $callback['accepted_args']));
        ob_start();
        try {
            // A filter that calls do_robots() must not reach the plugins that
            // print on do_robotstxt: see citlyze_ai_without_robots_printers().
            $next = citlyze_ai_without_robots_printers(function () use ($callback, $args) {
                return call_user_func_array($callback['function'], $args);
            });
        } catch (Throwable $e) {
            $next = $output;
        }
        ob_end_clean();
        if (!is_string($next) || $next === $output) {
            continue;
        }
        $sources[] = array_merge(citlyze_ai_callback_source($callback['function']), array(
            'text' => citlyze_ai_added_text($output, $next),
            'replaced' => citlyze_ai_removed_lines($output, $next),
        ));
        $output = $next;
    }
    return array('sources' => $sources, 'output' => $output);
}

/**
 * Plugins and themes that print their own robots.txt output on do_robotstxt.
 * They are named, never run: printing there and then calling exit is a
 * common pattern, and running one here would end this request. The screen
 * attributes whatever they print by comparing with the file visitors get.
 */
function citlyze_ai_robots_printers() {
    $printers = array();
    foreach (citlyze_ai_hook_callbacks('do_robotstxt') as $callback) {
        $source = citlyze_ai_callback_source($callback['function']);
        $key = $source['kind'] . '|' . $source['name'];
        if ($source['kind'] !== 'core' && $source['kind'] !== 'citlyze' && !isset($printers[$key])) {
            $printers[$key] = $source;
        }
    }
    return array_values($printers);
}

/** Hosting platforms that can answer crawlers before WordPress runs. */
function citlyze_ai_host_signals() {
    $signals = array();
    $server = function ($key) {
        return isset($_SERVER[$key]) ? sanitize_text_field(wp_unslash($_SERVER[$key])) : '';
    };
    if ($server('HTTP_CF_RAY') !== '' || $server('HTTP_CF_CONNECTING_IP') !== '' || stripos($server('HTTP_CDN_LOOP'), 'cloudflare') !== false) {
        $signals[] = array(
            'id' => 'cloudflare',
            'name' => 'Cloudflare',
            'note' => __('Cloudflare can block AI crawlers before they reach WordPress, whatever robots.txt says. Sites added to Cloudflare since July 2025 block known AI crawlers by default. Check the bot and AI crawler settings in your Cloudflare dashboard.', 'citlyze-ai-crawler-tracker'),
        );
    }
    if (defined('WPE_APIKEY') || class_exists('WpeCommon') || function_exists('is_wpe')) {
        $signals[] = array(
            'id' => 'wp-engine',
            'name' => 'WP Engine',
            'note' => __('WP Engine has been reported to answer some AI crawlers with an error at its network edge, before WordPress runs. Ask WP Engine support whether AI crawlers can reach your site.', 'citlyze-ai-crawler-tracker'),
        );
    }
    $platforms = array(
        'kinsta' => array('Kinsta', defined('KINSTAMU_VERSION')),
        'pantheon' => array('Pantheon', defined('PANTHEON_ENVIRONMENT')),
        'pressable' => array('Pressable', defined('IS_PRESSABLE')),
        'wordpress-com' => array('WordPress.com', defined('IS_ATOMIC') || defined('WPCOMSH_VERSION')),
        'godaddy' => array('GoDaddy', defined('GD_SYSTEM_PLUGIN_DIR')),
        'siteground' => array('SiteGround', defined('SiteGround_Optimizer\VERSION')),
        'hostinger' => array('Hostinger', citlyze_ai_active_plugin_in_folder('hostinger') !== ''),
    );
    foreach ($platforms as $id => $platform) {
        if (!$platform[1]) {
            continue;
        }
        $signals[] = array(
            'id' => $id,
            'name' => $platform[0],
            'note' => sprintf(
                /* translators: %s: hosting company name, for example Kinsta. */
                __('%s runs its own firewall and caching in front of WordPress. Rules there can turn crawlers away before robots.txt is read; your host can confirm whether AI crawlers get through.', 'citlyze-ai-crawler-tracker'),
                $platform[0]
            ),
        );
    }
    return $signals;
}

/**
 * Plugin folders whose features can turn crawlers away with an error instead
 * of a robots.txt rule. Being active does not mean they block AI crawlers;
 * the screen only suggests checking their settings.
 */
function citlyze_ai_bot_blocking_plugin_folders() {
    return array(
        'wordfence', 'wp-simple-firewall', 'better-wp-security', 'all-in-one-wp-security-and-firewall',
        'sucuri-scanner', 'hide-my-wp', 'blackhole-bad-bots', 'bot-traffic-shield', 'wp-edit-password-protected',
        'vigia', 'dark-visitors', 'atlant-security', 'ai-scrape-protect', 'cloudflare', 'hostinger',
    );
}

function citlyze_ai_bot_blocking_plugins() {
    $names = citlyze_ai_plugin_names();
    $found = array();
    foreach (citlyze_ai_bot_blocking_plugin_folders() as $folder) {
        $basename = citlyze_ai_active_plugin_in_folder($folder);
        if ($basename === '') {
            continue;
        }
        $name = isset($names[$basename]) ? $names[$basename] : $folder;
        $found[] = array(
            'slug' => $folder,
            'name' => $name,
            'note' => sprintf(
                /* translators: %s: plugin name, for example Wordfence Security. */
                __('%s can turn crawlers away before robots.txt is read. If AI crawlers seem to be missing, check its bot and firewall settings.', 'citlyze-ai-crawler-tracker'),
                $name
            ),
        );
    }
    return $found;
}

/** The robots.txt URL crawlers request: always at the domain root. */
function citlyze_ai_robots_url() {
    $parts = wp_parse_url(home_url());
    $url = (isset($parts['scheme']) ? $parts['scheme'] : 'https') . '://' . (isset($parts['host']) ? $parts['host'] : '');
    if (isset($parts['port'])) {
        $url .= ':' . $parts['port'];
    }
    return $url . '/robots.txt';
}

/**
 * WordPress installed in a subfolder (home at example.com/blog) never serves
 * the domain's /robots.txt, so its rules have to go in that file by hand.
 */
function citlyze_ai_home_in_subfolder() {
    $path = wp_parse_url(home_url(), PHP_URL_PATH);
    return is_string($path) && trim($path, '/') !== '';
}

/** Everything the AI crawler access screen shows. */
function citlyze_ai_access_state() {
    $state = citlyze_ai_policy_state();
    // One pass through the robots_txt filter serves both the attribution and
    // the final text; third-party filters run once per request.
    $trace = citlyze_ai_robots_trace();
    $connected = function_exists('citlyze_crawler_is_configured') && citlyze_crawler_is_configured(citlyze_crawler_settings());
    $physical = citlyze_ai_physical_robots();
    $access = array(
        'policy' => $state['policy'],
        'previous' => $state['previous'],
        'blocked' => citlyze_ai_policy_blocked_ids($state['policy']),
        'block' => citlyze_ai_policy_block($state['policy'], citlyze_ai_policy_base_robots($physical, $trace['output'])),
        'content_signal' => citlyze_ai_policy_content_signal($state['policy']),
        'diagnosis' => array(
            'discouraged' => (string) get_option('blog_public') === '0',
            'physical_file' => $physical,
            'home_in_subfolder' => citlyze_ai_home_in_subfolder(),
            'subdirectory_subsite' => citlyze_ai_is_subdirectory_subsite(),
            // WordPress only routes /robots.txt with a permalink structure set.
            'permalinks' => (bool) get_option('permalink_structure'),
            'virtual_robots' => $trace['output'],
            'sources' => $trace['sources'],
            'printers' => citlyze_ai_robots_printers(),
            'host' => citlyze_ai_host_signals(),
            'plugins' => citlyze_ai_bot_blocking_plugins(),
        ),
        'home_url' => home_url('/'),
        'robots_url' => citlyze_ai_robots_url(),
        'connected' => $connected,
    );
    if (function_exists('citlyze_monitor_public_state')) {
        $access['monitor'] = citlyze_monitor_public_state();
    }
    return $access;
}

function citlyze_ai_access_rest_routes() {
    register_rest_route('citlyze/v1', '/crawler-access', array(
        'methods' => 'GET',
        'callback' => 'citlyze_ai_access_rest_state',
        'permission_callback' => 'citlyze_ai_policy_rest_permission',
    ));
}
add_action('rest_api_init', 'citlyze_ai_access_rest_routes');

function citlyze_ai_access_rest_state() {
    return rest_ensure_response(citlyze_ai_access_state());
}

/* ------------------------------ Admin page ------------------------------ */

function citlyze_ai_access_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap citlyze-wrap">
        <h1><?php echo esc_html__('AI crawler access', 'citlyze-ai-crawler-tracker'); ?></h1>
        <div id="citlyze-crawler-access" class="citlyze-app">
            <p class="citlyze-loading"><?php echo esc_html__('Checking which AI crawlers can read this site…', 'citlyze-ai-crawler-tracker'); ?></p>
            <noscript><p><?php echo esc_html__('This screen needs JavaScript to evaluate your robots.txt.', 'citlyze-ai-crawler-tracker'); ?></p></noscript>
        </div>
        <?php citlyze_admin_footer(); ?>
    </div>
    <?php
}

function citlyze_ai_access_enqueue($hook_suffix) {
    if ($hook_suffix !== 'toplevel_page_citlyze') {
        return;
    }
    citlyze_admin_enqueue_bundle('crawler-access', 'citlyzeCrawlerAccess', array(
        'connectUrl' => admin_url('admin.php?page=citlyze-ai-crawler-tracker'),
        'learnMoreUrl' => 'https://citlyze.com/features/ai-crawler-tracking?utm_source=wordpress&utm_medium=plugin&utm_campaign=crawler-access',
        // Features from later modules stay hidden unless their module is loaded.
        'sections' => function_exists('citlyze_sections_sanitize'),
        'monitor' => function_exists('citlyze_monitor_public_state'),
    ));
}
add_action('admin_enqueue_scripts', 'citlyze_ai_access_enqueue');
