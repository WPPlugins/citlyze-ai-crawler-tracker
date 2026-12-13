<?php
/**
 * AI crawler rules for robots.txt.
 *
 * The site owner picks a policy (block AI training, block all AI crawlers, or
 * a custom list) and the plugin appends a clearly marked block of rules to the
 * robots.txt WordPress serves. Nothing is added until a policy is chosen, and
 * classic search engine crawlers (Googlebot, Bingbot and the like) can never
 * be blocked from here: doing so would remove the site from ordinary search.
 *
 * Only Disallow groups are written. Crawlers the policy allows get no group of
 * their own, so they keep following the site's existing "User-agent: *" rules.
 * When the sections module is loaded, a policy can also close parts of the
 * site to some crawlers (see includes/sections.php).
 *
 * "Block AI training" leaves Google-Extended allowed unless the owner ticks
 * the box for it: Google uses that one token for Gemini training and for
 * grounding answers in the Gemini app, so blocking it also takes the site
 * out of those answers.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_AI_POLICY_OPTION = 'citlyze_ai_crawler_policy';
const CITLYZE_AI_POLICY_BEGIN = '# BEGIN Citlyze AI crawler rules';
const CITLYZE_AI_POLICY_END = '# END Citlyze AI crawler rules';

/** Policy modes, in the order the settings screen offers them. */
function citlyze_ai_policy_modes() {
    return array('off', 'block-training', 'block-ai', 'custom');
}

function citlyze_ai_policy_defaults() {
    return array(
        'mode' => 'off',
        'blocked' => array(),
        'content_signal' => false,
        'block_grounding' => false,
        'updated_at' => 0,
    );
}

/**
 * Training crawlers whose token also decides whether an AI assistant can
 * ground its answers in the site. "Block AI training" blocks them only when
 * block_grounding is on.
 */
function citlyze_ai_answer_grounding_ids() {
    return array('google-extended');
}

/** Registry entries keyed by id. */
function citlyze_ai_agents_by_id() {
    static $by_id = null;
    if ($by_id === null) {
        $by_id = array();
        foreach (citlyze_ai_agents() as $agent) {
            $by_id[$agent['id']] = $agent;
        }
    }
    return $by_id;
}

/**
 * Normalise a policy from storage or a request: unknown modes fall back to
 * off, the custom list keeps only known ids that are not classic search
 * engines, and sections are kept only while the sections module is loaded.
 */
function citlyze_ai_policy_sanitize($input) {
    $input = is_array($input) ? $input : array();
    $policy = citlyze_ai_policy_defaults();
    if (isset($input['mode']) && in_array($input['mode'], citlyze_ai_policy_modes(), true)) {
        $policy['mode'] = $input['mode'];
    }
    $agents = citlyze_ai_agents_by_id();
    if (isset($input['blocked']) && is_array($input['blocked'])) {
        foreach ($input['blocked'] as $id) {
            $id = is_string($id) ? sanitize_key($id) : '';
            if ($id !== '' && isset($agents[$id]) && empty($agents[$id]['web_search']) && !in_array($id, $policy['blocked'], true)) {
                $policy['blocked'][] = $id;
            }
        }
    }
    $policy['content_signal'] = !empty($input['content_signal']);
    $policy['block_grounding'] = !empty($input['block_grounding']);
    $policy['updated_at'] = isset($input['updated_at']) ? max(0, (int) $input['updated_at']) : 0;
    if (function_exists('citlyze_sections_sanitize')) {
        $policy['sections'] = citlyze_sections_sanitize(isset($input['sections']) ? $input['sections'] : array());
    }
    return $policy;
}

/**
 * A policy as saved. Until 3.2.2, "Block AI training" also blocked
 * Google-Extended, and policies saved then have no block_grounding value:
 * they keep blocking it, so an update never changes a site's robots.txt.
 */
function citlyze_ai_policy_from_storage($stored) {
    $stored = is_array($stored) ? $stored : array();
    if (!array_key_exists('block_grounding', $stored) && isset($stored['mode']) && $stored['mode'] === 'block-training') {
        $stored['block_grounding'] = true;
    }
    return citlyze_ai_policy_sanitize($stored);
}

/** The stored policy, plus the one it replaced (for undo). */
function citlyze_ai_policy_state() {
    $stored = get_option(CITLYZE_AI_POLICY_OPTION);
    $stored = is_array($stored) ? $stored : array();
    return array(
        'policy' => citlyze_ai_policy_from_storage(isset($stored['policy']) ? $stored['policy'] : array()),
        'previous' => isset($stored['previous']) && is_array($stored['previous'])
            ? citlyze_ai_policy_from_storage($stored['previous'])
            : null,
    );
}

/**
 * While the settings screen previews a policy, the robots.txt filter uses the
 * previewed policy instead of the saved one. Passing null restores the saved
 * policy.
 */
function citlyze_ai_policy_override($policy = null, $set = false) {
    static $override = null;
    if ($set) {
        $override = $policy === null ? null : citlyze_ai_policy_sanitize($policy);
    }
    return $override;
}

function citlyze_ai_policy_active() {
    $override = citlyze_ai_policy_override();
    if ($override !== null) {
        return $override;
    }
    $state = citlyze_ai_policy_state();
    return $state['policy'];
}

function citlyze_ai_policy_save($policy) {
    $state = citlyze_ai_policy_state();
    $policy = citlyze_ai_policy_sanitize($policy);
    $policy['updated_at'] = time();
    update_option(CITLYZE_AI_POLICY_OPTION, array('policy' => $policy, 'previous' => $state['policy']), false);
    return citlyze_ai_policy_state();
}

/** Swap the saved policy with the one it replaced. */
function citlyze_ai_policy_undo() {
    $state = citlyze_ai_policy_state();
    if ($state['previous'] === null) {
        return $state;
    }
    update_option(CITLYZE_AI_POLICY_OPTION, array('policy' => $state['previous'], 'previous' => $state['policy']), false);
    return citlyze_ai_policy_state();
}

/** Ids of the crawlers a policy blocks, in registry order. */
function citlyze_ai_policy_blocked_ids($policy) {
    $policy = citlyze_ai_policy_sanitize($policy);
    $grounding = citlyze_ai_answer_grounding_ids();
    $ids = array();
    foreach (citlyze_ai_agents() as $agent) {
        if (!empty($agent['web_search'])) {
            continue;
        }
        $blocked = false;
        if ($policy['mode'] === 'block-training') {
            $blocked = $agent['category'] === 'training'
                && ($policy['block_grounding'] || !in_array($agent['id'], $grounding, true));
        } elseif ($policy['mode'] === 'block-ai') {
            $blocked = true;
        } elseif ($policy['mode'] === 'custom') {
            $blocked = in_array($agent['id'], $policy['blocked'], true);
        }
        if ($blocked) {
            $ids[] = $agent['id'];
        }
    }
    return $ids;
}

/**
 * The Content-Signal declaration for a policy, or '' when there is nothing to
 * declare. Only refusals are stated: "ai-train=no" once every training crawler
 * is blocked, Google-Extended aside, and "ai-input=no" once every AI answer
 * crawler is. Google-Extended can stay allowed for Gemini app answers while
 * the line still refuses training: that split is what the line is for.
 * search=yes always, because classic search is never blocked from here.
 */
function citlyze_ai_policy_content_signal($policy) {
    $policy = citlyze_ai_policy_sanitize($policy);
    if (!$policy['content_signal']) {
        return '';
    }
    $blocked = citlyze_ai_policy_blocked_ids($policy);
    $grounding = citlyze_ai_answer_grounding_ids();
    $all_training = true;
    $all_answers = true;
    $any_answers = false;
    foreach (citlyze_ai_agents() as $agent) {
        if (!empty($agent['web_search'])) {
            continue;
        }
        $is_blocked = in_array($agent['id'], $blocked, true);
        if ($agent['category'] === 'training' && !$is_blocked && !in_array($agent['id'], $grounding, true)) {
            $all_training = false;
        }
        if ($agent['category'] === 'search-index' || $agent['category'] === 'assistant-fetch') {
            $any_answers = true;
            if (!$is_blocked) {
                $all_answers = false;
            }
        }
    }
    $signals = array();
    if ($all_training) {
        $signals[] = 'ai-train=no';
    }
    if ($any_answers && $all_answers) {
        $signals[] = 'ai-input=no';
    }
    if (empty($signals)) {
        return '';
    }
    return 'search=yes, ' . implode(', ', $signals);
}

/* --------------------------- Reading robots.txt --------------------------- */

/**
 * trim() as JavaScript does it: browsers strip Unicode spaces and the byte
 * order mark too, and the screen's verdicts come from the browser.
 */
function citlyze_ai_robots_trim($text) {
    $space = '[\s\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]';
    $trimmed = preg_replace('/^' . $space . '+|' . $space . '+$/u', '', (string) $text);
    // Not valid UTF-8: the Unicode-aware pattern refuses it.
    return is_string($trimmed) ? $trimmed : trim((string) $text);
}

/**
 * robots.txt groups, as parseRobotsTxt() in @citlyze/audit-core reads them,
 * so PHP and the screen agree on which rules a crawler follows. Pinned by
 * integrations/wordpress/ui/tests/fixtures/robots-root.json.
 */
function citlyze_ai_robots_parse($content) {
    $groups = array();
    $current = null;
    $seen_rules = false;
    $order = 0;
    foreach (preg_split('/\r?\n/', (string) $content) as $raw) {
        $hash = strpos($raw, '#');
        $line = citlyze_ai_robots_trim($hash === false ? $raw : substr($raw, 0, $hash));
        // A line break inside the line ends the match, as in JavaScript.
        if ($line === '' || !preg_match('/^([^:]+):([^\r\n]*)$/D', $line, $parts)) {
            continue;
        }
        $key = strtolower(citlyze_ai_robots_trim($parts[1]));
        $value = citlyze_ai_robots_trim($parts[2]);
        if ($key === 'user-agent') {
            if ($current === null || $seen_rules) {
                if ($current !== null && (!empty($current['agents']) || !empty($current['rules']))) {
                    $groups[] = $current;
                }
                $current = array('agents' => array(), 'rules' => array());
                $seen_rules = false;
            }
            $current['agents'][] = strtolower($value);
            continue;
        }
        if ($current !== null && ($key === 'allow' || $key === 'disallow')) {
            $current['rules'][] = array('allow' => $key === 'allow', 'path' => $value, 'order' => $order);
            $seen_rules = true;
            $order++;
        }
    }
    if ($current !== null && (!empty($current['agents']) || !empty($current['rules']))) {
        $groups[] = $current;
    }
    return $groups;
}

/**
 * The groups naming a token most specifically (a group's name matches when
 * the token contains it), with the length of the winning name. Length 0 and
 * no groups when no group names the token.
 */
function citlyze_ai_robots_named_groups($groups, $token) {
    $token = strtolower($token);
    $named = array();
    $longest = 0;
    foreach ($groups as $group) {
        $best = 0;
        foreach ($group['agents'] as $agent) {
            if ($agent !== '*' && $agent !== '' && strpos($token, $agent) !== false) {
                $best = max($best, strlen($agent));
            }
        }
        if ($best > 0) {
            $named[] = array('group' => $group, 'best' => $best);
            $longest = max($longest, $best);
        }
    }
    $selected = array();
    foreach ($named as $entry) {
        if ($entry['best'] === $longest) {
            $selected[] = $entry['group'];
        }
    }
    return array('length' => $longest, 'groups' => $selected);
}

/**
 * Tokens whose group a crawler follows when no group names it, as its
 * operator documents: Applebot follows the Googlebot group.
 */
function citlyze_ai_robots_fallback_tokens($token) {
    $token = strtolower($token);
    foreach (citlyze_ai_agents() as $agent) {
        if (empty($agent['robots_fallback'])) {
            continue;
        }
        foreach ($agent['tokens'] as $candidate) {
            if (strtolower($candidate) === $token) {
                return $agent['robots_fallback'];
            }
        }
    }
    return array();
}

/**
 * The groups a token follows, chosen as evaluateRobots() in audit-core
 * chooses them: the groups naming it most specifically (a group's name
 * matches when the token contains it), else the groups naming a token it
 * falls back to (Applebot follows Googlebot), else the "*" groups. Returns
 * them with the length of the winning name, 0 for a fallback or "*".
 */
function citlyze_ai_robots_groups_for($groups, $token) {
    $named = citlyze_ai_robots_named_groups($groups, $token);
    if ($named['length'] > 0) {
        return $named;
    }
    foreach (citlyze_ai_robots_fallback_tokens($token) as $fallback) {
        $followed = citlyze_ai_robots_named_groups($groups, $fallback);
        if ($followed['length'] > 0) {
            return array('length' => 0, 'groups' => $followed['groups'], 'fallback' => strtolower($fallback));
        }
    }
    $selected = array();
    foreach ($groups as $group) {
        if (in_array('*', $group['agents'], true)) {
            $selected[] = $group;
        }
    }
    return array('length' => 0, 'groups' => $selected);
}

/**
 * The marked block of Disallow groups for a policy, or '' when it blocks
 * nothing. One group per crawler, listing every token that crawler answers
 * to. The web_search check repeats here on purpose: whatever reaches this
 * point, a classic search engine token is never written.
 *
 * $robots is the robots.txt text the block goes after. Groups for sections
 * repeat the rules their crawlers follow in it (see includes/sections.php).
 */
function citlyze_ai_policy_block($policy, $robots = '') {
    $policy = citlyze_ai_policy_sanitize($policy);
    $blocked = citlyze_ai_policy_blocked_ids($policy);
    $has_sections = function_exists('citlyze_sections_groups') && !empty($policy['sections']);
    if (empty($blocked) && !$has_sections) {
        return '';
    }
    $agents = citlyze_ai_agents_by_id();
    // The comment is translated text. A line break in a translation would
    // turn the rest of it into robots.txt directives, so it is kept to one
    // line whatever the translation says.
    $note = preg_replace('/[\r\n]+/', ' ', __('Managed in WordPress under Citlyze > AI crawler access.', 'citlyze-ai-crawler-tracker'));
    $lines = array(
        CITLYZE_AI_POLICY_BEGIN,
        '# ' . trim((string) $note),
    );
    foreach ($blocked as $id) {
        if (!isset($agents[$id]) || !empty($agents[$id]['web_search'])) {
            continue;
        }
        foreach ($agents[$id]['tokens'] as $token) {
            $lines[] = 'User-agent: ' . $token;
        }
        $lines[] = 'Disallow: /';
        $lines[] = '';
    }
    if ($has_sections) {
        // The groups above count as rules crawlers follow: under robots.txt
        // name matching, Diffbot-User follows a "User-agent: Diffbot" group.
        $site_wide = implode("\n", array_slice($lines, 2));
        foreach (citlyze_sections_groups($policy, rtrim((string) $robots) . "\n\n" . $site_wide, $blocked) as $group) {
            foreach ($group as $line) {
                $lines[] = $line;
            }
            $lines[] = '';
        }
    }
    if (count($lines) === 2) {
        return '';
    }
    if (end($lines) === '') {
        array_pop($lines);
    }
    $lines[] = CITLYZE_AI_POLICY_END;
    return implode("\n", $lines) . "\n";
}

/**
 * Add the Content-Signal line to the first "User-agent: *" group, where
 * crawlers that read it look for it, or as a group of its own when the file
 * has none.
 */
function citlyze_ai_add_content_signal($output, $signal) {
    if ($signal === '') {
        return $output;
    }
    $line = 'Content-Signal: ' . $signal;
    // [ \t] rather than \s: \s would also match the line break, so a blank
    // line after "User-agent: *" would put the signal outside the group.
    if (preg_match('/^User-agent:[ \t]*\*[ \t]*(?=\r?$)/mi', $output, $match, PREG_OFFSET_CAPTURE)) {
        $insert_at = $match[0][1] + strlen($match[0][0]);
        return substr($output, 0, $insert_at) . "\n" . $line . substr($output, $insert_at);
    }
    return rtrim($output, "\n") . "\n\nUser-agent: *\n" . $line . "\n";
}

/** robots_txt filter: runs last so no other plugin can drop the block. */
function citlyze_ai_robots_txt($output, $public = true) {
    $policy = citlyze_ai_policy_active();
    if ($policy['mode'] === 'off' && empty($policy['sections'])) {
        return $output;
    }
    $output = (string) $output;
    $output = citlyze_ai_add_content_signal($output, citlyze_ai_policy_content_signal($policy));
    $block = citlyze_ai_policy_block($policy, $output);
    if ($block !== '') {
        $output = rtrim($output, "\n") . "\n\n" . $block;
    }
    return $output;
}
add_filter('robots_txt', 'citlyze_ai_robots_txt', PHP_INT_MAX - 100, 2);

/**
 * The robots.txt rules WordPress would serve right now: core's defaults run
 * through the robots_txt filter, as do_robots() does (rebuilt here because
 * do_robots() also sends headers). Output printed on do_robotstxt is left
 * out on purpose: plugins that print there often end the request with exit,
 * which would end this one too, so they are listed by
 * citlyze_ai_robots_printers() and the screen reads their output from the
 * file visitors receive. A physical robots.txt file, a page cache or a CDN
 * can also change what visitors receive.
 */
function citlyze_ai_core_robots_default() {
    return "User-agent: *\n"
        . 'Disallow: ' . wp_parse_url(admin_url(), PHP_URL_PATH) . "\n"
        . 'Allow: ' . wp_parse_url(admin_url('admin-ajax.php'), PHP_URL_PATH) . "\n";
}

/** The Content-Type header this response declares so far, as its whole line, or null. */
function citlyze_ai_declared_content_type() {
    foreach (headers_list() as $line) {
        if (stripos($line, 'Content-Type:') === 0) {
            return $line;
        }
    }
    return null;
}

/**
 * Runs $callback, a robots_txt filter or the whole chain, so that it cannot
 * reach past this plugin's own request. A filter can call do_robots() itself
 * (All in One SEO does, to read WordPress's defaults), and do_robots() does
 * two things besides building the text:
 *
 * - it runs the plugins that print on do_robotstxt, and one that prints and
 *   then exits would end this request. So nothing is attached to that hook
 *   while $callback runs; those plugins stay named by
 *   citlyze_ai_robots_printers() and are never run from here.
 * - it declares the response plain text, which would relabel a REST answer.
 *   So the Content-Type declared before is put back.
 */
function citlyze_ai_without_robots_printers($callback) {
    global $wp_filter;
    $held = isset($wp_filter['do_robotstxt']) ? $wp_filter['do_robotstxt'] : null;
    $declared = citlyze_ai_declared_content_type();
    unset($wp_filter['do_robotstxt']);
    try {
        return call_user_func($callback);
    } finally {
        if ($held !== null) {
            $wp_filter['do_robotstxt'] = $held; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        }
        if (!headers_sent() && citlyze_ai_declared_content_type() !== $declared) {
            if ($declared === null) {
                header_remove('Content-Type');
            } else {
                header($declared);
            }
        }
    }
}

function citlyze_ai_virtual_robots($policy = null) {
    if ($policy !== null) {
        citlyze_ai_policy_override($policy, true);
    }
    $public = (bool) get_option('blog_public');
    try {
        // Core's own filter, applied exactly as do_robots() applies it.
        $output = citlyze_ai_without_robots_printers(function () use ($public) {
            return apply_filters('robots_txt', citlyze_ai_core_robots_default(), $public); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        });
    } finally {
        if ($policy !== null) {
            citlyze_ai_policy_override(null, true);
        }
    }
    return $output;
}

/** WordPress's robots.txt output with this plugin's marked block taken out. */
function citlyze_ai_policy_strip_block($text) {
    $text = (string) $text;
    $begin = strpos($text, CITLYZE_AI_POLICY_BEGIN);
    if ($begin === false) {
        return $text;
    }
    $end = strpos($text, CITLYZE_AI_POLICY_END, $begin);
    $after = $end === false ? '' : ltrim(substr($text, $end + strlen(CITLYZE_AI_POLICY_END)), "\n");
    return rtrim(substr($text, 0, $begin)) . "\n" . ($after === '' ? '' : "\n" . $after);
}

/**
 * The robots.txt text the block is added to: the file on the server when
 * there is one (the owner copies the block into it), else what WordPress
 * serves. Either way without a block already in it: a file can hold one
 * pasted earlier, and its groups must not pass for rules the crawlers
 * follow on their own, or the block replacing it would repeat nothing.
 */
function citlyze_ai_policy_base_robots($physical, $virtual) {
    return citlyze_ai_policy_strip_block($physical['exists'] ? $physical['content'] : $virtual);
}

/** A robots.txt file on disk is served by the web server; WordPress never runs. */
function citlyze_ai_physical_robots() {
    if (!function_exists('get_home_path')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $file = trailingslashit(get_home_path()) . 'robots.txt';
    if (!is_file($file) || !is_readable($file)) {
        return array('exists' => false, 'content' => '', 'truncated' => false);
    }
    $limit = 65536;
    $content = (string) file_get_contents($file, false, null, 0, $limit + 1); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    return array(
        'exists' => true,
        'content' => citlyze_crawler_cut_utf8($content, $limit),
        'truncated' => strlen($content) > $limit,
    );
}

/**
 * On a subdirectory multisite network only the main site answers /robots.txt,
 * so a subsite's policy would never be served.
 */
function citlyze_ai_is_subdirectory_subsite() {
    return is_multisite() && !is_subdomain_install() && !is_main_site();
}

/* --------------------------------- REST --------------------------------- */

function citlyze_ai_policy_rest_permission() {
    return current_user_can('manage_options');
}

function citlyze_ai_policy_rest_args() {
    $args = array(
        'mode' => array('type' => 'string', 'enum' => citlyze_ai_policy_modes(), 'required' => true),
        'blocked' => array('type' => 'array', 'items' => array('type' => 'string'), 'default' => array()),
        'content_signal' => array('type' => 'boolean', 'default' => false),
        'block_grounding' => array('type' => 'boolean', 'default' => false),
    );
    if (function_exists('citlyze_sections_rest_arg')) {
        $args['sections'] = citlyze_sections_rest_arg();
    }
    return $args;
}

function citlyze_ai_policy_rest_routes() {
    register_rest_route('citlyze/v1', '/crawler-policy', array(
        'methods' => 'POST',
        'callback' => 'citlyze_ai_policy_rest_save',
        'permission_callback' => 'citlyze_ai_policy_rest_permission',
        'args' => citlyze_ai_policy_rest_args(),
    ));
    register_rest_route('citlyze/v1', '/crawler-policy/undo', array(
        'methods' => 'POST',
        'callback' => 'citlyze_ai_policy_rest_undo',
        'permission_callback' => 'citlyze_ai_policy_rest_permission',
    ));
    register_rest_route('citlyze/v1', '/crawler-policy/preview', array(
        'methods' => 'POST',
        'callback' => 'citlyze_ai_policy_rest_preview',
        'permission_callback' => 'citlyze_ai_policy_rest_permission',
        'args' => citlyze_ai_policy_rest_args(),
    ));
}
add_action('rest_api_init', 'citlyze_ai_policy_rest_routes');

function citlyze_ai_policy_from_request($request) {
    return citlyze_ai_policy_sanitize(array(
        'mode' => $request->get_param('mode'),
        'blocked' => $request->get_param('blocked'),
        'content_signal' => $request->get_param('content_signal'),
        'block_grounding' => $request->get_param('block_grounding'),
        'sections' => $request->get_param('sections'),
    ));
}

function citlyze_ai_policy_rest_save($request) {
    citlyze_ai_policy_save(citlyze_ai_policy_from_request($request));
    return rest_ensure_response(citlyze_ai_access_state());
}

function citlyze_ai_policy_rest_undo() {
    citlyze_ai_policy_undo();
    return rest_ensure_response(citlyze_ai_access_state());
}

function citlyze_ai_policy_rest_preview($request) {
    $policy = citlyze_ai_policy_from_request($request);
    $virtual = citlyze_ai_virtual_robots($policy);
    return rest_ensure_response(array(
        'virtual_robots' => $virtual,
        'block' => citlyze_ai_policy_block($policy, citlyze_ai_policy_base_robots(citlyze_ai_physical_robots(), $virtual)),
        'content_signal' => citlyze_ai_policy_content_signal($policy),
    ));
}
