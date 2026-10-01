<?php
/**
 * AI crawler rules for parts of the site, such as "keep AI training out of
 * /members/" while the rest of the site stays open.
 *
 * Each section is a robots.txt path (/members/, or a pattern like /*.pdf$)
 * with a scope: "training" keeps AI training crawlers out of it, "ai" keeps
 * every AI crawler out of it. Search engines are never included.
 *
 * A crawler that gets a group of its own in robots.txt stops following the
 * groups it followed before, usually "User-agent: *". So each group written
 * here first repeats the rules the crawler followed until now (for example
 * "Disallow: /wp-admin/"), then adds one Disallow per section. A crawler that
 * already has a group under its exact name needs nothing repeated: groups
 * for the same name merge.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_SECTIONS_MAX = 20;
const CITLYZE_SECTIONS_MAX_LENGTH = 200;

function citlyze_sections_scopes() {
    return array('training', 'ai');
}

function citlyze_sections_encode_byte($match) {
    return '%' . strtoupper(bin2hex($match[0]));
}

/** Trimmed, with non-ASCII characters percent-encoded as browsers send them. */
function citlyze_sections_normalize_path($path) {
    return (string) preg_replace_callback('/[\x80-\xFF]/', 'citlyze_sections_encode_byte', citlyze_ai_robots_trim((string) $path));
}

/**
 * Why a path cannot be a section, or '' when it can. Only characters that
 * are allowed in web addresses, plus * and $, get through, so nothing typed
 * here can start a new robots.txt line or comment out the rest of one.
 */
function citlyze_sections_path_error($path) {
    $path = (string) $path;
    if ($path === '' || $path[0] !== '/') {
        return __('A section starts with a slash, like /members/.', 'citlyze-ai-crawler-tracker');
    }
    if (in_array(str_replace('*', '', $path), array('/', '/$'), true) && $path !== '/$') {
        return __('A section cannot be the whole site. Use the choice for the whole site for that.', 'citlyze-ai-crawler-tracker');
    }
    if (strlen($path) > CITLYZE_SECTIONS_MAX_LENGTH) {
        /* translators: %d: maximum number of characters. */
        return sprintf(__('A section can be at most %d characters long.', 'citlyze-ai-crawler-tracker'), CITLYZE_SECTIONS_MAX_LENGTH);
    }
    if (!preg_match('~^/[A-Za-z0-9\-._\~!$&\'()*+,;=:@%/?]*$~D', $path) || preg_match('/%(?![0-9A-Fa-f]{2})/', $path)) {
        return __('A section can only use the characters allowed in web addresses, plus * and $.', 'citlyze-ai-crawler-tracker');
    }
    if (strpos(substr($path, 0, -1), '$') !== false) {
        return __('A $ can only come last in a section, where it marks the end of the address.', 'citlyze-ai-crawler-tracker');
    }
    return '';
}

/** Valid sections only, each path once, at most CITLYZE_SECTIONS_MAX. */
function citlyze_sections_sanitize($input) {
    $sections = array();
    foreach (is_array($input) ? $input : array() as $section) {
        if (count($sections) >= CITLYZE_SECTIONS_MAX) {
            break;
        }
        if (!is_array($section) || !isset($section['path'], $section['scope']) || !is_string($section['path'])) {
            continue;
        }
        $path = citlyze_sections_normalize_path($section['path']);
        if (!in_array($section['scope'], citlyze_sections_scopes(), true) || citlyze_sections_path_error($path) !== '') {
            continue;
        }
        foreach ($sections as $kept) {
            if ($kept['path'] === $path) {
                continue 2;
            }
        }
        $sections[] = array('path' => $path, 'scope' => $section['scope']);
    }
    return $sections;
}

/** The REST argument for the policy routes: refused with a reason, never trimmed down quietly. */
function citlyze_sections_rest_arg() {
    return array(
        'type' => 'array',
        'maxItems' => CITLYZE_SECTIONS_MAX,
        'items' => array(
            'type' => 'object',
            'properties' => array(
                'path' => array('type' => 'string', 'required' => true),
                'scope' => array('type' => 'string', 'enum' => citlyze_sections_scopes(), 'required' => true),
            ),
            'additionalProperties' => false,
        ),
        'default' => array(),
        'validate_callback' => 'citlyze_sections_rest_validate',
    );
}

function citlyze_sections_rest_validate($value, $request, $param) {
    $valid = rest_validate_request_arg($value, $request, $param);
    if (is_wp_error($valid)) {
        return $valid;
    }
    $seen = array();
    foreach ((array) $value as $section) {
        $path = citlyze_sections_normalize_path($section['path']);
        $error = citlyze_sections_path_error($path);
        if ($error === '' && isset($seen[$path])) {
            $error = __('It is listed twice.', 'citlyze-ai-crawler-tracker');
        }
        if ($error !== '') {
            return new WP_Error(
                'rest_invalid_param',
                /* translators: 1: the section as typed, 2: why it cannot be saved. */
                sprintf(__('The section %1$s cannot be saved. %2$s', 'citlyze-ai-crawler-tracker'), $section['path'], $error),
                array('status' => 400)
            );
        }
        $seen[$path] = true;
    }
    return true;
}

/** Whether a section with this scope covers a crawler. Search engines: never. */
function citlyze_sections_covers($agent, $scope) {
    if (!empty($agent['web_search'])) {
        return false;
    }
    return $scope === 'ai' || $agent['category'] === 'training';
}

/** The literal start of a path pattern, before any * or $. */
function citlyze_sections_prefix($path) {
    $length = strcspn($path, '*$');
    return substr($path, 0, $length);
}

/**
 * The rules a token follows in $parsed today, to repeat in its new group.
 * Allow lines inside one of its sections are left out: they would reopen
 * part of a section the owner closed.
 */
function citlyze_sections_inherited($parsed, $token, $paths) {
    $selection = citlyze_ai_robots_groups_for($parsed, $token);
    // A group under the token's own name exists, and ours merges with it.
    if ($selection['length'] === strlen($token)) {
        return array();
    }
    $lines = array();
    foreach ($selection['groups'] as $group) {
        foreach ($group['rules'] as $rule) {
            if ($rule['allow']) {
                foreach ($paths as $path) {
                    $prefix = citlyze_sections_prefix($path);
                    if ($prefix !== '/' && strpos($rule['path'], $prefix) === 0) {
                        continue 2;
                    }
                }
            }
            $line = rtrim(($rule['allow'] ? 'Allow: ' : 'Disallow: ') . $rule['path']);
            if (!in_array($line, $lines, true)) {
                $lines[] = $line;
            }
        }
    }
    return $lines;
}

/**
 * robots.txt groups, as lists of lines, for crawlers the policy blocks only
 * from sections. Tokens that end up with the same rules share a group.
 * $site_wide are the crawlers already blocked everywhere; $robots is the
 * robots.txt text the groups are added to.
 */
function citlyze_sections_groups($policy, $robots, $site_wide) {
    $sections = isset($policy['sections']) ? $policy['sections'] : array();
    if (empty($sections)) {
        return array();
    }
    $parsed = citlyze_ai_robots_parse($robots);
    $groups = array();
    // robots.txt names are case-insensitive; the registry lists some twice.
    $written = array();
    foreach (citlyze_ai_agents() as $agent) {
        if (!empty($agent['web_search']) || in_array($agent['id'], $site_wide, true)) {
            continue;
        }
        $paths = array();
        foreach ($sections as $section) {
            if (citlyze_sections_covers($agent, $section['scope'])) {
                $paths[] = $section['path'];
            }
        }
        if (empty($paths)) {
            continue;
        }
        foreach ($agent['tokens'] as $token) {
            if (isset($written[strtolower($token)])) {
                continue;
            }
            $written[strtolower($token)] = true;
            $rules = citlyze_sections_inherited($parsed, $token, $paths);
            foreach ($paths as $path) {
                if (!in_array('Disallow: ' . $path, $rules, true)) {
                    $rules[] = 'Disallow: ' . $path;
                }
            }
            $key = implode("\n", $rules);
            if (!isset($groups[$key])) {
                $groups[$key] = array('agents' => array(), 'rules' => $rules);
            }
            $groups[$key]['agents'][] = 'User-agent: ' . $token;
        }
    }
    $out = array();
    foreach ($groups as $group) {
        $out[] = array_merge($group['agents'], $group['rules']);
    }
    return $out;
}
