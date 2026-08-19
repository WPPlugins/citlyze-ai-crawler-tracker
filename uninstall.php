<?php
/**
 * Remove Citlyze AI Crawler Tracker settings when the plugin is deleted.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('citlyze_crawler_tracker_settings');

if (is_multisite() && function_exists('get_sites')) {
    // WP_Site_Query defaults to 'number' => 100. Without paging, a network
    // larger than that would leave encrypted signing-key material behind in
    // wp_options on every site past the hundredth.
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
            delete_option('citlyze_crawler_tracker_settings');
            restore_current_blog();
        }
        $citlyze_crawler_offset += $citlyze_crawler_batch;
    } while (count($citlyze_crawler_site_ids) === $citlyze_crawler_batch);
}
