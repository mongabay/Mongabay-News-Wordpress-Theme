const assert = require("node:assert/strict");
const { readFileSync } = require("node:fs");
const { test } = require("node:test");
const vm = require("node:vm");

const source = readFileSync(`${__dirname}/../js/lib/sidebar-highlighter.js`, "utf8");

test("sidebar highlighting follows the viewport after resizing cached pages", () => {
  const media = { matches: false };
  const classes = new Set();
  const item = {
    nodeName: "LI",
    querySelector: () => ({ getAttribute: () => "#section" }),
    classList: {
      add: (value) => classes.add(value),
      remove: (value) => classes.delete(value),
    },
  };
  let scroll;
  vm.runInNewContext(source, {
    document: {
      querySelector: (selector) =>
        selector === "ul.no-bullets" ? { childNodes: [item] } : { offsetTop: 0 },
    },
    window: {
      scrollY: 100,
      matchMedia: () => media,
      addEventListener: (name, callback) => { scroll = callback; },
    },
  });
  scroll();
  assert.equal(classes.has("active"), false);
  media.matches = true;
  scroll();
  assert.equal(classes.has("active"), true);
});

test("pages without a sidebar can load the shared script", () => {
  let scroll;
  vm.runInNewContext(source, {
    document: { querySelector: () => null },
    window: {
      scrollY: 100,
      matchMedia: () => ({ matches: true }),
      addEventListener: (name, callback) => { scroll = callback; },
    },
  });
  assert.doesNotThrow(() => scroll());
});
