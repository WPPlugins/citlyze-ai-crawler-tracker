/* AI Crawler Control by Citlyze. Built from the plugin's TypeScript sources; unminified on purpose. */
"use strict";
(() => {
  var INLINE_TAGS = /* @__PURE__ */ new Set([
    "abbr",
    "b",
    "bdi",
    "bdo",
    "cite",
    "code",
    "data",
    "del",
    "dfn",
    "em",
    "font",
    "i",
    "ins",
    "kbd",
    "mark",
    "q",
    "s",
    "samp",
    "small",
    "span",
    "strike",
    "strong",
    "sub",
    "sup",
    "time",
    "tt",
    "u",
    "var",
    "wbr"
  ]);
  var SKIPPED_TAGS = /* @__PURE__ */ new Set(["script", "style", "noscript", "template"]);
  function visit(node) {
    if (typeof node !== "object" || node === null) return { kind: "skip" };
    if ("ownerDocument" in node) {
      const dom = node;
      if (dom.nodeType === 3 || dom.nodeType === 4) return { kind: "text", text: dom.nodeValue ?? "" };
      if (dom.nodeType === 1) {
        return { kind: "element", name: dom.nodeName.toLowerCase(), children: dom.childNodes };
      }
      if (dom.nodeType === 9 || dom.nodeType === 11) {
        return { kind: "container", name: "", children: dom.childNodes };
      }
      return { kind: "skip" };
    }
    const tree = node;
    if (tree.type === "text") return { kind: "text", text: tree.data ?? "" };
    if (tree.type === "tag" || tree.type === "script" || tree.type === "style") {
      return { kind: "element", name: (tree.name ?? "").toLowerCase(), children: tree.children ?? [] };
    }
    if (tree.type === "root" || tree.type === "cdata") {
      return { kind: "container", name: "", children: tree.children ?? [] };
    }
    return { kind: "skip" };
  }
  var TEXT_BREAK = /* @__PURE__ */ Symbol("text-break");
  function readableText(node) {
    const parts = [];
    const stack = node ? [node] : [];
    while (stack.length > 0) {
      const current = stack.pop();
      if (current === TEXT_BREAK) {
        parts.push(" ");
        continue;
      }
      const seen = visit(current);
      if (seen.kind === "skip") continue;
      if (seen.kind === "text") {
        parts.push(seen.text);
        continue;
      }
      if (SKIPPED_TAGS.has(seen.name)) continue;
      const breaks = seen.kind === "element" && !INLINE_TAGS.has(seen.name);
      if (breaks) stack.push(TEXT_BREAK);
      for (let index = seen.children.length - 1; index >= 0; index -= 1) {
        stack.push(seen.children[index]);
      }
      if (breaks) stack.push(TEXT_BREAK);
    }
    return parts.join("").replace(/\s+/g, " ").trim();
  }

  var ANSWER_MIN_WORDS = 25;
  var ANSWER_MAX_WORDS = 90;
  var CJK_TEXT = /[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}\u3000-\u303f\uff00-\uffef]/gu;
  var CJK_LETTER = /[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}]/gu;
  function words(value) {
    const cjkLetters = value.match(CJK_LETTER)?.length ?? 0;
    if (cjkLetters === 0) return value.split(/\s+/).filter(Boolean).length;
    const rest = value.replace(CJK_TEXT, " ").split(/\s+/).filter((token) => /[\p{L}\p{N}]/u.test(token)).length;
    return rest + Math.ceil(cjkLetters / 2);
  }
  var LD_TYPE_RE = /"@type"\s*:\s*("[^"]*"|\[[^\]]*\])/g;
  function ldTypeValues(jsonText) {
    const types = [];
    for (const match of jsonText.matchAll(LD_TYPE_RE)) {
      for (const value of match[1].matchAll(/"([^"]+)"/g)) {
        types.push(value[1].toLowerCase());
      }
    }
    return types;
  }
  function extractPageFacts(doc) {
    const ldTypes = /* @__PURE__ */ new Set();
    for (const script of doc.querySelectorAll('script[type="application/ld+json"]')) {
      for (const type of ldTypeValues(script.textContent ?? "")) {
        ldTypes.add(type);
      }
    }
    const root = doc.documentElement.cloneNode(true);
    for (const el of root.querySelectorAll("script, style, noscript")) {
      el.remove();
    }
    const h1s = [...root.querySelectorAll("h1")].map((el) => readableText(el)).filter(Boolean);
    const subheadings = [...root.querySelectorAll("h2, h3")].map((el) => readableText(el)).filter(Boolean);
    let answerBlocks = 0;
    let awaitingAnswer = false;
    for (const el of root.querySelectorAll("h2, h3, p")) {
      const tag = el.tagName.toLowerCase();
      if (tag === "h2" || tag === "h3") {
        awaitingAnswer = true;
        continue;
      }
      if (!awaitingAnswer) continue;
      awaitingAnswer = false;
      const count = words(readableText(el));
      if (count >= ANSWER_MIN_WORDS && count <= ANSWER_MAX_WORDS) answerBlocks += 1;
    }
    const title = readableText(root.querySelector("title"));
    const metaContent = (name) => {
      for (const meta of Array.from(root.querySelectorAll("meta"))) {
        if ((meta.getAttribute("name") ?? "").trim().toLowerCase() === name) {
          return meta.getAttribute("content") ?? "";
        }
      }
      return "";
    };
    const metaDescription = metaContent("description").trim();
    const robotsMeta = metaContent("robots").toLowerCase();
    const body = root.querySelector("body");
    return {
      title,
      metaDescription,
      robotsMeta,
      h1s,
      subheadings,
      answerBlocks,
      ldTypes: [...ldTypes],
      tables: root.querySelectorAll("table").length,
      listItems: root.querySelectorAll("ul li, ol li").length,
      wordCount: words(readableText(body))
    };
  }

  var AI_CRAWLER_AGENTS = [
    // ---- OpenAI ----
    {
      id: "gptbot",
      name: "GPTBot",
      organization: "OpenAI",
      organizationDomain: "openai.com",
      category: "training",
      robotsUserAgents: ["GPTBot"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; GPTBot/1.3; +https://openai.com/gptbot"
    },
    {
      id: "chatgpt-user",
      name: "ChatGPT-User",
      organization: "OpenAI",
      organizationDomain: "openai.com",
      category: "assistant-fetch",
      robotsUserAgents: ["ChatGPT-User"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot"
    },
    {
      id: "oai-searchbot",
      name: "OAI-SearchBot",
      organization: "OpenAI",
      organizationDomain: "openai.com",
      category: "search-index",
      robotsUserAgents: ["OAI-SearchBot"],
      requestUserAgent: "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36; compatible; OAI-SearchBot/1.3; +https://openai.com/searchbot"
    },
    // ---- Anthropic ----
    {
      id: "claudebot",
      name: "ClaudeBot",
      organization: "Anthropic",
      organizationDomain: "anthropic.com",
      category: "training",
      robotsUserAgents: ["ClaudeBot"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)"
    },
    {
      id: "claude-user",
      name: "Claude-User",
      organization: "Anthropic",
      organizationDomain: "anthropic.com",
      category: "assistant-fetch",
      robotsUserAgents: ["Claude-User"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-User/1.0; +https://www.anthropic.com)"
    },
    {
      id: "claude-searchbot",
      name: "Claude-SearchBot",
      organization: "Anthropic",
      organizationDomain: "anthropic.com",
      category: "search-index",
      robotsUserAgents: ["Claude-SearchBot"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-SearchBot/1.0; +https://www.anthropic.com)"
    },
    {
      id: "anthropic-ai",
      name: "anthropic-ai",
      organization: "Anthropic",
      organizationDomain: "anthropic.com",
      category: "training",
      robotsUserAgents: ["anthropic-ai"],
      requestUserAgent: "anthropic-ai"
    },
    {
      id: "claude-web",
      name: "Claude-Web",
      organization: "Anthropic",
      organizationDomain: "anthropic.com",
      category: "training",
      robotsUserAgents: ["Claude-Web"],
      robotsOnly: true
    },
    // ---- Perplexity ----
    {
      id: "perplexitybot",
      name: "PerplexityBot",
      organization: "Perplexity",
      organizationDomain: "perplexity.ai",
      category: "search-index",
      robotsUserAgents: ["PerplexityBot"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot"
    },
    {
      id: "perplexity-user",
      name: "Perplexity-User",
      organization: "Perplexity",
      organizationDomain: "perplexity.ai",
      category: "assistant-fetch",
      robotsUserAgents: ["Perplexity-User"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user"
    },
    // ---- Google ----
    {
      id: "googlebot",
      name: "Googlebot",
      organization: "Google",
      organizationDomain: "google.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["Googlebot"],
      requestUserAgent: "Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)"
    },
    {
      id: "googleother",
      name: "GoogleOther",
      organization: "Google",
      organizationDomain: "google.com",
      category: "other",
      robotsUserAgents: ["GoogleOther"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GoogleOther) Chrome/131.0.0.0 Safari/537.36"
    },
    {
      id: "google-extended",
      name: "Google-Extended",
      organization: "Google",
      organizationDomain: "google.com",
      category: "training",
      robotsUserAgents: ["Google-Extended"],
      robotsOnly: true
    },
    {
      id: "google-cloudvertexbot",
      name: "Google-CloudVertexBot",
      organization: "Google",
      organizationDomain: "google.com",
      category: "other",
      robotsUserAgents: ["Google-CloudVertexBot"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Google-CloudVertexBot)"
    },
    // ---- Microsoft ----
    {
      id: "bingbot",
      name: "Bingbot",
      organization: "Microsoft",
      organizationDomain: "microsoft.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["bingbot"],
      requestUserAgent: "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm) Chrome/116.0.1938.76 Safari/537.36"
    },
    {
      id: "msnbot",
      name: "msnbot / MSNBot-Media",
      organization: "Microsoft",
      organizationDomain: "microsoft.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["msnbot", "MSNBot-Media"],
      requestUserAgent: "msnbot/2.0b (+http://search.msn.com/msnbot.htm)"
    },
    // ---- xAI ----
    {
      id: "grokbot",
      name: "GrokBot",
      organization: "xAI",
      organizationDomain: "x.ai",
      category: "training",
      robotsUserAgents: ["GrokBot"],
      requestUserAgent: "GrokBot/1.0"
    },
    // ---- Meta ----
    {
      id: "meta-externalagent",
      name: "meta-externalagent",
      organization: "Meta",
      organizationDomain: "meta.com",
      category: "training",
      robotsUserAgents: ["meta-externalagent", "Meta-ExternalAgent"],
      requestUserAgent: "meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)"
    },
    {
      id: "meta-externalfetcher",
      name: "Meta-ExternalFetcher",
      organization: "Meta",
      organizationDomain: "meta.com",
      category: "assistant-fetch",
      robotsUserAgents: ["Meta-ExternalFetcher"],
      requestUserAgent: "Meta-ExternalFetcher/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)"
    },
    {
      id: "facebookbot",
      name: "FacebookBot",
      organization: "Meta",
      organizationDomain: "meta.com",
      category: "training",
      robotsUserAgents: ["FacebookBot"],
      requestUserAgent: "FacebookBot/1.0"
    },
    // ---- Apple ----
    {
      id: "applebot",
      name: "Applebot",
      organization: "Apple",
      organizationDomain: "apple.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["Applebot"],
      // Apple: "If robots instructions don't mention Applebot but mention
      // Googlebot, the Apple robot will follow Googlebot instructions."
      robotsFallbackTokens: ["Googlebot"],
      requestUserAgent: "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Applebot/0.1"
    },
    {
      id: "applebot-extended",
      name: "Applebot-Extended",
      organization: "Apple",
      organizationDomain: "apple.com",
      category: "training",
      robotsUserAgents: ["Applebot-Extended"],
      robotsOnly: true
    },
    // ---- Amazon ----
    {
      id: "amazonbot",
      name: "Amazonbot",
      organization: "Amazon",
      organizationDomain: "amazon.com",
      category: "search-index",
      robotsUserAgents: ["Amazonbot"],
      requestUserAgent: "Mozilla/5.0 (compatible; Amazonbot/0.1; +https://developer.amazon.com/support/amazonbot)"
    },
    // ---- Mistral ----
    {
      id: "mistralai-user",
      name: "MistralAI-User",
      organization: "Mistral AI",
      organizationDomain: "mistral.ai",
      category: "assistant-fetch",
      robotsUserAgents: ["MistralAI-User", "MistralAI-User/1.0"],
      requestUserAgent: "MistralAI-User/1.0"
    },
    // ---- Cohere ----
    {
      id: "cohere-ai",
      name: "cohere-ai",
      organization: "Cohere",
      organizationDomain: "cohere.com",
      category: "training",
      robotsUserAgents: ["cohere-ai"],
      requestUserAgent: "cohere-ai"
    },
    {
      id: "cohere-training",
      name: "cohere-training-data-crawler",
      organization: "Cohere",
      organizationDomain: "cohere.com",
      category: "training",
      robotsUserAgents: ["cohere-training-data-crawler"],
      requestUserAgent: "cohere-training-data-crawler"
    },
    // ---- DuckDuckGo ----
    {
      id: "duckassistbot",
      name: "DuckAssistBot",
      organization: "DuckDuckGo",
      organizationDomain: "duckduckgo.com",
      category: "assistant-fetch",
      robotsUserAgents: ["DuckAssistBot"],
      requestUserAgent: "DuckAssistBot/1.0; (+http://duckduckgo.com/duckassistbot.html)"
    },
    // ---- ByteDance (China) ----
    {
      id: "bytespider",
      name: "Bytespider",
      organization: "ByteDance",
      organizationDomain: "bytedance.com",
      category: "training",
      robotsUserAgents: ["Bytespider", "ByteSpider"],
      requestUserAgent: "Mozilla/5.0 (compatible; Bytespider; spider-feedback@bytedance.com)"
    },
    // ---- Baidu (China) ----
    {
      id: "baiduspider",
      name: "Baiduspider",
      organization: "Baidu",
      organizationDomain: "baidu.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["Baiduspider", "Baiduspider-render"],
      requestUserAgent: "Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)"
    },
    // ---- Huawei (China) ----
    {
      id: "petalbot",
      name: "PetalBot",
      organization: "Huawei (Petal)",
      organizationDomain: "huawei.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["PetalBot"],
      requestUserAgent: "Mozilla/5.0 (compatible; PetalBot;+https://webmaster.petalsearch.com/site/petalbot)"
    },
    // ---- Sogou (China) ----
    {
      id: "sogou",
      name: "Sogou Spider",
      organization: "Sogou (Tencent)",
      organizationDomain: "sogou.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["Sogou web spider", "Sogou inst spider", "Sogou"],
      requestUserAgent: "Sogou web spider/4.0(+http://www.sogou.com/docs/help/webmasters.htm#07)"
    },
    // ---- Qihoo 360 (China) ----
    {
      id: "360spider",
      name: "360Spider",
      organization: "Qihoo 360",
      organizationDomain: "360.cn",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["360Spider", "HaoSouSpider"],
      requestUserAgent: "Mozilla/5.0 (compatible; 360Spider; http://www.so.com/help/help_3_2.html)"
    },
    // ---- Yandex (Russia) ----
    {
      id: "yandexbot",
      name: "YandexBot",
      organization: "Yandex",
      organizationDomain: "yandex.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["YandexBot", "YandexAdditional"],
      requestUserAgent: "Mozilla/5.0 (compatible; YandexBot/3.0; +http://yandex.com/bots)"
    },
    // ---- Common Crawl (training data corpus) ----
    {
      id: "ccbot",
      name: "CCBot",
      organization: "Common Crawl",
      organizationDomain: "commoncrawl.org",
      category: "training",
      robotsUserAgents: ["CCBot"],
      requestUserAgent: "CCBot/2.0 (https://commoncrawl.org/faq/)"
    },
    // ---- Atlassian ----
    {
      id: "atlassian-rovo",
      name: "Atlassian Rovo crawler",
      organization: "Atlassian",
      organizationDomain: "atlassian.com",
      category: "search-index",
      robotsUserAgents: ["atlassian-bot"],
      requestUserAgent: "atlassian-bot"
    },
    // ---- Allen Institute for AI ----
    {
      id: "ai2bot",
      name: "AI2Bot",
      organization: "Allen Institute for AI",
      organizationDomain: "allenai.org",
      category: "training",
      robotsUserAgents: ["AI2Bot", "AI2Bot-Dolma"],
      requestUserAgent: "Mozilla/5.0 (compatible) AI2Bot (+https://www.allenai.org/crawler)"
    },
    // ---- You.com ----
    {
      id: "youbot",
      name: "YouBot",
      organization: "You.com",
      organizationDomain: "you.com",
      category: "search-index",
      robotsUserAgents: ["YouBot"],
      requestUserAgent: "Mozilla/5.0 (compatible; YouBot (+http://www.you.com))"
    },
    // ---- Diffbot ----
    {
      id: "diffbot",
      name: "Diffbot",
      organization: "Diffbot",
      organizationDomain: "diffbot.com",
      category: "other",
      robotsUserAgents: ["Diffbot"],
      requestUserAgent: "Diffbot/1.0 (+https://www.diffbot.com)"
    },
    {
      id: "diffbot-user",
      name: "Diffbot-User",
      organization: "Diffbot",
      organizationDomain: "diffbot.com",
      category: "assistant-fetch",
      robotsUserAgents: ["Diffbot-User"],
      requestUserAgent: "Diffbot-User/1.0 (+https://www.diffbot.com)"
    },
    // ---- Timpi (decentralized search) ----
    {
      id: "timpibot",
      name: "Timpibot",
      organization: "Timpi",
      organizationDomain: "timpi.io",
      category: "search-index",
      robotsUserAgents: ["Timpibot"],
      requestUserAgent: "Mozilla/5.0 (compatible; Timpibot/0.8; +https://www.timpi.io)"
    },
    // ---- Webz.io ----
    {
      id: "omgili",
      name: "Omgilibot (Webz.io)",
      organization: "Webz.io",
      organizationDomain: "webz.io",
      category: "training",
      robotsUserAgents: ["Omgilibot", "Omgili", "omgilibot"],
      requestUserAgent: "Omgilibot/0.4 +http://www.omgili.com"
    },
    // ---- ImageSift ----
    {
      id: "imagesiftbot",
      name: "ImagesiftBot",
      organization: "ImageSift",
      organizationDomain: "imagesift.com",
      category: "other",
      robotsUserAgents: ["ImagesiftBot"],
      requestUserAgent: "Mozilla/5.0 (compatible; ImagesiftBot; +https://imagesift.com)"
    },
    // ---- Velen / misc AI data brokers ----
    {
      id: "velenpublicwebcrawler",
      name: "VelenPublicWebCrawler",
      organization: "Velen",
      organizationDomain: "velen.io",
      category: "other",
      robotsUserAgents: ["VelenPublicWebCrawler"],
      requestUserAgent: "VelenPublicWebCrawler/1.0 (+https://velen.io)"
    },
    // ---- Naver ----
    // Classified as search-index for the same reason Googlebot and bingbot are:
    // the index it builds feeds an AI answer surface (Naver's Cue:). Curated by
    // hand because the bare word "Yeti" is four letters and also a cryptid and a
    // cooler brand, so the import safety gate rejects it. The trailing slash is
    // what makes the token safe and matches Naver's documented user agent.
    {
      id: "naver-yeti",
      name: "Yeti",
      organization: "Naver",
      organizationDomain: "naver.com",
      category: "search-index",
      webSearch: true,
      robotsUserAgents: ["Yeti/"],
      requestUserAgent: "Mozilla/5.0 (compatible; Yeti/1.1; +http://naver.me/bot)"
    }
  ];
  var FALLBACKS_BY_TOKEN = new Map(
    AI_CRAWLER_AGENTS.flatMap(
      (agent) => agent.robotsFallbackTokens ? agent.robotsUserAgents.map((token) => [token.toLowerCase(), agent.robotsFallbackTokens]) : []
    )
  );
  function robotsProductToken(token) {
    return token.split("/")[0]?.trim() || token;
  }
  function robotsFallbackTokens(token) {
    return FALLBACKS_BY_TOKEN.get(token.toLowerCase()) ?? [];
  }

  function normalizeRobotsPath(value) {
    return value.replace(/%[0-9a-f]{2}/gi, (escape) => escape.toUpperCase()).replace(/[^\x00-\x7F]+/gu, (text) => {
      try {
        return encodeURIComponent(text);
      } catch {
        return text;
      }
    });
  }
  function rulePatternMatches(pathnameWithSearch, pattern) {
    if (!pattern) return true;
    pathnameWithSearch = normalizeRobotsPath(pathnameWithSearch);
    pattern = normalizeRobotsPath(pattern);
    const anchored = pattern.endsWith("$");
    const core = anchored ? pattern.slice(0, -1) : pattern;
    if (!core) return pathnameWithSearch === "";
    if (!core.includes("*")) {
      return anchored ? pathnameWithSearch === core : pathnameWithSearch.startsWith(core);
    }
    const parts = core.split("*").filter(Boolean);
    let cursor = 0;
    if (!core.startsWith("*")) {
      const first = parts.shift();
      if (first && !pathnameWithSearch.startsWith(first)) return false;
      cursor = first?.length ?? 0;
    }
    const tail = anchored && !core.endsWith("*") ? parts.pop() : void 0;
    for (const part of parts) {
      const index = pathnameWithSearch.indexOf(part, cursor);
      if (index < 0) return false;
      cursor = index + part.length;
    }
    if (tail !== void 0) {
      return pathnameWithSearch.endsWith(tail) && pathnameWithSearch.length - tail.length >= cursor;
    }
    if (!anchored || core.endsWith("*")) return true;
    return cursor === pathnameWithSearch.length;
  }

  var counted = (count, word) => `${count} ${word}${count === 1 ? "" : "s"}`;
  var ENGLISH = {
    "crawlerAccess.unreachable": () => "robots.txt did not answer or returned a server error. Crawlers treat that as a full block until it recovers.",
    "crawlerAccess.noneBlocked": () => "No retrieval agents are blocked for this path.",
    "crawlerAccess.noRules": () => "No robots.txt rules found, so nothing is blocked.",
    "crawlerAccess.blocked": (v) => `Blocked in robots.txt: ${v.agents}`,
    "indexable.httpError": (v) => `The page returned HTTP ${v.status}, so engines cannot index it.`,
    "indexable.metaNoindex": () => "This page carries a noindex directive.",
    "indexable.headerNoindex": () => "The X-Robots-Tag response header carries a noindex directive.",
    "indexable.okStatus": (v) => `Reachable and indexable (HTTP ${v.status}).`,
    "indexable.ok": () => "Reachable and indexable.",
    "singleH1.none": () => "No H1 found.",
    "singleH1.many": (v) => `${v.count} H1s found. Use one.`,
    "singleH1.short": () => "The H1 is very short; name the thing and its category.",
    "singleH1.ok": () => "One descriptive H1.",
    "questionHeadings.ratio": (v) => `${v.questions} of ${v.total} subheadings are question-shaped (${Math.round(Number(v.ratio) * 100)}%).`,
    "questionHeadings.none": () => "No H2 or H3 subheadings found.",
    "answerBlocks.count": (v) => `${counted(v.count, "heading")} followed by a ${v.min} to ${v.max} word answer.`,
    "structuredData.found": (v) => `Entity markup found: ${v.types}.`,
    "structuredData.none": () => "No Organization, Product, or Article markup found.",
    "extractableFormats.counts": (v) => `${counted(v.tables, "table")} and ${counted(v.lists, "list item")}.`,
    "extractableFormats.few": () => "No tables and few list items. Comparative facts extract better as tables.",
    "titleAndDescription.noTitle": () => "No title tag.",
    "titleAndDescription.noDescription": () => "No meta description.",
    "titleAndDescription.lengths": (v) => `Title ${v.title} chars, description ${v.description} chars.`,
    "titleAndDescription.short": () => "Title or description is very short.",
    "llmsTxt.found": () => "llms.txt found. No major engine documents reading it, so this is not scored.",
    "llmsTxt.missing": () => "No llms.txt. Not scored: no major engine documents reading it."
  };
  function say(key, values) {
    return { detail: ENGLISH[key](values ?? {}), message: values ? { key, values } : { key } };
  }
  var QUESTION_STARTERS = [
    "how",
    "what",
    "why",
    "when",
    "where",
    "which",
    "who",
    "does",
    "do",
    "is",
    "are",
    "can",
    "should",
    "will"
  ];
  var ENTITY_TYPES = [
    "organization",
    "product",
    "softwareapplication",
    "article",
    "newsarticle",
    "blogposting",
    "localbusiness",
    "person",
    "breadcrumblist"
  ];
  var CONTRACTED_STARTER = /^(?:(how|what|when|where|which|who|why)['’](?:s|re|d|ll|ve)|(is|are)n['’]t)$/;
  function isQuestion(heading) {
    const text = heading.trim().toLowerCase();
    if (!text) return false;
    if (/[?？؟]$/.test(text)) return true;
    const opening = text.split(/\s+/)[0] ?? "";
    const contracted = CONTRACTED_STARTER.exec(opening.replace(/^[^a-z]+|[^a-z]+$/g, ""));
    const first = contracted?.[1] ?? contracted?.[2] ?? opening.replace(/[^a-z]/g, "");
    return QUESTION_STARTERS.includes(first);
  }
  function isBlocked(robots, token, path) {
    const lines = robots.split(/\r?\n/);
    const groups = [];
    let current = null;
    let lastWasAgent = false;
    for (const raw of lines) {
      const line = raw.split("#")[0].trim();
      if (!line) continue;
      const separator = line.indexOf(":");
      if (separator === -1) continue;
      const field = line.slice(0, separator).trim().toLowerCase();
      const value = line.slice(separator + 1).trim();
      if (field === "user-agent") {
        if (!current || !lastWasAgent) {
          current = { agents: [], rules: [] };
          groups.push(current);
        }
        current.agents.push(value.toLowerCase());
        lastWasAgent = true;
        continue;
      }
      if (field === "allow" || field === "disallow") {
        if (!current) continue;
        lastWasAgent = false;
        current.rules.push({ allow: field === "allow", pattern: value });
      }
    }
    const naming = (name) => groups.filter((group) => group.agents.includes(robotsProductToken(name).toLowerCase()));
    let applicable = naming(token);
    for (const fallback of robotsFallbackTokens(token)) {
      if (applicable.length > 0) break;
      applicable = naming(fallback);
    }
    if (applicable.length === 0) applicable = groups.filter((g) => g.agents.includes("*"));
    if (applicable.length === 0) return false;
    let best = null;
    for (const group of applicable) {
      for (const rule of group.rules) {
        if (rule.pattern === "") continue;
        if (!rulePatternMatches(path, rule.pattern)) continue;
        if (!best || rule.pattern.length > best.length || rule.pattern.length === best.length && rule.allow && !best.allow) {
          best = { allow: rule.allow, length: rule.pattern.length };
        }
      }
    }
    return best ? !best.allow : false;
  }
  var RETRIEVAL_TOKENS = AI_CRAWLER_AGENTS.filter(
    (agent) => agent.category === "search-index" || agent.category === "assistant-fetch"
  ).flatMap((agent) => agent.robotsUserAgents);
  function runAeoChecks(input) {
    const { facts, pathname, httpStatus, robotsTxt, llmsTxt } = input;
    const checks = [];
    const robotsText = robotsTxt ?? "";
    const blocked = robotsText ? RETRIEVAL_TOKENS.filter((token) => isBlocked(robotsText, token, pathname)) : [];
    const uniqueBlocked = [...new Set(blocked)];
    if (input.robotsUnreachable && !robotsText) {
      checks.push({
        id: "crawlerAccess",
        status: "fail",
        points: 0,
        max: 25,
        ...say("crawlerAccess.unreachable")
      });
    } else {
      checks.push({
        id: "crawlerAccess",
        status: uniqueBlocked.length === 0 ? "pass" : "fail",
        points: uniqueBlocked.length === 0 ? 25 : 0,
        max: 25,
        ...uniqueBlocked.length === 0 ? say(robotsText.trim() ? "crawlerAccess.noneBlocked" : "crawlerAccess.noRules") : say("crawlerAccess.blocked", { agents: uniqueBlocked.slice(0, 4).join(", ") })
      });
    }
    const headerNoindex = (input.xRobotsTag ?? "").toLowerCase().includes("noindex");
    const metaNoindex = /\b(noindex|none)\b/.test(facts.robotsMeta);
    const errorStatus = httpStatus !== null && httpStatus >= 400;
    const noindex = metaNoindex || headerNoindex || errorStatus;
    checks.push({
      id: "indexable",
      status: noindex ? "fail" : "pass",
      points: noindex ? 0 : 15,
      max: 15,
      ...errorStatus ? say("indexable.httpError", { status: httpStatus ?? 0 }) : metaNoindex ? say("indexable.metaNoindex") : headerNoindex ? say("indexable.headerNoindex") : httpStatus ? say("indexable.okStatus", { status: httpStatus }) : say("indexable.ok")
    });
    const h1s = facts.h1s;
    const h1Ok = h1s.length === 1 && words(h1s[0]) >= 3;
    checks.push({
      id: "singleH1",
      status: h1Ok ? "pass" : h1s.length === 0 ? "fail" : "warn",
      points: h1Ok ? 10 : h1s.length === 0 ? 0 : 5,
      max: 10,
      ...h1s.length === 0 ? say("singleH1.none") : h1s.length > 1 ? say("singleH1.many", { count: h1s.length }) : words(h1s[0]) < 3 ? say("singleH1.short") : say("singleH1.ok")
    });
    const headings = facts.subheadings;
    const questionHeadings = headings.filter(isQuestion);
    const questionRatio = headings.length ? questionHeadings.length / headings.length : 0;
    const questionStatus = questionHeadings.length >= 2 ? "pass" : questionHeadings.length === 1 ? "warn" : "fail";
    checks.push({
      id: "questionHeadings",
      status: questionStatus,
      points: questionStatus === "pass" ? 12 : questionStatus === "warn" ? 6 : 0,
      max: 12,
      ...headings.length ? say("questionHeadings.ratio", { questions: questionHeadings.length, total: headings.length, ratio: Math.round(questionRatio * 100) / 100 }) : say("questionHeadings.none")
    });
    const answerBlocks = facts.answerBlocks;
    const answerStatus = answerBlocks >= 2 ? "pass" : answerBlocks === 1 ? "warn" : "fail";
    checks.push({
      id: "answerBlocks",
      status: answerStatus,
      points: answerStatus === "pass" ? 15 : answerStatus === "warn" ? 7 : 0,
      max: 15,
      ...say("answerBlocks.count", { count: answerBlocks, min: ANSWER_MIN_WORDS, max: ANSWER_MAX_WORDS })
    });
    const entityTypes = facts.ldTypes.filter((type) => ENTITY_TYPES.includes(type));
    checks.push({
      id: "structuredData",
      status: entityTypes.length ? "pass" : "warn",
      points: entityTypes.length ? 10 : 0,
      max: 10,
      ...entityTypes.length ? say("structuredData.found", { types: entityTypes.slice(0, 4).join(", ") }) : say("structuredData.none")
    });
    const { tables, listItems: lists } = facts;
    const formatsOk = tables > 0 || lists >= 3;
    checks.push({
      id: "extractableFormats",
      status: formatsOk ? "pass" : "warn",
      points: formatsOk ? 8 : 0,
      max: 8,
      ...formatsOk ? say("extractableFormats.counts", { tables, lists }) : say("extractableFormats.few")
    });
    const { title, metaDescription: description } = facts;
    const metaOk = title.length >= 15 && description.length >= 50;
    checks.push({
      id: "titleAndDescription",
      status: metaOk ? "pass" : "warn",
      points: metaOk ? 5 : 0,
      max: 5,
      ...!title ? say("titleAndDescription.noTitle") : !description ? say("titleAndDescription.noDescription") : metaOk ? say("titleAndDescription.lengths", { title: title.length, description: description.length }) : say("titleAndDescription.short")
    });
    const hasLlms = Boolean(llmsTxt && llmsTxt.trim().startsWith("#"));
    checks.push({
      id: "llmsTxt",
      status: "info",
      points: 0,
      max: 0,
      ...say(hasLlms ? "llmsTxt.found" : "llmsTxt.missing")
    });
    const max = checks.reduce((sum, check) => sum + check.max, 0);
    const earned = checks.reduce((sum, check) => sum + check.points, 0);
    return {
      score: Math.round(earned / max * 100),
      checks
    };
  }

  var PAGE_HTML_MAX_BYTES = 2 * 1024 * 1024;

  var { __, _n, sprintf } = wp.i18n;

  var CHECK_COPY = {
    crawlerAccess: {
      label: () => __("AI crawler access", "citlyze-ai-crawler-tracker"),
      result: (key, values, context) => {
        switch (key) {
          case "crawlerAccess.unreachable":
            return sprintf(
              __(
                "Your robots.txt fails to load (HTTP %d). Crawlers treat a failing robots.txt as a request to stay away from the whole site until it loads again.",
                "citlyze-ai-crawler-tracker"
              ),
              context.robotsStatus ?? 0
            );
          case "crawlerAccess.blocked":
            return sprintf(
              __("robots.txt blocks these AI crawlers from this page: %s.", "citlyze-ai-crawler-tracker"),
              values.agents
            );
          default:
            return context.robotsTxt ? __("No AI search or assistant crawler is blocked for this page.", "citlyze-ai-crawler-tracker") : __("No robots.txt found, so nothing is blocked.", "citlyze-ai-crawler-tracker");
        }
      },
      fix: () => __(
        "Open Citlyze > AI crawler access to see which rule blocks them and where it comes from.",
        "citlyze-ai-crawler-tracker"
      )
    },
    indexable: {
      label: () => __("Indexable", "citlyze-ai-crawler-tracker"),
      result: (key, values) => {
        switch (key) {
          case "indexable.httpError":
            return sprintf(__("The page answered with HTTP %d.", "citlyze-ai-crawler-tracker"), values.status);
          case "indexable.metaNoindex":
            return __("This page tells search engines not to index it (noindex).", "citlyze-ai-crawler-tracker");
          case "indexable.headerNoindex":
            return __("The server sends a noindex header for this page.", "citlyze-ai-crawler-tracker");
          default:
            return __("Search engines and AI crawlers may index this page.", "citlyze-ai-crawler-tracker");
        }
      },
      fix: () => __("Look for a noindex option in this post's SEO settings.", "citlyze-ai-crawler-tracker")
    },
    singleH1: {
      label: () => __("One clear H1", "citlyze-ai-crawler-tracker"),
      result: (key, values) => {
        switch (key) {
          case "singleH1.none":
            return __("No H1 heading found.", "citlyze-ai-crawler-tracker");
          case "singleH1.many":
            return sprintf(
              // translators: %d: number of H1 headings on the page (two or more).
              _n("%d H1 heading found. Use one.", "%d H1 headings found. Use one.", Number(values.count), "citlyze-ai-crawler-tracker"),
              values.count
            );
          case "singleH1.short":
            return __("The H1 is very short.", "citlyze-ai-crawler-tracker");
          default:
            return __("One descriptive H1.", "citlyze-ai-crawler-tracker");
        }
      },
      fix: () => __(
        "Most themes print the post title as the H1. Keep headings inside the post at H2 and below, and make the title say what the page is about.",
        "citlyze-ai-crawler-tracker"
      )
    },
    questionHeadings: {
      label: () => __("Question-shaped headings", "citlyze-ai-crawler-tracker"),
      result: (key, values) => key === "questionHeadings.none" ? __("No H2 or H3 subheadings.", "citlyze-ai-crawler-tracker") : sprintf(
        __("%1$d of %2$d subheadings are phrased as questions.", "citlyze-ai-crawler-tracker"),
        values.questions,
        values.total
      ),
      fix: () => __(
        'Phrase a few H2s the way people ask, for example "How long does delivery take?"',
        "citlyze-ai-crawler-tracker"
      )
    },
    answerBlocks: {
      label: () => __("Short answers under headings", "citlyze-ai-crawler-tracker"),
      result: (_key, values) => sprintf(
        _n(
          "%1$d heading is followed by a %2$d to %3$d word answer.",
          "%1$d headings are followed by a %2$d to %3$d word answer.",
          Number(values.count),
          "citlyze-ai-crawler-tracker"
        ),
        values.count,
        values.min,
        values.max
      ),
      fix: () => sprintf(
        __(
          "Start sections with a %1$d to %2$d word paragraph that answers the heading, then add detail.",
          "citlyze-ai-crawler-tracker"
        ),
        ANSWER_MIN_WORDS,
        ANSWER_MAX_WORDS
      )
    },
    structuredData: {
      label: () => __("Entity structured data", "citlyze-ai-crawler-tracker"),
      result: (key, values) => key === "structuredData.found" ? sprintf(__("Schema markup found: %s.", "citlyze-ai-crawler-tracker"), values.types) : __("No Organization, Product, Article or similar schema markup found.", "citlyze-ai-crawler-tracker"),
      fix: () => __(
        "Your SEO plugin can add Article and Organization schema; check that it is turned on for this post type.",
        "citlyze-ai-crawler-tracker"
      )
    },
    extractableFormats: {
      label: () => __("Tables and lists", "citlyze-ai-crawler-tracker"),
      result: (key, values) => key === "extractableFormats.counts" ? sprintf(__("Tables: %1$d. List items: %2$d.", "citlyze-ai-crawler-tracker"), values.tables, values.lists) : __("No tables and few list items.", "citlyze-ai-crawler-tracker"),
      fix: () => __(
        "Put comparisons in a table and steps in a list; AI answers quote them more easily than long paragraphs.",
        "citlyze-ai-crawler-tracker"
      )
    },
    titleAndDescription: {
      label: () => __("Title and meta description", "citlyze-ai-crawler-tracker"),
      result: (key, values) => {
        switch (key) {
          case "titleAndDescription.noTitle":
            return __("No title tag.", "citlyze-ai-crawler-tracker");
          case "titleAndDescription.noDescription":
            return __("No meta description.", "citlyze-ai-crawler-tracker");
          case "titleAndDescription.short":
            return __("The title or meta description is very short.", "citlyze-ai-crawler-tracker");
          default:
            return sprintf(
              __("Title %1$d characters, description %2$d characters.", "citlyze-ai-crawler-tracker"),
              values.title,
              values.description
            );
        }
      },
      fix: () => __("Write a meta description for this post in your SEO plugin.", "citlyze-ai-crawler-tracker")
    },
    llmsTxt: {
      label: () => __("llms.txt", "citlyze-ai-crawler-tracker"),
      result: (key) => key === "llmsTxt.found" ? __(
        "llms.txt found. Not scored: no major AI engine documents reading it.",
        "citlyze-ai-crawler-tracker"
      ) : __("No llms.txt. Not scored: no major AI engine documents reading it.", "citlyze-ai-crawler-tracker"),
      fix: () => ""
    }
  };
  function checkLabel(check) {
    return CHECK_COPY[check.id]?.label() ?? check.id;
  }
  function checkResult(check, context) {
    const copy = CHECK_COPY[check.id];
    return copy ? copy.result(check.message.key, check.message.values ?? {}, context) : check.detail;
  }
  function checkFix(check) {
    if (check.status === "pass" || check.status === "info") return "";
    return CHECK_COPY[check.id]?.fix() ?? "";
  }

  var useState = wp.element.useState;
  var useEffect = wp.element.useEffect;
  var useMemo = wp.element.useMemo;
  var useRef = wp.element.useRef;
  function mount(container, node) {
    if (typeof wp.element.createRoot === "function") {
      wp.element.createRoot(container).render(node);
    } else {
      wp.element.render(node, container);
    }
  }

  var CONTEXT_CHARS = 4e3;
  var MAX_ROWS = 3;
  var SUGGESTION_FOR_CHECK = {
    questionHeadings: "question-heading",
    answerBlocks: "short-answer"
  };
  var TEXT_BLOCKS = /* @__PURE__ */ new Set(["core/heading", "core/paragraph", "core/list-item"]);
  function plainText(html) {
    if (!html) return "";
    const doc = new DOMParser().parseFromString(`<!doctype html><html><body>${html}</body></html>`, "text/html");
    return readableText(doc.body);
  }
  function flattenBlocks(blocks) {
    return blocks.flatMap((block) => [
      {
        clientId: block.clientId,
        name: block.name,
        // core/heading leaves the level out of its attributes when it is 2.
        level: block.name === "core/heading" ? Number(block.attributes.level ?? 2) : 0,
        // Rich text is a string, or an object that prints as its HTML.
        text: TEXT_BLOCKS.has(block.name) ? plainText(String(block.attributes.content ?? "")) : ""
      },
      ...flattenBlocks(block.innerBlocks ?? [])
    ]);
  }
  function isSubheading(block) {
    return block.name === "core/heading" && (block.level === 2 || block.level === 3);
  }
  function hasShortAnswer(flat, position) {
    for (const next of flat.slice(position + 1)) {
      if (isSubheading(next)) return false;
      if (next.name === "core/paragraph") {
        const count = words(next.text);
        return count >= ANSWER_MIN_WORDS && count <= ANSWER_MAX_WORDS;
      }
    }
    return false;
  }
  function sectionContext(flat, position) {
    const heading = flat[position];
    const parts = [];
    let length = 0;
    for (const next of flat.slice(position + 1)) {
      if (next.name === "core/heading" && next.level <= heading.level) break;
      if (!next.text) continue;
      parts.push(next.text);
      length += next.text.length + 1;
      if (length >= CONTEXT_CHARS) break;
    }
    return parts.join("\n").slice(0, CONTEXT_CHARS);
  }
  function suggestionCandidates(flat, kind) {
    const candidates = [];
    flat.forEach((block, position) => {
      if (!isSubheading(block) || block.text === "") return;
      if (kind === "question-heading" && isQuestion(block.text)) return;
      if (kind === "short-answer" && hasShortAnswer(flat, position)) return;
      candidates.push({ kind, block, context: sectionContext(flat, position) });
    });
    return candidates;
  }
  function escapeHtml(text) {
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
  }
  function insertionFor(kind, heading, text) {
    const content = escapeHtml(text);
    return kind === "question-heading" ? { type: "update", clientId: heading.clientId, attributes: { content } } : { type: "insert", name: "core/paragraph", attributes: { content }, index: heading.index + 1, rootClientId: heading.rootClientId };
  }
  function insertedAfter(inserted, content) {
    if (!inserted || content === (inserted.after ?? inserted.before)) return inserted;
    return inserted.after === null ? { ...inserted, after: content } : null;
  }

  var { Button, Spinner } = wp.components;
  var boot = window.citlyzeEditor;
  var CONTENT_CHECKS = ["questionHeadings", "answerBlocks", "extractableFormats"];
  var TIMEOUT_MS = 2e4;
  async function readWithin(url, init, read) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);
    try {
      return await read(await fetch(url, { ...init, cache: "no-store", signal: controller.signal }));
    } finally {
      clearTimeout(timer);
    }
  }
  async function fetchFile(url) {
    try {
      return await readWithin(url, { credentials: "omit" }, async (response) => ({
        text: response.ok ? await response.text() : null,
        status: response.status
      }));
    } catch {
      return { text: null, status: null };
    }
  }
  async function scorePage(target) {
    const { response, html } = await readWithin(
      target.url,
      { credentials: target.preview ? "same-origin" : "omit", redirect: "follow" },
      async (answer) => ({ response: answer, html: await answer.text() })
    );
    const doc = new DOMParser().parseFromString(html, "text/html");
    doc.getElementById("wpadminbar")?.remove();
    let facts = extractPageFacts(doc);
    let xRobotsTag = response.headers.get("x-robots-tag");
    if (target.preview) {
      facts = { ...facts, robotsMeta: facts.robotsMeta.replace(/noindex/g, "") };
      xRobotsTag = null;
    }
    const [robots, llms] = await Promise.all([fetchFile(boot.robotsUrl), fetchFile(boot.llmsUrl)]);
    const robotsTxt = robots.text;
    const robotsUnreachable = robots.status !== null && robots.status >= 500;
    const result = runAeoChecks({
      facts,
      pathname: target.pathname,
      httpStatus: response.status,
      xRobotsTag,
      robotsTxt,
      robotsUnreachable,
      llmsTxt: llms.text
    });
    return { result, context: { robotsTxt, robotsStatus: robots.status }, preview: target.preview, url: target.url };
  }
  function contentChecks(content) {
    const doc = new DOMParser().parseFromString(`<!doctype html><html><body>${content}</body></html>`, "text/html");
    const facts = extractPageFacts(doc);
    const { checks } = runAeoChecks({ facts, pathname: "/", httpStatus: null, robotsTxt: null, llmsTxt: null });
    return { checks: checks.filter((check) => CONTENT_CHECKS.includes(check.id)), context: { robotsTxt: null } };
  }
  function crawledPath(permalink, previewLink = "") {
    try {
      const url = new URL(permalink || previewLink, window.location.href);
      return `${url.pathname || "/"}${permalink ? url.search : ""}`;
    } catch {
      return "/";
    }
  }
  function CheckList({
    checks,
    context,
    extra
  }) {
    return /* @__PURE__ */ wp.element.createElement("ul", { className: "citlyze-checks" }, checks.map((check) => {
      const fix = checkFix(check);
      return /* @__PURE__ */ wp.element.createElement("li", { key: check.id }, /* @__PURE__ */ wp.element.createElement("span", { className: `citlyze-check-dot is-${check.status}`, "aria-hidden": "true" }), /* @__PURE__ */ wp.element.createElement("span", null, /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-check-label" }, checkLabel(check)), /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, checkResult(check, context)), fix ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, fix) : null, fix && check.id === "crawlerAccess" && boot.accessUrl ? /* @__PURE__ */ wp.element.createElement("a", { className: "citlyze-muted", href: boot.accessUrl }, __("Open AI crawler access", "citlyze-ai-crawler-tracker")) : null, extra ? extra(check) : null));
    }));
  }
  function ScoreView({ score, onRecheck, busy }) {
    const scored = score.result.checks.filter((check) => check.max > 0);
    const info = score.result.checks.filter((check) => check.max === 0);
    return /* @__PURE__ */ wp.element.createElement("div", null, /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-readiness-score" }, /* @__PURE__ */ wp.element.createElement("strong", null, score.result.score), /* @__PURE__ */ wp.element.createElement("span", null, __("out of 100", "citlyze-ai-crawler-tracker"))), /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, score.preview ? __(
      "Scored from the draft preview. WordPress marks previews noindex; that is ignored here.",
      "citlyze-ai-crawler-tracker"
    ) : __("Scored from the published page, as crawlers receive it.", "citlyze-ai-crawler-tracker"), score.preview ? ` ${__("A noindex set for this post is not checked until it is published.", "citlyze-ai-crawler-tracker")}` : null), /* @__PURE__ */ wp.element.createElement(CheckList, { checks: scored, context: score.context }), /* @__PURE__ */ wp.element.createElement(CheckList, { checks: info, context: score.context }), /* @__PURE__ */ wp.element.createElement(RecheckButton, { onRecheck, busy }));
  }
  function RecheckButton({ onRecheck, busy }) {
    return /* @__PURE__ */ wp.element.createElement(Button, { variant: "secondary", onClick: onRecheck, isBusy: busy, disabled: busy }, __("Check again", "citlyze-ai-crawler-tracker"));
  }
  function UpsellLine() {
    return /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __("Want to know whether ChatGPT and Perplexity actually cite this page?", "citlyze-ai-crawler-tracker"), " ", /* @__PURE__ */ wp.element.createElement("a", { href: boot.learnMoreUrl, target: "_blank", rel: "noopener noreferrer" }, __("See Citlyze", "citlyze-ai-crawler-tracker")));
  }
  function useEditorSnapshot() {
    return wp.data.useSelect((select) => {
      const editor = select("core/editor");
      return {
        content: String(editor.getEditedPostContent() ?? ""),
        status: String(editor.getEditedPostAttribute("status") ?? ""),
        permalink: String(editor.getPermalink?.() ?? ""),
        previewLink: String(editor.getEditedPostPreviewLink?.() ?? ""),
        saving: Boolean(editor.isSavingPost()),
        autosaving: Boolean(editor.isAutosavingPost())
      };
    }, []);
  }
  function useDebounced(value, delay) {
    const [debounced, setDebounced] = useState(value);
    useEffect(() => {
      const timer = window.setTimeout(() => setDebounced(value), delay);
      return () => window.clearTimeout(timer);
    }, [value, delay]);
    return debounced;
  }
  function usePageScore(snapshot) {
    const [score, setScore] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [run, setRun] = useState(0);
    const wasSaving = useRef(false);
    useEffect(() => {
      if (wasSaving.current && !snapshot.saving && !snapshot.autosaving) {
        setRun((count) => count + 1);
      }
      wasSaving.current = snapshot.saving && !snapshot.autosaving;
    }, [snapshot.saving, snapshot.autosaving]);
    const published = snapshot.status === "publish";
    const target = published ? { url: snapshot.permalink, preview: false, pathname: crawledPath(snapshot.permalink) } : snapshot.previewLink && snapshot.status !== "auto-draft" ? { url: snapshot.previewLink, preview: true, pathname: crawledPath(snapshot.permalink, snapshot.previewLink) } : null;
    useEffect(() => {
      if (!target || !target.url) return;
      let cancelled = false;
      setBusy(true);
      setError("");
      scorePage(target).then((next) => {
        if (!cancelled) setScore(next);
      }).catch(() => {
        if (!cancelled) setError(__("The page could not be loaded for scoring.", "citlyze-ai-crawler-tracker"));
      }).finally(() => {
        if (!cancelled) setBusy(false);
      });
      return () => {
        cancelled = true;
      };
    }, [run, target?.url]);
    return { score, busy, error, recheck: () => setRun((count) => count + 1), hasTarget: Boolean(target) };
  }
  function suggestLabel(kind) {
    return kind === "question-heading" ? __("Suggest a question", "citlyze-ai-crawler-tracker") : __("Draft a short answer", "citlyze-ai-crawler-tracker");
  }
  function insertSuggestion(candidate, text) {
    const store = wp.data.select("core/block-editor");
    const index = Number(store.getBlockIndex(candidate.block.clientId));
    if (index < 0) return false;
    const insertion = insertionFor(
      candidate.kind,
      { clientId: candidate.block.clientId, index, rootClientId: store.getBlockRootClientId(candidate.block.clientId) || null },
      text
    );
    const editor = wp.data.dispatch("core/block-editor");
    if (insertion.type === "update") {
      editor.updateBlockAttributes(insertion.clientId, insertion.attributes);
    } else {
      editor.insertBlocks(
        wp.blocks.createBlock(insertion.name, insertion.attributes),
        insertion.index,
        insertion.rootClientId ?? void 0,
        false
      );
    }
    return true;
  }
  function SuggestionRow({
    candidate,
    postId,
    onInserted
  }) {
    const [state, setState] = useState({ status: "idle" });
    const ask = async () => {
      setState({ status: "loading" });
      try {
        const result = await wp.apiFetch({
          path: "/citlyze/v1/editor-suggest",
          method: "POST",
          data: { post_id: postId, kind: candidate.kind, heading: candidate.block.text, context: candidate.context }
        });
        setState({ status: "ready", text: result.text, words: result.words });
      } catch (caught) {
        const message = caught?.message;
        setState({ status: "error", message: message || __("No suggestion this time. Try again.", "citlyze-ai-crawler-tracker") });
      }
    };
    const heading = candidate.block.text.length > 80 ? `${candidate.block.text.slice(0, 79)}…` : candidate.block.text;
    return /* @__PURE__ */ wp.element.createElement("li", { className: "citlyze-suggest-row" }, /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-suggest-heading" }, candidate.kind === "question-heading" ? sprintf(__("Heading: %s", "citlyze-ai-crawler-tracker"), heading) : sprintf(__("Under: %s", "citlyze-ai-crawler-tracker"), heading)), state.status === "idle" ? /* @__PURE__ */ wp.element.createElement(Button, { variant: "link", onClick: () => void ask() }, suggestLabel(candidate.kind)) : null, state.status === "loading" ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-loading" }, /* @__PURE__ */ wp.element.createElement(Spinner, null), " ", __("Writing a suggestion…", "citlyze-ai-crawler-tracker")) : null, state.status === "ready" ? /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-suggestion" }, /* @__PURE__ */ wp.element.createElement("p", null, state.text), candidate.kind === "short-answer" ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, sprintf(_n("%d word", "%d words", state.words, "citlyze-ai-crawler-tracker"), state.words)) : null, /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-suggest-actions" }, /* @__PURE__ */ wp.element.createElement(
      Button,
      {
        variant: "primary",
        size: "small",
        onClick: () => {
          if (insertSuggestion(candidate, state.text)) onInserted(candidate);
          else {
            setState({
              status: "error",
              message: __("That heading is no longer in the post.", "citlyze-ai-crawler-tracker")
            });
          }
        }
      },
      __("Insert", "citlyze-ai-crawler-tracker")
    ), /* @__PURE__ */ wp.element.createElement(Button, { variant: "tertiary", size: "small", onClick: () => void ask() }, __("Try again", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement(Button, { variant: "tertiary", size: "small", onClick: () => setState({ status: "idle" }) }, __("Dismiss", "citlyze-ai-crawler-tracker")))) : null, state.status === "error" ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-suggest-error" }, /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, state.message), /* @__PURE__ */ wp.element.createElement(Button, { variant: "link", onClick: () => void ask() }, __("Try again", "citlyze-ai-crawler-tracker"))) : null);
  }
  function Suggestions({
    kind,
    insertedId,
    onInserted
  }) {
    const blocks = wp.data.useSelect((select) => select("core/block-editor").getBlocks(), []);
    const postId = wp.data.useSelect((select) => Number(select("core/editor").getCurrentPostId()), []);
    const settled = useDebounced(blocks, 800);
    const open = useMemo(() => suggestionCandidates(flattenBlocks(settled), kind), [settled, kind]);
    const candidates = open.filter((candidate) => candidate.block.clientId !== insertedId);
    if (candidates.length === 0 || !postId) return null;
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-suggestions" }, /* @__PURE__ */ wp.element.createElement("ul", null, candidates.slice(0, MAX_ROWS).map((candidate) => /* @__PURE__ */ wp.element.createElement(
      SuggestionRow,
      {
        key: `${kind}:${candidate.block.clientId}`,
        candidate,
        postId,
        onInserted
      }
    ))), candidates.length > MAX_ROWS ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, sprintf(
      _n("%d more heading after these.", "%d more headings after these.", candidates.length - MAX_ROWS, "citlyze-ai-crawler-tracker"),
      candidates.length - MAX_ROWS
    )) : null);
  }
  function ContentSection({ content }) {
    const debounced = useDebounced(content, 800);
    const [live, setLive] = useState(null);
    const [inserted, setInserted] = useState(null);
    useEffect(() => {
      setLive(contentChecks(debounced));
    }, [debounced]);
    useEffect(() => {
      setInserted((current) => insertedAfter(current, content));
    }, [content, inserted]);
    if (!live) return null;
    const suggestionsFor = (check) => {
      const kind = SUGGESTION_FOR_CHECK[check.id];
      if (!boot.aiSuggest || !kind) return null;
      const done = inserted?.kind === kind ? inserted : null;
      return /* @__PURE__ */ wp.element.createElement(wp.element.Fragment, null, done ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, __("Inserted. Undo takes it back out.", "citlyze-ai-crawler-tracker")) : null, check.status === "pass" ? null : /* @__PURE__ */ wp.element.createElement(
        Suggestions,
        {
          kind,
          insertedId: done ? done.clientId : null,
          onInserted: ({ block }) => setInserted({ kind, clientId: block.clientId, before: content, after: null })
        }
      ));
    };
    return /* @__PURE__ */ wp.element.createElement("div", null, /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-check-label" }, __("As you write", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement(CheckList, { checks: live.checks, context: live.context, extra: suggestionsFor }), boot.aiSuggest && live.checks.some((check) => SUGGESTION_FOR_CHECK[check.id] && check.status !== "pass") ? /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __(
      "Suggestions are written by the AI provider set up in WordPress, from a heading and the text under it. Nothing changes until you click Insert.",
      "citlyze-ai-crawler-tracker"
    )) : null);
  }
  function PageScoreState({ score, busy, error, recheck, hasTarget }) {
    if (!hasTarget) {
      return /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __("Save a draft to score the full page.", "citlyze-ai-crawler-tracker"));
    }
    if (busy && !score) {
      return /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-loading" }, /* @__PURE__ */ wp.element.createElement(Spinner, null), " ", __("Scoring the page…", "citlyze-ai-crawler-tracker"));
    }
    if (error) {
      return /* @__PURE__ */ wp.element.createElement("div", null, /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, error), /* @__PURE__ */ wp.element.createElement(RecheckButton, { onRecheck: recheck, busy }));
    }
    return score ? /* @__PURE__ */ wp.element.createElement(ScoreView, { score, onRecheck: recheck, busy }) : null;
  }
  function ReadinessPanelBody() {
    const snapshot = useEditorSnapshot();
    const pageScore = usePageScore(snapshot);
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-readiness" }, /* @__PURE__ */ wp.element.createElement(ContentSection, { content: snapshot.content }), /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-check-label" }, __("Page score", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement(PageScoreState, { ...pageScore }), /* @__PURE__ */ wp.element.createElement(UpsellLine, null));
  }
  function PrePublishSummary() {
    const snapshot = useEditorSnapshot();
    const live = contentChecks(snapshot.content);
    const passing = live.checks.filter((check) => check.status === "pass").length;
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-readiness" }, /* @__PURE__ */ wp.element.createElement("p", null, sprintf(
      __("%1$d of %2$d content checks pass for AI answers.", "citlyze-ai-crawler-tracker"),
      passing,
      live.checks.length
    )), /* @__PURE__ */ wp.element.createElement(CheckList, { checks: live.checks.filter((check) => check.status !== "pass"), context: live.context }));
  }
  function registerBlockEditorPanels() {
    const editorPackage = wp.editor && wp.editor.PluginDocumentSettingPanel ? wp.editor : wp.editPost ? wp.editPost : null;
    if (!editorPackage || !wp.plugins?.registerPlugin) return false;
    const DocumentPanel = editorPackage.PluginDocumentSettingPanel;
    const PrePublishPanel = editorPackage.PluginPrePublishPanel;
    wp.plugins.registerPlugin("citlyze-ai-readiness", {
      icon: null,
      render: () => /* @__PURE__ */ wp.element.createElement(wp.element.Fragment, null, DocumentPanel ? /* @__PURE__ */ wp.element.createElement(DocumentPanel, { name: "citlyze-ai-readiness", title: __("AI readiness", "citlyze-ai-crawler-tracker") }, /* @__PURE__ */ wp.element.createElement(ReadinessPanelBody, null)) : null, PrePublishPanel ? /* @__PURE__ */ wp.element.createElement(PrePublishPanel, { title: __("AI readiness", "citlyze-ai-crawler-tracker"), initialOpen: true }, /* @__PURE__ */ wp.element.createElement(PrePublishSummary, null)) : null)
    });
    return true;
  }
  function ClassicBox({ url, preview }) {
    const [score, setScore] = useState(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const check = () => {
      setBusy(true);
      setError("");
      scorePage({ url, preview, pathname: preview ? crawledPath("", url) : crawledPath(url) }).then(setScore).catch(() => setError(__("The page could not be loaded for scoring.", "citlyze-ai-crawler-tracker"))).finally(() => setBusy(false));
    };
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-readiness" }, score ? /* @__PURE__ */ wp.element.createElement(ScoreView, { score, onRecheck: check, busy }) : /* @__PURE__ */ wp.element.createElement("div", null, /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __(
      "Score this page for AI answers: crawler access, structure and markup, as crawlers receive the page.",
      "citlyze-ai-crawler-tracker"
    )), /* @__PURE__ */ wp.element.createElement(Button, { variant: "secondary", onClick: check, isBusy: busy, disabled: busy }, __("Check this page", "citlyze-ai-crawler-tracker"))), error ? /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, error) : null, /* @__PURE__ */ wp.element.createElement(UpsellLine, null));
  }
  var classic = document.getElementById("citlyze-ai-readiness-classic");
  if (classic) {
    const url = classic.getAttribute("data-url") ?? "";
    if (url) {
      mount(classic, /* @__PURE__ */ wp.element.createElement(ClassicBox, { url, preview: classic.getAttribute("data-preview") === "1" }));
    }
  } else {
    registerBlockEditorPanels();
  }
})();
