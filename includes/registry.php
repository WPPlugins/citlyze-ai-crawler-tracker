<?php
/**
 * Known AI crawlers and the robots.txt tokens that control them, grouped by
 * what blocking them changes:
 *
 * - training: collects content to train AI models. Blocking it affects
 *   future model knowledge, not live answers.
 * - search-index: builds the index AI answers cite. Blocking it removes the
 *   site from those answers.
 * - assistant-fetch: fetches a page when a user asks an assistant about it.
 * - other: mixed or vendor-specific purposes.
 *
 * web_search marks classic search engine crawlers. Blocking one removes the
 * site from that engine's ordinary results, so no preset ever blocks them.
 *
 * Generated list — edits here are replaced on the next release.
 */

if (!defined('ABSPATH')) {
    exit;
}

function citlyze_ai_agents() {
    return array(
        array('id' => 'gptbot', 'name' => 'GPTBot', 'organization' => 'OpenAI', 'category' => 'training', 'tokens' => array('GPTBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'chatgpt-user', 'name' => 'ChatGPT-User', 'organization' => 'OpenAI', 'category' => 'assistant-fetch', 'tokens' => array('ChatGPT-User'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'oai-searchbot', 'name' => 'OAI-SearchBot', 'organization' => 'OpenAI', 'category' => 'search-index', 'tokens' => array('OAI-SearchBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'claudebot', 'name' => 'ClaudeBot', 'organization' => 'Anthropic', 'category' => 'training', 'tokens' => array('ClaudeBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'claude-user', 'name' => 'Claude-User', 'organization' => 'Anthropic', 'category' => 'assistant-fetch', 'tokens' => array('Claude-User'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'claude-searchbot', 'name' => 'Claude-SearchBot', 'organization' => 'Anthropic', 'category' => 'search-index', 'tokens' => array('Claude-SearchBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'anthropic-ai', 'name' => 'anthropic-ai', 'organization' => 'Anthropic', 'category' => 'training', 'tokens' => array('anthropic-ai'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'claude-web', 'name' => 'Claude-Web', 'organization' => 'Anthropic', 'category' => 'training', 'tokens' => array('Claude-Web'), 'robots_only' => true, 'web_search' => false),
        array('id' => 'perplexitybot', 'name' => 'PerplexityBot', 'organization' => 'Perplexity', 'category' => 'search-index', 'tokens' => array('PerplexityBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'perplexity-user', 'name' => 'Perplexity-User', 'organization' => 'Perplexity', 'category' => 'assistant-fetch', 'tokens' => array('Perplexity-User'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'googlebot', 'name' => 'Googlebot', 'organization' => 'Google', 'category' => 'search-index', 'tokens' => array('Googlebot'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'googleother', 'name' => 'GoogleOther', 'organization' => 'Google', 'category' => 'other', 'tokens' => array('GoogleOther'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'google-extended', 'name' => 'Google-Extended', 'organization' => 'Google', 'category' => 'training', 'tokens' => array('Google-Extended'), 'robots_only' => true, 'web_search' => false),
        array('id' => 'google-cloudvertexbot', 'name' => 'Google-CloudVertexBot', 'organization' => 'Google', 'category' => 'other', 'tokens' => array('Google-CloudVertexBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'bingbot', 'name' => 'Bingbot', 'organization' => 'Microsoft', 'category' => 'search-index', 'tokens' => array('bingbot'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'msnbot', 'name' => 'msnbot / MSNBot-Media', 'organization' => 'Microsoft', 'category' => 'search-index', 'tokens' => array('msnbot', 'MSNBot-Media'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'grokbot', 'name' => 'GrokBot', 'organization' => 'xAI', 'category' => 'training', 'tokens' => array('GrokBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'meta-externalagent', 'name' => 'meta-externalagent', 'organization' => 'Meta', 'category' => 'training', 'tokens' => array('meta-externalagent', 'Meta-ExternalAgent'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'meta-externalfetcher', 'name' => 'Meta-ExternalFetcher', 'organization' => 'Meta', 'category' => 'assistant-fetch', 'tokens' => array('Meta-ExternalFetcher'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'facebookbot', 'name' => 'FacebookBot', 'organization' => 'Meta', 'category' => 'training', 'tokens' => array('FacebookBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'applebot', 'name' => 'Applebot', 'organization' => 'Apple', 'category' => 'search-index', 'tokens' => array('Applebot'), 'robots_only' => false, 'robots_fallback' => array('Googlebot'), 'web_search' => true),
        array('id' => 'applebot-extended', 'name' => 'Applebot-Extended', 'organization' => 'Apple', 'category' => 'training', 'tokens' => array('Applebot-Extended'), 'robots_only' => true, 'web_search' => false),
        array('id' => 'amazonbot', 'name' => 'Amazonbot', 'organization' => 'Amazon', 'category' => 'search-index', 'tokens' => array('Amazonbot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'mistralai-user', 'name' => 'MistralAI-User', 'organization' => 'Mistral AI', 'category' => 'assistant-fetch', 'tokens' => array('MistralAI-User', 'MistralAI-User/1.0'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'cohere-ai', 'name' => 'cohere-ai', 'organization' => 'Cohere', 'category' => 'training', 'tokens' => array('cohere-ai'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'cohere-training', 'name' => 'cohere-training-data-crawler', 'organization' => 'Cohere', 'category' => 'training', 'tokens' => array('cohere-training-data-crawler'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'duckassistbot', 'name' => 'DuckAssistBot', 'organization' => 'DuckDuckGo', 'category' => 'assistant-fetch', 'tokens' => array('DuckAssistBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'bytespider', 'name' => 'Bytespider', 'organization' => 'ByteDance', 'category' => 'training', 'tokens' => array('Bytespider', 'ByteSpider'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'baiduspider', 'name' => 'Baiduspider', 'organization' => 'Baidu', 'category' => 'search-index', 'tokens' => array('Baiduspider', 'Baiduspider-render'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'petalbot', 'name' => 'PetalBot', 'organization' => 'Huawei (Petal)', 'category' => 'search-index', 'tokens' => array('PetalBot'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'sogou', 'name' => 'Sogou Spider', 'organization' => 'Sogou (Tencent)', 'category' => 'search-index', 'tokens' => array('Sogou web spider', 'Sogou inst spider', 'Sogou'), 'robots_only' => false, 'web_search' => true),
        array('id' => '360spider', 'name' => '360Spider', 'organization' => 'Qihoo 360', 'category' => 'search-index', 'tokens' => array('360Spider', 'HaoSouSpider'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'yandexbot', 'name' => 'YandexBot', 'organization' => 'Yandex', 'category' => 'search-index', 'tokens' => array('YandexBot', 'YandexAdditional'), 'robots_only' => false, 'web_search' => true),
        array('id' => 'ccbot', 'name' => 'CCBot', 'organization' => 'Common Crawl', 'category' => 'training', 'tokens' => array('CCBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'atlassian-rovo', 'name' => 'Atlassian Rovo crawler', 'organization' => 'Atlassian', 'category' => 'search-index', 'tokens' => array('atlassian-bot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'ai2bot', 'name' => 'AI2Bot', 'organization' => 'Allen Institute for AI', 'category' => 'training', 'tokens' => array('AI2Bot', 'AI2Bot-Dolma'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'youbot', 'name' => 'YouBot', 'organization' => 'You.com', 'category' => 'search-index', 'tokens' => array('YouBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'diffbot', 'name' => 'Diffbot', 'organization' => 'Diffbot', 'category' => 'other', 'tokens' => array('Diffbot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'diffbot-user', 'name' => 'Diffbot-User', 'organization' => 'Diffbot', 'category' => 'assistant-fetch', 'tokens' => array('Diffbot-User'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'timpibot', 'name' => 'Timpibot', 'organization' => 'Timpi', 'category' => 'search-index', 'tokens' => array('Timpibot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'omgili', 'name' => 'Omgilibot (Webz.io)', 'organization' => 'Webz.io', 'category' => 'training', 'tokens' => array('Omgilibot', 'Omgili', 'omgilibot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'imagesiftbot', 'name' => 'ImagesiftBot', 'organization' => 'ImageSift', 'category' => 'other', 'tokens' => array('ImagesiftBot'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'velenpublicwebcrawler', 'name' => 'VelenPublicWebCrawler', 'organization' => 'Velen', 'category' => 'other', 'tokens' => array('VelenPublicWebCrawler'), 'robots_only' => false, 'web_search' => false),
        array('id' => 'naver-yeti', 'name' => 'Yeti', 'organization' => 'Naver', 'category' => 'search-index', 'tokens' => array('Yeti/'), 'robots_only' => false, 'web_search' => true),
    );
}
