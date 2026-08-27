<?php
/**
 * Plugin Name: AI Crawler Tracker by Citlyze
 * Plugin URI: https://citlyze.com/integrations
 * Description: Track verified AI crawler visits and referrals from AI answer engines in Citlyze.
 * Version: 2.2.0
 * Author: Citlyze
 * Author URI: https://citlyze.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: citlyze-ai-crawler-tracker
 * Requires at least: 6.0
 * Requires PHP: 7.2
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_CRAWLER_OPTION = 'citlyze_crawler_tracker_settings';
const CITLYZE_CRAWLER_VERSION = '2.2.0';

/** Lowercased user-agent tokens for crawlers that issue live page requests.
 * Tokens used only as robots.txt controls are excluded, since no fetcher sends
 * them. Longest first, so a specific token wins over a shorter prefix. */
function citlyze_crawler_tokens() {
    // Generated list — edits here are replaced on the next release. Order is
    // significant: longest token first, so a specific token wins over a
    // shorter prefix.
    return array(
        'google-structured-data-testing-tool', 'developers.google.com/+/web/snippet', 'bluesky-domain-status-classifier',
        'amazonsellerinitiatedlisting', 'cohere-training-data-crawler', 'startpageprivateimageproxy/',
        'laion-huggingface-processor', 'google-certificates-bridge', 'netcraft web server survey',
        'cozi-icalendar-feedreader', 'google-site-verification', 'mediavinemetadataparser/',
        'snap url preview service', 'amazonproductdiscovery', 'discourse forum onebox',
        'geedoshopproductfinder', 'google-adwords-express', 'google-ads-conversions', 'google-adwords-instant',
        'googleagent-urlcontext', 'netshelter contentscan', 'flamingo_searchengine', 'google-cloudvertexbot',
        'google-gemininotebook', 'google-inspectiontool', 'velenpublicwebcrawler', 'chatwork linkpreview',
        'gemini-deep-research', 'mediapartners-google', 'meta-externalfetcher', 'scraping@nytimes.com',
        'search.marginalia.nu', 'clickuplinkunfurler', 'yahoo ad monitoring', 'facebookexternalhit',
        'baiduspider-render', 'cloudflare-autorag', 'geedoproductsearch', 'google web preview',
        'google-physicalweb', 'meta-externalagent', 'mistralai-user/1.0', 'theinternetsearchx',
        'yahoo link preview', 'artemis web reader', 'google-notebooklm', 'google-read-aloud',
        'googleother-image', 'googleother-video', 'meta-externalhit/', 'microsoftpreview/',
        'orlo-linkpreview/', 'sogou inst spider', 'wepchsearchengine', 'lyonl-asset-proxy',
        'meta-externalads/', 'appengine-google', 'claude-searchbot', 'googleimageproxy',
        'impact.com agent', 'playstore-google', 'poggio-citations', 'sogou web spider',
        'the knowledge ai', 'wordupinfosearch', 'yandexadditional', 'amazon-qbusiness',
        'facebookcatalog/', 'semantic-visions', 'theoldreader.com', 'globalwebsearch',
        'laiondownloader', 'nanointeractive', 'perplexity-user', 'podchaserparser', 'skypeuripreview',
        'snapurlpreview/', 'webzio-extended', 'meta-webindexer', 'flipboardproxy', 'google favicon',
        'googleproducer', 'matchorysearch', 'mistralai-user', 'perplexityuser', 'sitesearch360/',
        'slack-imgproxy', 'yahoomailproxy', 'google-xrawler', 'newsharecounts', 'duckassistbot',
        'findfiles.net', 'google-safety', 'oai-searchbot', 'opengraph.io/', 'owler (ows.eu',
        'perplexitybot', 'searchexpress', 'specificfeeds', 'tiny tiny rss', 'atlassian-bot',
        'ai2bot-dolma', 'bingpreview/', 'chatgpt-user', 'diffbot-user', 'flipboardrss',
        'google-agent', 'haosouspider', 'imagesiftbot', 'msnbot-media', 'pixalate.com',
        'pocketcasts/', 'searcherxweb', 'snapchatads/', 'sottopopnone', 'twilioproxy/',
        'wesee:search', 'anthropic-ai', 'fedoraplanet', 'findthatfile', 'a360-search',
        'apis-google', 'baiduspider', 'claude-code', 'claude-user', 'facebookbot', 'googleother',
        'searcherweb', 'spawning-ai', 'valve/steam', 'github-camo', 'img2dataset', 'linkreader/',
        'a6-indexer', 'agenttimes', 'bestchange', 'blogtrottr', 'buttondown', 'bytespider',
        'collapsify', 'fastmailua', 'feedburner', 'freespoke/', 'funnelback', 'innologica',
        'monitorss/', 'nicheindex', 'notebooklm', 'protopage/', 'rss.social', 'shortpixel',
        'superfeedr', 'terracotta', 'rss-parser', '360spider', 'allafrica', 'amazonbot',
        'biglotron', 'bloglines', 'claudebot', 'commafeed', 'fediindex', 'friendica', 'gigablast',
        'goodreads', 'googlebot', 'imagemind', 'kimi-user', 'magpierss', 'mailchimp', 'miniflux/',
        'nextcloud', 'omgilibot', 'overcast/', 'shap-user', 'simplepie', 'swisscows', 'yandexbot',
        'zoominfo-', 'bigsur.ai', 'cohere-ai', 'feeder.co', 'inoreader', 'aboundex', 'applebot',
        'blingerp', 'bluesky/', 'feedflow', 'feeder /', 'feedspot', 'feedwind', 'freshrss',
        'iframely', 'jetslide', 'mastodon', 'netvibes', 'newsblur', 'novellum', 'petalbot',
        'qwantify', 'seekport', 'timpibot', 'whatsapp', 'grub.org', 'opencode', 'page2rss',
        '7siters', 'addthis', 'anomura', 'diffbot', 'embedly', 'feedbin', 'grokbot', 'notion/',
        'openrss', 'rssapi/', 'scrubby', 'tumblr/', 'bingbot', 'convera', 'dlvr.it', 'mail.ru',
        'newsai/', 'vkshare', 'ai2bot', 'awario', 'bazqux', 'deusu/', 'devin/', 'feedly',
        'gptbot', 'golfe/', 'hatena', 'omgili', 'podimo', 'wikido', 'youbot', 'zyborg',
        'coccoc', 'daumoa', 'ichiro', 'msnbot', 'newsai', 'rss2tg', 'upday/', 'wotbox',
        'ccbot', 'daum/', 'sogou', 'yeti/',
    );
}

/** robots.txt-only control tokens, which no live fetcher sends.
 * Generated list — edits here are replaced on the next release. */
function citlyze_crawler_robots_only_tokens() {
    return array(
        'applebot-extended', 'google-extended', 'claude-web',
    );
}

/** Ordinary products whose names contain a bot signal as a substring.
 * Generated list — edits here are replaced on the next release. */
function citlyze_crawler_bot_exceptions() {
    return array(
        'turbotabbee', 'mozacfetch', 'fubotv', 'caboto', 'cubot',
    );
}

// Mirrors packages/shared/src/ai-referrers.ts (AI_REFERRER_HOST_LIST); a
// repo test guards this list against registry drift.
function citlyze_crawler_ai_referrer_hosts() {
    return array(
        'chatgpt.com', 'chat.openai.com', 'openai.com', 'perplexity.ai',
        'gemini.google.com', 'bard.google.com', 'copilot.microsoft.com',
        'copilot.com', 'edgeservices.bing.com', 'claude.ai', 'anthropic.com',
        'meta.ai', 'grok.com', 'x.ai', 'chat.deepseek.com', 'deepseek.com',
        'chat.mistral.ai', 'mistral.ai', 'you.com', 'duck.ai', 'poe.com',
        'phind.com', 'pi.ai', 'huggingface.co', 'blackbox.ai', 'iask.ai',
    );
}

function citlyze_crawler_is_ai_referrer($referrer) {
    if ($referrer === '') {
        return false;
    }
    $host = strtolower((string) wp_parse_url($referrer, PHP_URL_HOST));
    if ($host === '') {
        return false;
    }
    $host = preg_replace('/^www\./', '', $host);
    foreach (citlyze_crawler_ai_referrer_hosts() as $candidate) {
        if ($host === $candidate || substr($host, -strlen('.' . $candidate)) === '.' . $candidate) {
            return true;
        }
    }
    return false;
}

function citlyze_crawler_encrypt_signing_key($signing_key) {
    if (!function_exists('sodium_crypto_secretbox') || !function_exists('random_bytes')) {
        return false;
    }
    try {
        $key = hash('sha256', wp_salt('secure_auth'), true);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($signing_key, $nonce, $key);
        return base64_encode($nonce . $ciphertext);
    } catch (Exception $exception) {
        return false;
    }
}

/**
 * True when a value has the shape citlyze_crawler_encrypt_signing_key()
 * produces: base64 of a nonce followed by a ciphertext long enough to hold at
 * least the authentication tag. Shape only — it proves nothing about whether
 * the value decrypts under the current salt.
 */
function citlyze_crawler_looks_encrypted($value) {
    if (!is_string($value) || $value === '') {
        return false;
    }
    $decoded = base64_decode($value, true);
    return $decoded !== false
        && strlen($decoded) >= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES;
}

function citlyze_crawler_decrypt_signing_key($encrypted) {
    if ($encrypted === '' || !function_exists('sodium_crypto_secretbox_open')) {
        return false;
    }
    $decoded = base64_decode($encrypted, true);
    // Must hold a nonce AND the authentication tag; a shorter payload makes
    // sodium_compat throw rather than return false, which would be an uncaught
    // fatal on every front-end request and every admin page.
    if ($decoded === false
        || strlen($decoded) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        return false;
    }
    $nonce = substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $ciphertext = substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $key = hash('sha256', wp_salt('secure_auth'), true);
    $plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
    if ($plaintext === false || !preg_match('/^[a-f0-9]{64}$/', $plaintext)) {
        return false;
    }
    return $plaintext;
}

function citlyze_crawler_stored_settings() {
    $stored = get_option(CITLYZE_CRAWLER_OPTION, array());
    return wp_parse_args(
        is_array($stored) ? $stored : array(),
        array('endpoint' => '', 'site_key_id' => '', 'site_key_enc' => '')
    );
}

function citlyze_crawler_settings() {
    $settings = citlyze_crawler_stored_settings();
    if (defined('CITLYZE_CRAWLER_ENDPOINT')) {
        $settings['endpoint'] = (string) CITLYZE_CRAWLER_ENDPOINT;
    }
    if (defined('CITLYZE_CRAWLER_KEY_ID')) {
        $settings['site_key_id'] = (string) CITLYZE_CRAWLER_KEY_ID;
    }
    return $settings;
}

function citlyze_crawler_signing_key($settings) {
    if (defined('CITLYZE_CRAWLER_SIGNING_KEY')) {
        $raw_secret = (string) CITLYZE_CRAWLER_SIGNING_KEY;
        return $raw_secret === '' ? false : hash('sha256', $raw_secret);
    }
    return citlyze_crawler_decrypt_signing_key(isset($settings['site_key_enc']) ? $settings['site_key_enc'] : '');
}

function citlyze_crawler_has_signing_key($settings) {
    if (defined('CITLYZE_CRAWLER_SIGNING_KEY')) {
        return (string) CITLYZE_CRAWLER_SIGNING_KEY !== '';
    }
    return !empty($settings['site_key_enc']);
}

/**
 * HTTPS is mandatory. Local HTTP may be enabled deliberately for development:
 * add_filter('citlyze_crawler_allow_insecure_endpoint', '__return_true').
 */
function citlyze_crawler_endpoint_is_allowed($endpoint) {
    $scheme = strtolower((string) wp_parse_url($endpoint, PHP_URL_SCHEME));
    if ($scheme === 'https') {
        return true;
    }
    $host = strtolower((string) wp_parse_url($endpoint, PHP_URL_HOST));
    $is_local = $host === 'localhost' || $host === '127.0.0.1' || $host === '::1';
    return $scheme === 'http' && $is_local && (bool) apply_filters(
        'citlyze_crawler_allow_insecure_endpoint',
        false,
        $endpoint
    );
}

/**
 * POST to the beacon endpoint. wp_safe_remote_post() rejects loopback hosts on
 * its own, independent of the scheme check above, so the local-development
 * opt-in must also mark the endpoint host external for the duration of this
 * one request — otherwise the documented escape hatch never delivers.
 */
function citlyze_crawler_remote_post($url, $args) {
    $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    $is_local = $host === 'localhost' || $host === '127.0.0.1' || $host === '::1';
    $allow_local = $scheme === 'http' && $is_local && (bool) apply_filters(
        'citlyze_crawler_allow_insecure_endpoint',
        false,
        $url
    );
    if (!$allow_local) {
        return wp_safe_remote_post($url, $args);
    }
    $mark_external = static function ($external, $request_host) use ($host) {
        return strtolower((string) $request_host) === $host ? true : $external;
    };
    add_filter('http_request_host_is_external', $mark_external, 10, 2);
    $response = wp_safe_remote_post($url, $args);
    remove_filter('http_request_host_is_external', $mark_external, 10);
    return $response;
}

function citlyze_crawler_visitor_ip() {
    if (!isset($_SERVER['REMOTE_ADDR'])) {
        return '';
    }
    return trim(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])));
}

function citlyze_crawler_build_request($settings, $event) {
    $signing_key = citlyze_crawler_signing_key($settings);
    if ($signing_key === false) {
        return false;
    }
    $timestamp = (string) time();
    $nonce = str_replace('-', '', wp_generate_uuid4());
    $body = wp_json_encode($event, JSON_UNESCAPED_SLASHES);
    if (!is_string($body) || strlen($body) > 32768) {
        return false;
    }
    $payload = "2\n" . $timestamp . "\n" . $nonce . "\n" . hash('sha256', $body);

    $headers = array(
        'content-type'     => 'application/json',
        'x-aeo-schema'     => '2',
        'x-aeo-key-id'     => $settings['site_key_id'],
        'x-aeo-ts'         => $timestamp,
        'x-aeo-signature'  => hash_hmac('sha256', $payload, $signing_key),
        'x-aeo-nonce'      => $nonce,
    );
    return array('headers' => $headers, 'body' => $body);
}

function citlyze_crawler_url_without_query($url) {
    $parts = wp_parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }
    // The beacon schema only accepts https referrers; forwarding another
    // scheme would reject the whole event, crawler data included.
    if (strtolower($parts['scheme']) !== 'https') {
        return '';
    }
    $clean = strtolower($parts['scheme']) . '://' . $parts['host'];
    if (isset($parts['port'])) {
        $clean .= ':' . (int) $parts['port'];
    }
    $clean .= isset($parts['path']) && $parts['path'] !== '' ? $parts['path'] : '/';
    return esc_url_raw($clean);
}

function citlyze_crawler_web_bot_auth($user_agent, $method, $path) {
    $signature = isset($_SERVER['HTTP_SIGNATURE']) ? trim(wp_unslash($_SERVER['HTTP_SIGNATURE'])) : '';
    $input = isset($_SERVER['HTTP_SIGNATURE_INPUT']) ? trim(wp_unslash($_SERVER['HTTP_SIGNATURE_INPUT'])) : '';
    $agent = isset($_SERVER['HTTP_SIGNATURE_AGENT']) ? trim(wp_unslash($_SERVER['HTTP_SIGNATURE_AGENT'])) : '';
    if ($signature === '' || $input === '' || $agent === '' || !is_ssl()) {
        return false;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
    if ($host === '' || !preg_match('/^[a-z0-9.\-:\[\]]+$/i', $host)) {
        return false;
    }

    // These header values are part of the signature base the crawler signed,
    // so they must be forwarded byte-for-byte. sanitize_text_field() would
    // strip percent-encoding and collapse whitespace, silently breaking
    // verification; bound the length and drop control characters instead.
    // Only the headers named here are forwarded.
    $headers = array('user-agent' => citlyze_crawler_header_value($user_agent, 1024));
    $safe_headers = array(
        'HTTP_ACCEPT' => 'accept',
        'HTTP_ACCEPT_ENCODING' => 'accept-encoding',
        'HTTP_ACCEPT_LANGUAGE' => 'accept-language',
        'HTTP_CACHE_CONTROL' => 'cache-control',
        'HTTP_CONTENT_DIGEST' => 'content-digest',
        'HTTP_PRIORITY' => 'priority',
    );
    foreach ($safe_headers as $server_name => $header_name) {
        if (isset($_SERVER[$server_name])) {
            $headers[$header_name] = citlyze_crawler_header_value(
                wp_unslash($_SERVER[$server_name]),
                4096
            );
        }
    }

    // The schema caps originalUrl at 2048 like path, so scheme + host can push
    // a near-limit path over it. Truncating would break the signature anyway;
    // skip Web Bot Auth and keep the beacon deliverable.
    $original_url = 'https://' . $host . $path;
    if (strlen($original_url) > 2048) {
        return false;
    }

    return array(
        'signature' => substr($signature, 0, 8192),
        'signatureInput' => substr($input, 0, 8192),
        'signatureAgent' => substr($agent, 0, 512),
        'originalUrl' => $original_url,
        'originalMethod' => $method,
        'headers' => $headers,
    );
}

/**
 * The query-free request path, as the beacon schema requires it: leading
 * slash, no query string, no fragment, bounded length.
 *
 * Deliberately NOT sanitize_text_field(): that helper strips percent-encoded
 * characters, so /produit/caf%C3%A9-noir would be reported as
 * /produit/caf-noir. The corruption is silent, permanent, and hits non-ASCII
 * paths hardest. It also breaks the @path component of a Web Bot Auth
 * signature, since the crawler signed the encoded form.
 */
function citlyze_crawler_request_path() {
    if (!isset($_SERVER['REQUEST_URI'])) {
        return '/';
    }
    $raw = preg_replace('/[\x00-\x1f\x7f]/', '', (string) wp_unslash($_SERVER['REQUEST_URI']));

    // Split off query and fragment. A fragment never reaches the server in a
    // well-formed request, but the schema rejects '#' outright, so a malformed
    // request target must not take the whole beacon down with it.
    $cut = strcspn((string) $raw, '?#');
    $path = substr((string) $raw, 0, $cut);

    // Absolute-form targets ("GET http://host/x") and "OPTIONS *" have no
    // leading slash and would fail the schema.
    if ($path === '' || $path === false || substr($path, 0, 1) !== '/') {
        return '/';
    }
    // Bounded to the beacon schema's own limit, not lower. A 256-byte cap
    // silently corrupted long or percent-encoded paths, and because this value
    // is what builds originalUrl, it broke the @path component of every Web
    // Bot Auth signature on those requests.
    return substr($path, 0, 2048);
}

/**
 * Bound a header value for transport without altering the bytes that a
 * signature covers. Control characters are removed so the value cannot break
 * out of the JSON body or a log line.
 */
function citlyze_crawler_header_value($value, $limit) {
    $clean = preg_replace('/[\x00-\x1f\x7f]/', '', (string) $value);
    return substr((string) $clean, 0, $limit);
}

function citlyze_crawler_maybe_report() {
    if (is_admin()) {
        return;
    }
    $settings = citlyze_crawler_settings();
    if (
        empty($settings['endpoint']) ||
        empty($settings['site_key_id']) ||
        !citlyze_crawler_has_signing_key($settings) ||
        !citlyze_crawler_endpoint_is_allowed($settings['endpoint'])
    ) {
        return;
    }

    $user_agent = isset($_SERVER['HTTP_USER_AGENT'])
        ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
        : '';
    if ($user_agent === '') {
        return;
    }
    $lower_user_agent = strtolower($user_agent);
    // robots.txt-only controls have no live fetcher, so a request carrying one
    // is not that crawler visiting. Checked before the token loop because
    // "applebot-extended" contains "applebot".
    foreach (citlyze_crawler_robots_only_tokens() as $robots_only) {
        if (strpos($lower_user_agent, $robots_only) !== false) {
            return;
        }
    }
    $is_crawler = false;
    foreach (citlyze_crawler_tokens() as $token) {
        if (strpos($lower_user_agent, $token) !== false) {
            $is_crawler = true;
            break;
        }
    }
    // No fixed list can name every automated client, so fall back to a few
    // generic substrings to catch the long tail. Matched with strpos rather
    // than a regular expression, so per-request cost stays flat and there is
    // no backtracking to worry about on a shared host.
    //
    // Ordinary products whose names contain one of those substrings are
    // excluded first. Without that, every page view from a CUBOT phone or the
    // fuboTV app would be reported as a bot.
    if (!$is_crawler) {
        $is_exception = false;
        foreach (citlyze_crawler_bot_exceptions() as $term) {
            if (strpos($lower_user_agent, $term) !== false) {
                $is_exception = true;
                break;
            }
        }
        if (!$is_exception) {
            foreach (array('bot', 'crawl', 'spider', 'scrape', 'fetch') as $signal) {
                if (strpos($lower_user_agent, $signal) !== false) {
                    $is_crawler = true;
                    break;
                }
            }
        }
    }

    $referrer = isset($_SERVER['HTTP_REFERER'])
        ? citlyze_crawler_url_without_query(wp_unslash($_SERVER['HTTP_REFERER']))
        : '';
    // utm_source classifies stripped-referrer clicks (ChatGPT paid tiers,
    // native apps append it while sending no Referer). Only values matching
    // the registry hosts count, so newsletter/ads UTMs are never reported.
    $utm_source = isset($_GET['utm_source'])
        ? strtolower(substr(sanitize_text_field(wp_unslash($_GET['utm_source'])), 0, 100))
        : '';
    $utm_is_ai = $utm_source !== '' && in_array($utm_source, citlyze_crawler_ai_referrer_hosts(), true);
    $is_ai_referral = !$is_crawler && (citlyze_crawler_is_ai_referrer($referrer) || $utm_is_ai);
    $path = citlyze_crawler_request_path();
    $method = isset($_SERVER['REQUEST_METHOD'])
        ? strtoupper(substr(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])), 0, 16))
        : 'GET';
    // Raw, NOT the sanitized copy: this value goes into the signature base,
    // and sanitize_text_field() strips percent-encoding and collapses runs of
    // whitespace, which silently breaks verification. The sanitized $user_agent
    // is still what detection and the reported userAgent field use.
    $raw_user_agent = isset($_SERVER['HTTP_USER_AGENT'])
        ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT'])
        : '';
    $web_bot_auth = citlyze_crawler_web_bot_auth($raw_user_agent, $method, $path);
    if (!$is_crawler && !$is_ai_referral && $web_bot_auth === false) {
        return;
    }
    $event = array(
        'userAgent' => substr($user_agent, 0, 1024),
        'path' => substr($path, 0, 2048),
        'visitorIp' => substr(citlyze_crawler_visitor_ip(), 0, 64),
        'referrer' => $is_ai_referral ? substr($referrer, 0, 2048) : '',
        // template_redirect priority 1 runs before canonical redirects and
        // template rendering, so only the 404 verdict is known here. Claiming
        // '200' would file real 301/500 responses under 2xx and skew the
        // status breakdown, so report 'unknown' instead.
        'status' => function_exists('is_404') && is_404() ? '404' : 'unknown',
        'method' => $method,
        // Ingest-source label: the dashboard separates plugin-reported hits
        // from other collectors. Optional field; schema stays "2".
        'source' => 'wordpress',
    );
    if ($is_ai_referral && $utm_is_ai) {
        $event['utmSource'] = $utm_source;
    }
    if ($web_bot_auth !== false) {
        $event['webBotAuth'] = $web_bot_auth;
    }
    $signed_request = citlyze_crawler_build_request(
        $settings,
        $event
    );
    if ($signed_request === false) {
        return;
    }

    citlyze_crawler_remote_post(rtrim($settings['endpoint'], '/') . '/api/track', array(
        'blocking' => false,
        'timeout' => 1,
        'sslverify' => true,
        'headers' => $signed_request['headers'],
        'body' => $signed_request['body'],
    ));
}
add_action('template_redirect', 'citlyze_crawler_maybe_report', 1);

/**
 * Remove the settings left behind by this plugin's predecessor, which shipped
 * no uninstall.php of its own. Those settings target a retired protocol
 * version, so nothing functional can still depend on them; clearing them on
 * activation keeps stale credential material from lingering in the database.
 *
 * $network_wide is passed by register_activation_hook. On a network activation
 * the old settings exist on every subsite, so page through all of them exactly
 * as uninstall.php does — a single-site delete_option() would leave every
 * subsite past the first untouched.
 */
function citlyze_crawler_activate($network_wide = false) {
    if ($network_wide && is_multisite() && function_exists('get_sites')) {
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
                delete_option('aeo_crawler_tracker_settings');
                restore_current_blog();
            }
            $citlyze_crawler_offset += $citlyze_crawler_batch;
        } while (count($citlyze_crawler_site_ids) === $citlyze_crawler_batch);
        return;
    }
    delete_option('aeo_crawler_tracker_settings');
}
register_activation_hook(__FILE__, 'citlyze_crawler_activate');

function citlyze_crawler_register_settings() {
    register_setting(
        'citlyze_crawler_group',
        CITLYZE_CRAWLER_OPTION,
        array(
            'type' => 'array',
            'sanitize_callback' => 'citlyze_crawler_sanitize',
            'show_in_rest' => false,
            'default' => array(),
        )
    );
}
add_action('admin_init', 'citlyze_crawler_register_settings');

function citlyze_crawler_sanitize($input) {
    $input = is_array($input) ? $input : array();
    $previous = citlyze_crawler_stored_settings();
    // Fields disabled by a wp-config constant are absent from the POST; keep
    // the stored value instead of wiping it.
    $endpoint = isset($input['endpoint'])
        ? esc_url_raw(trim($input['endpoint']))
        : $previous['endpoint'];
    if ($endpoint !== '' && !citlyze_crawler_endpoint_is_allowed($endpoint)) {
        add_settings_error(
            CITLYZE_CRAWLER_OPTION,
            'citlyze_crawler_https_required',
            __('The tracker URL must use HTTPS. Local HTTP endpoints require the development filter.', 'citlyze-ai-crawler-tracker'),
            'error'
        );
        $endpoint = $previous['endpoint'];
    }

    // When the option row does not exist yet, core runs this callback TWICE:
    // update_option() sanitizes, sees the registered array() default matching
    // the absent value, and hands off to add_option(), which sanitizes again —
    // this time with our own pass-1 output as $input. On that second pass
    // $input carries no 'site_key', and $previous is still empty because the
    // row still has not been written, so reading the ciphertext from $previous
    // alone would discard what pass 1 just encrypted and every fresh install
    // would save an empty secret. Carry pass 1's value forward through $input.
    $carried_enc = isset($input['site_key_enc']) && is_string($input['site_key_enc'])
        && citlyze_crawler_looks_encrypted($input['site_key_enc'])
            ? $input['site_key_enc']
            : $previous['site_key_enc'];

    $sanitized = array(
        'endpoint' => $endpoint,
        'site_key_id' => isset($input['site_key_id'])
            ? sanitize_text_field(trim($input['site_key_id']))
            : $previous['site_key_id'],
        'site_key_enc' => $carried_enc,
    );

    if (defined('CITLYZE_CRAWLER_SIGNING_KEY')) {
        $sanitized['site_key_enc'] = '';
        return $sanitized;
    }

    $raw_secret = isset($input['site_key']) ? sanitize_text_field(trim($input['site_key'])) : '';
    if ($raw_secret !== '') {
        $encrypted = citlyze_crawler_encrypt_signing_key(hash('sha256', $raw_secret));
        if ($encrypted === false) {
            add_settings_error(
                CITLYZE_CRAWLER_OPTION,
                'citlyze_crawler_encrypt_failed',
                __('The signing secret could not be protected. Your previous secret was kept.', 'citlyze-ai-crawler-tracker'),
                'error'
            );
        } else {
            $sanitized['site_key_enc'] = $encrypted;
        }
    }
    return $sanitized;
}

function citlyze_crawler_admin_menu() {
    add_options_page(
        __('AI Crawler Tracker by Citlyze', 'citlyze-ai-crawler-tracker'),
        __('AI Crawler Tracker', 'citlyze-ai-crawler-tracker'),
        'manage_options',
        'citlyze-ai-crawler-tracker',
        'citlyze_crawler_settings_page'
    );
}
add_action('admin_menu', 'citlyze_crawler_admin_menu');

function citlyze_crawler_plugin_action_links($links) {
    $settings_link = '<a href="' . esc_url(admin_url('options-general.php?page=citlyze-ai-crawler-tracker')) . '">' .
        esc_html__('Settings', 'citlyze-ai-crawler-tracker') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter(
    'plugin_action_links_' . plugin_basename(__FILE__),
    'citlyze_crawler_plugin_action_links'
);

function citlyze_crawler_privacy_policy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $content = '<p>' . esc_html__(
        'When a known AI crawler or signed agent visits the site, or a visitor arrives from a known AI answer engine, this plugin sends the visitor IP address, user agent, requested path, bounded HTTP signature metadata when present, and, for AI referrals, the referrer URL without its query string to the Citlyze endpoint configured by the site administrator. Citlyze uses IP addresses and signature metadata transiently to verify identity and stores aggregate counts; raw referrer URLs and signature material are not stored. See the Citlyze privacy policy for details.',
        'citlyze-ai-crawler-tracker'
    ) . '</p>';
    wp_add_privacy_policy_content(
        __('AI Crawler Tracker by Citlyze', 'citlyze-ai-crawler-tracker'),
        wp_kses_post(wpautop($content, false))
    );
}
add_action('admin_init', 'citlyze_crawler_privacy_policy_content');

function citlyze_crawler_secret_admin_notice() {
    if (!current_user_can('manage_options') || defined('CITLYZE_CRAWLER_SIGNING_KEY')) {
        return;
    }
    $settings = citlyze_crawler_stored_settings();
    if (!empty($settings['site_key_enc']) && citlyze_crawler_decrypt_signing_key($settings['site_key_enc']) === false) {
        ?>
        <div class="notice notice-error is-dismissible"><p><?php
            echo esc_html__('Signing secret unreadable — please re-paste it. Tracking is paused until it is replaced.', 'citlyze-ai-crawler-tracker');
        ?></p></div>
        <?php
    }
}
add_action('admin_notices', 'citlyze_crawler_secret_admin_notice');

function citlyze_crawler_test_event() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to test this connection.', 'citlyze-ai-crawler-tracker'));
    }
    check_admin_referer('citlyze_crawler_test_event');
    $settings = citlyze_crawler_settings();
    // Without a signing key, build_request() returns false and the status
    // would fall through as 'unreachable', pointing the customer at their
    // firewall when the real problem is an unsaved secret.
    $status = citlyze_crawler_has_signing_key($settings) ? 'unreachable' : 'no_key';
    if (
        $status !== 'no_key' &&
        !empty($settings['endpoint']) &&
        !empty($settings['site_key_id']) &&
        citlyze_crawler_endpoint_is_allowed($settings['endpoint'])
    ) {
        $signed_request = citlyze_crawler_build_request(
            $settings,
            array(
                'userAgent' => 'citlyze-connection-test/' . CITLYZE_CRAWLER_VERSION,
                'path' => '/citlyze-test',
                'visitorIp' => citlyze_crawler_visitor_ip(),
                'referrer' => '',
                'status' => '200',
                'method' => 'POST',
                'test' => true,
            )
        );
        if ($signed_request !== false) {
            $response = citlyze_crawler_remote_post(rtrim($settings['endpoint'], '/') . '/api/track', array(
                'blocking' => true,
                'timeout' => 8,
                'sslverify' => true,
                'headers' => $signed_request['headers'],
                'body' => $signed_request['body'],
            ));
            if (!is_wp_error($response)) {
                $code = (int) wp_remote_retrieve_response_code($response);
                if ($code >= 200 && $code < 300) {
                    $status = 'connected';
                } elseif ($code === 401 || $code === 403) {
                    $status = 'rejected';
                }
            }
        }
    }
    $url = add_query_arg(
        array(
            'page' => 'citlyze-ai-crawler-tracker',
            'citlyze_crawler_test' => $status,
            '_wpnonce' => wp_create_nonce('citlyze_crawler_test_status'),
        ),
        admin_url('options-general.php')
    );
    wp_safe_redirect($url);
    exit;
}
add_action('admin_post_citlyze_crawler_test_event', 'citlyze_crawler_test_event');

function citlyze_crawler_test_status_notice() {
    if (!isset($_GET['citlyze_crawler_test'], $_GET['_wpnonce'])) {
        return;
    }
    if (!wp_verify_nonce(sanitize_key(wp_unslash($_GET['_wpnonce'])), 'citlyze_crawler_test_status')) {
        return;
    }
    $status = sanitize_key(wp_unslash($_GET['citlyze_crawler_test']));
    if ($status === 'connected') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_ok', __('Connected — signature accepted.', 'citlyze-ai-crawler-tracker'), 'success');
    } elseif ($status === 'rejected') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_rejected', __('Rejected — check the key ID and signing secret.', 'citlyze-ai-crawler-tracker'), 'error');
    } elseif ($status === 'unreachable') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_unreachable', __('Unreachable — check the endpoint URL and outbound HTTP access.', 'citlyze-ai-crawler-tracker'), 'error');
    } elseif ($status === 'no_key') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_no_key', __('No signing secret saved — paste the secret and save before testing.', 'citlyze-ai-crawler-tracker'), 'error');
    }
}

function citlyze_crawler_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    citlyze_crawler_test_status_notice();
    $settings = citlyze_crawler_settings();
    $secret_from_config = defined('CITLYZE_CRAWLER_SIGNING_KEY');
    $secret_is_set = citlyze_crawler_has_signing_key($settings);
    $secret_placeholder = $secret_is_set
        ? __('•••• saved', 'citlyze-ai-crawler-tracker')
        : __('ctk_…', 'citlyze-ai-crawler-tracker');
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('AI Crawler Tracker by Citlyze', 'citlyze-ai-crawler-tracker'); ?></h1>
        <?php settings_errors(CITLYZE_CRAWLER_OPTION); ?>
        <p><?php echo esc_html__('Paste the tracker URL, key ID, and signing secret from Citlyze → AI Crawlers → Install tracking.', 'citlyze-ai-crawler-tracker'); ?></p>
        <p><?php echo esc_html__('Full-page caches and CDNs can serve crawler requests without running WordPress, causing undercounting. For heavily cached sites, use the Citlyze Cloudflare Worker.', 'citlyze-ai-crawler-tracker'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('citlyze_crawler_group'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="citlyze_crawler_endpoint"><?php echo esc_html__('Tracker base URL', 'citlyze-ai-crawler-tracker'); ?></label></th>
                    <td><input name="<?php echo esc_attr(CITLYZE_CRAWLER_OPTION); ?>[endpoint]" id="citlyze_crawler_endpoint" type="url" class="regular-text" placeholder="https://app.citlyze.com" value="<?php echo esc_attr($settings['endpoint']); ?>" <?php disabled(defined('CITLYZE_CRAWLER_ENDPOINT')); ?> /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="citlyze_crawler_site_key_id"><?php echo esc_html__('Key ID', 'citlyze-ai-crawler-tracker'); ?></label></th>
                    <td><input name="<?php echo esc_attr(CITLYZE_CRAWLER_OPTION); ?>[site_key_id]" id="citlyze_crawler_site_key_id" type="text" class="regular-text" placeholder="00000000-0000-4000-8000-000000000000" value="<?php echo esc_attr($settings['site_key_id']); ?>" <?php disabled(defined('CITLYZE_CRAWLER_KEY_ID')); ?> /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="citlyze_crawler_site_key"><?php echo esc_html__('Signing secret', 'citlyze-ai-crawler-tracker'); ?></label></th>
                    <td>
                        <input name="<?php echo esc_attr(CITLYZE_CRAWLER_OPTION); ?>[site_key]" id="citlyze_crawler_site_key" type="password" class="regular-text" autocomplete="new-password" placeholder="<?php echo esc_attr($secret_placeholder); ?>" value="" <?php disabled($secret_from_config); ?> />
                        <?php if ($secret_from_config) : ?>
                            <p class="description"><?php echo esc_html__('Defined in wp-config.php.', 'citlyze-ai-crawler-tracker'); ?></p>
                        <?php else : ?>
                            <p class="description"><?php echo esc_html__('Leave blank to keep the saved secret. It is hashed, encrypted, and never displayed again.', 'citlyze-ai-crawler-tracker'); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <hr />
        <h2><?php echo esc_html__('Connection test', 'citlyze-ai-crawler-tracker'); ?></h2>
        <p><?php echo esc_html__('Send a signed test event. It verifies the connection without adding to crawler totals.', 'citlyze-ai-crawler-tracker'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="citlyze_crawler_test_event" />
            <?php wp_nonce_field('citlyze_crawler_test_event'); ?>
            <?php submit_button(__('Send test event', 'citlyze-ai-crawler-tracker'), 'secondary', 'submit', false); ?>
        </form>
    </div>
    <?php
}
