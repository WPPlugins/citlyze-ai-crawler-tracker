<?php
/**
 * Plugin Name: AI Crawler Control by Citlyze – robots.txt, llms.txt & AEO Audit
 * Plugin URI: https://citlyze.com/integrations
 * Description: See which AI crawlers can read your site and what blocks the rest, choose AI crawler rules for the whole site or parts of it, get alerted when crawlers get blocked, check posts for AI answers, manage llms.txt, and connect Citlyze to track verified AI crawler visits and receive content drafts.
 * Version: 3.3.2
 * Author: Citlyze
 * Author URI: https://citlyze.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: citlyze-ai-crawler-tracker
 * Requires at least: 6.4
 * Requires PHP: 7.2
 */

if (!defined('ABSPATH')) {
    exit;
}

const CITLYZE_CRAWLER_OPTION = 'citlyze_crawler_tracker_settings';
const CITLYZE_CRAWLER_VERSION = '3.3.2';
const CITLYZE_CRAWLER_SCHEMA = '3';
const CITLYZE_CRAWLER_DB_VERSION = '1';
const CITLYZE_CRAWLER_DB_VERSION_OPTION = 'citlyze_crawler_db_version';
const CITLYZE_CRAWLER_LISTS_OPTION = 'citlyze_crawler_detection_lists';
const CITLYZE_CRAWLER_STATE_OPTION = 'citlyze_crawler_delivery_state';
const CITLYZE_CRAWLER_FLUSH_HOOK = 'citlyze_crawler_flush_queue';
const CITLYZE_CRAWLER_LISTS_HOOK = 'citlyze_crawler_refresh_lists';
// Queue bounds: at most this many undelivered events and this many bytes are
// kept (over the count, the oldest go first; over the size, the largest go
// first), a batch carries at most 50 events and ~200 KB, and an event that
// could not be delivered within a day or after 8 attempts is dropped. The
// size limit is there for unusually large events: an event no larger than an
// ordinary crawler visit is never refused or dropped because of it.
const CITLYZE_CRAWLER_QUEUE_CAP = 5000;
const CITLYZE_CRAWLER_QUEUE_BYTES = 8388608;
const CITLYZE_CRAWLER_EVENT_BYTES = 32000;
const CITLYZE_CRAWLER_SMALL_EVENT_BYTES = 2048;
// Measuring the queue reads every waiting event, so ordinary visits do it once
// in this many. Between two checks they add 50 KB at most.
const CITLYZE_CRAWLER_SIZE_CHECK_EVERY = 25;
// Web Bot Auth: the signature headers of a signed agent fit well inside these.
// A request with longer ones is reported without them, never with part of them.
const CITLYZE_CRAWLER_SIGNATURE_BYTES = 4096;
const CITLYZE_CRAWLER_SIGNATURE_INPUT_BYTES = 2048;
const CITLYZE_CRAWLER_SIGNATURE_AGENT_BYTES = 512;
const CITLYZE_CRAWLER_SIGNED_HEADER_BYTES = 1024;
const CITLYZE_CRAWLER_QUERY_BYTES = 2048;
const CITLYZE_CRAWLER_BATCH_EVENTS = 50;
const CITLYZE_CRAWLER_BATCH_BYTES = 200000;
const CITLYZE_CRAWLER_MAX_ATTEMPTS = 8;
const CITLYZE_CRAWLER_MAX_AGE_SECONDS = 86400;
const CITLYZE_PLUGIN_FILE = __FILE__;

// The free tools live in includes/. Each module is loaded when present, and
// every module checks for the others before relying on them.
foreach (array('registry', 'admin', 'crawler-policy', 'diagnosis', 'editor', 'sections', 'editor-ai', 'llms-txt', 'abilities', 'monitor', 'drafts') as $citlyze_module) {
    $citlyze_module_file = __DIR__ . '/includes/' . $citlyze_module . '.php';
    if (is_readable($citlyze_module_file)) {
        require_once $citlyze_module_file;
    }
}
unset($citlyze_module, $citlyze_module_file);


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

/** Cloudflare's published edge ranges. CF-Connecting-IP is trusted only when
 * the request itself comes from one of these; otherwise any visitor could
 * set the header. The daily signed detection list keeps them current between
 * plugin releases. */
function citlyze_crawler_cloudflare_ranges() {
    return array(
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    );
}

/** Browser user agents no detection token may match, and hosts the AI
 * referrer list may never contain. A downloaded list breaking either rule is
 * refused: a bad list must never make the plugin report human visitors. */
function citlyze_crawler_guard_browser_samples() {
    return array(
        'mozilla/5.0 (windows nt 10.0; win64; x64) applewebkit/537.36 (khtml, like gecko) chrome/126.0.0.0 safari/537.36 edg/126.0.0.0',
        'mozilla/5.0 (iphone; cpu iphone os 17_5 like mac os x) applewebkit/605.1.15 (khtml, like gecko) version/17.5 mobile/15e148 safari/604.1',
        'mozilla/5.0 (macintosh; intel mac os x 10.15; rv:127.0) gecko/20100101 firefox/127.0',
        'mozilla/5.0 (linux; android 14; pixel 8) applewebkit/537.36 (khtml, like gecko) chrome/126.0.0.0 mobile safari/537.36',
    );
}

function citlyze_crawler_guard_denied_referrer_hosts() {
    return array(
        'google.com', 'bing.com', 'yahoo.com', 'duckduckgo.com', 'facebook.com', 'instagram.com',
        'linkedin.com', 'reddit.com', 'youtube.com', 'twitter.com', 'x.com', 't.co',
        'baidu.com', 'yandex.ru', 'yandex.com', 'tiktok.com', 'pinterest.com', 'wikipedia.org',
    );
}

function citlyze_crawler_string_list_ok($list, $min, $max, $min_length, $max_length) {
    if (!is_array($list) || count($list) < $min || count($list) > $max) {
        return false;
    }
    foreach ($list as $value) {
        if (!is_string($value) || strlen($value) < $min_length || strlen($value) > $max_length) {
            return false;
        }
    }
    return true;
}

/** Guards for a downloaded detection list; see the note above. */
function citlyze_crawler_lists_are_safe($feed) {
    if (!is_array($feed) || !isset($feed['format']) || (int) $feed['format'] !== 1) {
        return false;
    }
    $fields = array('crawlerTokens', 'robotsOnlyTokens', 'botExceptions', 'aiReferrerHosts', 'cloudflareIpRanges');
    foreach ($fields as $field) {
        if (!isset($feed[$field])) {
            return false;
        }
    }
    if (!citlyze_crawler_string_list_ok($feed['crawlerTokens'], 20, 5000, 4, 80)
        || !citlyze_crawler_string_list_ok($feed['aiReferrerHosts'], 1, 200, 4, 253)
        || !citlyze_crawler_string_list_ok($feed['botExceptions'], 0, 200, 3, 80)
        || !citlyze_crawler_string_list_ok($feed['robotsOnlyTokens'], 0, 200, 3, 80)
        || !citlyze_crawler_string_list_ok($feed['cloudflareIpRanges'], 1, 100, 9, 43)) {
        return false;
    }
    $samples = citlyze_crawler_guard_browser_samples();
    foreach ($feed['crawlerTokens'] as $token) {
        foreach ($samples as $sample) {
            if (strpos($sample, strtolower($token)) !== false) {
                return false;
            }
        }
    }
    $denied = citlyze_crawler_guard_denied_referrer_hosts();
    foreach ($feed['aiReferrerHosts'] as $host) {
        if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host) || in_array($host, $denied, true)) {
            return false;
        }
    }
    foreach ($feed['cloudflareIpRanges'] as $cidr) {
        if (!preg_match('#^[0-9a-f:.]+/\d{1,3}$#i', $cidr)) {
            return false;
        }
    }
    return true;
}

/**
 * Detection lists in use: the signed list downloaded daily when it is present
 * and still passes the guards, the built-in lists otherwise.
 */
function citlyze_crawler_lists() {
    static $lists = null;
    if ($lists !== null) {
        return $lists;
    }
    $lists = array(
        'crawlerTokens' => citlyze_crawler_tokens(),
        'robotsOnlyTokens' => citlyze_crawler_robots_only_tokens(),
        'botExceptions' => citlyze_crawler_bot_exceptions(),
        'aiReferrerHosts' => citlyze_crawler_ai_referrer_hosts(),
        'cloudflareIpRanges' => citlyze_crawler_cloudflare_ranges(),
    );
    $stored = get_option(CITLYZE_CRAWLER_LISTS_OPTION);
    if (is_array($stored) && isset($stored['feed']) && citlyze_crawler_lists_are_safe($stored['feed'])) {
        $feed = $stored['feed'];
        $lists = array(
            'crawlerTokens' => array_map('strtolower', $feed['crawlerTokens']),
            'robotsOnlyTokens' => $feed['robotsOnlyTokens'],
            'botExceptions' => $feed['botExceptions'],
            'aiReferrerHosts' => $feed['aiReferrerHosts'],
            'cloudflareIpRanges' => $feed['cloudflareIpRanges'],
        );
    }
    return $lists;
}

function citlyze_crawler_is_ai_host($host) {
    $host = preg_replace('/^www\./', '', strtolower((string) $host));
    if ($host === '') {
        return false;
    }
    $lists = citlyze_crawler_lists();
    foreach ($lists['aiReferrerHosts'] as $candidate) {
        if ($host === $candidate || substr($host, -strlen('.' . $candidate)) === '.' . $candidate) {
            return true;
        }
    }
    return false;
}

function citlyze_crawler_is_ai_referrer($referrer) {
    if ($referrer === '') {
        return false;
    }
    return citlyze_crawler_is_ai_host((string) wp_parse_url($referrer, PHP_URL_HOST));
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
        array(
            'endpoint' => '',
            'site_key_id' => '',
            'site_key_enc' => '',
            'trusted_ip_header' => '',
            'trusted_proxies' => '',
        )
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

function citlyze_crawler_is_configured($settings) {
    return !empty($settings['endpoint'])
        && !empty($settings['site_key_id'])
        && citlyze_crawler_has_signing_key($settings)
        && citlyze_crawler_endpoint_is_allowed($settings['endpoint']);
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
 * HTTP to the tracker. wp_safe_remote_*() rejects loopback hosts on its own,
 * independent of the scheme check above, so the local-development opt-in must
 * also mark the endpoint host external for the duration of this one request —
 * otherwise the documented escape hatch never delivers.
 */
function citlyze_crawler_remote_request($method, $url, $args) {
    $scheme = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    $is_local = $host === 'localhost' || $host === '127.0.0.1' || $host === '::1';
    $allow_local = $scheme === 'http' && $is_local && (bool) apply_filters(
        'citlyze_crawler_allow_insecure_endpoint',
        false,
        $url
    );
    $send = static function () use ($method, $url, $args) {
        return $method === 'GET' ? wp_safe_remote_get($url, $args) : wp_safe_remote_post($url, $args);
    };
    if (!$allow_local) {
        return $send();
    }
    $mark_external = static function ($external, $request_host) use ($host) {
        return strtolower((string) $request_host) === $host ? true : $external;
    };
    add_filter('http_request_host_is_external', $mark_external, 10, 2);
    $response = $send();
    remove_filter('http_request_host_is_external', $mark_external, 10);
    return $response;
}

/* ------------------------------ Visitor IP ------------------------------ */

function citlyze_crawler_clean_ip($value) {
    $value = trim((string) $value);
    if (strpos($value, '[') === 0) {
        $value = trim($value, '[]');
    }
    if (stripos($value, '::ffff:') === 0 && filter_var(substr($value, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $value = substr($value, 7);
    }
    return filter_var($value, FILTER_VALIDATE_IP) ? $value : '';
}

function citlyze_crawler_ip_in_cidr($ip, $cidr) {
    $parts = explode('/', (string) $cidr, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[1])) {
        return false;
    }
    $network = @inet_pton($parts[0]);
    $address = @inet_pton($ip);
    if ($network === false || $address === false || strlen($network) !== strlen($address)) {
        return false;
    }
    $bits = (int) $parts[1];
    if ($bits > strlen($network) * 8) {
        return false;
    }
    $bytes = intdiv($bits, 8);
    if ($bytes > 0 && substr($network, 0, $bytes) !== substr($address, 0, $bytes)) {
        return false;
    }
    $remainder = $bits % 8;
    if ($remainder === 0) {
        return true;
    }
    $mask = (0xFF << (8 - $remainder)) & 0xFF;
    return (ord($network[$bytes]) & $mask) === (ord($address[$bytes]) & $mask);
}

function citlyze_crawler_ip_in_any($ip, $cidrs) {
    foreach ($cidrs as $cidr) {
        if (citlyze_crawler_ip_in_cidr($ip, $cidr)) {
            return true;
        }
    }
    return false;
}

/** Trusted proxy CIDRs from the settings textarea, validated. */
function citlyze_crawler_trusted_proxies($settings) {
    $out = array();
    $raw = isset($settings['trusted_proxies']) ? (string) $settings['trusted_proxies'] : '';
    foreach (preg_split('/[\s,]+/', $raw) as $entry) {
        $entry = trim($entry);
        if ($entry === '') {
            continue;
        }
        if (strpos($entry, '/') === false) {
            $ip = citlyze_crawler_clean_ip($entry);
            if ($ip === '') {
                continue;
            }
            $entry = $ip . (strpos($ip, ':') !== false ? '/128' : '/32');
        }
        list($address, $bits) = explode('/', $entry, 2);
        $max = strpos($address, ':') !== false ? 128 : 32;
        if (citlyze_crawler_clean_ip($address) !== '' && ctype_digit($bits) && (int) $bits <= $max) {
            $out[] = strtolower($entry);
        }
        if (count($out) >= 50) {
            break;
        }
    }
    return $out;
}

/**
 * The client address crawler verification checks. The direct peer
 * (REMOTE_ADDR) unless it is a proxy we have reason to trust:
 *   - Cloudflare's own edge, which sets CF-Connecting-IP;
 *   - a proxy the administrator listed, which sets the chosen header.
 * A forwarding header from anyone else is ignored: trusting it would let any
 * visitor claim to be a crawler's IP address.
 */
function citlyze_crawler_visitor_ip() {
    $remote = isset($_SERVER['REMOTE_ADDR'])
        ? citlyze_crawler_clean_ip(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])))
        : '';
    if ($remote === '') {
        return '';
    }
    $lists = citlyze_crawler_lists();
    if (isset($_SERVER['HTTP_CF_CONNECTING_IP']) && citlyze_crawler_ip_in_any($remote, $lists['cloudflareIpRanges'])) {
        $cf = citlyze_crawler_clean_ip(sanitize_text_field(wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP'])));
        if ($cf !== '') {
            return $cf;
        }
    }
    $settings = citlyze_crawler_settings();
    $header = isset($settings['trusted_ip_header']) ? (string) $settings['trusted_ip_header'] : '';
    $server_keys = array(
        'x-forwarded-for' => 'HTTP_X_FORWARDED_FOR',
        'x-real-ip' => 'HTTP_X_REAL_IP',
        'true-client-ip' => 'HTTP_TRUE_CLIENT_IP',
        'fastly-client-ip' => 'HTTP_FASTLY_CLIENT_IP',
    );
    if ($header === '' || !isset($server_keys[$header]) || !isset($_SERVER[$server_keys[$header]])) {
        return $remote;
    }
    $proxies = citlyze_crawler_trusted_proxies($settings);
    if (!citlyze_crawler_ip_in_any($remote, $proxies)) {
        return $remote;
    }
    $values = array_map('trim', explode(',', sanitize_text_field(wp_unslash($_SERVER[$server_keys[$header]]))));
    // X-Forwarded-For grows to the right as each proxy appends its peer. Walk
    // from the right past our own proxies; the first address we do not trust
    // is the client. Entries left of it are client-controlled and ignored.
    for ($index = count($values) - 1; $index >= 0; $index -= 1) {
        $candidate = citlyze_crawler_clean_ip($values[$index]);
        if ($candidate === '') {
            break;
        }
        if (!citlyze_crawler_ip_in_any($candidate, $proxies)) {
            return $candidate;
        }
    }
    return $remote;
}

/* --------------------------- Request details ---------------------------- */

function citlyze_crawler_url_without_query($url) {
    $parts = wp_parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }
    // The beacon only accepts https referrers.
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

/** Request host without the port, lowercased; '' when it looks wrong. */
function citlyze_crawler_request_host() {
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST']))) : '';
    $host = preg_replace('/:\d+$/', '', $host);
    return preg_match('/^[a-z0-9_.-]{1,253}$/', $host) ? rtrim($host, '.') : '';
}

/**
 * At most $bytes bytes of a string, never ending inside a UTF-8 character:
 * substr() counts bytes and can stop in the middle of one, and JSON encoding
 * then refuses the value or replaces the broken bytes. ASCII text is cut
 * exactly as substr() cuts it.
 */
function citlyze_crawler_cut_utf8($value, $bytes) {
    $value = (string) $value;
    if (strlen($value) <= $bytes) {
        return $value;
    }
    $cut = (string) substr($value, 0, $bytes);
    // A lead byte at the end with fewer continuation bytes than it announces
    // is a character cut in two: drop what is left of it.
    if (preg_match('/[\xC0-\xFF][\x80-\xBF]*\z/', $cut, $match)) {
        $lead = ord($match[0][0]);
        $length = $lead >= 0xF0 ? 4 : ($lead >= 0xE0 ? 3 : 2);
        if (strlen($match[0]) < $length) {
            $cut = (string) substr($cut, 0, -strlen($match[0]));
        }
    }
    return $cut;
}

/**
 * The query-free request path, as the beacon requires it: leading slash, no
 * query string, no fragment, bounded length.
 *
 * Deliberately NOT sanitize_text_field(): that helper strips percent-encoded
 * characters, so /produit/caf%C3%A9-noir would be reported as
 * /produit/caf-noir. It also breaks the @path component of a Web Bot Auth
 * signature, since the crawler signed the encoded form.
 */
function citlyze_crawler_request_path() {
    if (!isset($_SERVER['REQUEST_URI'])) {
        return '/';
    }
    $raw = preg_replace('/[\x00-\x1f\x7f]/', '', (string) wp_unslash($_SERVER['REQUEST_URI']));
    $cut = strcspn((string) $raw, '?#');
    $path = substr((string) $raw, 0, $cut);
    // Absolute-form targets ("GET http://host/x") and "OPTIONS *" have no
    // leading slash and would fail the schema.
    if ($path === '' || $path === false || substr($path, 0, 1) !== '/') {
        return '/';
    }
    return citlyze_crawler_cut_utf8($path, 2048);
}

/** Name fragments that mark a query parameter as able to carry a credential
 * or personal data, wherever they appear in the name. Citlyze applies the
 * same lists when it stores a query string; a repo test keeps them equal. */
function citlyze_crawler_sensitive_fragments() {
    return array(
        'passw', 'secret', 'token', 'apikey', 'session', 'authoriz', 'authent', 'oauth', 'signature',
        'jwt', 'bearer', 'credential', 'otp', 'nonce', 'email', 'iban', 'cvv',
    );
}

/** Short names that mark a parameter the same way, but only as a whole word:
 * "key" matches api_key and resetKey, not keyword. */
function citlyze_crawler_sensitive_words() {
    return array(
        'auth', 'key', 'code', 'sig', 'sid', 'pass', 'pwd', 'mail', 'phone', 'tel', 'card', 'cc',
        'ssn', 'hash', 'state',
    );
}

function citlyze_crawler_param_is_sensitive($name) {
    $name = (string) $name;
    $lower = strtolower($name);
    foreach (citlyze_crawler_sensitive_fragments() as $fragment) {
        if (strpos($lower, $fragment) !== false) {
            return true;
        }
    }
    $spaced = preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $name);
    $words = preg_split('/[^a-z0-9]+/', strtolower((string) $spaced), -1, PREG_SPLIT_NO_EMPTY);
    return is_array($words) && count(array_intersect($words, citlyze_crawler_sensitive_words())) > 0;
}

/**
 * A query string as it is queued: the value of every parameter that could
 * carry a credential or personal data replaced with "redacted", and the whole
 * cut between parameters at 2,048 characters. A crawler or a link preview can
 * request a link with a reset key or a token in it, and that value has no
 * reason to be stored or sent anywhere.
 */
function citlyze_crawler_redact_query($query) {
    $raw = ltrim((string) preg_replace('/[\x00-\x1f\x7f]/', '', (string) $query), '?');
    $pairs = explode('&', substr($raw, 0, 2 * CITLYZE_CRAWLER_QUERY_BYTES));
    if (strlen($raw) > 2 * CITLYZE_CRAWLER_QUERY_BYTES) {
        // The last one may be cut in the middle of its name.
        array_pop($pairs);
    }
    $kept = array();
    $length = 0;
    foreach ($pairs as $pair) {
        if ($pair === '') {
            continue;
        }
        $equals = strpos($pair, '=');
        if ($equals !== false && citlyze_crawler_param_is_sensitive(urldecode(substr($pair, 0, $equals)))) {
            $pair = substr($pair, 0, $equals) . '=redacted';
        }
        $added = strlen($pair) + (count($kept) > 0 ? 1 : 0);
        if ($length + $added > CITLYZE_CRAWLER_QUERY_BYTES) {
            break;
        }
        $kept[] = $pair;
        $length += $added;
    }
    return implode('&', $kept);
}

/** Query string for automated requests only, never for human visitors, with
 * credential-like values already replaced. */
function citlyze_crawler_request_query() {
    if (!isset($_SERVER['QUERY_STRING'])) {
        return '';
    }
    return citlyze_crawler_redact_query(wp_unslash($_SERVER['QUERY_STRING']));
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

function citlyze_crawler_web_bot_auth($user_agent, $method, $path) {
    $signature = isset($_SERVER['HTTP_SIGNATURE']) ? trim(wp_unslash($_SERVER['HTTP_SIGNATURE'])) : '';
    $input = isset($_SERVER['HTTP_SIGNATURE_INPUT']) ? trim(wp_unslash($_SERVER['HTTP_SIGNATURE_INPUT'])) : '';
    $agent = isset($_SERVER['HTTP_SIGNATURE_AGENT']) ? trim(wp_unslash($_SERVER['HTTP_SIGNATURE_AGENT'])) : '';
    if ($signature === '' || $input === '' || $agent === '' || !is_ssl()) {
        return false;
    }
    // Whole or not at all. A signature cut short, or one holding a control
    // character, can never be checked, and headers longer than a signed
    // agent sends would only fill the queue.
    if (strlen($signature) > CITLYZE_CRAWLER_SIGNATURE_BYTES
        || strlen($input) > CITLYZE_CRAWLER_SIGNATURE_INPUT_BYTES
        || strlen($agent) > CITLYZE_CRAWLER_SIGNATURE_AGENT_BYTES
        || preg_match('/[\x00-\x1f\x7f]/', $signature . $input . $agent)) {
        return false;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
    if ($host === '' || !preg_match('/^[a-z0-9.\-:\[\]]+$/i', $host)) {
        return false;
    }

    // These header values are part of the signature base the crawler signed,
    // so they must be forwarded byte-for-byte. sanitize_text_field() would
    // strip percent-encoding and collapse whitespace, silently breaking
    // verification; drop control characters instead, and leave out a value
    // that is too long rather than shorten it. Only the headers named here
    // are forwarded.
    // The user agent is always forwarded: past 1024 bytes it is shortened, and
    // the cut never ends inside a character.
    $headers = array('user-agent' => citlyze_crawler_cut_utf8(preg_replace('/[\x00-\x1f\x7f]/', '', (string) $user_agent), 1024));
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
            $value = citlyze_crawler_header_value(
                wp_unslash($_SERVER[$server_name]),
                CITLYZE_CRAWLER_SIGNED_HEADER_BYTES + 1
            );
            if (strlen($value) <= CITLYZE_CRAWLER_SIGNED_HEADER_BYTES) {
                $headers[$header_name] = $value;
            }
        }
    }

    // originalUrl is capped at 2048 like the path; truncating would break the
    // signature anyway, so skip Web Bot Auth and keep the event deliverable.
    $original_url = 'https://' . $host . $path;
    if (strlen($original_url) > 2048) {
        return false;
    }

    return array(
        'signature' => $signature,
        'signatureInput' => $input,
        'signatureAgent' => $agent,
        'originalUrl' => $original_url,
        'originalMethod' => $method,
        'headers' => $headers,
    );
}

/* ----------------------------- Redirects -------------------------------- */

/**
 * The same two filters the Redirection plugin logs through. Hooked last so
 * they see the final location and status after every other plugin had its say,
 * and they return what they were given untouched.
 */
function citlyze_crawler_capture_redirect($location, $status = 302) {
    $GLOBALS['citlyze_crawler_redirect'] = array(
        'location' => is_string($location) ? $location : '',
        'status' => (int) $status,
    );
    return $location;
}
add_filter('wp_redirect', 'citlyze_crawler_capture_redirect', PHP_INT_MAX, 2);

function citlyze_crawler_capture_redirect_by($x_redirect_by, $status = 0, $location = '') {
    $GLOBALS['citlyze_crawler_redirect_by'] = is_string($x_redirect_by) ? $x_redirect_by : '';
    return $x_redirect_by;
}
add_filter('x_redirect_by', 'citlyze_crawler_capture_redirect_by', PHP_INT_MAX, 3);

/**
 * Where a redirect pointed: a same-site target as its path (no query), an
 * external one as its origin only.
 */
function citlyze_crawler_redirect_target($location, $request_host) {
    $location = trim(preg_replace('/[\x00-\x1f\x7f]/', '', (string) $location));
    if ($location === '') {
        return '';
    }
    if (substr($location, 0, 1) === '/' && substr($location, 0, 2) !== '//') {
        $cut = strcspn($location, '?#');
        return citlyze_crawler_cut_utf8(substr($location, 0, $cut), 2048);
    }
    $parts = wp_parse_url($location);
    if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
        return '';
    }
    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }
    $host = strtolower($parts['host']);
    $same = preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', (string) $request_host);
    if ($same) {
        return isset($parts['path']) && $parts['path'] !== '' ? citlyze_crawler_cut_utf8($parts['path'], 2048) : '/';
    }
    return $scheme . '://' . $host;
}

/* ----------------------------- Page cache ------------------------------- */

/**
 * A full-page cache answers requests before WordPress (and this plugin) runs,
 * so crawler visits served from it are invisible here. Detected so the
 * settings page and the Citlyze dashboard can say so plainly.
 */
function citlyze_crawler_detect_page_cache() {
    $checks = array(
        'wp-rocket' => defined('WP_ROCKET_VERSION'),
        'litespeed-cache' => defined('LSCWP_V'),
        'w3-total-cache' => defined('W3TC'),
        'wp-super-cache' => defined('WPCACHEHOME'),
        'wp-fastest-cache' => defined('WPFC_WP_CONTENT_BASENAME') || class_exists('WpFastestCache'),
        'breeze' => defined('BREEZE_VERSION'),
        'hummingbird' => defined('WPHB_VERSION'),
        'cache-enabler' => defined('CACHE_ENABLER_VERSION'),
        'sg-optimizer' => defined('SiteGround_Optimizer\VERSION'),
        'comet-cache' => defined('COMET_CACHE_VERSION'),
        'wp-engine' => defined('WPE_APIKEY') || class_exists('WpeCommon'),
        'kinsta' => defined('KINSTAMU_VERSION'),
        'pantheon' => defined('PANTHEON_ENVIRONMENT'),
    );
    foreach ($checks as $name => $present) {
        if ($present) {
            return $name;
        }
    }
    return defined('WP_CACHE') && WP_CACHE ? 'page-cache' : '';
}

/* ------------------------------- Capture -------------------------------- */

/** Requests that are not page views: never reported. */
function citlyze_crawler_skip_request() {
    if (defined('WP_CLI') && WP_CLI) {
        return true;
    }
    if (function_exists('wp_doing_cron') && wp_doing_cron()) {
        return true;
    }
    if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
        return true;
    }
    if (is_admin()) {
        return true;
    }
    return !empty($GLOBALS['citlyze_crawler_flushing']);
}

/**
 * The event for the current request, or null when it is neither automated
 * traffic nor a visit from an AI answer. Runs at shutdown, after the response
 * status is final and after any redirect or early exit.
 */
function citlyze_crawler_build_event() {
    $user_agent = isset($_SERVER['HTTP_USER_AGENT'])
        ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
        : '';
    if ($user_agent === '') {
        return null;
    }
    $lists = citlyze_crawler_lists();
    $lower_user_agent = strtolower($user_agent);
    // robots.txt-only controls have no live fetcher, so a request carrying one
    // is not that crawler visiting. Checked before the token loop because
    // "applebot-extended" contains "applebot".
    foreach ($lists['robotsOnlyTokens'] as $robots_only) {
        if (strpos($lower_user_agent, $robots_only) !== false) {
            return null;
        }
    }
    $is_crawler = false;
    foreach ($lists['crawlerTokens'] as $token) {
        if (strpos($lower_user_agent, $token) !== false) {
            $is_crawler = true;
            break;
        }
    }
    // No fixed list can name every automated client, so fall back to a few
    // generic substrings to catch the long tail. Matched with strpos rather
    // than a regular expression, so per-request cost stays flat. Ordinary
    // products whose names contain one of those substrings are excluded first
    // (a CUBOT phone, the fuboTV app).
    if (!$is_crawler) {
        $is_exception = false;
        foreach ($lists['botExceptions'] as $term) {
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
    $utm_is_ai = $utm_source !== '' && in_array($utm_source, $lists['aiReferrerHosts'], true);
    $is_ai_referral = !$is_crawler && (citlyze_crawler_is_ai_referrer($referrer) || $utm_is_ai);
    $path = citlyze_crawler_request_path();
    $method = isset($_SERVER['REQUEST_METHOD'])
        ? strtoupper(substr(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])), 0, 16))
        : 'GET';
    if (!preg_match('/^[A-Z]{1,16}$/', $method)) {
        $method = 'GET';
    }
    // Raw, NOT the sanitized copy: this value goes into the signature base,
    // and sanitize_text_field() strips percent-encoding and collapses runs of
    // whitespace, which silently breaks verification.
    $raw_user_agent = isset($_SERVER['HTTP_USER_AGENT'])
        ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT'])
        : '';
    $web_bot_auth = citlyze_crawler_web_bot_auth($raw_user_agent, $method, $path);
    if (!$is_crawler && !$is_ai_referral && $web_bot_auth === false) {
        return null;
    }

    $code = function_exists('http_response_code') ? http_response_code() : false;
    $status = is_int($code) && $code >= 100 && $code <= 599 ? (string) $code : 'unknown';
    $host = citlyze_crawler_request_host();
    $event = array(
        // Milliseconds as a float: a 32-bit PHP int cannot hold them.
        'occurredAt' => floor(microtime(true) * 1000),
        'host' => $host,
        'userAgent' => citlyze_crawler_cut_utf8($user_agent, 1024),
        'path' => citlyze_crawler_cut_utf8($path, 2048),
        'visitorIp' => substr(citlyze_crawler_visitor_ip(), 0, 64),
        'referrer' => $is_ai_referral ? citlyze_crawler_cut_utf8($referrer, 2048) : '',
        'status' => $status,
        'method' => $method,
    );
    $query = citlyze_crawler_request_query();
    if (($is_crawler || $web_bot_auth !== false) && $query !== '') {
        $event['query'] = $query;
    }
    if ($is_ai_referral && $utm_is_ai) {
        $event['utmSource'] = $utm_source;
    }
    if ($status[0] === '3' && !empty($GLOBALS['citlyze_crawler_redirect']['location'])) {
        $target = citlyze_crawler_redirect_target($GLOBALS['citlyze_crawler_redirect']['location'], $host);
        if ($target !== '') {
            $event['redirectTarget'] = $target;
        }
        $by = isset($GLOBALS['citlyze_crawler_redirect_by'])
            ? strtolower(trim((string) $GLOBALS['citlyze_crawler_redirect_by']))
            : '';
        if ($by !== '' && preg_match('/^[a-z0-9 ._-]{1,50}$/', $by)) {
            $event['redirectBy'] = $by;
        }
    }
    if ($web_bot_auth !== false) {
        $event['webBotAuth'] = $web_bot_auth;
    }
    return $event;
}

function citlyze_crawler_on_shutdown() {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (citlyze_crawler_skip_request()) {
        return;
    }
    $settings = citlyze_crawler_settings();
    if (!citlyze_crawler_is_configured($settings)) {
        return;
    }
    $event = citlyze_crawler_build_event();
    if ($event === null) {
        return;
    }
    if (citlyze_crawler_enqueue($event)) {
        citlyze_crawler_maybe_flush_now(isset($event['webBotAuth']));
    }
}
// Late on shutdown: after WordPress flushed its output buffers (priority 1),
// with the final status code set. The only work done here for the visitor's
// request is local: a count and an insert, and now and then, while delivery is
// failing, a look at the queue's size. Delivery happens after the response.
add_action('shutdown', 'citlyze_crawler_on_shutdown', 1000);

/* -------------------------------- Queue --------------------------------- */

function citlyze_crawler_queue_table() {
    global $wpdb;
    return $wpdb->prefix . 'citlyze_crawler_queue';
}

function citlyze_crawler_install_table() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = citlyze_crawler_queue_table();
    $charset_collate = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at int(10) unsigned NOT NULL,
  payload longtext NOT NULL,
  batch_nonce varchar(64) NOT NULL DEFAULT '',
  attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
  next_attempt_at int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY batch_nonce (batch_nonce),
  KEY created_at (created_at)
) {$charset_collate};");
    // Autoloaded: it is read on every queued event, and it is tiny.
    update_option(CITLYZE_CRAWLER_DB_VERSION_OPTION, CITLYZE_CRAWLER_DB_VERSION, true);
}

/** Creates the queue table on first use for this site (multisite: per site). */
function citlyze_crawler_ensure_table() {
    if (get_option(CITLYZE_CRAWLER_DB_VERSION_OPTION) === CITLYZE_CRAWLER_DB_VERSION) {
        return true;
    }
    citlyze_crawler_install_table();
    return get_option(CITLYZE_CRAWLER_DB_VERSION_OPTION) === CITLYZE_CRAWLER_DB_VERSION;
}

function citlyze_crawler_state() {
    $state = get_option(CITLYZE_CRAWLER_STATE_OPTION, array());
    return wp_parse_args(is_array($state) ? $state : array(), array(
        'last_attempt_at' => 0,
        'last_success_at' => 0,
        'last_error' => '',
        'dropped' => 0,
    ));
}

function citlyze_crawler_update_state($changes) {
    update_option(CITLYZE_CRAWLER_STATE_OPTION, array_merge(citlyze_crawler_state(), $changes), false);
}

function citlyze_crawler_note_dropped($count) {
    if ($count > 0) {
        $state = citlyze_crawler_state();
        citlyze_crawler_update_state(array('dropped' => (int) $state['dropped'] + (int) $count));
    }
}

function citlyze_crawler_enqueue($event) {
    global $wpdb;
    if (!citlyze_crawler_ensure_table()) {
        return false;
    }
    $payload = wp_json_encode($event, JSON_UNESCAPED_SLASHES);
    if (!is_string($payload) || strlen($payload) > CITLYZE_CRAWLER_EVENT_BYTES) {
        return false;
    }
    $table = citlyze_crawler_queue_table();
    // Bounded: when delivery is failing, keep the newest events. Only rows
    // not yet in a batch can go; when batches being delivered fill the rest,
    // this event is the one dropped. The count is what was really removed:
    // it used to report the whole excess even when fewer rows could go, and
    // the queue then grew past its cap.
    $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $size = strlen($payload);
    if (citlyze_crawler_size_check_due($count, $size) && citlyze_crawler_queue_bytes() + $size > CITLYZE_CRAWLER_QUEUE_BYTES) {
        // Room is made by dropping the largest waiting events. When that is
        // not enough (the rest is in batches being delivered), a large event
        // is the one dropped; a small one still goes in, under the count
        // limit below.
        if (!citlyze_crawler_trim_queue($size) && $size > CITLYZE_CRAWLER_SMALL_EVENT_BYTES) {
            citlyze_crawler_note_dropped(1);
            return false;
        }
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    if ($count >= CITLYZE_CRAWLER_QUEUE_CAP) {
        $excess = $count - CITLYZE_CRAWLER_QUEUE_CAP + 1;
        $deleted = (int) $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE batch_nonce = '' ORDER BY id ASC LIMIT %d", $excess)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ($deleted > 0) {
            citlyze_crawler_note_dropped($deleted);
        }
        if ($deleted < $excess) {
            citlyze_crawler_note_dropped(1);
            return false;
        }
    }
    return (bool) $wpdb->insert(
        $table,
        array('created_at' => time(), 'payload' => $payload, 'next_attempt_at' => 0),
        array('%d', '%s', '%d')
    );
}

/**
 * Whether this event has the queue measured before it goes in. Never while
 * too few events wait for their size to matter, which is always the case when
 * delivery works. Past that, every large event does, because it can be refused
 * for size; an ordinary visit goes in either way and takes its turn.
 */
function citlyze_crawler_size_check_due($count, $size) {
    if (($count + 1) * CITLYZE_CRAWLER_EVENT_BYTES <= CITLYZE_CRAWLER_QUEUE_BYTES) {
        return false;
    }
    return $size > CITLYZE_CRAWLER_SMALL_EVENT_BYTES || $count % CITLYZE_CRAWLER_SIZE_CHECK_EVERY === 1;
}

/** What the waiting events add up to. Reads all of them: see the check above. */
function citlyze_crawler_queue_bytes() {
    global $wpdb;
    $table = citlyze_crawler_queue_table();
    return (int) $wpdb->get_var("SELECT COALESCE(SUM(LENGTH(payload)), 0) FROM {$table}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Makes room when the queue is over its size limit, by dropping the largest
 * events not yet in a batch. Only events larger than an ordinary crawler
 * visit can go this way: a visit of ordinary size is never dropped for size.
 * Returns false when the new event still does not fit.
 */
function citlyze_crawler_trim_queue($needed) {
    global $wpdb;
    $table = citlyze_crawler_queue_table();
    for ($pass = 0; $pass < 4; $pass += 1) {
        $deleted = (int) $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE batch_nonce = '' AND LENGTH(payload) > %d ORDER BY LENGTH(payload) DESC, id ASC LIMIT %d", CITLYZE_CRAWLER_SMALL_EVENT_BYTES, 25)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ($deleted > 0) {
            citlyze_crawler_note_dropped($deleted);
        }
        if (citlyze_crawler_queue_bytes() + (int) $needed <= CITLYZE_CRAWLER_QUEUE_BYTES) {
            return true;
        }
        if ($deleted === 0) {
            break;
        }
    }
    return false;
}

/**
 * Deliver right away when PHP can finish the visitor's response first
 * (PHP-FPM and LiteSpeed can): the crawler has its page, and one worker then
 * sends the queue. Signed-agent events always try at once, because their
 * signatures expire within minutes. Elsewhere the scheduled task delivers.
 */
function citlyze_crawler_maybe_flush_now($urgent) {
    $can_finish = function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
    if (!$can_finish) {
        return;
    }
    $state = citlyze_crawler_state();
    if (!$urgent && time() - (int) $state['last_attempt_at'] < 10) {
        return;
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        litespeed_finish_request();
    }
    citlyze_crawler_flush_queue();
}

function citlyze_crawler_lock_name() {
    global $wpdb;
    return substr('citlyze_flush_' . md5($wpdb->prefix), 0, 64);
}

/** One delivery at a time per site, across all PHP workers. */
function citlyze_crawler_acquire_lock() {
    global $wpdb;
    $got = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', citlyze_crawler_lock_name()));
    if ($got !== null) {
        return (string) $got === '1';
    }
    // No named locks (unusual database proxies): fall back to a transient.
    if (get_transient('citlyze_crawler_flush_lock')) {
        return false;
    }
    set_transient('citlyze_crawler_flush_lock', 1, 60);
    return true;
}

function citlyze_crawler_release_lock() {
    global $wpdb;
    $released = $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', citlyze_crawler_lock_name()));
    if ($released === null) {
        delete_transient('citlyze_crawler_flush_lock');
    }
}

function citlyze_crawler_build_request($settings, $body) {
    $signing_key = citlyze_crawler_signing_key($settings);
    if ($signing_key === false || !is_string($body) || strlen($body) > 250000) {
        return false;
    }
    return citlyze_crawler_signed_headers($settings, $signing_key, $body, str_replace('-', '', wp_generate_uuid4()));
}

function citlyze_crawler_signed_headers($settings, $signing_key, $body, $nonce) {
    $timestamp = (string) time();
    $payload = CITLYZE_CRAWLER_SCHEMA . "\n" . $timestamp . "\n" . $nonce . "\n" . hash('sha256', $body);
    return array(
        'headers' => array(
            'content-type' => 'application/json',
            'x-aeo-schema' => CITLYZE_CRAWLER_SCHEMA,
            'x-aeo-key-id' => $settings['site_key_id'],
            'x-aeo-ts' => $timestamp,
            'x-aeo-signature' => hash_hmac('sha256', $payload, $signing_key),
            'x-aeo-nonce' => $nonce,
        ),
        'body' => $body,
    );
}

/**
 * The next batch to send: a pending retry first, else fresh events. False
 * when the queue could not be read or a batch could not be claimed: nothing
 * is sent then, since rows the claim did not mark could be sent again later
 * under another nonce.
 */
function citlyze_crawler_next_batch() {
    global $wpdb;
    $table = citlyze_crawler_queue_table();
    $now = time();
    $retry = $wpdb->get_var($wpdb->prepare("SELECT batch_nonce FROM {$table} WHERE batch_nonce <> '' AND next_attempt_at <= %d ORDER BY id ASC LIMIT 1", $now)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    if (is_string($retry) && $retry !== '') {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT id, payload, attempts FROM {$table} WHERE batch_nonce = %s ORDER BY id ASC", $retry), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return array('nonce' => $retry, 'rows' => is_array($rows) ? $rows : array());
    }
    $rows = $wpdb->get_results($wpdb->prepare("SELECT id, payload, attempts FROM {$table} WHERE batch_nonce = '' ORDER BY id ASC LIMIT %d", CITLYZE_CRAWLER_BATCH_EVENTS), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    if (!is_array($rows)) {
        return false;
    }
    if (count($rows) === 0) {
        return null;
    }
    $picked = array();
    $bytes = 0;
    foreach ($rows as $row) {
        $size = strlen($row['payload']);
        if (count($picked) > 0 && $bytes + $size > CITLYZE_CRAWLER_BATCH_BYTES) {
            break;
        }
        $picked[] = $row;
        $bytes += $size;
    }
    // The batch is fixed from here on: a retry resends exactly these events
    // under the same nonce, so the tracker can recognize one it already took.
    $nonce = str_replace('-', '', wp_generate_uuid4());
    $ids = implode(',', array_map('intval', wp_list_pluck($picked, 'id')));
    $claimed = $wpdb->query($wpdb->prepare("UPDATE {$table} SET batch_nonce = %s WHERE batch_nonce = '' AND id IN ({$ids})", $nonce)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    if ($claimed === false || (int) $claimed === 0) {
        return false;
    }
    // Only the rows stored under the nonce are sent: if the claim marked
    // fewer than were picked, the rest stay unclaimed and wait for a batch of
    // their own, and a retry of this one resends exactly what was sent.
    $rows = $wpdb->get_results($wpdb->prepare("SELECT id, payload, attempts FROM {$table} WHERE batch_nonce = %s ORDER BY id ASC", $nonce), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    if (!is_array($rows) || count($rows) === 0) {
        return false;
    }
    return array('nonce' => $nonce, 'rows' => $rows);
}

function citlyze_crawler_delete_batch($nonce) {
    global $wpdb;
    $table = citlyze_crawler_queue_table();
    $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE batch_nonce = %s", $nonce)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

function citlyze_crawler_postpone_batch($nonce, $seconds) {
    global $wpdb;
    $table = citlyze_crawler_queue_table();
    $wpdb->query($wpdb->prepare("UPDATE {$table} SET attempts = LEAST(attempts + 1, 255), next_attempt_at = %d WHERE batch_nonce = %s", time() + (int) $seconds, $nonce)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/** Events past their delivery window or attempt budget are dropped. */
function citlyze_crawler_expire_queue() {
    global $wpdb;
    $table = citlyze_crawler_queue_table();
    $deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE created_at < %d OR attempts >= %d", time() - CITLYZE_CRAWLER_MAX_AGE_SECONDS, CITLYZE_CRAWLER_MAX_ATTEMPTS)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    citlyze_crawler_note_dropped((int) $deleted);
}

/**
 * Sends queued events in signed batches until the queue is empty or about 20
 * seconds have passed. A batch the tracker accepted (or recognized as already
 * received) is deleted; a refused one waits and is retried with the same
 * nonce; one the tracker says is malformed is dropped, since resending it can
 * never succeed.
 */
function citlyze_crawler_flush_queue() {
    $settings = citlyze_crawler_settings();
    if (!citlyze_crawler_is_configured($settings) || !citlyze_crawler_ensure_table()) {
        return;
    }
    $signing_key = citlyze_crawler_signing_key($settings);
    if ($signing_key === false) {
        // An unreadable secret (the site's salts changed) sends nothing until
        // it is pasted again. Waiting events still expire after their day.
        citlyze_crawler_expire_queue();
        return;
    }
    if (!citlyze_crawler_acquire_lock()) {
        return;
    }
    $GLOBALS['citlyze_crawler_flushing'] = true;
    try {
        citlyze_crawler_expire_queue();
        citlyze_crawler_update_state(array('last_attempt_at' => time()));
        $started = microtime(true);
        $page_cache = citlyze_crawler_detect_page_cache();
        for ($round = 0; $round < 20 && microtime(true) - $started < 20; $round += 1) {
            $batch = citlyze_crawler_next_batch();
            if ($batch === false) {
                citlyze_crawler_update_state(array('last_error' => 'queue_error'));
                break;
            }
            if ($batch === null || count($batch['rows']) === 0) {
                break;
            }
            $events = array();
            foreach ($batch['rows'] as $row) {
                $decoded = json_decode($row['payload'], true);
                if (is_array($decoded)) {
                    $events[] = $decoded;
                }
            }
            if (count($events) === 0) {
                citlyze_crawler_delete_batch($batch['nonce']);
                continue;
            }
            $envelope = array(
                'collector' => 'wordpress/' . CITLYZE_CRAWLER_VERSION,
                'events' => $events,
            );
            if ($page_cache !== '') {
                $envelope['env'] = array('pageCache' => $page_cache);
            }
            $body = wp_json_encode($envelope, JSON_UNESCAPED_SLASHES);
            $signed = is_string($body)
                ? citlyze_crawler_signed_headers($settings, $signing_key, $body, $batch['nonce'])
                : false;
            if ($signed === false) {
                citlyze_crawler_delete_batch($batch['nonce']);
                citlyze_crawler_note_dropped(count($batch['rows']));
                continue;
            }
            $response = citlyze_crawler_remote_request('POST', rtrim($settings['endpoint'], '/') . '/api/track', array(
                'blocking' => true,
                'timeout' => 10,
                'sslverify' => true,
                'headers' => $signed['headers'],
                'body' => $signed['body'],
            ));
            if (is_wp_error($response)) {
                citlyze_crawler_postpone_batch($batch['nonce'], min(60 * (1 << min((int) $batch['rows'][0]['attempts'], 6)), 3600));
                citlyze_crawler_update_state(array('last_error' => 'unreachable'));
                break;
            }
            $code = (int) wp_remote_retrieve_response_code($response);
            if ($code >= 200 && $code < 300) {
                citlyze_crawler_delete_batch($batch['nonce']);
                citlyze_crawler_update_state(array('last_success_at' => time(), 'last_error' => ''));
                continue;
            }
            if ($code === 429) {
                $retry_after = (int) wp_remote_retrieve_header($response, 'retry-after');
                citlyze_crawler_postpone_batch($batch['nonce'], max(5, min($retry_after > 0 ? $retry_after : 60, 300)));
                citlyze_crawler_update_state(array('last_error' => 'rate_limited'));
                break;
            }
            if ($code === 400 || $code === 413) {
                citlyze_crawler_delete_batch($batch['nonce']);
                citlyze_crawler_note_dropped(count($batch['rows']));
                citlyze_crawler_update_state(array('last_error' => 'rejected_batch'));
                continue;
            }
            citlyze_crawler_postpone_batch($batch['nonce'], min(60 * (1 << min((int) $batch['rows'][0]['attempts'], 6)), 3600));
            citlyze_crawler_update_state(array('last_error' => $code === 401 || $code === 403 ? 'rejected_key' : 'server_error'));
            break;
        }
    } finally {
        $GLOBALS['citlyze_crawler_flushing'] = false;
        citlyze_crawler_release_lock();
    }
}
add_action(CITLYZE_CRAWLER_FLUSH_HOOK, 'citlyze_crawler_flush_queue');

function citlyze_crawler_cron_schedules($schedules) {
    $schedules['citlyze_crawler_minute'] = array(
        'interval' => 60,
        'display' => __('Every minute (AI Crawler Tracker)', 'citlyze-ai-crawler-tracker'),
    );
    return $schedules;
}
add_filter('cron_schedules', 'citlyze_crawler_cron_schedules');

/**
 * Delivery and the daily list download only have work to do once Citlyze is
 * connected. A site using just the free tools gets no scheduled tasks, and
 * disconnecting removes them.
 */
function citlyze_crawler_schedule_events() {
    $configured = citlyze_crawler_is_configured(citlyze_crawler_settings());
    $tasks = array(
        CITLYZE_CRAWLER_FLUSH_HOOK => array(60, 'citlyze_crawler_minute'),
        CITLYZE_CRAWLER_LISTS_HOOK => array(300, 'daily'),
    );
    foreach ($tasks as $hook => $task) {
        $scheduled = wp_next_scheduled($hook);
        if ($configured && !$scheduled) {
            wp_schedule_event(time() + $task[0], $task[1], $hook);
        } elseif (!$configured && $scheduled) {
            wp_clear_scheduled_hook($hook);
        }
    }
}
add_action('init', 'citlyze_crawler_schedule_events');

/* --------------------------- Detection lists ---------------------------- */

/**
 * Daily: download the signed detection list and keep it only if its
 * signature, made with this site's own key, verifies and every guard passes.
 */
function citlyze_crawler_refresh_lists() {
    $settings = citlyze_crawler_settings();
    if (!citlyze_crawler_is_configured($settings)) {
        return;
    }
    $signing_key = citlyze_crawler_signing_key($settings);
    if ($signing_key === false) {
        return;
    }
    $response = citlyze_crawler_remote_request('GET', rtrim($settings['endpoint'], '/') . '/api/track/registry', array(
        'timeout' => 10,
        'sslverify' => true,
        'limit_response_size' => 512 * 1024,
        'headers' => array('x-aeo-key-id' => $settings['site_key_id']),
    ));
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        return;
    }
    $body = (string) wp_remote_retrieve_body($response);
    $signature = (string) wp_remote_retrieve_header($response, 'x-aeo-registry-signature');
    $expected = hash_hmac('sha256', "citlyze-registry-1\n" . hash('sha256', $body), $signing_key);
    if ($signature === '' || !hash_equals($expected, strtolower($signature))) {
        return;
    }
    $feed = json_decode($body, true);
    if (!citlyze_crawler_lists_are_safe($feed)) {
        return;
    }
    // Autoloaded (about 10 KB, rewritten once a day): detection reads it on
    // every front-end request, and a separate query per visit would cost more.
    update_option(CITLYZE_CRAWLER_LISTS_OPTION, array('feed' => $feed, 'fetched_at' => time()), true);
}
add_action(CITLYZE_CRAWLER_LISTS_HOOK, 'citlyze_crawler_refresh_lists');

/* -------------------------- Activation, admin --------------------------- */

/**
 * Remove the settings left behind by this plugin's predecessor, which shipped
 * no uninstall.php of its own, create the queue table, and schedule delivery.
 *
 * $network_wide is passed by register_activation_hook. On a network activation
 * page through every subsite exactly as uninstall.php does.
 */
function citlyze_crawler_activate_site() {
    delete_option('aeo_crawler_tracker_settings');
    citlyze_crawler_install_table();
}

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
                citlyze_crawler_activate_site();
                restore_current_blog();
            }
            $citlyze_crawler_offset += $citlyze_crawler_batch;
        } while (count($citlyze_crawler_site_ids) === $citlyze_crawler_batch);
        return;
    }
    citlyze_crawler_activate_site();
}
register_activation_hook(__FILE__, 'citlyze_crawler_activate');

/** Stop scheduled work; queued events stay until reactivation or uninstall. */
function citlyze_crawler_deactivate() {
    wp_clear_scheduled_hook(CITLYZE_CRAWLER_FLUSH_HOOK);
    wp_clear_scheduled_hook(CITLYZE_CRAWLER_LISTS_HOOK);
}
register_deactivation_hook(__FILE__, 'citlyze_crawler_deactivate');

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

    $allowed_headers = array('', 'x-forwarded-for', 'x-real-ip', 'true-client-ip', 'fastly-client-ip');
    $header = isset($input['trusted_ip_header']) ? sanitize_key($input['trusted_ip_header']) : $previous['trusted_ip_header'];
    if (!in_array($header, $allowed_headers, true)) {
        $header = '';
    }
    $proxies_raw = isset($input['trusted_proxies'])
        ? sanitize_textarea_field((string) $input['trusted_proxies'])
        : $previous['trusted_proxies'];
    $proxies = implode("\n", citlyze_crawler_trusted_proxies(array('trusted_proxies' => $proxies_raw)));

    $sanitized = array(
        'endpoint' => $endpoint,
        'site_key_id' => isset($input['site_key_id'])
            ? sanitize_text_field(trim($input['site_key_id']))
            : $previous['site_key_id'],
        'site_key_enc' => $carried_enc,
        'trusted_ip_header' => $header,
        'trusted_proxies' => $proxies,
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

// The admin menu and the plugin-list Settings link live in includes/admin.php.

function citlyze_crawler_privacy_policy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $content = '<p>' . esc_html__(
        'When a known AI crawler or signed agent visits the site, or a visitor arrives from a known AI answer engine, this plugin records the visitor IP address, user agent, requested path, response status, bounded HTTP signature metadata when present, and, for AI referrals, the referrer URL without its query string. For automated visits it also records the query string and, for redirects, where the redirect pointed. These records wait in the site database for at most one day until they are sent to the Citlyze endpoint configured by the site administrator. Citlyze uses IP addresses and signature metadata transiently to verify identity and stores aggregate counts. On plans that include the crawl log, Citlyze also keeps a per-request record of verified crawler and signed agent visits (time, path, sanitized query string, status and redirect target, never an IP address or user agent) for up to 30 days. Raw referrer URLs and signature material are not stored. See the Citlyze privacy policy for details.',
        'citlyze-ai-crawler-tracker'
    ) . '</p>';
    wp_add_privacy_policy_content(
        __('AI Crawler Control by Citlyze', 'citlyze-ai-crawler-tracker'),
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
            echo esc_html__('Signing secret unreadable. Paste it again: tracking is paused until it is replaced.', 'citlyze-ai-crawler-tracker');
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
    // firewall when the real problem is a secret that was never saved or can
    // no longer be read.
    $status = citlyze_crawler_signing_key($settings) !== false ? 'unreachable' : 'no_key';
    if (
        $status !== 'no_key' &&
        !empty($settings['endpoint']) &&
        !empty($settings['site_key_id']) &&
        citlyze_crawler_endpoint_is_allowed($settings['endpoint'])
    ) {
        $body = wp_json_encode(array(
            'collector' => 'wordpress/' . CITLYZE_CRAWLER_VERSION,
            'test' => true,
            'events' => array(array(
                'occurredAt' => floor(microtime(true) * 1000),
                'host' => citlyze_crawler_request_host(),
                'userAgent' => 'citlyze-connection-test/' . CITLYZE_CRAWLER_VERSION,
                'path' => '/citlyze-test',
                'visitorIp' => citlyze_crawler_visitor_ip(),
                'referrer' => '',
                'status' => '200',
                'method' => 'POST',
            )),
        ), JSON_UNESCAPED_SLASHES);
        $signed_request = citlyze_crawler_build_request($settings, $body);
        if ($signed_request !== false) {
            $response = citlyze_crawler_remote_request('POST', rtrim($settings['endpoint'], '/') . '/api/track', array(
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
                } elseif ($code === 400 || $code === 413 || $code === 429 || $code >= 500) {
                    // The tracker answered, so the network is fine. Other
                    // answers, such as a 404, keep 'unreachable': whatever
                    // answered at that address is not the tracker.
                    $status = 'server_error';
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
        admin_url('admin.php')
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
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_ok', __('Connected: signature accepted.', 'citlyze-ai-crawler-tracker'), 'success');
    } elseif ($status === 'rejected') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_rejected', __('Rejected: check the key ID and signing secret.', 'citlyze-ai-crawler-tracker'), 'error');
    } elseif ($status === 'server_error') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_server_error', __('The tracker answered with an error. Try again in a few minutes.', 'citlyze-ai-crawler-tracker'), 'error');
    } elseif ($status === 'unreachable') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_unreachable', __('Unreachable: check the endpoint URL and outbound HTTP access.', 'citlyze-ai-crawler-tracker'), 'error');
    } elseif ($status === 'no_key') {
        add_settings_error(CITLYZE_CRAWLER_OPTION, 'citlyze_crawler_test_no_key', __('No signing secret saved. Paste the secret and save before testing.', 'citlyze-ai-crawler-tracker'), 'error');
    }
}

function citlyze_crawler_queue_size() {
    global $wpdb;
    if (get_option(CITLYZE_CRAWLER_DB_VERSION_OPTION) !== CITLYZE_CRAWLER_DB_VERSION) {
        return 0;
    }
    $table = citlyze_crawler_queue_table();
    return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
    $page_cache = citlyze_crawler_detect_page_cache();
    $state = citlyze_crawler_state();
    $pending = citlyze_crawler_queue_size();
    $errors = array(
        'unreachable' => __('the tracker could not be reached', 'citlyze-ai-crawler-tracker'),
        'rate_limited' => __('the tracker asked to slow down; events are retried', 'citlyze-ai-crawler-tracker'),
        'rejected_key' => __('the tracker rejected the key ID or signing secret', 'citlyze-ai-crawler-tracker'),
        'rejected_batch' => __('the tracker refused a batch as malformed', 'citlyze-ai-crawler-tracker'),
        'server_error' => __('the tracker returned an error; events are retried', 'citlyze-ai-crawler-tracker'),
        'queue_error' => __('this site could not update its event queue; events are retried', 'citlyze-ai-crawler-tracker'),
    );
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('Connect Citlyze', 'citlyze-ai-crawler-tracker'); ?></h1>
        <?php settings_errors(); ?>
        <p><?php echo esc_html__('Connect Citlyze to see which AI crawlers actually visit, confirmed by where each request came from, which AI answers send you visitors, and whether ChatGPT, Gemini and Perplexity cite you. The AI crawler tools in this plugin work without an account.', 'citlyze-ai-crawler-tracker'); ?></p>
        <p><?php echo esc_html__('Paste the tracker URL, key ID, and signing secret from Citlyze → AI Crawlers → Install tracking.', 'citlyze-ai-crawler-tracker'); ?></p>
        <?php if ($page_cache !== '') : ?>
            <div class="notice notice-warning inline"><p><?php
                echo esc_html(sprintf(
                    /* translators: %s: name of the detected page cache, for example wp-rocket. */
                    __('A full-page cache is active (%s). Pages it serves never run WordPress, so crawler visits to them are not counted here. To count them too, add the Citlyze Cloudflare Worker or upload your server logs in Citlyze.', 'citlyze-ai-crawler-tracker'),
                    $page_cache
                ));
            ?></p></div>
        <?php endif; ?>
        <p><?php echo esc_html__('Tracking sees requests that reach WordPress. Redirects done by your web server or CDN, requests your firewall blocks before WordPress loads, and pages served from a full-page cache are not visible to it; the Citlyze Cloudflare Worker or a log upload covers those.', 'citlyze-ai-crawler-tracker'); ?></p>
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
            <h2><?php echo esc_html__('Visitor IP behind a proxy', 'citlyze-ai-crawler-tracker'); ?></h2>
            <p><?php echo esc_html__('Citlyze confirms a crawler by its IP address. Behind Cloudflare this works automatically. Behind another proxy or load balancer, name the header it sets and list its addresses; the header is ignored for requests from anywhere else.', 'citlyze-ai-crawler-tracker'); ?></p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="citlyze_crawler_trusted_ip_header"><?php echo esc_html__('Client IP header', 'citlyze-ai-crawler-tracker'); ?></label></th>
                    <td>
                        <select name="<?php echo esc_attr(CITLYZE_CRAWLER_OPTION); ?>[trusted_ip_header]" id="citlyze_crawler_trusted_ip_header">
                            <?php foreach (array('' => __('None (use the connecting address)', 'citlyze-ai-crawler-tracker'), 'x-forwarded-for' => 'X-Forwarded-For', 'x-real-ip' => 'X-Real-IP', 'true-client-ip' => 'True-Client-IP', 'fastly-client-ip' => 'Fastly-Client-IP') as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['trusted_ip_header'], $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="citlyze_crawler_trusted_proxies"><?php echo esc_html__('Trusted proxy addresses', 'citlyze-ai-crawler-tracker'); ?></label></th>
                    <td>
                        <textarea name="<?php echo esc_attr(CITLYZE_CRAWLER_OPTION); ?>[trusted_proxies]" id="citlyze_crawler_trusted_proxies" rows="3" class="large-text code" placeholder="10.0.0.0/8"><?php echo esc_textarea($settings['trusted_proxies']); ?></textarea>
                        <p class="description"><?php echo esc_html__('One IP address or CIDR range per line, up to 50.', 'citlyze-ai-crawler-tracker'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <hr />
        <h2><?php echo esc_html__('Delivery', 'citlyze-ai-crawler-tracker'); ?></h2>
        <p><?php
            echo esc_html(sprintf(
                /* translators: %d: number of events waiting to be sent. */
                _n('%d event waiting to be sent.', '%d events waiting to be sent.', $pending, 'citlyze-ai-crawler-tracker'),
                $pending
            ));
            if ((int) $state['last_success_at'] > 0) {
                echo ' ' . esc_html(sprintf(
                    /* translators: %s: how long ago, for example "5 mins". */
                    __('Last delivered %s ago.', 'citlyze-ai-crawler-tracker'),
                    human_time_diff((int) $state['last_success_at'])
                ));
            }
            if ($state['last_error'] !== '' && isset($errors[$state['last_error']])) {
                echo ' ' . esc_html(sprintf(
                    /* translators: %s: reason the last delivery failed. */
                    __('Last attempt: %s.', 'citlyze-ai-crawler-tracker'),
                    $errors[$state['last_error']]
                ));
            }
        ?></p>
        <h2><?php echo esc_html__('Connection test', 'citlyze-ai-crawler-tracker'); ?></h2>
        <p><?php echo esc_html__('Send a signed test event. It verifies the connection without adding to crawler totals.', 'citlyze-ai-crawler-tracker'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="citlyze_crawler_test_event" />
            <?php wp_nonce_field('citlyze_crawler_test_event'); ?>
            <?php submit_button(__('Send test event', 'citlyze-ai-crawler-tracker'), 'secondary', 'submit', false); ?>
        </form>
        <?php
        if (function_exists('citlyze_drafts_settings_section')) {
            citlyze_drafts_settings_section();
        }
        citlyze_admin_footer();
        ?>
    </div>
    <?php
}
