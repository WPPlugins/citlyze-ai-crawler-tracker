<?php
/**
 * AI suggestions in the block editor, written by the AI provider the site
 * owner set up in WordPress (the AI client in WordPress 7.0 and later).
 *
 * Under a failing "Question-shaped headings" or "Short answers under
 * headings" check, the AI readiness panel offers to suggest a question for a
 * heading or to draft a short answer under it. A suggestion is only asked for
 * when the author clicks, is shown first, and goes into the post only when
 * they click Insert. The heading and the text around it go to the site's own
 * AI provider; nothing goes to Citlyze.
 *
 * Without the AI client, or without a provider that can write text, nothing
 * here shows and the panel stays as it was.
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_EDITOR_AI_SUPPORT_TRANSIENT = 'citlyze_editor_ai_support';
const CITLYZE_EDITOR_AI_USAGE_META = 'citlyze_editor_ai_usage';
/** About this much of the section under a heading is sent along with it. */
const CITLYZE_EDITOR_AI_CONTEXT_CHARS = 4000;
/** A short answer is drafted from the section's own words; fewer than this and there is nothing to draft from. */
const CITLYZE_EDITOR_AI_MIN_ANSWER_WORDS = 15;

function citlyze_editor_ai_kinds() {
    return array('question-heading', 'short-answer');
}

/**
 * The instruction and token limit for one kind of suggestion. Written for
 * the model, not for people, so not translated; the model is told to answer
 * in the language of the post. The limits are far above the length asked
 * for: models that reason before they write count that against the limit,
 * and a tight one leaves them no room for the answer itself.
 */
function citlyze_editor_ai_settings($kind) {
    if ($kind === 'question-heading') {
        return array(
            'max_tokens' => 600,
            'instruction' => 'You rewrite one subheading of a web page as the question a reader would type into a search engine or ask an AI assistant. The section under the subheading must answer that question. Use the language of the subheading. Reply with the question only: one line, at most 12 words, ending with a question mark, without quotes or markdown.',
        );
    }
    return array(
        'max_tokens' => 1200,
        'instruction' => 'You write the first paragraph under a subheading of a web page: a direct answer to the subheading that an AI assistant could quote on its own. Use only facts stated in the section text you are given; never add facts, figures, names or claims. Use the language of the section. Reply with the paragraph only: 40 to 60 words of plain text, without a heading, quotes or markdown.',
    );
}

/**
 * A prompt builder for one kind of suggestion. Level 0 sets a token limit;
 * level 1 sets none, for models that cannot take one or that spend the limit
 * before they write. No temperature is set: providers report it as
 * supported for models whose API then refuses it (OpenAI's current default
 * model does), and a suggestion does not need it.
 */
function citlyze_editor_ai_builder($kind, $prompt, $level) {
    $settings = citlyze_editor_ai_settings($kind);
    $builder = wp_ai_client_prompt($prompt)->using_system_instruction($settings['instruction']);
    if ($level < 1) {
        $builder = $builder->using_max_tokens($settings['max_tokens']);
    }
    return $builder;
}

/**
 * The first builder setup a configured provider supports, or -1. Checking
 * can make the provider list its models over the network, so the answer is
 * kept for a few hours (a "no" for minutes, so a newly set up provider shows
 * up soon).
 */
function citlyze_editor_ai_support_level() {
    if (!function_exists('wp_ai_client_prompt') || (function_exists('wp_supports_ai') && !wp_supports_ai())) {
        return -1;
    }
    $cached = get_transient(CITLYZE_EDITOR_AI_SUPPORT_TRANSIENT);
    if (is_string($cached) && in_array($cached, array('-1', '0', '1'), true)) {
        return (int) $cached;
    }
    $level = -1;
    try {
        for ($try = 0; $try <= 1; $try++) {
            if (citlyze_editor_ai_builder('short-answer', 'Hello', $try)->is_supported_for_text_generation() === true) {
                $level = $try;
                break;
            }
        }
    } catch (Throwable $e) {
        $level = -1;
    }
    set_transient(CITLYZE_EDITOR_AI_SUPPORT_TRANSIENT, (string) $level, $level >= 0 ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS);
    return $level;
}

/** Whether the block editor offers AI suggestions on this site. */
function citlyze_editor_ai_available() {
    /**
     * Filters whether the AI readiness panel offers AI suggestions.
     *
     * @param bool $available True when WordPress has an AI provider that can write text.
     */
    return (bool) apply_filters('citlyze_editor_ai_available', citlyze_editor_ai_support_level() >= 0);
}

/** Plain text on one line, at most $limit characters. */
function citlyze_editor_ai_plain($text, $limit) {
    $text = html_entity_decode(wp_strip_all_tags((string) $text), ENT_QUOTES, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    return function_exists('mb_substr') ? mb_substr($text, 0, $limit) : substr($text, 0, $limit);
}

/** Words as audit-core counts them: runs of non-space characters. */
function citlyze_editor_ai_words($text) {
    $parts = preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
    return is_array($parts) ? count($parts) : 0;
}

/**
 * The model's reply as text for the post: tags and markdown markers removed,
 * one line, a question kept to its first line.
 */
function citlyze_editor_ai_clean($text, $kind) {
    $text = wp_strip_all_tags((string) $text);
    if ($kind === 'question-heading') {
        $lines = preg_split('/\R/u', trim($text));
        $text = is_array($lines) && isset($lines[0]) ? $lines[0] : '';
    }
    $text = (string) preg_replace('/^\s*(#+|[-*>]|\d+[.)])\s+/u', '', $text);
    // A markdown link keeps its words and loses its address.
    $text = (string) preg_replace('/\[([^\]\n]+)\]\([^)\s]*\)/u', '$1', $text);
    $text = str_replace(array('**', '__', '`'), '', $text);
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    $text = trim($text, " \"'\xE2\x80\x9C\xE2\x80\x9D\xE2\x80\x98\xE2\x80\x99");
    $limit = $kind === 'question-heading' ? 200 : 1200;
    return function_exists('mb_substr') ? mb_substr($text, 0, $limit) : substr($text, 0, $limit);
}

/**
 * Count one request against the author's hourly allowance. Returns false
 * once the allowance is used up.
 */
function citlyze_editor_ai_take_slot($user_id) {
    /**
     * Filters how many AI suggestions one user can ask for per hour.
     *
     * @param int $limit Suggestions per hour. Default 20.
     */
    $limit = max(0, (int) apply_filters('citlyze_editor_suggestion_limit', 20));
    $usage = get_user_meta($user_id, CITLYZE_EDITOR_AI_USAGE_META, true);
    if (!is_array($usage) || !isset($usage['count'], $usage['until']) || (int) $usage['until'] <= time()) {
        $usage = array('count' => 0, 'until' => time() + HOUR_IN_SECONDS);
    }
    if ((int) $usage['count'] >= $limit) {
        return false;
    }
    $usage['count'] = (int) $usage['count'] + 1;
    update_user_meta($user_id, CITLYZE_EDITOR_AI_USAGE_META, $usage);
    return true;
}

function citlyze_editor_ai_prompt($kind, $title, $heading, $context) {
    $parts = array();
    if ($title !== '') {
        $parts[] = 'Page title: ' . $title;
    }
    $parts[] = 'Subheading: ' . $heading;
    $parts[] = "Section under the subheading:\n" . ($context !== '' ? $context : '(empty)');
    $parts[] = $kind === 'question-heading' ? 'Write the question.' : 'Write the answer paragraph.';
    return implode("\n\n", $parts);
}

/** Ask the site's AI provider. A string, or a WP_Error. */
function citlyze_editor_ai_generate($kind, $heading, $context, $post_id) {
    $level = citlyze_editor_ai_support_level();
    if ($level < 0) {
        return new WP_Error('citlyze_ai_unavailable', __('No AI provider that can write text is set up in WordPress.', 'citlyze-ai-crawler-tracker'));
    }
    $prompt = citlyze_editor_ai_prompt($kind, citlyze_editor_ai_plain(get_the_title($post_id), 200), $heading, $context);
    $result = new WP_Error('citlyze_ai_failed', '');
    for ($try = $level; $try <= 1; $try++) {
        try {
            $result = citlyze_editor_ai_builder($kind, $prompt, $try)->generate_text();
        } catch (Throwable $e) {
            $result = new WP_Error('citlyze_ai_failed', '');
        }
        if (!is_string($result) && !is_wp_error($result)) {
            $result = new WP_Error('citlyze_ai_failed', '');
        }
        // What a provider says it supports and what its API accepts can
        // differ, and a model can use the whole limit up before it writes.
        // A refused request, a reply cut off at the limit, or an empty one
        // gets one more try without the limit. Other failures (no
        // connection, a server error) are not retried.
        $refused = is_wp_error($result) && in_array($result->get_error_code(), array('prompt_client_error', 'prompt_token_limit_reached'), true);
        $empty = is_string($result) && trim($result) === '';
        if (!$refused && !$empty) {
            if ($try !== $level && is_string($result)) {
                // Remember what worked, so the next request starts there.
                set_transient(CITLYZE_EDITOR_AI_SUPPORT_TRANSIENT, (string) $try, 6 * HOUR_IN_SECONDS);
            }
            break;
        }
    }
    return $result;
}

/**
 * What the author sees when a suggestion fails. Provider messages can carry
 * account details, so they are never passed on; WordPress's own message is
 * when it turned the request down itself.
 */
function citlyze_editor_ai_error_message($error) {
    if ($error->get_error_code() === 'prompt_prevented' && $error->get_error_message() !== '') {
        return $error->get_error_message();
    }
    if ($error->get_error_code() === 'citlyze_ai_unavailable') {
        return $error->get_error_message();
    }
    return __('The AI provider set up in WordPress could not write a suggestion. Try again, or check the AI settings.', 'citlyze-ai-crawler-tracker');
}

/* --------------------------------- REST --------------------------------- */

function citlyze_editor_ai_rest_routes() {
    register_rest_route('citlyze/v1', '/editor-suggest', array(
        'methods' => 'POST',
        'callback' => 'citlyze_editor_ai_rest_suggest',
        'permission_callback' => 'citlyze_editor_ai_rest_permission',
        'args' => array(
            'post_id' => array('type' => 'integer', 'minimum' => 1, 'required' => true),
            'kind' => array('type' => 'string', 'enum' => citlyze_editor_ai_kinds(), 'required' => true),
            'heading' => array('type' => 'string', 'maxLength' => 500, 'required' => true),
            'context' => array('type' => 'string', 'maxLength' => 2 * CITLYZE_EDITOR_AI_CONTEXT_CHARS, 'default' => ''),
        ),
    ));
}
add_action('rest_api_init', 'citlyze_editor_ai_rest_routes');

/** Authors who can edit the post, on post types that show the panel. */
function citlyze_editor_ai_rest_permission($request) {
    $post_id = (int) $request->get_param('post_id');
    $post = $post_id > 0 ? get_post($post_id) : null;
    if (!$post || !current_user_can('edit_post', $post_id)) {
        return false;
    }
    return !function_exists('citlyze_editor_post_types') || in_array($post->post_type, citlyze_editor_post_types(), true);
}

function citlyze_editor_ai_rest_suggest($request) {
    $post_id = (int) $request->get_param('post_id');
    $kind = (string) $request->get_param('kind');
    $heading = citlyze_editor_ai_plain($request->get_param('heading'), 300);
    $context = citlyze_editor_ai_plain($request->get_param('context'), CITLYZE_EDITOR_AI_CONTEXT_CHARS);
    if ($heading === '') {
        return new WP_Error('citlyze_empty_heading', __('Write the heading first.', 'citlyze-ai-crawler-tracker'), array('status' => 400));
    }
    // The model may only use facts from the section. With next to nothing
    // there, it writes about the missing text instead of an answer.
    if ($kind === 'short-answer' && citlyze_editor_ai_words($context) < CITLYZE_EDITOR_AI_MIN_ANSWER_WORDS) {
        return new WP_Error(
            'citlyze_thin_section',
            __('Write a few sentences under this heading first. The answer is drafted from what the section says.', 'citlyze-ai-crawler-tracker'),
            array('status' => 400)
        );
    }
    if (!citlyze_editor_ai_take_slot(get_current_user_id())) {
        return new WP_Error(
            'citlyze_suggestion_limit',
            __('You have asked for many suggestions in the last hour. Try again later.', 'citlyze-ai-crawler-tracker'),
            array('status' => 429)
        );
    }
    /**
     * Filters a suggestion before the AI provider is asked. Return a string,
     * or a WP_Error, to use instead of asking; null asks the provider.
     *
     * @param string|WP_Error|null $suggestion Null by default.
     * @param string               $kind       "question-heading" or "short-answer".
     * @param string               $heading    The heading, as plain text.
     * @param string               $context    Up to about 4,000 characters of the section under it.
     * @param int                  $post_id    The post being edited.
     */
    $text = apply_filters('citlyze_editor_suggestion', null, $kind, $heading, $context, $post_id);
    if (is_wp_error($text)) {
        // The site's own code said no; its message is meant for the author.
        $message = $text->get_error_message() !== '' ? $text->get_error_message() : citlyze_editor_ai_error_message($text);
        return new WP_Error('citlyze_suggestion_failed', $message, array('status' => 502));
    }
    if ($text === null) {
        $text = citlyze_editor_ai_generate($kind, $heading, $context, $post_id);
    }
    if (is_wp_error($text)) {
        return new WP_Error('citlyze_suggestion_failed', citlyze_editor_ai_error_message($text), array('status' => 502));
    }
    $text = citlyze_editor_ai_clean($text, $kind);
    if ($text === '') {
        return new WP_Error(
            'citlyze_suggestion_failed',
            __('The AI provider sent back no usable text. Try again.', 'citlyze-ai-crawler-tracker'),
            array('status' => 502)
        );
    }
    return rest_ensure_response(array('text' => $text, 'words' => citlyze_editor_ai_words($text)));
}

/** Suggested privacy policy text (Settings > Privacy > policy guide). */
function citlyze_editor_ai_privacy_policy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $content = '<p>' . esc_html__(
        'When an author asks for an AI suggestion in the post editor, this plugin sends that heading and up to about 4,000 characters of the text under it to the AI provider set up in WordPress, through WordPress\'s AI client. Nothing is sent until the author clicks, and nothing is sent to Citlyze. The provider\'s own terms and privacy policy apply to that request. To limit use, the plugin counts each author\'s requests for one hour.',
        'citlyze-ai-crawler-tracker'
    ) . '</p>';
    wp_add_privacy_policy_content(__('AI Crawler Control by Citlyze: AI suggestions', 'citlyze-ai-crawler-tracker'), wp_kses_post($content));
}
add_action('admin_init', 'citlyze_editor_ai_privacy_policy_content');

/** Forget the cached provider answer when the plugin stops. */
function citlyze_editor_ai_deactivate() {
    delete_transient(CITLYZE_EDITOR_AI_SUPPORT_TRANSIENT);
}
register_deactivation_hook(CITLYZE_PLUGIN_FILE, 'citlyze_editor_ai_deactivate');
