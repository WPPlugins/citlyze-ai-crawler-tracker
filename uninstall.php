<?php
/**
 * Remove everything the plugin stored when it is deleted: the connection
 * settings (including the encrypted signing key), the delivery queue table,
 * the downloaded detection lists, delivery state, scheduled tasks, the AI
 * crawler policy, the llms.txt settings and cache, the crawler check's state,
 * the cached AI provider check, the drafts setting and the markers on drafts
 * received from Citlyze (the drafts themselves are yours and stay), and the
 * per-user notice dismissals and AI suggestion counts. On multisite, every
 * site's copy.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

function citlyze_crawler_uninstall_site() {
    global $wpdb;
    delete_option('citlyze_crawler_tracker_settings');
    delete_option('citlyze_crawler_detection_lists');
    delete_option('citlyze_crawler_delivery_state');
    delete_option('citlyze_crawler_db_version');
    delete_option('citlyze_ai_crawler_policy');
    delete_option('citlyze_llms_txt_settings');
    delete_option('citlyze_monitor_state');
    delete_option('citlyze_drafts_state');
    delete_option('citlyze_drafts_enabled');
    delete_transient('citlyze_llms_txt_cache');
    delete_transient('citlyze_crawler_flush_lock');
    delete_transient('citlyze_editor_ai_support');
    // The fetch lock (WordPress stores an updater lock as "<name>.lock").
    delete_option('citlyze_drafts_lock.lock');
    delete_post_meta_by_key('_citlyze_draft_id');
    delete_post_meta_by_key('_citlyze_content_hash');
    wp_clear_scheduled_hook('citlyze_crawler_flush_queue');
    wp_clear_scheduled_hook('citlyze_crawler_refresh_lists');
    wp_clear_scheduled_hook('citlyze_monitor_check');
    wp_clear_scheduled_hook('citlyze_monitor_check', array('soon'));
    wp_clear_scheduled_hook('citlyze_drafts_fetch');
    $table = $wpdb->prefix . 'citlyze_crawler_queue';
    $wpdb->query("DROP TABLE IF EXISTS `{$table}`"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

citlyze_crawler_uninstall_site();

// User meta is shared by every site on a network, so it is cleared once.
delete_metadata('user', 0, 'citlyze_welcome_dismissed', '', true);
delete_metadata('user', 0, 'citlyze_monitor_dismissed', '', true);
delete_metadata('user', 0, 'citlyze_editor_ai_usage', '', true);

if (is_multisite() && function_exists('get_sites')) {
    // WP_Site_Query defaults to 'number' => 100. Without paging, a network
    // larger than that would leave encrypted signing-key material and queued
    // events behind on every site past the hundredth.
    $citlyze_crawler_offset = 0;
    $citlyze_crawler_batch = 100;
    do {
        $citlyze_crawler_site_ids = get_sites(array(
            'fields' => 'ids',
            'number' => $citlyze_crawler_batch,
            'offset' => $citlyze_crawler_offset,
        ));
        foreach ($citlyze_crawler_site_ids as $citlyze_crawler_site_id) {
            switch_to_blog((int) $citlyze_crawler_site_id);
            citlyze_crawler_uninstall_site();
            restore_current_blog();
        }
        $citlyze_crawler_offset += $citlyze_crawler_batch;
    } while (count($citlyze_crawler_site_ids) === $citlyze_crawler_batch);
}
