<?php
/**
 * The Citlyze admin menu and the helpers every screen shares.
 *
 * Screens register themselves by defining their page callback; the menu only
 * lists the screens whose callbacks exist, so each screen's module is free to
 * be present or not.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_WELCOME_DISMISSED_META = 'citlyze_welcome_dismissed';
const CITLYZE_REVIEW_URL = 'https://wordpress.org/support/plugin/citlyze-ai-crawler-tracker/reviews/#new-post';

/**
 * Monochrome Citlyze mark for the admin menu. WordPress recolours data-URI
 * SVG icons to match the admin colour scheme; without the file, the generic
 * chart icon stands in.
 */
function citlyze_admin_menu_icon() {
    $file = plugin_dir_path(CITLYZE_PLUGIN_FILE) . 'build/menu-icon.svg';
    if (!is_readable($file)) {
        return 'dashicons-chart-area';
    }
    $svg = (string) file_get_contents($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    return 'data:image/svg+xml;base64,' . base64_encode($svg); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

function citlyze_admin_menu() {
    $landing = function_exists('citlyze_ai_access_page') ? 'citlyze_ai_access_page' : 'citlyze_crawler_settings_page';
    add_menu_page(
        __('Citlyze', 'citlyze-ai-crawler-tracker'),
        __('Citlyze', 'citlyze-ai-crawler-tracker'),
        'manage_options',
        'citlyze',
        $landing,
        citlyze_admin_menu_icon()
    );
    if (function_exists('citlyze_ai_access_page')) {
        add_submenu_page(
            'citlyze',
            __('AI crawler access', 'citlyze-ai-crawler-tracker'),
            __('AI crawler access', 'citlyze-ai-crawler-tracker'),
            'manage_options',
            'citlyze',
            'citlyze_ai_access_page'
        );
    }
    if (function_exists('citlyze_llms_txt_page')) {
        citlyze_admin_page_hook('citlyze-llms-txt', add_submenu_page(
            'citlyze',
            __('llms.txt', 'citlyze-ai-crawler-tracker'),
            __('llms.txt', 'citlyze-ai-crawler-tracker'),
            'manage_options',
            'citlyze-llms-txt',
            'citlyze_llms_txt_page'
        ));
    }
    add_submenu_page(
        'citlyze',
        __('Connect Citlyze', 'citlyze-ai-crawler-tracker'),
        __('Connect Citlyze', 'citlyze-ai-crawler-tracker'),
        'manage_options',
        'citlyze-ai-crawler-tracker',
        'citlyze_crawler_settings_page'
    );
}
add_action('admin_menu', 'citlyze_admin_menu');

/**
 * The hook suffix WordPress gave a submenu screen, recorded when the menu is
 * built, so screens enqueue their scripts on exactly their own page.
 */
function citlyze_admin_page_hook($slug, $hook = null) {
    static $hooks = array();
    if ($hook !== null) {
        $hooks[$slug] = (string) $hook;
    }
    return isset($hooks[$slug]) ? $hooks[$slug] : '';
}

/**
 * The connection settings used to live under Settings. Links saved from that
 * era (bookmarks, older docs) land on the same screen in its new place.
 * WordPress refuses the old address before admin_init runs, so this hooks
 * the moment it is about to refuse it.
 */
function citlyze_admin_legacy_redirect() {
    global $pagenow;
    if ($pagenow !== 'options-general.php' || !isset($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'citlyze-ai-crawler-tracker') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }
    $args = array();
    foreach (wp_unslash($_GET) as $key => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (is_string($key) && is_string($value)) {
            $args[sanitize_key($key)] = sanitize_text_field($value);
        }
    }
    wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
    exit;
}
add_action('admin_page_access_denied', 'citlyze_admin_legacy_redirect');

function citlyze_admin_plugin_action_links($links) {
    $target = function_exists('citlyze_ai_access_page') ? 'citlyze' : 'citlyze-ai-crawler-tracker';
    $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=' . $target)) . '">' .
        esc_html__('Settings', 'citlyze-ai-crawler-tracker') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(CITLYZE_PLUGIN_FILE), 'citlyze_admin_plugin_action_links');

/**
 * Register one of the screen bundles in build/, with its generated dependency
 * list, its translations, and the data it starts from. $extra_dependencies
 * are scripts only one of the bundle's screens needs.
 */
function citlyze_admin_enqueue_bundle($name, $global, $data, $extra_dependencies = array()) {
    $dir = plugin_dir_path(CITLYZE_PLUGIN_FILE) . 'build/';
    $asset_file = $dir . $name . '.asset.php';
    if (!is_readable($asset_file)) {
        return false;
    }
    $asset = require $asset_file;
    $handle = 'citlyze-' . $name;
    wp_register_script(
        $handle,
        plugins_url('build/' . $name . '.js', CITLYZE_PLUGIN_FILE),
        array_merge($asset['dependencies'], $extra_dependencies),
        $asset['version'],
        true
    );
    wp_add_inline_script($handle, 'window.' . $global . ' = ' . wp_json_encode($data) . ';', 'before');
    wp_set_script_translations($handle, 'citlyze-ai-crawler-tracker');
    wp_enqueue_script($handle);
    if (is_readable($dir . 'admin.css')) {
        wp_enqueue_style('citlyze-admin', plugins_url('build/admin.css', CITLYZE_PLUGIN_FILE), array('wp-components'), $asset['version']);
    }
    return true;
}

/** A quiet line at the foot of our own screens only. */
function citlyze_admin_footer() {
    ?>
    <p class="citlyze-footer">
        <?php
        printf(
            /* translators: %s: link to the plugin's review form on WordPress.org. */
            esc_html__('Finding this useful? %s', 'citlyze-ai-crawler-tracker'),
            '<a href="' . esc_url(CITLYZE_REVIEW_URL) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Leave a review on WordPress.org', 'citlyze-ai-crawler-tracker') . '</a>'
        );
        ?>
    </p>
    <?php
}

/**
 * One notice after activation pointing at the crawler check, on the
 * Dashboard and Plugins screens only, gone for good once dismissed.
 */
function citlyze_admin_welcome_notice() {
    if (!function_exists('citlyze_ai_access_page') || !current_user_can('manage_options')) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !in_array($screen->id, array('dashboard', 'plugins'), true)) {
        return;
    }
    if (get_user_meta(get_current_user_id(), CITLYZE_WELCOME_DISMISSED_META, true)) {
        return;
    }
    $dismiss = wp_nonce_url(admin_url('admin-post.php?action=citlyze_dismiss_welcome'), 'citlyze_dismiss_welcome');
    ?>
    <div class="notice notice-info citlyze-welcome">
        <p>
            <strong><?php echo esc_html__('Can AI crawlers read this site?', 'citlyze-ai-crawler-tracker'); ?></strong>
            <?php echo esc_html__('See which ones your robots.txt lets in, and what might be turning the rest away.', 'citlyze-ai-crawler-tracker'); ?>
        </p>
        <p>
            <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=citlyze')); ?>"><?php echo esc_html__('Run the check', 'citlyze-ai-crawler-tracker'); ?></a>
            <a class="button-link" href="<?php echo esc_url($dismiss); ?>"><?php echo esc_html__('Dismiss', 'citlyze-ai-crawler-tracker'); ?></a>
        </p>
    </div>
    <?php
}
add_action('admin_notices', 'citlyze_admin_welcome_notice');

function citlyze_admin_dismiss_welcome() {
    check_admin_referer('citlyze_dismiss_welcome');
    update_user_meta(get_current_user_id(), CITLYZE_WELCOME_DISMISSED_META, 1);
    wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url());
    exit;
}
add_action('admin_post_citlyze_dismiss_welcome', 'citlyze_admin_dismiss_welcome');

/** Visiting the check counts as having seen the notice. */
function citlyze_admin_mark_welcome_seen() {
    update_user_meta(get_current_user_id(), CITLYZE_WELCOME_DISMISSED_META, 1);
}
add_action('load-toplevel_page_citlyze', 'citlyze_admin_mark_welcome_seen');
