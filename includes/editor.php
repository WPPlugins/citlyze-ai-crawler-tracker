<?php
/**
 * AI readiness in the post editor: a panel in the block editor's sidebar and
 * pre-publish checks, or a meta box in the classic editor.
 *
 * The scoring runs in the editor's browser against the site's own pages, so
 * this module only decides where the panel appears and hands it the URLs it
 * needs. Nothing is stored.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Post types that get the panel: every public type except attachments. */
function citlyze_editor_post_types() {
    $types = get_post_types(array('public' => true), 'names');
    unset($types['attachment']);
    /**
     * Filters the post types that show the AI readiness panel.
     *
     * @param string[] $types Post type names.
     */
    return array_values((array) apply_filters('citlyze_ai_readiness_post_types', array_values($types)));
}

/** A URL at the domain root, where crawlers look for robots.txt and llms.txt. */
function citlyze_editor_root_url($path) {
    $parts = wp_parse_url(home_url());
    $url = (isset($parts['scheme']) ? $parts['scheme'] : 'https') . '://' . (isset($parts['host']) ? $parts['host'] : '');
    if (isset($parts['port'])) {
        $url .= ':' . $parts['port'];
    }
    return $url . $path;
}

function citlyze_editor_boot_data() {
    return array(
        'robotsUrl' => citlyze_editor_root_url('/robots.txt'),
        'llmsUrl' => citlyze_editor_root_url('/llms.txt'),
        'accessUrl' => current_user_can('manage_options') ? admin_url('admin.php?page=citlyze') : '',
        'learnMoreUrl' => 'https://citlyze.com/ai-visibility-tracker?utm_source=wordpress&utm_medium=plugin&utm_campaign=editor-panel',
    );
}

function citlyze_editor_screen_supported() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && $screen->base === 'post' && in_array($screen->post_type, citlyze_editor_post_types(), true);
}

/** Block editor: the sidebar panel and the pre-publish checks. */
function citlyze_editor_enqueue_block_editor() {
    if (!citlyze_editor_screen_supported() || !current_user_can('edit_posts')) {
        return;
    }
    // The sidebar and pre-publish panels come from the post editor's own
    // script (wp.editor, or wp.editPost before WordPress 6.6). The classic
    // meta box shares this bundle and must not load the block editor.
    $data = citlyze_editor_boot_data();
    // AI suggestions are block editor only, and only with an AI provider.
    $data['aiSuggest'] = function_exists('citlyze_editor_ai_available') && citlyze_editor_ai_available();
    citlyze_admin_enqueue_bundle('editor', 'citlyzeEditor', $data, array('wp-edit-post', 'wp-api-fetch', 'wp-blocks'));
}
add_action('enqueue_block_editor_assets', 'citlyze_editor_enqueue_block_editor');

/** Classic editor: a meta box with a "Check this page" button. */
function citlyze_editor_add_meta_box($post_type, $post) {
    if (!in_array($post_type, citlyze_editor_post_types(), true) || !($post instanceof WP_Post)) {
        return;
    }
    if (function_exists('use_block_editor_for_post') && use_block_editor_for_post($post)) {
        return;
    }
    add_meta_box(
        'citlyze-ai-readiness',
        __('AI readiness', 'citlyze-ai-crawler-tracker'),
        'citlyze_editor_meta_box',
        $post_type,
        'side',
        'low'
    );
}
add_action('add_meta_boxes', 'citlyze_editor_add_meta_box', 10, 2);

function citlyze_editor_meta_box($post) {
    if (!current_user_can('edit_post', $post->ID)) {
        return;
    }
    $published = $post->post_status === 'publish';
    $url = '';
    if ($published) {
        $url = get_permalink($post);
    } elseif ($post->post_status !== 'auto-draft') {
        $url = get_preview_post_link($post);
    }
    if (!$url) {
        echo '<p>' . esc_html__('Save a draft to score this page for AI answers.', 'citlyze-ai-crawler-tracker') . '</p>';
        return;
    }
    printf(
        '<div id="citlyze-ai-readiness-classic" data-url="%1$s" data-preview="%2$s"></div>',
        esc_url($url),
        $published ? '0' : '1'
    );
}

function citlyze_editor_enqueue_classic($hook_suffix) {
    if ($hook_suffix !== 'post.php' && $hook_suffix !== 'post-new.php') {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || (method_exists($screen, 'is_block_editor') && $screen->is_block_editor())) {
        return;
    }
    if (!citlyze_editor_screen_supported() || !current_user_can('edit_posts')) {
        return;
    }
    citlyze_admin_enqueue_bundle('editor', 'citlyzeEditor', citlyze_editor_boot_data());
}
add_action('admin_enqueue_scripts', 'citlyze_editor_enqueue_classic');
