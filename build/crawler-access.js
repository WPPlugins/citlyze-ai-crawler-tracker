/* AI Crawler Control by Citlyze. Built from the plugin's TypeScript sources; unminified on purpose. */
"use strict";
(() => {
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
  function robotsFallbackTokens(token) {
    return FALLBACKS_BY_TOKEN.get(token.toLowerCase()) ?? [];
  }

  function stripComment(line) {
    const hashIndex = line.indexOf("#");
    return (hashIndex >= 0 ? line.slice(0, hashIndex) : line).trim();
  }
  function splitDirective(line) {
    const match = line.match(/^([^:]+):(.*)$/);
    if (!match) return null;
    return {
      key: match[1].trim().toLowerCase(),
      value: match[2].trim()
    };
  }
  function parseRobotsTxt(content) {
    const groups = [];
    const sitemaps = [];
    let current = null;
    let seenRules = false;
    let order = 0;
    for (const rawLine of content.split(/\r?\n/)) {
      const line = stripComment(rawLine);
      if (!line) continue;
      const directive = splitDirective(line);
      if (!directive) continue;
      if (directive.key === "sitemap" && directive.value) {
        sitemaps.push(directive.value);
        continue;
      }
      if (directive.key === "user-agent") {
        if (!current || seenRules) {
          if (current && (current.agents.length > 0 || current.rules.length > 0)) {
            groups.push(current);
          }
          current = { agents: [], rules: [] };
          seenRules = false;
        }
        current.agents.push(directive.value.toLowerCase());
        continue;
      }
      if (!current) continue;
      if (directive.key === "allow" || directive.key === "disallow") {
        current.rules.push({
          directive: directive.key,
          path: directive.value,
          order
        });
        seenRules = true;
        order += 1;
      }
    }
    if (current && (current.agents.length > 0 || current.rules.length > 0)) {
      groups.push(current);
    }
    return { groups, sitemaps };
  }
  function agentMatches(groupAgent, userAgent) {
    if (groupAgent === "*") return true;
    return userAgent.toLowerCase().includes(groupAgent.toLowerCase());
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
  function pathSpecificity(path) {
    return path.replaceAll("*", "").replace(/\$$/, "").length;
  }
  function namingGroups(robots, userAgent) {
    const normalized = userAgent.toLowerCase();
    const named = robots.groups.map((group) => {
      const lengths = group.agents.filter((agent) => agent !== "*" && agentMatches(agent, normalized)).map((agent) => agent.length);
      return { group, length: Math.max(0, ...lengths) };
    }).filter((entry) => entry.length > 0);
    const longest = Math.max(0, ...named.map((entry) => entry.length));
    return {
      longest,
      groups: named.filter((entry) => entry.length === longest).map((entry) => entry.group)
    };
  }
  function evaluateRobots(robots, targetUrl, userAgent, robotsAvailable, fallbackTokens = robotsFallbackTokens(userAgent)) {
    if (!robotsAvailable) {
      return {
        allowed: true,
        source: "missing",
        userAgent
      };
    }
    if (!robots || robots.groups.length === 0) {
      return {
        allowed: true,
        source: "none",
        userAgent
      };
    }
    const parsedUrl = new URL(targetUrl);
    const targetPath = `${parsedUrl.pathname || "/"}${parsedUrl.search}`;
    let source = "specific";
    let fallbackToken;
    let selectedGroups = namingGroups(robots, userAgent).groups;
    if (selectedGroups.length === 0) {
      for (const candidate of fallbackTokens) {
        const named = namingGroups(robots, candidate).groups;
        if (named.length > 0) {
          selectedGroups = named;
          source = "fallback";
          fallbackToken = candidate.toLowerCase();
          break;
        }
      }
    }
    if (selectedGroups.length === 0) {
      selectedGroups = robots.groups.filter((group) => group.agents.includes("*"));
      source = "wildcard";
    }
    if (selectedGroups.length === 0) {
      return {
        allowed: true,
        source: "none",
        userAgent
      };
    }
    const decided = { source, ...fallbackToken ? { fallbackToken } : {} };
    const candidateRules = selectedGroups.flatMap((group) => group.rules);
    const matchedRules = candidateRules.filter((rule) => rulePatternMatches(targetPath, rule.path)).sort((a, b) => {
      const specificity = pathSpecificity(b.path) - pathSpecificity(a.path);
      if (specificity !== 0) return specificity;
      if (a.directive !== b.directive) return a.directive === "allow" ? -1 : 1;
      return a.order - b.order;
    });
    const match = matchedRules[0];
    if (!match || match.directive === "disallow" && match.path === "") {
      return {
        allowed: true,
        ...decided,
        userAgent
      };
    }
    return {
      allowed: match.directive === "allow",
      ...decided,
      userAgent,
      directive: match.directive,
      path: match.path
    };
  }

  var RETRIEVAL_TOKENS = AI_CRAWLER_AGENTS.filter(
    (agent) => agent.category === "search-index" || agent.category === "assistant-fetch"
  ).flatMap((agent) => agent.robotsUserAgents);

  function evaluateBotAccess(robotsTxt, targetUrl) {
    const available = robotsTxt !== null;
    const parsed = available ? parseRobotsTxt(robotsTxt) : null;
    return AI_CRAWLER_AGENTS.map((agent) => {
      const matches = agent.robotsUserAgents.map(
        (token) => evaluateRobots(parsed, targetUrl, token, available)
      );
      const blockingMatch = matches.find((match) => !match.allowed);
      return {
        agent,
        allowed: !blockingMatch,
        // Falls back to an allowed row if a registry agent ever ships an empty
        // robotsUserAgents list; every current entry has at least one token.
        match: blockingMatch ?? matches[0] ?? { allowed: true, source: "none", userAgent: agent.name }
      };
    });
  }

  var PAGE_HTML_MAX_BYTES = 2 * 1024 * 1024;

  var CLOUDFLARE_BEGIN = /^#\s*BEGIN Cloudflare Managed content\s*$/im;
  var CLOUDFLARE_END = /^#\s*END Cloudflare Managed content\s*$/im;
  function splitCloudflare(text) {
    const begin = CLOUDFLARE_BEGIN.exec(text);
    if (!begin) return { block: null, rest: text };
    const from = text.slice(begin.index);
    const end = CLOUDFLARE_END.exec(from);
    return {
      block: end ? from.slice(0, end.index) : from,
      rest: text.slice(0, begin.index) + (end ? from.slice(end.index + end[0].length) : "")
    };
  }
  function groupsOf(text) {
    const firstDirective = text.split(/\r?\n/).map((line) => line.split("#")[0].trim()).find((line) => line.includes(":"));
    const normalized = firstDirective && !/^user-agent\s*:/i.test(firstDirective) && !/^sitemap\s*:/i.test(firstDirective) ? `User-agent: *
${text}` : text;
    return parseRobotsTxt(normalized).groups;
  }
  function sourcesForMatch(match, sources) {
    if (!match.directive || match.path === void 0) return [];
    const token = (match.source === "fallback" && match.fallbackToken ? match.fallbackToken : match.userAgent).toLowerCase();
    const found = sources.filter(
      (source) => groupsOf(source.text).some((group) => {
        const agentMatches2 = match.source === "wildcard" ? group.agents.includes("*") : group.agents.some((agent) => agent !== "*" && token.includes(agent));
        return agentMatches2 && group.rules.some((rule) => rule.directive === match.directive && rule.path === match.path);
      })
    );
    const inside = found.filter((source) => source.kind !== "external");
    return inside.length > 0 ? inside : found;
  }
  function normalize(text) {
    return text.split(/\r?\n/).map((line) => line.trimEnd()).join("\n").trim();
  }
  function findRun(lines, target) {
    if (!target) return -1;
    const wanted = target.split("\n");
    for (let start = 0; start + wanted.length <= lines.length; start += 1) {
      if (wanted.every((line, offset) => lines[start + offset].trimEnd() === line)) return start;
    }
    return -1;
  }
  var FAILING_ROBOTS = "User-agent: *\nDisallow: /\n";
  function analyzeSources(input) {
    const base = input.physical.exists ? [{ kind: "file", name: "robots.txt", text: input.physical.content }] : input.wordpress;
    const expected = input.physical.exists ? input.physical.content : input.virtualRobots;
    const webPage = input.served !== null && /^\s*</.test(input.served);
    if (input.served === null || webPage) {
      if (input.status !== null && input.status >= 500) {
        return {
          evaluated: FAILING_ROBOTS,
          sources: [{ kind: "unreachable", name: "", text: FAILING_ROBOTS }],
          changedOutside: false,
          cloudflareManaged: false,
          reachability: "failing",
          printed: ""
        };
      }
      if (webPage || input.status !== null && input.status >= 400) {
        return { evaluated: "", sources: [], changedOutside: false, cloudflareManaged: false, reachability: "missing", printed: "" };
      }
      return { evaluated: expected, sources: base, changedOutside: false, cloudflareManaged: false, reachability: "unknown", printed: "" };
    }
    const served = input.served;
    const sources = [...base];
    let changedOutside = normalize(served) !== normalize(expected);
    let printed = "";
    const printers = input.printers ?? [];
    if (changedOutside && !input.physical.exists && printers.length > 0) {
      const lines = served.split(/\r?\n/);
      const target = normalize(expected);
      for (let k = 1; k < lines.length; k += 1) {
        if (normalize(lines.slice(k).join("\n")) === target) {
          printed = lines.slice(0, k).join("\n");
          changedOutside = false;
          break;
        }
      }
      const start = changedOutside ? findRun(lines, target) : -1;
      const ahead = start >= 0 ? lines.slice(0, start).join("\n") : printed || served;
      const text = splitCloudflare(ahead).rest;
      if (text.trim() !== "") {
        const names = printers.map((printer) => printer.name).filter(Boolean).join(", ");
        sources.push(
          printers.length === 1 ? { kind: printers[0].kind, name: printers[0].name, text } : { kind: "printers", name: names, text }
        );
      }
    }
    const managed = splitCloudflare(served).block;
    const cloudflareManaged = managed !== null;
    if (managed !== null) {
      sources.push({ kind: "cloudflare", name: "Cloudflare", text: managed });
    }
    if (changedOutside) {
      sources.push({ kind: "external", name: "", text: served });
    }
    return { evaluated: served, sources, changedOutside, cloudflareManaged, reachability: "ok", printed };
  }

  var { __, _n, sprintf } = wp.i18n;

  var GROUP_ORDER = ["ai-search", "assistant", "training", "other", "web-search"];
  function groupOf(agent) {
    if (agent.webSearch) return "web-search";
    if (agent.category === "search-index") return "ai-search";
    if (agent.category === "assistant-fetch") return "assistant";
    if (agent.category === "training") return "training";
    return "other";
  }
  function groupTitle(group) {
    switch (group) {
      case "ai-search":
        return __("AI search", "citlyze-ai-crawler-tracker");
      case "assistant":
        return __("AI assistants", "citlyze-ai-crawler-tracker");
      case "training":
        return __("AI training", "citlyze-ai-crawler-tracker");
      case "other":
        return __("Other AI crawlers", "citlyze-ai-crawler-tracker");
      case "web-search":
        return __("Search engines", "citlyze-ai-crawler-tracker");
    }
  }
  function groupDescription(group) {
    switch (group) {
      case "ai-search":
        return __(
          "Build the indexes that ChatGPT search, Perplexity, Claude and other AI answers cite. Blocking them removes you from those answers.",
          "citlyze-ai-crawler-tracker"
        );
      case "assistant":
        return __(
          "Fetch a page when someone asks an AI assistant about it. Blocking them stops assistants from reading or citing the page.",
          "citlyze-ai-crawler-tracker"
        );
      case "training":
        return __(
          "Collect content to train AI models. Blocking them keeps your content out of future training; it does not remove you from AI answers.",
          "citlyze-ai-crawler-tracker"
        );
      case "other":
        return __("Crawlers with mixed or vendor-specific uses.", "citlyze-ai-crawler-tracker");
      case "web-search":
        return __(
          "Google, Bing and other search engines. Blocking them removes you from ordinary search results, so this page never blocks them.",
          "citlyze-ai-crawler-tracker"
        );
    }
  }
  function sourceLabel(source) {
    switch (source.kind) {
      case "core":
        return __("WordPress", "citlyze-ai-crawler-tracker");
      case "plugin":
        return sprintf(__("the %s plugin", "citlyze-ai-crawler-tracker"), source.name);
      case "theme":
        return sprintf(__("the %s theme", "citlyze-ai-crawler-tracker"), source.name);
      case "mu-plugin":
        return sprintf(__("the must-use plugin %s", "citlyze-ai-crawler-tracker"), source.name);
      case "dropin":
        return sprintf(__("the drop-in %s", "citlyze-ai-crawler-tracker"), source.name);
      case "citlyze":
        return __("your AI crawler rules on this page", "citlyze-ai-crawler-tracker");
      case "file":
        return __("the robots.txt file on your server", "citlyze-ai-crawler-tracker");
      case "cloudflare":
        return __("Cloudflare's managed robots.txt", "citlyze-ai-crawler-tracker");
      case "external":
        return __("your server or CDN, outside WordPress", "citlyze-ai-crawler-tracker");
      case "printers":
        return sprintf(__("output printed by %s", "citlyze-ai-crawler-tracker"), source.name);
      case "unreachable":
        return __("a robots.txt that fails to load", "citlyze-ai-crawler-tracker");
      case "unknown":
        return source.name ? sprintf(__("custom code in %s", "citlyze-ai-crawler-tracker"), source.name) : __("custom code", "citlyze-ai-crawler-tracker");
    }
  }

  var MAX_SECTIONS = 20;
  var MAX_SECTION_LENGTH = 200;
  function normalizeSectionPath(path) {
    return path.trim().replace(/[^\x00-\x7F]/gu, (character) => {
      try {
        return encodeURIComponent(character);
      } catch {
        return character;
      }
    });
  }
  function sectionPathError(path) {
    if (path === "" || path[0] !== "/") return "slash";
    const bare = path.replaceAll("*", "");
    if ((bare === "/" || bare === "/$") && path !== "/$") return "whole-site";
    if (path.length > MAX_SECTION_LENGTH) return "length";
    if (!/^\/[A-Za-z0-9\-._~!$&'()*+,;=:@%/?]*$/.test(path) || /%(?![0-9A-Fa-f]{2})/.test(path)) return "characters";
    if (path.slice(0, -1).includes("$")) return "dollar";
    return null;
  }
  function sectionErrors(sections) {
    const seen = /* @__PURE__ */ new Set();
    return sections.map((section) => {
      const path = normalizeSectionPath(section.path);
      if (path === "") return null;
      const error = sectionPathError(path);
      if (error) return error;
      if (seen.has(path)) return "duplicate";
      seen.add(path);
      return null;
    });
  }
  function sectionsPayload(sections) {
    return sections.map((section) => ({ path: normalizeSectionPath(section.path), scope: section.scope })).filter((section) => section.path !== "");
  }
  function validSections(sections) {
    const errors = sectionErrors(sections);
    return sectionsPayload(sections.filter((_section, index) => errors[index] === null));
  }
  function sectionSample(path) {
    return path.replace(/\$$/, "").replaceAll("*", "x");
  }
  function limitedSections(robots, homeUrl, sections) {
    const limited = /* @__PURE__ */ new Map();
    const origin = new URL(homeUrl).origin;
    for (const section of sections) {
      let url;
      try {
        url = new URL(`${origin}${sectionSample(section.path)}`).href;
      } catch {
        continue;
      }
      for (const row of evaluateBotAccess(robots, url)) {
        if (row.allowed) continue;
        limited.set(row.agent.id, [...limited.get(row.agent.id) ?? [], { path: section.path, row }]);
      }
    }
    return limited;
  }

  var ANSWER_GROUNDING_IDS = /* @__PURE__ */ new Set(["google-extended"]);
  function blockedIds(policy, agents = AI_CRAWLER_AGENTS) {
    return agents.filter((agent) => {
      if (agent.webSearch) return false;
      if (policy.mode === "block-training") {
        return agent.category === "training" && (policy.block_grounding || !ANSWER_GROUNDING_IDS.has(agent.id));
      }
      if (policy.mode === "block-ai") return true;
      if (policy.mode === "custom") return policy.blocked.includes(agent.id);
      return false;
    }).map((agent) => agent.id);
  }
  function contentSignal(policy, agents = AI_CRAWLER_AGENTS) {
    if (!policy.content_signal) return "";
    const blocked = new Set(blockedIds(policy, agents));
    const eligible = agents.filter((agent) => !agent.webSearch);
    const training = eligible.filter((agent) => agent.category === "training" && !ANSWER_GROUNDING_IDS.has(agent.id));
    const answers = eligible.filter(
      (agent) => agent.category === "search-index" || agent.category === "assistant-fetch"
    );
    const signals = [];
    if (training.every((agent) => blocked.has(agent.id))) signals.push("ai-train=no");
    if (answers.length > 0 && answers.every((agent) => blocked.has(agent.id))) signals.push("ai-input=no");
    return signals.length > 0 ? `search=yes, ${signals.join(", ")}` : "";
  }
  function customFrom(policy, agents = AI_CRAWLER_AGENTS) {
    return { ...policy, mode: "custom", blocked: blockedIds(policy, agents) };
  }
  function sameSections(a = [], b = []) {
    const left = sectionsPayload(a);
    const right = sectionsPayload(b);
    return left.length === right.length && left.every((section, index) => section.path === right[index].path && section.scope === right[index].scope);
  }
  function samePolicy(a, b) {
    if (a.mode !== b.mode || a.content_signal !== b.content_signal) return false;
    if (!sameSections(a.sections, b.sections)) return false;
    if (a.mode === "block-training") return a.block_grounding === b.block_grounding;
    if (a.mode !== "custom") return true;
    const left = [...a.blocked].sort();
    const right = [...b.blocked].sort();
    return left.length === right.length && left.every((id, index) => id === right[index]);
  }

  async function copyText(text, shown) {
    const clipboard = typeof navigator === "undefined" ? void 0 : navigator.clipboard;
    if (clipboard && typeof clipboard.writeText === "function") {
      try {
        await clipboard.writeText(text);
        return "copied";
      } catch {
      }
    }
    try {
      const selection = shown?.ownerDocument.defaultView?.getSelection();
      if (!shown || !selection) return "selected";
      selection.selectAllChildren(shown);
      if (shown.ownerDocument.execCommand("copy")) {
        selection.removeAllRanges();
        return "copied";
      }
    } catch {
    }
    return "selected";
  }

  var useState = wp.element.useState;
  var useEffect = wp.element.useEffect;
  var useMemo = wp.element.useMemo;
  var useRef = wp.element.useRef;
  function mount(container2, node) {
    if (typeof wp.element.createRoot === "function") {
      wp.element.createRoot(container2).render(node);
    } else {
      wp.element.render(node, container2);
    }
  }

  var { Button, CheckboxControl, Notice, RadioControl, SelectControl, Spinner, TextControl, ToggleControl } = wp.components;
  var SLOW_MS = 5e3;
  var TIMEOUT_MS = 2e4;
  var boot = window.citlyzeCrawlerAccess;
  async function loadServed(url) {
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), TIMEOUT_MS);
    const started = performance.now();
    const elapsed = () => Math.round(performance.now() - started);
    try {
      const response = await fetch(url, {
        cache: "no-store",
        credentials: "omit",
        redirect: "follow",
        signal: controller.signal
      });
      const text = response.ok ? await response.text() : null;
      return { text, status: response.status, failed: false, timedOut: false, ms: elapsed() };
    } catch {
      return { text: null, status: null, failed: true, timedOut: controller.signal.aborted, ms: elapsed() };
    } finally {
      window.clearTimeout(timer);
    }
  }
  function policyPayload(policy, preview = false) {
    const payload = {
      mode: policy.mode,
      blocked: policy.blocked,
      content_signal: policy.content_signal,
      block_grounding: policy.block_grounding
    };
    if (!boot.sections) return payload;
    const sections = policy.sections ?? [];
    return { ...payload, sections: preview ? validSections(sections) : sectionsPayload(sections) };
  }
  function StatusPill({ allowed, limited = false }) {
    if (allowed && limited) {
      return /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-pill is-limited" }, __("Limited", "citlyze-ai-crawler-tracker"));
    }
    return /* @__PURE__ */ wp.element.createElement("span", { className: `citlyze-pill ${allowed ? "is-allowed" : "is-blocked"}` }, allowed ? __("Allowed", "citlyze-ai-crawler-tracker") : __("Blocked", "citlyze-ai-crawler-tracker"));
  }
  function blockReason(row, analysis) {
    const match = row.match;
    const rule = match.path !== void 0 ? `Disallow: ${match.path === "" ? "" : match.path}` : "";
    const sources = sourcesForMatch(match, analysis.sources);
    if (sources.length === 0) {
      return sprintf(__("Blocked by the rule %s.", "citlyze-ai-crawler-tracker"), rule);
    }
    const names = sources.map(sourceLabel).join(", ");
    return match.source === "wildcard" ? sprintf(__("Blocked for every crawler by %1$s (%2$s).", "citlyze-ai-crawler-tracker"), names, rule) : sprintf(__("Blocked by %1$s (%2$s).", "citlyze-ai-crawler-tracker"), names, rule);
  }
  function limitedReason(entries, analysis) {
    const paths = entries.map((entry) => entry.path).join(", ");
    const labels = /* @__PURE__ */ new Set();
    for (const entry of entries) {
      for (const source of sourcesForMatch(entry.row.match, analysis.sources)) labels.add(sourceLabel(source));
    }
    return labels.size > 0 ? sprintf(__("Blocked from %1$s by %2$s.", "citlyze-ai-crawler-tracker"), paths, [...labels].join(", ")) : sprintf(__("Blocked from %s.", "citlyze-ai-crawler-tracker"), paths);
  }
  function CrawlerTable({
    rows,
    analysis,
    limited
  }) {
    const grouped = GROUP_ORDER.map((group) => ({
      group,
      rows: rows.filter((row) => groupOf(row.agent) === group)
    })).filter((entry) => entry.rows.length > 0);
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-groups" }, grouped.map(({ group, rows: groupRows }) => {
      const allowed = groupRows.filter((row) => row.allowed).length;
      return /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-group", key: group }, /* @__PURE__ */ wp.element.createElement("h3", null, groupTitle(group), " ", /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-count" }, sprintf(__("%1$d of %2$d allowed", "citlyze-ai-crawler-tracker"), allowed, groupRows.length))), /* @__PURE__ */ wp.element.createElement("p", { className: "description" }, groupDescription(group)), /* @__PURE__ */ wp.element.createElement("table", { className: "widefat striped citlyze-table" }, /* @__PURE__ */ wp.element.createElement("tbody", null, groupRows.map((row) => /* @__PURE__ */ wp.element.createElement("tr", { key: row.agent.id }, /* @__PURE__ */ wp.element.createElement("td", { className: "citlyze-agent" }, /* @__PURE__ */ wp.element.createElement("strong", null, row.agent.name), /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, row.agent.organization)), /* @__PURE__ */ wp.element.createElement("td", { className: "citlyze-status" }, /* @__PURE__ */ wp.element.createElement(StatusPill, { allowed: row.allowed, limited: limited.has(row.agent.id) })), /* @__PURE__ */ wp.element.createElement("td", { className: "citlyze-reason" }, row.allowed ? limited.has(row.agent.id) ? limitedReason(limited.get(row.agent.id) ?? [], analysis) : "" : blockReason(row, analysis), row.agent.robotsOnly ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, __(
        "A robots.txt control only; no crawler visits under this name.",
        "citlyze-ai-crawler-tracker"
      )) : null, row.agent.id === "google-extended" ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, __(
        "Controls whether Gemini uses your content for training and for grounding answers in the Gemini app and Vertex AI. It does not affect Google Search, AI Overviews or AI Mode.",
        "citlyze-ai-crawler-tracker"
      )) : null))))));
    }));
  }
  function Summary({ rows }) {
    const count = (groups) => {
      const inGroups = rows.filter((row) => groups.includes(groupOf(row.agent)));
      return { allowed: inGroups.filter((row) => row.allowed).length, total: inGroups.length };
    };
    const answers = count(["ai-search", "assistant"]);
    const training = count(["training"]);
    const search = count(["web-search"]);
    const tiles = [
      {
        label: __("AI search and assistants", "citlyze-ai-crawler-tracker"),
        value: answers,
        warn: answers.allowed < answers.total
      },
      { label: __("AI training", "citlyze-ai-crawler-tracker"), value: training, warn: false },
      {
        label: __("Search engines", "citlyze-ai-crawler-tracker"),
        value: search,
        warn: search.allowed < search.total
      }
    ];
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-summary" }, tiles.map((tile) => /* @__PURE__ */ wp.element.createElement("div", { className: `citlyze-tile ${tile.warn ? "is-warn" : ""}`, key: tile.label }, /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-tile-value" }, sprintf(__("%1$d of %2$d", "citlyze-ai-crawler-tracker"), tile.value.allowed, tile.value.total)), /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-tile-label" }, tile.label), /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, __("allowed", "citlyze-ai-crawler-tracker")))));
  }
  function CopyBlock({ text }) {
    const [copied, setCopied] = useState("no");
    const shown = useRef(null);
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-copy" }, /* @__PURE__ */ wp.element.createElement("pre", { ref: shown }, text), /* @__PURE__ */ wp.element.createElement(
      Button,
      {
        variant: "secondary",
        onClick: () => {
          void copyText(text, shown.current).then((result) => setCopied(result === "copied" ? "yes" : "by-hand"));
        }
      },
      copied === "yes" ? __("Copied", "citlyze-ai-crawler-tracker") : __("Copy rules", "citlyze-ai-crawler-tracker")
    ), copied === "by-hand" ? /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted", role: "status" }, __(
      "Your browser blocked copying. Select the rules above and press Ctrl+C, or Cmd+C on a Mac.",
      "citlyze-ai-crawler-tracker"
    )) : null);
  }
  function Findings({
    state,
    served,
    analysis,
    rows
  }) {
    const d = state.diagnosis;
    const items = [];
    if (d.discouraged) {
      items.push({
        key: "discouraged",
        status: "error",
        body: /* @__PURE__ */ wp.element.createElement("span", null, __(
          "Search engine visibility is turned off. WordPress asks every search engine and AI crawler not to index this site. Turn it back on under Settings > Reading when the site is ready.",
          "citlyze-ai-crawler-tracker"
        ), " ", /* @__PURE__ */ wp.element.createElement("a", { href: "options-reading.php" }, __("Open Reading settings", "citlyze-ai-crawler-tracker")))
      });
    }
    if (d.physical_file.exists) {
      items.push({
        key: "physical",
        status: "warning",
        body: __(
          "A robots.txt file on your server replaces the one WordPress generates, so plugins, including this one, cannot change it. The results below read that file. To apply the rules you choose here, copy them into it.",
          "citlyze-ai-crawler-tracker"
        )
      });
    }
    if (d.home_in_subfolder) {
      items.push({
        key: "subfolder",
        status: "warning",
        body: __(
          "WordPress runs in a subfolder, so the robots.txt at your domain root is not served by WordPress. Copy the rules you choose here into that file.",
          "citlyze-ai-crawler-tracker"
        )
      });
    }
    if (d.subdirectory_subsite) {
      items.push({
        key: "subsite",
        status: "info",
        body: __(
          "On this network only the main site serves robots.txt. Manage AI crawler rules from the main site.",
          "citlyze-ai-crawler-tracker"
        )
      });
    }
    if (served.timedOut) {
      items.push({
        key: "timeout",
        status: "error",
        body: sprintf(
          __(
            "Your robots.txt did not answer within %d seconds, so the results below use what WordPress would serve. Crawlers only wait so long for this file, and a slow one can keep them away. A plugin that writes robots.txt, or a security plugin, may be slowing it down.",
            "citlyze-ai-crawler-tracker"
          ),
          TIMEOUT_MS / 1e3
        )
      });
    } else if (served.text !== null && served.ms > SLOW_MS) {
      items.push({
        key: "slow",
        status: "warning",
        body: sprintf(
          __(
            "Your robots.txt took %d seconds to load. Crawlers only wait so long for this file. A plugin that writes robots.txt, or a security plugin, may be slowing it down.",
            "citlyze-ai-crawler-tracker"
          ),
          Math.round(served.ms / 1e3)
        )
      });
    }
    const plainPermalinks = !d.permalinks && !d.physical_file.exists && !d.home_in_subfolder;
    if (plainPermalinks) {
      items.push({
        key: "permalinks",
        status: "warning",
        body: /* @__PURE__ */ wp.element.createElement("span", null, __(
          "This site uses plain permalinks, and WordPress only serves robots.txt when a permalink structure is set. Until you choose one, crawlers get no robots.txt from WordPress and the rules on this page do not reach them.",
          "citlyze-ai-crawler-tracker"
        ), " ", /* @__PURE__ */ wp.element.createElement("a", { href: "options-permalink.php" }, __("Open Permalink settings", "citlyze-ai-crawler-tracker")))
      });
    }
    if (analysis.reachability === "missing" && !plainPermalinks) {
      items.push({
        key: "missing",
        status: "warning",
        body: served.status !== null && served.status < 400 ? __(
          "Your robots.txt address returns a web page instead of a robots.txt file. Crawlers find no rules in it and read everything, so none of the rules WordPress would serve, including any you set here, reach them.",
          "citlyze-ai-crawler-tracker"
        ) : sprintf(
          __(
            "Your robots.txt answered with HTTP %d. Crawlers treat a missing robots.txt as permission to read everything, so none of the rules WordPress would serve, including any you set here, reach them.",
            "citlyze-ai-crawler-tracker"
          ),
          served.status ?? 0
        )
      });
    } else if (analysis.reachability === "failing") {
      items.push({
        key: "failing",
        status: "error",
        body: sprintf(
          __(
            "Your robots.txt fails to load (HTTP %d). Crawlers treat a failing robots.txt as a request to stay away from the whole site until it loads again.",
            "citlyze-ai-crawler-tracker"
          ),
          served.status ?? 0
        )
      });
    } else if (analysis.reachability === "unknown" && !served.timedOut) {
      items.push({
        key: "unknown",
        status: "warning",
        body: __(
          "This screen could not load your robots.txt from the browser, so the results below use what WordPress would serve.",
          "citlyze-ai-crawler-tracker"
        )
      });
    }
    if (analysis.cloudflareManaged) {
      items.push({
        key: "cloudflare-managed",
        status: "warning",
        body: __(
          "Cloudflare's managed robots.txt is on. Cloudflare adds its own AI crawler rules in front of yours before visitors receive the file.",
          "citlyze-ai-crawler-tracker"
        )
      });
    } else if (analysis.changedOutside) {
      const printers = d.printers.map((printer) => printer.name).filter(Boolean);
      items.push({
        key: "changed",
        status: "warning",
        body: printers.length ? sprintf(
          __(
            "The robots.txt visitors receive differs from the rules WordPress generates. %s prints its own robots.txt output, and your server, a cache or a CDN can change the file too.",
            "citlyze-ai-crawler-tracker"
          ),
          printers.join(", ")
        ) : __(
          "The robots.txt visitors receive differs from what WordPress generates. Your server, a cache or a CDN changes it on the way out.",
          "citlyze-ai-crawler-tracker"
        )
      });
    }
    for (const source of d.sources.filter((entry) => entry.replaced && entry.kind !== "core")) {
      items.push({
        key: `replaced-${source.kind}-${source.name}`,
        status: "info",
        // The source opens the sentence, and its label starts lowercase ("the … plugin").
        body: sprintf(
          __("%s rewrites the robots.txt WordPress generates.", "citlyze-ai-crawler-tracker"),
          sourceLabel(source).replace(/^./u, (first) => first.toLocaleUpperCase())
        )
      });
    }
    const sourceNames = (blocked) => {
      const labels = /* @__PURE__ */ new Set();
      for (const row of blocked) {
        for (const source of sourcesForMatch(row.match, analysis.sources)) labels.add(sourceLabel(source));
      }
      return labels.size > 0 ? [...labels].join(", ") : __("a rule in your robots.txt", "citlyze-ai-crawler-tracker");
    };
    const failing = analysis.reachability === "failing";
    const blockedSearch = rows.filter((row) => !row.allowed && groupOf(row.agent) === "web-search");
    if (blockedSearch.length > 0 && !failing) {
      items.push({
        key: "search-blocked",
        status: "error",
        body: sprintf(
          _n(
            "%1$d search engine is blocked (%2$s), which removes your site from its ordinary search results, not just from AI answers. The rule comes from %3$s.",
            "%1$d search engines are blocked (%2$s), which removes your site from their ordinary search results, not just from AI answers. The rules come from %3$s.",
            blockedSearch.length,
            "citlyze-ai-crawler-tracker"
          ),
          blockedSearch.length,
          blockedSearch.map((row) => row.agent.name).join(", "),
          sourceNames(blockedSearch)
        )
      });
    }
    const blockedAnswers = rows.filter(
      (row) => !row.allowed && ["ai-search", "assistant"].includes(groupOf(row.agent))
    );
    const blockedByOthers = blockedAnswers.filter(
      (row) => sourcesForMatch(row.match, analysis.sources).every((source) => source.kind !== "citlyze")
    );
    if (blockedByOthers.length > 0 && !failing) {
      items.push({
        key: "answers-blocked",
        status: "warning",
        body: sprintf(
          _n(
            "%1$d AI search or assistant crawler is blocked by %2$s. It cannot read your site to cite it in AI answers.",
            "%1$d AI search and assistant crawlers are blocked by %2$s. They cannot read your site to cite it in AI answers.",
            blockedByOthers.length,
            "citlyze-ai-crawler-tracker"
          ),
          blockedByOthers.length,
          sourceNames(blockedByOthers)
        )
      });
    }
    for (const host of d.host) {
      items.push({ key: `host-${host.id}`, status: "info", body: host.note });
    }
    for (const plugin of d.plugins) {
      items.push({ key: `plugin-${plugin.slug}`, status: "info", body: plugin.note });
    }
    if (items.length === 0) {
      return /* @__PURE__ */ wp.element.createElement(Notice, { status: "success", isDismissible: false }, __("Nothing on this site is getting in AI crawlers' way.", "citlyze-ai-crawler-tracker"));
    }
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-findings" }, items.map((item) => /* @__PURE__ */ wp.element.createElement(Notice, { key: item.key, status: item.status, isDismissible: false }, item.body)));
  }
  function groundingNote() {
    return __(
      "Blocking it also keeps your pages out of Gemini app answers. It has no effect on Google Search.",
      "citlyze-ai-crawler-tracker"
    );
  }
  function modeHelp(mode, hasSections) {
    switch (mode) {
      case "off":
        return hasSections ? __("Add nothing for the whole site. The rules for parts of your site below still apply.", "citlyze-ai-crawler-tracker") : __("Add nothing. Your robots.txt stays as it is.", "citlyze-ai-crawler-tracker");
      case "block-training":
        return __(
          "Keeps AI training crawlers out while ChatGPT search, Perplexity and other AI answers can still read and cite you.",
          "citlyze-ai-crawler-tracker"
        );
      case "block-ai":
        return __(
          "Blocks every AI crawler, which also removes you from AI answers. Google, Bing and other search engines are never blocked here.",
          "citlyze-ai-crawler-tracker"
        );
      case "custom":
        return __("Choose crawlers one by one.", "citlyze-ai-crawler-tracker");
    }
  }
  function PolicyEditor({
    state,
    printed,
    served,
    onSaved
  }) {
    const [draft, setDraft] = useState(state.policy);
    const [preview, setPreview] = useState(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const dirty = !samePolicy(draft, state.policy);
    const draftBlocked = useMemo(() => new Set(blockedIds(draft)), [draft]);
    const sectionsInvalid = boot.sections ? sectionErrors(draft.sections ?? []).some(Boolean) : false;
    const sectionsKey = JSON.stringify(boot.sections ? validSections(draft.sections ?? []) : []);
    useEffect(() => {
      setDraft(state.policy);
    }, [
      state.policy.mode,
      state.policy.content_signal,
      state.policy.block_grounding,
      state.policy.blocked.join(","),
      JSON.stringify(state.policy.sections ?? [])
    ]);
    useEffect(() => {
      let cancelled = false;
      const timer = window.setTimeout(() => {
        wp.apiFetch({ path: "/citlyze/v1/crawler-policy/preview", method: "POST", data: policyPayload(draft, true) }).then((result) => {
          if (!cancelled) setPreview(result);
        }).catch(() => {
          if (!cancelled) setPreview(null);
        });
      }, 300);
      return () => {
        cancelled = true;
        window.clearTimeout(timer);
      };
    }, [draft.mode, draft.content_signal, draft.block_grounding, draft.blocked.join(","), sectionsKey]);
    const previewCounts = useMemo(() => {
      if (!preview) return null;
      const text = printed ? `${printed}
${preview.virtual_robots}` : preview.virtual_robots;
      const rows = evaluateBotAccess(text, state.home_url);
      const answers = rows.filter((row) => ["ai-search", "assistant"].includes(groupOf(row.agent)));
      const training = rows.filter((row) => groupOf(row.agent) === "training");
      return {
        answers: answers.filter((row) => row.allowed).length,
        answersTotal: answers.length,
        training: training.filter((row) => row.allowed).length,
        trainingTotal: training.length
      };
    }, [preview, printed, state.home_url]);
    const save = async (path, data) => {
      setSaving(true);
      setError("");
      try {
        const next = await wp.apiFetch({ path, method: "POST", data });
        onSaved(next);
      } catch (caught) {
        const message = caught?.message;
        setError(message || __("The rules could not be saved.", "citlyze-ai-crawler-tracker"));
      } finally {
        setSaving(false);
      }
    };
    const setMode = (mode) => {
      setDraft(mode === "custom" ? customFrom(draft) : { ...draft, mode });
    };
    const toggleAgent = (agent, checked) => {
      const base = draft.mode === "custom" ? draft : customFrom(draft);
      const blocked = checked ? [.../* @__PURE__ */ new Set([...base.blocked, agent.id])] : base.blocked.filter((id) => id !== agent.id);
      setDraft({ ...base, blocked });
    };
    const fixedFile = state.diagnosis.physical_file.exists || state.diagnosis.home_in_subfolder;
    const unservedRules = !fixedFile && !state.diagnosis.permalinks;
    const blockStart = state.block.split("\n")[0];
    const replacedRules = !fixedFile && !unservedRules && served !== null && blockStart !== "" && !served.includes(blockStart);
    const signal = contentSignal({ ...draft, content_signal: true });
    return /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card citlyze-policy" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("Your AI crawler rules", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("p", { className: "description" }, __(
      "Rules are added to the end of your robots.txt inside a marked block, after anything other plugins write. Crawlers you allow keep following your existing rules.",
      "citlyze-ai-crawler-tracker"
    )), boot.sections ? /* @__PURE__ */ wp.element.createElement("h3", null, __("The whole site", "citlyze-ai-crawler-tracker")) : null, /* @__PURE__ */ wp.element.createElement(
      RadioControl,
      {
        selected: draft.mode,
        onChange: (value) => setMode(value),
        options: [
          { label: __("Don't add rules", "citlyze-ai-crawler-tracker"), value: "off" },
          { label: __("Block AI training, stay in AI search", "citlyze-ai-crawler-tracker"), value: "block-training" },
          { label: __("Block all AI crawlers", "citlyze-ai-crawler-tracker"), value: "block-ai" },
          { label: __("Custom", "citlyze-ai-crawler-tracker"), value: "custom" }
        ]
      }
    ), /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-help" }, modeHelp(draft.mode, sectionsPayload(draft.sections ?? []).length > 0)), draft.mode === "block-training" ? /* @__PURE__ */ wp.element.createElement(
      CheckboxControl,
      {
        className: "citlyze-grounding",
        label: __("Also block Google-Extended", "citlyze-ai-crawler-tracker"),
        help: groundingNote(),
        checked: draft.block_grounding,
        onChange: (checked) => setDraft({ ...draft, block_grounding: checked }),
        __nextHasNoMarginBottom: true
      }
    ) : null, draft.mode === "custom" ? /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-custom" }, GROUP_ORDER.map((group) => {
      const agents = AI_CRAWLER_AGENTS.filter((agent) => groupOf(agent) === group);
      if (agents.length === 0) return null;
      return /* @__PURE__ */ wp.element.createElement("fieldset", { key: group }, /* @__PURE__ */ wp.element.createElement("legend", null, groupTitle(group)), agents.map((agent) => /* @__PURE__ */ wp.element.createElement(
        CheckboxControl,
        {
          key: agent.id,
          label: `${agent.name} (${agent.organization})`,
          help: ANSWER_GROUNDING_IDS.has(agent.id) ? groundingNote() : void 0,
          checked: draftBlocked.has(agent.id),
          disabled: Boolean(agent.webSearch),
          onChange: (checked) => toggleAgent(agent, checked),
          __nextHasNoMarginBottom: true
        }
      )), group === "web-search" ? /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __(
        "Search engines are managed by your SEO settings, not here.",
        "citlyze-ai-crawler-tracker"
      )) : null);
    })) : null, draft.mode !== "off" ? /* @__PURE__ */ wp.element.createElement(
      ToggleControl,
      {
        label: __("Also declare my choice with a Content-Signal line", "citlyze-ai-crawler-tracker"),
        help: signal ? sprintf(
          __(
            'Adds "Content-Signal: %s" to your robots.txt. It states your preference to crawlers that read it; it does not enforce anything.',
            "citlyze-ai-crawler-tracker"
          ),
          signal
        ) : __(
          "Only added when every training crawler, or every AI answer crawler, is blocked.",
          "citlyze-ai-crawler-tracker"
        ),
        checked: draft.content_signal,
        onChange: (checked) => setDraft({ ...draft, content_signal: checked }),
        __nextHasNoMarginBottom: true
      }
    ) : null, boot.sections ? /* @__PURE__ */ wp.element.createElement(
      SectionsEditor,
      {
        sections: draft.sections ?? [],
        siteWide: draftBlocked,
        onChange: (sections) => setDraft({ ...draft, sections })
      }
    ) : null, preview ? /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-preview" }, /* @__PURE__ */ wp.element.createElement("h3", null, __("Preview", "citlyze-ai-crawler-tracker")), previewCounts ? /* @__PURE__ */ wp.element.createElement("p", null, sprintf(
      __(
        "With these rules: %1$d of %2$d AI search and assistant crawlers allowed, %3$d of %4$d AI training crawlers allowed.",
        "citlyze-ai-crawler-tracker"
      ),
      previewCounts.answers,
      previewCounts.answersTotal,
      previewCounts.training,
      previewCounts.trainingTotal
    )) : null, preview.block || preview.content_signal ? /* @__PURE__ */ wp.element.createElement("pre", { className: "citlyze-code" }, [preview.content_signal ? `Content-Signal: ${preview.content_signal}` : "", preview.block].filter(Boolean).join("\n\n")) : /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __("No lines are added.", "citlyze-ai-crawler-tracker"))) : null, error ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "error", isDismissible: false }, error) : null, /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-actions" }, /* @__PURE__ */ wp.element.createElement(
      Button,
      {
        variant: "primary",
        disabled: !dirty || saving || sectionsInvalid,
        isBusy: saving,
        onClick: () => save("/citlyze/v1/crawler-policy", policyPayload(draft))
      },
      __("Save rules", "citlyze-ai-crawler-tracker")
    ), dirty ? /* @__PURE__ */ wp.element.createElement(Button, { variant: "tertiary", disabled: saving, onClick: () => setDraft(state.policy) }, __("Discard changes", "citlyze-ai-crawler-tracker")) : null, !dirty && state.previous ? /* @__PURE__ */ wp.element.createElement(Button, { variant: "tertiary", disabled: saving, onClick: () => save("/citlyze/v1/crawler-policy/undo") }, __("Undo last change", "citlyze-ai-crawler-tracker")) : null), unservedRules && state.block ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "warning", isDismissible: false }, __(
      "These rules are saved, but WordPress will not serve robots.txt until a permalink structure is set under Settings > Permalinks.",
      "citlyze-ai-crawler-tracker"
    )) : null, replacedRules ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "warning", isDismissible: false }, __(
      "These rules are saved, but the robots.txt your site serves does not include them. Another plugin printing its own robots.txt, a page cache or a CDN is replacing what WordPress generates.",
      "citlyze-ai-crawler-tracker"
    )) : null, fixedFile && state.block ? /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-fixed-file" }, /* @__PURE__ */ wp.element.createElement("p", null, __(
      "WordPress cannot serve these rules on this site. Copy them into your robots.txt file:",
      "citlyze-ai-crawler-tracker"
    )), /* @__PURE__ */ wp.element.createElement(CopyBlock, { text: [state.content_signal ? `Content-Signal: ${state.content_signal}` : "", state.block].filter(Boolean).join("\n\n") })) : null);
  }
  function sectionErrorText(error) {
    switch (error) {
      case "slash":
        return __("Start with a slash, like /members/.", "citlyze-ai-crawler-tracker");
      case "whole-site":
        return __("This covers the whole site. Use the choice for the whole site above.", "citlyze-ai-crawler-tracker");
      case "length":
        return sprintf(__("Use at most %d characters.", "citlyze-ai-crawler-tracker"), MAX_SECTION_LENGTH);
      case "characters":
        return __("Use only characters allowed in web addresses, plus * and $.", "citlyze-ai-crawler-tracker");
      case "dollar":
        return __("A $ can only come last, where it marks the end of the address.", "citlyze-ai-crawler-tracker");
      case "duplicate":
        return __("This section is already listed.", "citlyze-ai-crawler-tracker");
    }
  }
  function SectionsEditor({
    sections,
    siteWide,
    onChange
  }) {
    const errors = sectionErrors(sections);
    const covered = (scope) => AI_CRAWLER_AGENTS.filter((agent) => !agent.webSearch && (scope === "ai" || agent.category === "training")).every(
      (agent) => siteWide.has(agent.id)
    );
    const update = (index, change) => onChange(sections.map((section, at) => at === index ? { ...section, ...change } : section));
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-sections" }, /* @__PURE__ */ wp.element.createElement("h3", null, __("Parts of your site", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("p", { className: "description" }, __(
      "Keep AI crawlers out of some parts of the site only, such as members-only pages or downloads. Enter the path as it appears in the address, like /members/. A * matches any characters; a $ at the end matches the end of the address. Search engines are never blocked here.",
      "citlyze-ai-crawler-tracker"
    )), sections.length > 0 ? /* @__PURE__ */ wp.element.createElement("table", { className: "widefat citlyze-sections-table" }, /* @__PURE__ */ wp.element.createElement("thead", null, /* @__PURE__ */ wp.element.createElement("tr", null, /* @__PURE__ */ wp.element.createElement("th", { scope: "col" }, __("Path", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("th", { scope: "col" }, __("Keep out", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("th", { scope: "col" }, /* @__PURE__ */ wp.element.createElement("span", { className: "screen-reader-text" }, __("Actions", "citlyze-ai-crawler-tracker"))))), /* @__PURE__ */ wp.element.createElement("tbody", null, sections.map((section, index) => /* @__PURE__ */ wp.element.createElement("tr", { key: index, className: errors[index] ? "has-error" : "" }, /* @__PURE__ */ wp.element.createElement("td", null, /* @__PURE__ */ wp.element.createElement(
      TextControl,
      {
        label: __("Path", "citlyze-ai-crawler-tracker"),
        hideLabelFromVision: true,
        value: section.path,
        placeholder: "/members/",
        help: errors[index] ? sectionErrorText(errors[index]) : section.path.trim() !== "" && covered(section.scope) ? __(
          "Your choice for the whole site already keeps these crawlers out everywhere.",
          "citlyze-ai-crawler-tracker"
        ) : void 0,
        onChange: (value) => update(index, { path: value }),
        __nextHasNoMarginBottom: true,
        __next40pxDefaultSize: true
      }
    )), /* @__PURE__ */ wp.element.createElement("td", null, /* @__PURE__ */ wp.element.createElement(
      SelectControl,
      {
        label: __("Keep out", "citlyze-ai-crawler-tracker"),
        hideLabelFromVision: true,
        value: section.scope,
        options: [
          { label: __("AI training crawlers", "citlyze-ai-crawler-tracker"), value: "training" },
          { label: __("All AI crawlers", "citlyze-ai-crawler-tracker"), value: "ai" }
        ],
        onChange: (value) => update(index, { scope: value }),
        __nextHasNoMarginBottom: true,
        __next40pxDefaultSize: true
      }
    )), /* @__PURE__ */ wp.element.createElement("td", { className: "citlyze-sections-remove" }, /* @__PURE__ */ wp.element.createElement(
      Button,
      {
        variant: "tertiary",
        isDestructive: true,
        onClick: () => onChange(sections.filter((_section, at) => at !== index))
      },
      __("Remove", "citlyze-ai-crawler-tracker")
    )))))) : null, /* @__PURE__ */ wp.element.createElement(
      Button,
      {
        variant: "secondary",
        disabled: sections.length >= MAX_SECTIONS,
        onClick: () => onChange([...sections, { path: "", scope: "training" }])
      },
      __("Add a section", "citlyze-ai-crawler-tracker")
    ), sections.length >= MAX_SECTIONS ? /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, sprintf(__("You can add up to %d sections.", "citlyze-ai-crawler-tracker"), MAX_SECTIONS)) : null);
  }
  function KeepWatching({ monitor, onChange }) {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    const setEmail = async (email) => {
      setSaving(true);
      setError("");
      try {
        const next = await wp.apiFetch({ path: "/citlyze/v1/monitor", method: "POST", data: { email } });
        onChange(next);
      } catch (caught) {
        const message = caught?.message;
        setError(message || __("The setting could not be saved.", "citlyze-ai-crawler-tracker"));
      } finally {
        setSaving(false);
      }
    };
    return /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card citlyze-watch" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("Keep watching", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("p", { className: "description" }, __(
      "Once a day, this site checks its own robots.txt. If something you did not choose here starts keeping AI search and assistant crawlers or search engines out, a notice appears in your dashboard and Site Health reports it.",
      "citlyze-ai-crawler-tracker"
    )), /* @__PURE__ */ wp.element.createElement(
      ToggleControl,
      {
        label: __("Also email me when that happens", "citlyze-ai-crawler-tracker"),
        help: sprintf(
          __("One email per change, sent to %s, the site's administration email address.", "citlyze-ai-crawler-tracker"),
          monitor.email_to
        ),
        checked: monitor.email,
        disabled: saving,
        onChange: (checked) => void setEmail(checked),
        __nextHasNoMarginBottom: true
      }
    ), error ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "error", isDismissible: false }, error) : null, /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, monitor.checked ? sprintf(__("Last checked %s.", "citlyze-ai-crawler-tracker"), monitor.checked) : __("The first check runs shortly.", "citlyze-ai-crawler-tracker"), " ", /* @__PURE__ */ wp.element.createElement("a", { href: monitor.site_health_url }, __("Open Site Health", "citlyze-ai-crawler-tracker"))));
  }
  function App() {
    const [state, setState] = useState(null);
    const [served, setServed] = useState(null);
    const [loadError, setLoadError] = useState("");
    const refresh = async (next) => {
      try {
        const current = next ?? await wp.apiFetch({ path: "/citlyze/v1/crawler-access" });
        const nextServed = await loadServed(current.robots_url);
        setState(current);
        setServed(nextServed);
      } catch (caught) {
        const message = caught?.message;
        setLoadError(message || __("The check could not run.", "citlyze-ai-crawler-tracker"));
      }
    };
    useEffect(() => {
      void refresh();
    }, []);
    const analysis = useMemo(() => {
      if (!state || !served) return null;
      return analyzeSources({
        served: served.text,
        status: served.status,
        virtualRobots: state.diagnosis.virtual_robots,
        physical: state.diagnosis.physical_file,
        wordpress: state.diagnosis.sources,
        printers: state.diagnosis.printers
      });
    }, [state, served]);
    const rows = useMemo(
      () => analysis && state ? evaluateBotAccess(analysis.evaluated, state.home_url) : [],
      [analysis, state]
    );
    const limited = useMemo(
      () => analysis && state && boot.sections ? limitedSections(analysis.evaluated, state.home_url, state.policy.sections ?? []) : /* @__PURE__ */ new Map(),
      [analysis, state]
    );
    if (loadError) {
      return /* @__PURE__ */ wp.element.createElement(Notice, { status: "error", isDismissible: false }, loadError);
    }
    if (!state || !served || !analysis) {
      return /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-loading" }, /* @__PURE__ */ wp.element.createElement(Spinner, null), " ", __("Checking which AI crawlers can read this site…", "citlyze-ai-crawler-tracker"));
    }
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-access" }, /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-intro" }, __(
      "Robots.txt tells AI crawlers what they may read. This checks the robots.txt your site actually serves, shows which AI crawlers it lets in, and names whatever blocks the rest.",
      "citlyze-ai-crawler-tracker"
    )), /* @__PURE__ */ wp.element.createElement(Summary, { rows }), /* @__PURE__ */ wp.element.createElement(Findings, { state, served, analysis, rows }), state.diagnosis.subdirectory_subsite ? null : /* @__PURE__ */ wp.element.createElement(
      PolicyEditor,
      {
        state,
        printed: analysis.printed,
        served: analysis.reachability === "ok" ? analysis.evaluated : null,
        onSaved: (next) => void refresh(next)
      }
    ), /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("Crawler by crawler", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement(CrawlerTable, { rows, analysis, limited })), boot.monitor && state.monitor?.enabled ? /* @__PURE__ */ wp.element.createElement(KeepWatching, { monitor: state.monitor, onChange: (monitor) => setState({ ...state, monitor }) }) : null, /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card citlyze-limits" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("What this check cannot see", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("p", null, __(
      "This checks your rules. Firewalls, security plugins and CDN bot protection can still turn crawlers away before robots.txt is read, and robots.txt does not tell you whether AI crawlers actually visit.",
      "citlyze-ai-crawler-tracker"
    )), /* @__PURE__ */ wp.element.createElement("p", null, state.connected ? __(
      "Citlyze is connected: verified AI crawler visits from this site appear in your Citlyze dashboard.",
      "citlyze-ai-crawler-tracker"
    ) : __(
      "Citlyze shows which AI crawlers really visit, confirmed by where each request came from, and whether ChatGPT, Gemini and Perplexity cite you.",
      "citlyze-ai-crawler-tracker"
    ), " ", state.connected ? null : /* @__PURE__ */ wp.element.createElement("a", { href: boot.connectUrl }, __("Connect Citlyze", "citlyze-ai-crawler-tracker")))));
  }
  var container = document.getElementById("citlyze-crawler-access");
  if (container) mount(container, /* @__PURE__ */ wp.element.createElement(App, null));
})();
