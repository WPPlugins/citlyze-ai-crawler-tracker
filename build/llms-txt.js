/* AI Crawler Control by Citlyze. Built from the plugin's TypeScript sources; unminified on purpose. */
"use strict";
(() => {
  var LLMS_TXT_CAP_CHARS = 2e4;
  var say = (key, values) => values ? { key, values } : { key };
  var LINK_BULLET = /^[-*+]\s+\[((?:\\.|[^\]\\])*)\]\(((?:[^()\s]|\([^()\s]*\))*)\)\s*(?::\s*(.*))?$/;
  var LIST_ITEM = /^[-*+](?:\s|$)/;
  var THEMATIC_BREAK = /^(?:(?:-[ \t]*){3,}|(?:\*[ \t]*){3,}|(?:_[ \t]*){3,})$/;
  function computeVerdict(checks) {
    if (checks.some((check) => check.status === "fail")) return "invalid";
    if (checks.some((check) => check.status === "warn")) return "validWithWarnings";
    return "valid";
  }
  function validateLlmsTxt(text, options = {
    source: "paste"
  }) {
    const lines = text.split(/\r?\n/);
    const checks = [];
    const contentLines = lines.map((line, index) => ({ index: index + 1, text: line })).filter((line) => line.text.trim() !== "");
    const h1Lines = contentLines.filter((line) => /^#\s+\S/.test(line.text.trim()));
    const firstContent = contentLines[0];
    const h1First = Boolean(firstContent && /^#\s+\S/.test(firstContent.text.trim()));
    checks.push({
      id: "h1Title",
      status: h1First ? "pass" : h1Lines.length > 0 ? "warn" : "fail",
      detail: h1First ? `H1 title on line ${firstContent.index}: "${firstContent.text.trim().slice(2).trim()}".` : h1Lines.length > 0 ? `An H1 exists on line ${h1Lines[0].index} but is not the first content line. The title should open the file.` : "No H1 title found. A `# Title` line is the one element the format requires.",
      message: h1First ? say("h1Title.first", { line: firstContent.index, title: firstContent.text.trim().slice(2).trim() }) : h1Lines.length > 0 ? say("h1Title.notFirst", { line: h1Lines[0].index }) : say("h1Title.missing")
    });
    let summaryStatus = "warn";
    let summaryDetail = "No blockquote summary after the title. A one-or-two sentence `> summary` is recommended.";
    let summaryMessage = say("summary.missing");
    if (h1First) {
      const afterH1 = contentLines[1];
      if (afterH1 && afterH1.text.trim().startsWith(">")) {
        const quoteLines = [];
        for (let i = 1; i < contentLines.length; i += 1) {
          if (contentLines[i].text.trim().startsWith(">")) quoteLines.push(contentLines[i]);
          else break;
        }
        if (quoteLines.length <= 2) {
          summaryStatus = "pass";
          summaryDetail = `Blockquote summary found (${quoteLines.length} line${quoteLines.length === 1 ? "" : "s"}).`;
          summaryMessage = say("summary.found", { lines: quoteLines.length });
        } else {
          summaryStatus = "warn";
          summaryDetail = `The blockquote summary spans ${quoteLines.length} lines. Keep it to one or two sentences; details belong in the sections below.`;
          summaryMessage = say("summary.long", { lines: quoteLines.length });
        }
      }
    }
    checks.push({ id: "summary", status: summaryStatus, detail: summaryDetail, message: summaryMessage });
    const sectionLines = contentLines.filter((line) => /^##\s+\S/.test(line.text.trim()));
    const firstSections = sectionLines.slice(0, 4).map((line) => line.text.trim().replace(/^##\s+/, ""));
    const sectionNames = `${firstSections.join(", ")}${sectionLines.length > 4 ? ", ..." : ""}`;
    checks.push({
      id: "sections",
      status: sectionLines.length > 0 ? "pass" : "warn",
      detail: sectionLines.length > 0 ? `${sectionLines.length} section${sectionLines.length === 1 ? "" : "s"}: ${sectionNames}.` : "No `## Section` headings. Legal, but without sections the file carries no link list for readers to follow.",
      message: sectionLines.length > 0 ? say("sections.found", { count: sectionLines.length, names: sectionNames }) : say("sections.none")
    });
    let inSection = false;
    const malformed = [];
    const outsideSection = [];
    const linkUrls = [];
    for (const line of contentLines) {
      const trimmed = line.text.trim();
      if (/^##\s+\S/.test(trimmed)) {
        inSection = true;
        continue;
      }
      if (/^#\s+\S/.test(trimmed)) {
        inSection = false;
        continue;
      }
      if (!LIST_ITEM.test(trimmed) || THEMATIC_BREAK.test(trimmed)) continue;
      const match = trimmed.match(LINK_BULLET);
      if (!match) {
        if (inSection) malformed.push(line);
        continue;
      }
      linkUrls.push({ url: match[2], line: line.index });
      if (!inSection) outsideSection.push(line);
    }
    const malformedLines = malformed.slice(0, 5).map((line) => line.index).join(", ");
    checks.push({
      id: "linkFormat",
      status: malformed.length > 0 || outsideSection.length > 0 ? "warn" : "pass",
      detail: malformed.length > 0 ? `${malformed.length} bullet${malformed.length === 1 ? "" : "s"} in a section not in \`- [name](url): notes\` form (line${malformed.length === 1 ? "" : "s"} ${malformedLines}). Readers skip them; use that form for anything you want followed.` : outsideSection.length > 0 ? `${outsideSection.length} link bullet${outsideSection.length === 1 ? "" : "s"} outside any \`##\` section (first at line ${outsideSection[0].index}). Links belong under a section heading.` : `${linkUrls.length} link bullet${linkUrls.length === 1 ? "" : "s"}, all well-formed.`,
      message: malformed.length > 0 ? say("linkFormat.malformed", { count: malformed.length, lines: malformedLines }) : outsideSection.length > 0 ? say("linkFormat.outside", { count: outsideSection.length, line: outsideSection[0].index }) : say("linkFormat.ok", { count: linkUrls.length })
    });
    const nonAbsolute = linkUrls.filter((link) => !/^https?:\/\//i.test(link.url));
    checks.push({
      id: "linkUrls",
      status: nonAbsolute.length > 0 ? "warn" : linkUrls.length > 0 ? "pass" : "info",
      detail: nonAbsolute.length > 0 ? `${nonAbsolute.length} link${nonAbsolute.length === 1 ? "" : "s"} not absolute http(s) (first: "${nonAbsolute[0].url}" on line ${nonAbsolute[0].line}). Readers fetch these files without a base URL, so relative links break.` : linkUrls.length > 0 ? "All link URLs are absolute http(s)." : "No links to check.",
      message: nonAbsolute.length > 0 ? say("linkUrls.relative", { count: nonAbsolute.length, url: nonAbsolute[0].url, line: nonAbsolute[0].line }) : say(linkUrls.length > 0 ? "linkUrls.ok" : "linkUrls.none")
    });
    const deepHeadings = contentLines.filter((line) => /^###+\s+\S/.test(line.text.trim()));
    checks.push({
      id: "headingDepth",
      status: deepHeadings.length > 0 ? "warn" : "pass",
      detail: deepHeadings.length > 0 ? `${deepHeadings.length} heading${deepHeadings.length === 1 ? "" : "s"} deeper than H2 (first at line ${deepHeadings[0].index}). The format defines only the H1 title and H2 sections.` : "No headings deeper than H2.",
      message: deepHeadings.length > 0 ? say("headingDepth.deep", { count: deepHeadings.length, line: deepHeadings[0].index }) : say("headingDepth.ok")
    });
    const seen = /* @__PURE__ */ new Map();
    const duplicates = [];
    for (const link of linkUrls) {
      const key = link.url.replace(/\/$/, "");
      if (seen.has(key)) {
        if (!duplicates.includes(key)) duplicates.push(key);
      } else {
        seen.set(key, link.line);
      }
    }
    checks.push({
      id: "duplicates",
      status: duplicates.length > 0 ? "warn" : "pass",
      detail: duplicates.length > 0 ? `${duplicates.length} URL${duplicates.length === 1 ? "" : "s"} listed more than once (first: ${duplicates[0]}).` : "No duplicate link URLs.",
      message: duplicates.length > 0 ? say("duplicates.found", { count: duplicates.length, url: duplicates[0] }) : say("duplicates.none")
    });
    const overCap = text.length > LLMS_TXT_CAP_CHARS;
    checks.push({
      id: "size",
      status: overCap ? "warn" : "pass",
      detail: options.truncated ? `File exceeds the fetch cap; only the first ${Math.round(text.length / 1024)} KB were checked. Files this size defeat the format's purpose as a compact index.` : overCap ? `${text.length.toLocaleString("en-US")} characters, above the ${LLMS_TXT_CAP_CHARS.toLocaleString("en-US")}-character guideline. Consumers read these files whole; keep it a compact index, not a sitemap.` : `${text.length.toLocaleString("en-US")} characters, ${lines.length} lines, ${linkUrls.length} links.`,
      message: options.truncated ? say("size.truncated", { kb: Math.round(text.length / 1024) }) : overCap ? say("size.over", { chars: text.length, cap: LLMS_TXT_CAP_CHARS }) : say("size.ok", { chars: text.length, lines: lines.length, links: linkUrls.length })
    });
    const hasOptional = sectionLines.some(
      (line) => line.text.trim().replace(/^##\s+/, "").trim().toLowerCase() === "optional"
    );
    checks.push({
      id: "optionalSection",
      status: "info",
      detail: hasOptional ? "An `## Optional` section is present; readers may skip those links when context is tight." : "No `## Optional` section. Not required; use one to mark links safe to skip.",
      message: say(hasOptional ? "optionalSection.present" : "optionalSection.absent")
    });
    const empty = contentLines.filter((line) => {
      const match = line.text.trim().match(LINK_BULLET);
      return match ? match[1].trim() === "" || match[2].trim() === "" : false;
    });
    checks.push({
      id: "markdownHygiene",
      status: empty.length > 0 ? "fail" : "pass",
      detail: empty.length > 0 ? `${empty.length} link${empty.length === 1 ? "" : "s"} with empty text or URL (first at line ${empty[0].index}).` : "No empty link texts or URLs.",
      message: empty.length > 0 ? say("markdownHygiene.empty", { count: empty.length, line: empty[0].index }) : say("markdownHygiene.ok")
    });
    return {
      verdict: computeVerdict(checks),
      checks,
      stats: {
        chars: text.length,
        lines: lines.length,
        links: linkUrls.length,
        sections: sectionLines.length
      },
      source: options.source,
      fetchedUrl: options.fetchedUrl
    };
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

  var { __, _n, sprintf } = wp.i18n;

  var grouped = (value) => Number(value).toLocaleString();
  var FINDINGS = {
    "h1Title.first": ({ line, title }) => sprintf(__('H1 title on line %1$d: "%2$s".', "citlyze-ai-crawler-tracker"), line, title),
    "h1Title.notFirst": ({ line }) => sprintf(
      __(
        "An H1 exists on line %d but is not the first content line. The title should open the file.",
        "citlyze-ai-crawler-tracker"
      ),
      line
    ),
    "h1Title.missing": () => __("No H1 title found. A `# Title` line is the one element the format requires.", "citlyze-ai-crawler-tracker"),
    "summary.missing": () => __(
      "No blockquote summary after the title. A one-or-two sentence `> summary` is recommended.",
      "citlyze-ai-crawler-tracker"
    ),
    "summary.found": ({ lines }) => sprintf(
      _n(
        "Blockquote summary found (%d line).",
        "Blockquote summary found (%d lines).",
        Number(lines),
        "citlyze-ai-crawler-tracker"
      ),
      lines
    ),
    "summary.long": ({ lines }) => sprintf(
      // translators: %d: number of lines the summary takes (three or more).
      _n(
        "The blockquote summary spans %d line. Keep it to one or two sentences; details belong in the sections below.",
        "The blockquote summary spans %d lines. Keep it to one or two sentences; details belong in the sections below.",
        Number(lines),
        "citlyze-ai-crawler-tracker"
      ),
      lines
    ),
    "sections.found": ({ count, names }) => sprintf(
      // translators: 1: number of sections, 2: the names of the first few.
      _n("%1$d section: %2$s.", "%1$d sections: %2$s.", Number(count), "citlyze-ai-crawler-tracker"),
      count,
      names
    ),
    "sections.none": () => __(
      "No `## Section` headings. Legal, but without sections the file carries no link list for readers to follow.",
      "citlyze-ai-crawler-tracker"
    ),
    "linkFormat.malformed": ({ count, lines }) => sprintf(
      // translators: 1: number of bullets, 2: the line numbers of the first few.
      _n(
        "%1$d bullet in a section not in `- [name](url): notes` form (line %2$s). Readers skip them; use that form for anything you want followed.",
        "%1$d bullets in a section not in `- [name](url): notes` form (lines %2$s). Readers skip them; use that form for anything you want followed.",
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count,
      lines
    ),
    "linkFormat.outside": ({ count, line }) => sprintf(
      _n(
        "%1$d link bullet outside any `##` section (first at line %2$d). Links belong under a section heading.",
        "%1$d link bullets outside any `##` section (first at line %2$d). Links belong under a section heading.",
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count,
      line
    ),
    "linkFormat.ok": ({ count }) => sprintf(
      _n(
        "%d link bullet, all well-formed.",
        "%d link bullets, all well-formed.",
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count
    ),
    "linkUrls.relative": ({ count, url, line }) => sprintf(
      // translators: 1: number of links, 2: the first one's address, 3: its line number.
      _n(
        '%1$d link not absolute http(s) (first: "%2$s" on line %3$d). Readers fetch these files without a base URL, so relative links break.',
        '%1$d links not absolute http(s) (first: "%2$s" on line %3$d). Readers fetch these files without a base URL, so relative links break.',
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count,
      url,
      line
    ),
    "linkUrls.ok": () => __("All link URLs are absolute http(s).", "citlyze-ai-crawler-tracker"),
    "linkUrls.none": () => __("No links to check.", "citlyze-ai-crawler-tracker"),
    "headingDepth.deep": ({ count, line }) => sprintf(
      _n(
        "%1$d heading deeper than H2 (first at line %2$d). The format defines only the H1 title and H2 sections.",
        "%1$d headings deeper than H2 (first at line %2$d). The format defines only the H1 title and H2 sections.",
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count,
      line
    ),
    "headingDepth.ok": () => __("No headings deeper than H2.", "citlyze-ai-crawler-tracker"),
    "duplicates.found": ({ count, url }) => sprintf(
      _n(
        "%1$d URL listed more than once (first: %2$s).",
        "%1$d URLs listed more than once (first: %2$s).",
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count,
      url
    ),
    "duplicates.none": () => __("No duplicate link URLs.", "citlyze-ai-crawler-tracker"),
    "size.truncated": ({ kb }) => sprintf(
      __(
        "File exceeds the fetch cap; only the first %d KB were checked. Files this size defeat the format's purpose as a compact index.",
        "citlyze-ai-crawler-tracker"
      ),
      kb
    ),
    "size.over": ({ chars, cap }) => sprintf(
      // translators: 1: the file's length in characters, 2: the recommended most.
      __(
        "%1$s characters, above the %2$s-character guideline. Consumers read these files whole; keep it a compact index, not a sitemap.",
        "citlyze-ai-crawler-tracker"
      ),
      grouped(chars),
      grouped(cap)
    ),
    "size.ok": ({ chars, lines, links }) => sprintf(
      // translators: 1: characters, 2: lines, 3: links in the file.
      __("%1$s characters, %2$d lines, %3$d links.", "citlyze-ai-crawler-tracker"),
      grouped(chars),
      lines,
      links
    ),
    "optionalSection.present": () => __(
      "An `## Optional` section is present; readers may skip those links when context is tight.",
      "citlyze-ai-crawler-tracker"
    ),
    "optionalSection.absent": () => __("No `## Optional` section. Not required; use one to mark links safe to skip.", "citlyze-ai-crawler-tracker"),
    "markdownHygiene.empty": ({ count, line }) => sprintf(
      _n(
        "%1$d link with empty text or URL (first at line %2$d).",
        "%1$d links with empty text or URL (first at line %2$d).",
        Number(count),
        "citlyze-ai-crawler-tracker"
      ),
      count,
      line
    ),
    "markdownHygiene.ok": () => __("No empty link texts or URLs.", "citlyze-ai-crawler-tracker")
  };
  function findingText(check) {
    const say2 = FINDINGS[check.message.key];
    return say2 ? say2(check.message.values ?? {}) : check.detail;
  }

  var TIMEOUT_MS = 2e4;
  async function loadServed(url) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);
    try {
      const response = await fetch(url, { cache: "no-store", credentials: "omit", signal: controller.signal });
      const ours = response.headers.get("x-citlyze-llms-txt") === "1";
      if (!response.ok) return { status: response.status, text: null, ours };
      const text = await response.text();
      const looksLikeHtml = /^\s*</.test(text);
      return { status: response.status, text: looksLikeHtml ? null : text, ours };
    } catch {
      return { status: null, text: null, ours: false };
    } finally {
      clearTimeout(timer);
    }
  }
  function servedByAnother(served) {
    return served.text !== null && !served.ours;
  }
  function competingNotice(served) {
    return servedByAnother(served) ? __(
      "Something else on your site already serves an llms.txt, so this plugin will not serve a second one.",
      "citlyze-ai-crawler-tracker"
    ) : __(
      "Another plugin also generates an llms.txt, and this plugin is answering first. Turn this off to let the other one serve it.",
      "citlyze-ai-crawler-tracker"
    );
  }

  var { Button, Notice, Spinner, TextareaControl, ToggleControl, RangeControl } = wp.components;
  var boot = window.citlyzeLlmsTxt;
  function checkLabel(id) {
    switch (id) {
      case "h1Title":
        return __("Title", "citlyze-ai-crawler-tracker");
      case "summary":
        return __("Summary", "citlyze-ai-crawler-tracker");
      case "sections":
        return __("Sections", "citlyze-ai-crawler-tracker");
      case "linkFormat":
        return __("Link format", "citlyze-ai-crawler-tracker");
      case "linkUrls":
        return __("Link addresses", "citlyze-ai-crawler-tracker");
      case "headingDepth":
        return __("Heading levels", "citlyze-ai-crawler-tracker");
      case "duplicates":
        return __("Duplicate links", "citlyze-ai-crawler-tracker");
      case "size":
        return __("Size", "citlyze-ai-crawler-tracker");
      case "optionalSection":
        return __("Optional section", "citlyze-ai-crawler-tracker");
      case "markdownHygiene":
        return __("Markdown", "citlyze-ai-crawler-tracker");
      default:
        return id;
    }
  }
  function verdictText(result) {
    if (result.verdict === "valid") return __("Valid llms.txt.", "citlyze-ai-crawler-tracker");
    if (result.verdict === "validWithWarnings") {
      return __("Valid, with suggestions below.", "citlyze-ai-crawler-tracker");
    }
    return __("Not a valid llms.txt yet; see the problems below.", "citlyze-ai-crawler-tracker");
  }
  function Validation({ result }) {
    return /* @__PURE__ */ wp.element.createElement("div", null, /* @__PURE__ */ wp.element.createElement("p", null, /* @__PURE__ */ wp.element.createElement("strong", null, verdictText(result)), " ", sprintf(
      __("%1$d links in %2$d sections, %3$d characters.", "citlyze-ai-crawler-tracker"),
      result.stats.links,
      result.stats.sections,
      result.stats.chars
    )), /* @__PURE__ */ wp.element.createElement("ul", { className: "citlyze-checks" }, result.checks.map((check) => /* @__PURE__ */ wp.element.createElement("li", { key: check.id }, /* @__PURE__ */ wp.element.createElement("span", { className: `citlyze-check-dot is-${check.status}`, "aria-hidden": "true" }), /* @__PURE__ */ wp.element.createElement("span", null, /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-check-label" }, checkLabel(check.id)), /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, findingText(check)))))));
  }
  function Generator({
    state,
    served,
    onSaved
  }) {
    const [draft, setDraft] = useState(state.settings);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");
    useEffect(() => setDraft(state.settings), [state.settings]);
    const save = async () => {
      setSaving(true);
      setError("");
      try {
        const next = await wp.apiFetch({ path: "/citlyze/v1/llms-txt", method: "POST", data: draft });
        onSaved(next);
      } catch (caught) {
        const message = caught?.message;
        setError(message || __("The settings could not be saved.", "citlyze-ai-crawler-tracker"));
      } finally {
        setSaving(false);
      }
    };
    const otherSource = servedByAnother(served) || state.served_elsewhere === true;
    if (state.provided_elsewhere || otherSource && !state.settings.enabled) {
      const names = state.generators.filter((generator) => generator.enabled).map((generator) => generator.name);
      return /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("Generate an llms.txt", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("p", null, state.physical_file ? __(
        "An llms.txt file already exists on your server, so this plugin will not generate another one.",
        "citlyze-ai-crawler-tracker"
      ) : names.length > 0 ? sprintf(
        __("%s already generates your llms.txt, so this plugin stays out of the way.", "citlyze-ai-crawler-tracker"),
        names.join(", ")
      ) : __(
        "Something else on your site already serves an llms.txt, so this plugin will not serve a second one.",
        "citlyze-ai-crawler-tracker"
      )));
    }
    return /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("Generate an llms.txt", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("p", { className: "description" }, __(
      "Serves a short llms.txt listing your pages and recent posts, updated as you publish. Posts your SEO plugin marks noindex, and password-protected posts, are left out.",
      "citlyze-ai-crawler-tracker"
    )), otherSource && state.settings.enabled ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "warning", isDismissible: false }, competingNotice(served)) : null, !state.permalinks ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "warning", isDismissible: false }, __(
      "Your site uses plain permalinks, so your web server may never pass /llms.txt to WordPress. Choose any other permalink structure under Settings > Permalinks.",
      "citlyze-ai-crawler-tracker"
    )) : null, /* @__PURE__ */ wp.element.createElement(
      ToggleControl,
      {
        label: __("Serve an llms.txt from this site", "citlyze-ai-crawler-tracker"),
        checked: draft.enabled,
        onChange: (enabled) => setDraft({ ...draft, enabled }),
        __nextHasNoMarginBottom: true
      }
    ), draft.enabled ? /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-llms-options" }, /* @__PURE__ */ wp.element.createElement(
      ToggleControl,
      {
        label: __("List pages", "citlyze-ai-crawler-tracker"),
        checked: draft.include_pages,
        onChange: (include_pages) => setDraft({ ...draft, include_pages }),
        __nextHasNoMarginBottom: true
      }
    ), /* @__PURE__ */ wp.element.createElement(
      RangeControl,
      {
        label: __("Recent posts to list", "citlyze-ai-crawler-tracker"),
        value: draft.post_count,
        min: 0,
        max: 100,
        onChange: (value) => setDraft({ ...draft, post_count: value ?? 0 }),
        __nextHasNoMarginBottom: true
      }
    ), /* @__PURE__ */ wp.element.createElement(
      TextareaControl,
      {
        label: __("Introduction (optional)", "citlyze-ai-crawler-tracker"),
        help: __("A sentence or two on what the site offers, shown under the title.", "citlyze-ai-crawler-tracker"),
        value: draft.intro,
        onChange: (intro) => setDraft({ ...draft, intro }),
        __nextHasNoMarginBottom: true
      }
    )) : null, error ? /* @__PURE__ */ wp.element.createElement(Notice, { status: "error", isDismissible: false }, error) : null, /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-actions" }, /* @__PURE__ */ wp.element.createElement(Button, { variant: "primary", onClick: save, isBusy: saving, disabled: saving }, __("Save", "citlyze-ai-crawler-tracker"))), state.serving && state.preview ? /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-preview" }, /* @__PURE__ */ wp.element.createElement("h3", null, __("What it serves", "citlyze-ai-crawler-tracker")), /* @__PURE__ */ wp.element.createElement("pre", { className: "citlyze-code" }, state.preview)) : null);
  }
  function App() {
    const [state, setState] = useState(null);
    const [served, setServed] = useState(null);
    const [error, setError] = useState("");
    const refresh = async (next) => {
      try {
        const current = next ?? await wp.apiFetch({ path: "/citlyze/v1/llms-txt" });
        setServed(await loadServed(current.url));
        setState(current);
      } catch (caught) {
        const message = caught?.message;
        setError(message || __("The llms.txt check could not run.", "citlyze-ai-crawler-tracker"));
      }
    };
    useEffect(() => {
      void refresh();
    }, []);
    if (error) {
      return /* @__PURE__ */ wp.element.createElement(Notice, { status: "error", isDismissible: false }, error);
    }
    if (!state || !served) {
      return /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-loading" }, /* @__PURE__ */ wp.element.createElement(Spinner, null), " ", __("Looking for your llms.txt…", "citlyze-ai-crawler-tracker"));
    }
    const result = served.text !== null ? validateLlmsTxt(served.text, { source: "url", fetchedUrl: state.url }) : null;
    return /* @__PURE__ */ wp.element.createElement("div", { className: "citlyze-access" }, /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-intro" }, __(
      "llms.txt is a proposed file that lists a site's most useful pages for AI tools. No major AI engine has documented reading it, so treat it as optional: it costs nothing to have. Robots.txt matters more, because it decides whether AI crawlers can read your site at all.",
      "citlyze-ai-crawler-tracker"
    ), " ", /* @__PURE__ */ wp.element.createElement("a", { href: boot.accessUrl }, __("Check AI crawler access", "citlyze-ai-crawler-tracker")), " · ", /* @__PURE__ */ wp.element.createElement("a", { href: boot.evidenceUrl, target: "_blank", rel: "noopener noreferrer" }, __("What the evidence says", "citlyze-ai-crawler-tracker"))), /* @__PURE__ */ wp.element.createElement("section", { className: "citlyze-card" }, /* @__PURE__ */ wp.element.createElement("h2", null, __("Your llms.txt", "citlyze-ai-crawler-tracker")), result ? /* @__PURE__ */ wp.element.createElement("div", null, /* @__PURE__ */ wp.element.createElement("p", null, /* @__PURE__ */ wp.element.createElement("a", { href: state.url, target: "_blank", rel: "noopener noreferrer" }, state.url), " ", /* @__PURE__ */ wp.element.createElement("span", { className: "citlyze-muted" }, served.ours ? __("Served by this plugin.", "citlyze-ai-crawler-tracker") : __("Served by another plugin or a file on your server.", "citlyze-ai-crawler-tracker"))), /* @__PURE__ */ wp.element.createElement(Validation, { result })) : /* @__PURE__ */ wp.element.createElement("p", null, served.status === null ? __("The llms.txt check could not run.", "citlyze-ai-crawler-tracker") : served.status >= 400 ? sprintf(
      __("Your site has no llms.txt (%1$s answered with HTTP %2$d).", "citlyze-ai-crawler-tracker"),
      state.url,
      served.status
    ) : sprintf(__("Your site has no llms.txt at %s.", "citlyze-ai-crawler-tracker"), state.url)), /* @__PURE__ */ wp.element.createElement("p", { className: "citlyze-muted" }, __("Want to know whether AI crawlers actually request it?", "citlyze-ai-crawler-tracker"), " ", /* @__PURE__ */ wp.element.createElement("a", { href: boot.connectUrl }, __("Connect Citlyze", "citlyze-ai-crawler-tracker")))), /* @__PURE__ */ wp.element.createElement(Generator, { state, served, onSaved: (next) => void refresh(next) }));
  }
  var container = document.getElementById("citlyze-llms-txt");
  if (container) mount(container, /* @__PURE__ */ wp.element.createElement(App, null));
})();
