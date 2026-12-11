const assert = require("node:assert/strict");
const { readFileSync } = require("node:fs");
const { test } = require("node:test");
const vm = require("node:vm");

const source = readFileSync(`${__dirname}/../js/lib/search.js`, "utf8");

function start(search = "") {
  const elements = new Map();
  const requests = [];
  class Element {
    constructor() {
      this.children = [];
      this.events = {};
      this.value = "";
      this.dataset = {};
      this.style = {};
      this.classList = { add() {}, remove() {} };
      this.nextSibling = { nodeName: "DIV" };
    }
    set id(id) { this._id = id; elements.set(id, this); }
    get id() { return this._id; }
    set innerHTML(value) { this._html = value; this.children = []; }
    get innerHTML() { return this._html || this.textContent || ""; }
    addEventListener(name, callback) { this.events[name] = callback; }
    appendChild(child) { this.children.push(child); return child; }
    insertBefore(child) { this.children.push(child); }
    removeChild(child) { this.children.splice(this.children.indexOf(child), 1); }
    remove() {}
  }
  const get = (id) => {
    if (!elements.has(id)) elements.set(id, new Element());
    return elements.get(id);
  };
  const document = {
    title: "Search",
    getElementById: get,
    createElement: () => new Element(),
    querySelector: (selector) => {
      if (selector.includes(".clear-button") || selector === ".load-more" ||
          selector === ".tax-item-wrapper.format button" ||
          selector === ".tax-item-wrapper.format > button") return null;
      if (selector.startsWith("#")) return get(selector.slice(1));
      return get(selector);
    },
    querySelectorAll: () => [],
    addEventListener() {},
  };
  const context = vm.createContext({
    document,
    window: { location: { origin: "https://example.test", search }, history: { pushState() {} } },
    navigator: { userAgent: "" },
    formatOptionsLocal: {
      post: ["Articles", "POST"],
      short_audio: ["Short Audio", "SHORT_AUDIO"],
      short_video: ["Short Video", "SHORT_VIDEO"],
      short_content: ["Short Article", "SHORT_CONTENT"],
      specials: ["Specials", "SPECIALS"],
    },
    articlesDataLocal: [], topicsDataLocal: [], locationsDataLocal: [],
    loadMoreLocal: "Load more", storiesLocal: "stories", storyLocal: "story",
    AbortController, setTimeout, clearTimeout, console,
    fetch: async (url, options) => {
      requests.push(JSON.parse(options.body).query);
      return { text: async () => JSON.stringify({
        data: { contentNodes: { edges: [], pageInfo: {} } },
      }) };
    },
  });
  vm.runInContext(source, context);
  return { context, get, requests };
}

const settle = () => new Promise(setImmediate);

test("format suggestions allow mixing in either order and refresh the query", async () => {
  for (const [first, second] of [["Articles", "Short Audio"], ["Short Audio", "Articles"]]) {
    const app = start();
    const input = app.get("searchFormat");
    input.events.focus();
    app.get("formats-suggestions").children.find((item) => item.textContent === first).events.click();
    await settle();
    input.events.focus();
    app.get("formats-suggestions").children.find((item) => item.textContent === second).events.click();
    await settle();
    assert.match(app.requests.at(-1), /contentTypes: \[POST, SHORT_ARTICLE\]/);
    assert.match(app.requests.at(-1), /mixedShortsFormats:\["audio"\]/);
    assert.match(app.get("results-rss").href, /type=(post,short-article|short-article,post)&shorts_format=audio/);
  }
});

test("filtered suggestions allow mixed selections and trigger a search", async () => {
  const app = start();
  app.get("searchFormat").events.focus();
  app.get("formats-suggestions").children.find((item) => item.textContent === "Articles").events.click();
  await settle();
  app.get("searchFormat").value = "audio";
  vm.runInContext("formatFilter()", app.context);
  app.get("formats-results").children[0].events.click();
  await settle();
  assert.match(app.requests.at(-1), /mixedShortsFormats:\["audio"\]/);
});

test("mixed URLs retain topic, location, selected short formats and specials in RSS", async () => {
  const app = start("?s=&topics=forests&locations=asia&formats=specials+short_audio+short_content");
  await settle();
  const query = app.requests.at(-1);
  assert.match(query, /taxonomy:TOPIC,terms:\["forests"\]/);
  assert.match(query, /taxonomy:LOCATION,terms:\["asia"\]/);
  assert.match(query, /mixedShortsFormats:\["audio","content"\]/);
  assert.match(query, /contentTypes: \[SPECIALS, SHORT_ARTICLE\]/);
  assert.match(app.get("results-rss").href, /type=specials,short-article&topic=forests&location=asia&shorts_format=audio,content/);
});

test("short-only and non-short searches retain their existing query behavior", async () => {
  const shorts = start("?s=&formats=short_content+short_video");
  const posts = start("?s=&formats=post");
  await settle();
  assert.match(shorts.requests[0], /taxonomy:SHORTSFORMAT,terms:\["content","video"\]/);
  assert.doesNotMatch(shorts.requests[0], /mixedShortsFormats/);
  assert.doesNotMatch(posts.requests[0], /SHORTSFORMAT|mixedShortsFormats/);
});
