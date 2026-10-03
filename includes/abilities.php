<?php
/**
 * Read-only abilities for AI agents (WordPress 6.9+ Abilities API, which the
 * WordPress MCP adapter exposes to MCP clients).
 *
 * An agent can list the AI crawlers the plugin knows, read what the site's
 * robots.txt does to them and why, and check the llms.txt status. There are
 * deliberately no abilities that change anything: rewriting robots.txt stays
 * a decision made on the settings screen, with a preview.
 */

if (!defined('ABSPATH')) {
    exit;
}

function citlyze_abilities_permission() {
    return current_user_can('manage_options');
}

function citlyze_abilities_meta() {
    return array(
        'annotations' => array(
            'readonly' => true,
            'destructive' => false,
            'idempotent' => true,
        ),
        'show_in_rest' => true,
        'mcp' => array('public' => true),
    );
}

function citlyze_register_ability_category() {
    if (!function_exists('wp_register_ability_category')) {
        return;
    }
    wp_register_ability_category('citlyze', array(
        'label' => __('AI crawler access', 'citlyze-ai-crawler-tracker'),
        'description' => __('Which AI crawlers can read the site, why, and its llms.txt.', 'citlyze-ai-crawler-tracker'),
    ));
}
add_action('wp_abilities_api_categories_init', 'citlyze_register_ability_category');

function citlyze_register_abilities() {
    if (!function_exists('wp_register_ability')) {
        return;
    }

    $agent_schema = array(
        'type' => 'object',
        'properties' => array(
            'id' => array('type' => 'string'),
            'name' => array('type' => 'string'),
            'organization' => array('type' => 'string'),
            'category' => array('type' => 'string', 'enum' => array('training', 'search-index', 'assistant-fetch', 'other')),
            'robots_tokens' => array('type' => 'array', 'items' => array('type' => 'string')),
            'classic_search_engine' => array('type' => 'boolean'),
            'blocked_by_plugin_policy' => array('type' => 'boolean'),
        ),
    );

    if (function_exists('citlyze_ai_policy_state')) {
        wp_register_ability('citlyze/list-ai-crawlers', array(
            'label' => __('List AI crawlers', 'citlyze-ai-crawler-tracker'),
            'description' => __('Known AI crawlers with what they are for (training, AI search, assistant fetches), the robots.txt tokens that control them, and whether the AI crawler rules set in this plugin block them.', 'citlyze-ai-crawler-tracker'),
            'category' => 'citlyze',
            'output_schema' => array('type' => 'array', 'items' => $agent_schema),
            'execute_callback' => 'citlyze_ability_list_ai_crawlers',
            'permission_callback' => 'citlyze_abilities_permission',
            'meta' => citlyze_abilities_meta(),
        ));

        wp_register_ability('citlyze/get-ai-crawler-access', array(
            'label' => __('Get AI crawler access', 'citlyze-ai-crawler-tracker'),
            'description' => __('The AI crawler rules set in this plugin, the robots.txt rules WordPress generates, which plugin or theme wrote each part, whether a robots.txt file on disk overrides WordPress, whether search engines are discouraged, and hosting or security plugins that can block crawlers before robots.txt is read.', 'citlyze-ai-crawler-tracker'),
            'category' => 'citlyze',
            'output_schema' => array('type' => 'object'),
            'execute_callback' => 'citlyze_ability_get_ai_crawler_access',
            'permission_callback' => 'citlyze_abilities_permission',
            'meta' => citlyze_abilities_meta(),
        ));
    }

    if (function_exists('citlyze_llms_state')) {
        wp_register_ability('citlyze/get-llms-txt-status', array(
            'label' => __('Get llms.txt status', 'citlyze-ai-crawler-tracker'),
            'description' => __('Whether the site has an llms.txt, what provides it (a file, another plugin, or this plugin), and the file this plugin would serve.', 'citlyze-ai-crawler-tracker'),
            'category' => 'citlyze',
            'output_schema' => array('type' => 'object'),
            'execute_callback' => 'citlyze_ability_get_llms_txt_status',
            'permission_callback' => 'citlyze_abilities_permission',
            'meta' => citlyze_abilities_meta(),
        ));
    }
}
add_action('wp_abilities_api_init', 'citlyze_register_abilities');

function citlyze_ability_list_ai_crawlers() {
    $state = citlyze_ai_policy_state();
    $blocked = citlyze_ai_policy_blocked_ids($state['policy']);
    $agents = array();
    foreach (citlyze_ai_agents() as $agent) {
        $agents[] = array(
            'id' => $agent['id'],
            'name' => $agent['name'],
            'organization' => $agent['organization'],
            'category' => $agent['category'],
            'robots_tokens' => $agent['tokens'],
            'classic_search_engine' => !empty($agent['web_search']),
            'blocked_by_plugin_policy' => in_array($agent['id'], $blocked, true),
        );
    }
    return $agents;
}

function citlyze_ability_get_ai_crawler_access() {
    $state = citlyze_ai_access_state();
    return array(
        'policy' => $state['policy'],
        'blocked_by_plugin_policy' => $state['blocked'],
        'robots_txt_served_by_wordpress' => $state['diagnosis']['virtual_robots'],
        'robots_txt_url' => $state['robots_url'],
        'robots_txt_file_on_disk' => $state['diagnosis']['physical_file']['exists'],
        'wordpress_in_subfolder' => $state['diagnosis']['home_in_subfolder'],
        'search_engines_discouraged' => $state['diagnosis']['discouraged'],
        'robots_txt_sources' => $state['diagnosis']['sources'],
        'robots_txt_printed_by' => $state['diagnosis']['printers'],
        'permalinks_enabled' => $state['diagnosis']['permalinks'],
        'hosting_notes' => $state['diagnosis']['host'],
        'security_plugin_notes' => $state['diagnosis']['plugins'],
        'note' => __('robots.txt rules as WordPress generates them. Plugins listed in robots_txt_printed_by add their own output in front, a page cache or CDN can still change the file visitors receive, firewalls can block crawlers regardless of robots.txt, and without a permalink structure WordPress does not serve robots.txt at all.', 'citlyze-ai-crawler-tracker'),
    );
}

function citlyze_ability_get_llms_txt_status() {
    $state = citlyze_llms_state();
    return array(
        'url' => $state['url'],
        'file_on_disk' => $state['physical_file'],
        'other_generators' => $state['generators'],
        'provided_elsewhere' => $state['provided_elsewhere'],
        'served_by_this_plugin' => $state['serving'],
        'generated_document' => $state['preview'],
        'note' => __('No major AI engine has documented reading llms.txt.', 'citlyze-ai-crawler-tracker'),
    );
}
