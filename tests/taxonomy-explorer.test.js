const assert = require("node:assert/strict");
const { readFileSync } = require("node:fs");
const { test } = require("node:test");
const vm = require("node:vm");

const source = readFileSync(`${__dirname}/../js/lib/taxonomy-explorer.js`, "utf8");

class Element {
  constructor() {
    this.children = [];
    this.events = new Map();
    this.attributes = new Map();
    this.hidden = false;
    this.value = "";
  }
  set innerHTML(value) { this.value = value; }
  addEventListener(name, callback) { this.events.set(name, callback); }
  on(name, callback) { this.events.set(name, callback); }
  appendChild(child) { this.children.push(child); }
  replaceChildren(...children) { this.children = children; }
  setAttribute(name, value) { this.attributes.set(name, value); }
  removeAttribute(name) { this.attributes.delete(name); }
  focus() {}
}

function term(id, name, parent = null) {
  return {
    databaseId: id, name, uri: `/location/${id}/`,
    parent: parent === null ? null : { node: { databaseId: parent } },
  };
}

function connection(nodes, hasNextPage = false, endCursor = null) {
  return { nodes, pageInfo: { hasNextPage, endCursor } };
}

function start(responses, taxonomy = null, reducedMotion = false, darkMode = false) {
  const elements = new Map();
  const element = (name) => {
    const id = `taxonomy-explorer${name ? `-${name}` : ""}`;
    if (!elements.has(id)) elements.set(id, new Element());
    return elements.get(id);
  };
  element("taxonomy").value = "locations";
  const requests = [];
  const plots = [];
  const levels = [];
  const animations = [];
  const errors = [];
  vm.runInNewContext(source, {
    document: {
      getElementById: (id) => id === "taxonomy-explorer-taxonomy" && taxonomy
        ? null : element(id.replace(/^taxonomy-explorer-?/, "")),
      createElement: () => new Element(),
      documentElement: { lang: "en" }, body: { classList: { contains: () => darkMode } },
    },
    window: {
      location: { origin: "https://example.test" },
      matchMedia: () => ({ matches: reducedMotion }),
      taxonomyExplorerConfig: {
        taxonomy,
        graphqlEndpoint: "/graphql", locationsLabel: "Locations", topicsLabel: "Topics",
        loadingLabel: "Loading", errorLabel: "Error", emptyLabel: "Empty", readyLabel: "Ready",
      },
      Plotly: {
        react: async (chart, data) => {
          chart.data = data;
          plots.push(data[0]);
        },
        animate: async (chart, frame, options) => {
          chart.data[0].level = frame.data[0].level;
          levels.push(frame.data[0].level);
          animations.push({ frame, options });
        },
      },
    },
    getComputedStyle: () => ({
      getPropertyValue: (name) => name === "--ocean-primary-color-dark" ? "#79c7ff" : "#006fcf",
    }),
    URL,
    fetch: async (url, options) => {
      requests.push(JSON.parse(options.body));
      assert.ok(responses.length, "Unexpected GraphQL request");
      return { ok: true, json: async () => responses.shift() };
    },
    console: { error: (...args) => errors.push(args) },
  });
  return { element, requests, plots, levels, animations, errors };
}

async function settled(app) {
  for (let attempt = 0; attempt < 20; attempt++) {
    await new Promise(setImmediate);
    if (!app.element("taxonomy").disabled) return;
  }
  assert.fail("Explorer did not finish loading");
}

test("paginates all terms, uses unique IDs and weights each leaf equally", async () => {
  const app = start([
    { data: { locations: connection([term(2, "Shared", 1), term(1, "Continent")], true, "next") } },
    { data: { locations: connection([term(3, "Shared", 1), term(4, "Island")]) } },
  ]);
  await settled(app);
  assert.equal(app.errors.length, 0);
  assert.equal(app.requests[1].variables.after, "next");
  assert.match(app.requests[0].query, /hideEmpty: false/);
  const trace = app.plots[0];
  const value = (id) => trace.values[trace.ids.indexOf(id)];
  assert.equal(trace.branchvalues, "total");
  assert.equal(value("locations:2"), 1);
  assert.equal(value("locations:3"), 1);
  assert.equal(value("locations:4"), 1);
  assert.equal(value("locations:1"), 2);
  assert.equal(value("locations"), 3);
  assert.equal(trace.parents[trace.ids.indexOf("locations:2")], "locations:1");
});

test("drills via term buttons and chart clicks, restores breadcrumbs, and caches taxonomy switches", async () => {
  const app = start([
    { data: { locations: connection([term(1, "Continent"), term(2, "Country", 1)]) } },
    { data: { topics: connection([term(1, "Forests")]) } },
  ]);
  await settled(app);
  await app.element("terms").children[0].children[0].events.get("click")();
  assert.equal(app.levels.at(-1), "locations:1");
  assert.equal(app.element("selected").textContent, "Continent");
  await app.element("terms").children[0].children[0].events.get("click")();
  assert.equal(app.levels.at(-1), "locations:1");
  assert.equal(app.element("archive").href, "https://example.test/location/2/");
  assert.equal(app.element("leaf").hidden, false);
  await app.element("breadcrumbs").children[0].children[0].events.get("click")();
  assert.equal(app.levels.at(-1), "locations");
  assert.equal(app.element("chart").events.get("plotly_sunburstclick")({ points: [{ id: "locations:1" }] }), false);
  await settled(app);
  assert.equal(app.element("selected").textContent, "Continent");
  app.element("taxonomy").value = "topics";
  await app.element("taxonomy").events.get("change")();
  assert.equal(app.element("selected").textContent, "Topics");
  app.element("taxonomy").value = "locations";
  await app.element("taxonomy").events.get("change")();
  assert.equal(app.requests.length, 2);
  assert.equal(app.element("selected").textContent, "Locations");
});

test("rejects repeating pagination cursors and retries without using partial data", async () => {
  const app = start([
    { data: { locations: connection([term(1, "First")], true, "same") } },
    { data: { locations: connection([term(2, "Second")], true, "same") } },
    { data: { locations: connection([term(3, "Complete")]) } },
  ]);
  await settled(app);
  assert.equal(app.plots.length, 0);
  assert.equal(app.element("status").textContent, "Error");
  assert.equal(app.element("retry").hidden, false);
  assert.equal(app.errors.length, 1);
  await app.element("retry").events.get("click")();
  assert.equal(app.plots.length, 1);
  assert.equal(app.plots[0].ids.length, 2);
});

test("reports GraphQL and hierarchy errors instead of showing an incomplete chart", async (t) => {
  for (const [name, result] of [
    ["GraphQL error", { errors: [{ message: "Unavailable" }] }],
    ["missing parent", { data: { locations: connection([term(2, "Orphan", 1)]) } }],
    ["cycle", { data: { locations: connection([term(1, "A", 2), term(2, "B", 1)]) } }],
    ["duplicate IDs", { data: { locations: connection([term(1, "A"), term(1, "B")]) } }],
    ["unsafe archive", { data: { locations: connection([{ ...term(1, "A"), uri: "javascript:alert(1)" }]) } }],
  ]) {
    await t.test(name, async () => {
      const app = start([result]);
      await settled(app);
      assert.equal(app.plots.length, 0);
      assert.equal(app.errors.length, 1);
      assert.equal(app.element("results").hidden, true);
      assert.equal(app.element("retry").hidden, false);
    });
  }
});

test("shows an empty state without drawing a synthetic root as a real term", async () => {
  const app = start([{ data: { locations: connection([]) } }]);
  await settled(app);
  assert.equal(app.plots.length, 0);
  assert.equal(app.element("status").textContent, "Empty");
  assert.equal(app.element("taxonomy").disabled, false);
});

test("loads the page taxonomy without a selector and preserves drilldown", async (t) => {
  for (const taxonomy of ["locations", "topics"]) {
    await t.test(taxonomy, async () => {
      const app = start([{ data: { [taxonomy]: connection([term(1, "Parent"), term(2, "Leaf", 1)]) } }], taxonomy);
      await settled(app);
      assert.equal(app.errors.length, 0);
      assert.match(app.requests[0].query, new RegExp(`${taxonomy}\\(first:`));
      assert.equal(app.plots[0].level, taxonomy);
      await app.element("terms").children[0].children[0].events.get("click")();
      assert.equal(app.levels.at(-1), `${taxonomy}:1`);
      await app.element("breadcrumbs").children[0].children[0].events.get("click")();
      assert.equal(app.levels.at(-1), taxonomy);
    });
  }
});

test("animates drilldown and breadcrumbs but does not animate leaf selection", async () => {
  const app = start([{ data: { locations: connection([term(1, "Parent"), term(2, "Leaf", 1)]) } }]);
  await settled(app);
  await app.element("terms").children[0].children[0].events.get("click")();
  assert.equal(app.animations.length, 1);
  assert.equal(app.animations[0].frame.data[0].level, "locations:1");
  assert.equal(app.animations[0].options.transition.duration, 400);
  assert.equal(app.animations[0].options.transition.easing, "cubic-in-out");
  assert.equal(app.animations[0].options.frame.duration, 400);
  assert.equal(app.animations[0].options.frame.redraw, false);
  await app.element("terms").children[0].children[0].events.get("click")();
  assert.equal(app.animations.length, 1);
  assert.equal(app.element("selected").textContent, "Leaf");
  await app.element("breadcrumbs").children[0].children[0].events.get("click")();
  assert.equal(app.animations.length, 2);
  assert.equal(app.animations[1].frame.data[0].level, "locations");
});

test("respects reduced motion for sunburst navigation", async () => {
  const app = start([{ data: { topics: connection([term(1, "Parent"), term(2, "Leaf", 1)]) } }], "topics", true);
  await settled(app);
  await app.element("terms").children[0].children[0].events.get("click")();
  assert.equal(app.animations[0].options.transition.duration, 0);
  assert.equal(app.animations[0].options.frame.duration, 0);
  assert.equal(app.element("selected").textContent, "Parent");
});

test("returns from deep branches and selected leaves through adjacent levels", async (t) => {
  for (const selectLeaf of [false, true]) {
    await t.test(selectLeaf ? "selected leaf" : "branch", async () => {
      const app = start([{ data: { locations: connection([
        term(1, "Continent"), term(2, "Country", 1), term(3, "Region", 2), term(4, "Place", 3),
      ]) } }], "locations");
      await settled(app);
      for (let depth = 0; depth < (selectLeaf ? 4 : 3); depth++) {
        await app.element("terms").children[0].children[0].events.get("click")();
      }
      const previousAnimations = app.animations.length;
      await app.element("breadcrumbs").children[0].children[0].events.get("click")();
      const steps = app.animations.slice(previousAnimations);
      assert.deepEqual(steps.map((step) => step.frame.data[0].level), ["locations:2", "locations:1", "locations"]);
      assert.equal(steps.reduce((duration, step) => duration + step.options.transition.duration, 0), 400);
      assert.equal(app.element("selected").textContent, "Locations");
      assert.equal(app.element("breadcrumbs").children.length, 1);
      assert.equal(app.errors.length, 0);
      await app.element("terms").children[0].children[0].events.get("click")();
      assert.equal(app.element("selected").textContent, "Continent");
    });
  }
});

test("colors flagged ocean branches in both taxonomies without overriding other branches", async (t) => {
  for (const taxonomy of ["locations", "topics"]) {
    for (const darkMode of [false, true]) {
      await t.test(`${taxonomy}, ${darkMode ? "dark" : "light"}`, async () => {
        const app = start([{ data: { [taxonomy]: connection([
          { ...term(1, "Océanos"), isOceanRelated: true },
          { ...term(2, "Coral reefs", 1), isOceanRelated: false },
          { ...term(3, "Forests"), isOceanRelated: false },
        ]) } }], taxonomy, false, darkMode);
        await settled(app);
        assert.match(app.requests[0].query, /isOceanRelated/);
        const trace = app.plots[0];
        const color = (id) => trace.marker.colors[trace.ids.indexOf(id)];
        assert.equal(color(`${taxonomy}:1`), darkMode ? "#79c7ff" : "#006fcf");
        assert.equal(color(`${taxonomy}:2`), null, "Descendants should inherit Plotly's branch color");
        assert.equal(color(`${taxonomy}:3`), null, "Unrelated branches should keep Plotly's default colors");
        assert.equal(color(taxonomy), null, "The root should not become an ocean branch");
        await app.element("terms").children[1].children[0].events.get("click")();
        await app.element("breadcrumbs").children[0].children[0].events.get("click")();
        assert.equal(color(`${taxonomy}:1`), darkMode ? "#79c7ff" : "#006fcf");
        assert.equal(app.errors.length, 0);
      });
    }
  }
});
