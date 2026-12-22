const assert = require("node:assert/strict");
const { readFileSync } = require("node:fs");
const { test } = require("node:test");
const vm = require("node:vm");

const source = readFileSync(`${__dirname}/../js/lib/alerts-map.js`, "utf8");

class Element {
  constructor() {
    this.children = [];
    this.events = {};
    this.dataset = {};
    this.attributes = {};
    this.classes = new Set();
    this.classList = {
      add: (...names) => names.forEach((name) => this.classes.add(name)),
      remove: (...names) => names.forEach((name) => this.classes.delete(name)),
      contains: (name) => this.classes.has(name),
    };
    this.style = { setProperty() {} };
    this.scrollLeft = 0;
    this.clientWidth = 100;
    this.scrollWidth = 100;
    this.offsetWidth = 100;
    this.value = "all";
    this.options = [{ textContent: "All" }];
    this.selectedOptions = this.options;
    this.label = { hidden: false };
    this.open = false;
  }
  set className(value) { this.classes = new Set(value.split(/\s+/)); }
  addEventListener(name, callback) { (this.events[name] ||= []).push(callback); }
  emit(name, event = {}) { (this.events[name] || []).forEach((callback) => callback(event)); }
  appendChild(child) { child.parent = this; this.children.push(child); return child; }
  append(...children) { children.forEach((child) => this.appendChild(child)); }
  insertBefore(child, reference) {
    child.parent = this;
    const index = this.children.indexOf(reference);
    this.children.splice(index < 0 ? this.children.length : index, 0, child);
    this.scrollWidth = Math.max(100, this.children.length * 116 - 16);
  }
  replaceChildren(...children) { this.children = []; this.append(...children); }
  remove() { this.parent.children = this.parent.children.filter((child) => child !== this); }
  setAttribute(name, value) { this.attributes[name] = value; }
  removeAttribute(name) { delete this.attributes[name]; }
  closest() { return this.label; }
  cloneNode() { return new Element(); }
  focus() {}
  querySelector(selector) {
    if (selector === ".alerts-loading-card") return this.children.find((child) => child.classes.has("alerts-loading-card")) || null;
    if (selector === ".article--container") return this.children.find((child) => child.classes.has("article--container")) || null;
    if (selector === ".article--container:not(.alerts-loading-card)") return this.querySelectorAll(selector)[0] || null;
    return null;
  }
  querySelectorAll(selector) {
    if (selector === ".article--container:not(.alerts-loading-card)") {
      return this.children.filter((child) => child.classes.has("article--container") && !child.classes.has("alerts-loading-card"));
    }
    return [];
  }
  getBoundingClientRect() {
    if (!this.parent) return { left: 0, right: 100, bottom: 0 };
    const left = this.parent.children.indexOf(this) * 116 - this.parent.scrollLeft;
    return { left, right: left + 100, bottom: 100 };
  }
  scrollBy({ left }) { this.scrollLeft += left; this.emit("scroll"); }
  showModal() { this.open = true; }
  close() { this.open = false; this.emit("close"); }
}

function alert(id, coordinates, zoom, style) {
  return {
    databaseId: id, title: `Article ${id}`, uri: `/article/${id}`, date: "2026-01-01",
    alertMapCoordinates: coordinates, alertMapZoom: zoom, mapBoxStyle: style,
    topics: { nodes: [] }, locations: { nodes: [] },
  };
}

function start({ mobile = true, articles, mapIndex = articles, indexEndpoint }) {
  const elements = new Map();
  const element = (id) => {
    if (!elements.has(id)) elements.set(id, new Element());
    return elements.get(id);
  };
  const windowEvents = {};
  const media = { matches: mobile };
  const flights = [];
  const styles = [];
  const requests = [];
  let map;
  class MapboxMap {
    constructor() { map = this; this.events = {}; this.sources = {}; }
    addControl() {}
    on(name, layer, callback) { this.events[name] = typeof layer === "function" ? layer : callback; }
    trigger(name, event) { this.events[name]?.(event); }
    getSource(id) { return this.sources[id]; }
    addSource(id) { this.sources[id] = { setData(data) { this.data = data; } }; }
    addLayer() {}
    getLayer() { return true; }
    setPaintProperty() {}
    setStyle(style) { styles.push(style); }
    setFog() {}
    flyTo(options) { flights.push(options); }
    getCanvas() { return { style: {} }; }
  }
  const document = {
    readyState: "loading", body: {},
    addEventListener(name, callback) { this.events[name] = callback; },
    events: {},
    getElementById: element,
    createElement: () => new Element(),
    querySelector(selector) {
      if (selector === "header.header") return null;
      if (selector === "#alerts-loading .loading-spinner") return new Element();
      return element(selector);
    },
  };
  const window = {
    alertsMapConfig: { mapboxToken: "test", indexEndpoint },
    matchMedia: () => media,
    mapboxgl: { Map: MapboxMap, NavigationControl: class {} },
    location: { origin: "https://example.test" },
    addEventListener(name, callback) { (windowEvents[name] ||= []).push(callback); },
    requestAnimationFrame(callback) { setImmediate(callback); return 1; },
    scrollY: 0, innerHeight: 800,
  };
  const fetch = async (url, options) => {
    if (url === indexEndpoint) {
      requests.push(`GET ${url}`);
      return { ok: true, json: async () => mapIndex };
    }
    const { query } = JSON.parse(options.body);
    requests.push(query);
    if (query.includes("AlertArticleDetails")) {
      return { ok: true, json: async () => ({ data: { shortArticle: { content: "Details", byline: { nodes: [] } } } }) };
    }
    const nodes = query.includes("AlertMapIndex") ? mapIndex : articles;
    return { ok: true, json: async () => ({ data: { shortArticles: { nodes, pageInfo: { hasNextPage: false, endCursor: null } } } }) };
  };
  vm.runInNewContext(source, {
    window, document, fetch, AbortController,
    getComputedStyle: () => ({ columnGap: "16px", getPropertyValue: () => "" }),
    console, DOMParser: class { parseFromString() { return { body: { textContent: "" } }; } },
  });
  document.events.DOMContentLoaded();
  return {
    element, media, flights, styles, requests,
    map: () => map,
    resize() { (windowEvents.resize || []).forEach((callback) => callback()); },
  };
}

async function settled() {
  for (let i = 0; i < 5; i++) await new Promise(setImmediate);
}

const first = alert(1, "10, 20", "3", "mapbox://styles/mongabay/one");
const second = alert(2, "-4, 50", "5", "mapbox://styles/mongabay/two");

test("mobile focuses the first article after a late map load and follows buttons and swipes", async () => {
  const app = start({ articles: [first, second] });
  await settled();
  assert.equal(app.flights.length, 0);
  app.map().trigger("load");
  assert.deepEqual(Array.from(app.flights[0].center), [20, 10]);
  assert.equal(app.flights[0].zoom, 3);
  assert.equal(app.styles.at(-1), first.mapBoxStyle);

  app.element("alerts-slider-next").emit("click");
  await settled();
  assert.deepEqual(Array.from(app.flights.at(-1).center), [50, -4]);
  assert.equal(app.flights.at(-1).zoom, 5);
  assert.equal(app.styles.at(-1), second.mapBoxStyle);

  const count = app.flights.length;
  app.element("alerts-article-grid").emit("scroll");
  await settled();
  assert.equal(app.flights.length, count, "repeated scroll events must not refocus the same card");

  app.element("alerts-article-grid").scrollLeft = 0;
  app.element("alerts-article-grid").emit("scroll");
  await settled();
  assert.deepEqual(Array.from(app.flights.at(-1).center), [20, 10]);
});

test("desktop does not auto-focus; entering mobile focuses the visible article", async () => {
  const app = start({ mobile: false, articles: [first, second] });
  app.map().trigger("load");
  await settled();
  assert.equal(app.flights.length, 0);
  app.element("alerts-article-grid").scrollLeft = 116;
  app.element("alerts-article-grid").emit("scroll");
  await settled();
  assert.equal(app.flights.length, 0);
  app.media.matches = true;
  app.resize();
  assert.deepEqual(Array.from(app.flights.at(-1).center), [50, -4]);
  app.media.matches = false;
  app.resize();
  assert.equal(app.styles.at(-1), "mapbox://styles/mapbox/satellite-streets-v12");
});

test("filter reset refocuses the first result and ignores loading cards", async () => {
  const app = start({ articles: [first, second] });
  app.map().trigger("load");
  await settled();
  app.element("alerts-slider-next").emit("click");
  await settled();
  assert.deepEqual(Array.from(app.flights.at(-1).center), [50, -4]);
  app.element("alerts-location-filter").emit("change");
  await settled();
  assert.deepEqual(Array.from(app.flights.at(-1).center), [20, 10]);
});

test("closing a marker's article returns the map to the visible mobile card", async () => {
  const app = start({ articles: [first, second] });
  app.map().trigger("load");
  await settled();
  app.map().trigger("click", { features: [{ properties: { id: 2 } }] });
  await settled();
  assert.equal(app.element("alerts-article-dialog").open, true);
  assert.deepEqual(Array.from(app.flights.at(-1).center), [50, -4]);
  app.element("alerts-article-dialog").close();
  assert.deepEqual(Array.from(app.flights.at(-1).center), [20, 10]);
  assert.equal(app.styles.at(-1), first.mapBoxStyle);
});

test("no article means no automatic map movement", async () => {
  const app = start({ articles: [] });
  app.map().trigger("load");
  await settled();
  assert.equal(app.flights.length, 0);
});

test("article cards show all bylines on desktop and mobile, but omit missing bylines", async () => {
  const withAuthors = {
    ...first,
    byline: { nodes: [{ name: "A & B" }, { name: "Second author" }] },
  };
  const app = start({ articles: [withAuthors, second] });
  await settled();
  assert.match(app.requests.find((query) => query.includes("AlertArticles")), /byline\s*\{\s*nodes\s*\{\s*name\s*\}/);
  const cards = app.element("alerts-article-grid").children;
  const desktopMeta = cards[0].children[0].children.find((child) => child.classes.has("post-meta"));
  const mobileInner = cards[0].children[1].children.find((child) => child.classes.has("alerts-card-inner"));
  const mobileMeta = mobileInner.children.find((child) => child.classes.has("alerts-card-meta"));
  const authorDate = mobileMeta.children.find((child) => child.classes.has("alerts-card-author-date"));
  assert.equal(desktopMeta.children[0].textContent, "A & B, Second author");
  assert.equal(authorDate.children[0].textContent, "A & B, Second author");
  assert.ok(authorDate.children[1].classes.has("alerts-card-date"));

  const noAuthorDesktop = cards[1].children[0].children.find((child) => child.classes.has("post-meta"));
  const noAuthorInner = cards[1].children[1].children.find((child) => child.classes.has("alerts-card-inner"));
  const noAuthorMeta = noAuthorInner.children.find((child) => child.classes.has("alerts-card-meta"));
  const noAuthorDate = noAuthorMeta.children.find((child) => child.classes.has("alerts-card-author-date"));
  assert.equal(noAuthorDesktop.children.some((child) => child.classes.has("byline")), false);
  assert.equal(noAuthorDate.children.some((child) => child.classes.has("alerts-card-byline")), false);
});

test("the cached index endpoint replaces paged GraphQL index requests, and article details are fetched once", async () => {
  const app = start({ articles: [first, second], mapIndex: [first, second], indexEndpoint: "/wp-json/mongabay/v1/alerts-map-index" });
  await settled();
  assert.equal(app.requests.filter((request) => request.startsWith("GET ")).length, 1);
  assert.equal(app.requests.some((request) => request.includes("AlertMapIndex")), false);
  app.map().trigger("load");
  await settled();
  assert.equal(app.map().sources["alerts-markers"].data.features.length, 2);

  const card = app.element("alerts-article-grid").children[0];
  card.children[0].emit("click", { preventDefault() {} });
  await settled();
  app.element("alerts-article-dialog").close();
  card.children[0].emit("click", { preventDefault() {} });
  await settled();
  assert.equal(app.requests.filter((request) => request.includes("AlertArticleDetails")).length, 1);
});
