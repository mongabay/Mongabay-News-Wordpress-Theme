const assert = require("node:assert/strict");
const { readFileSync } = require("node:fs");
const { test } = require("node:test");
const vm = require("node:vm");

const dialogTemplate = readFileSync(`${__dirname}/../components/lib/shorts-dialog.php`, "utf8");
const dialogScript = dialogTemplate.match(/<script>([\s\S]*?)<\/script>/)[1];
const scrollScript = readFileSync(`${__dirname}/../js/lib/short-videos-scroll.js`, "utf8");

function element() {
  const listeners = {};
  return {
    dataset: {},
    style: {},
    innerHTML: "",
    classList: { add() {}, remove() {}, toggle() {} },
    addEventListener(name, handler) {
      (listeners[name] ||= []).push(handler);
    },
    emit(name, event = {}) {
      for (const handler of listeners[name] || []) {
        handler({ preventDefault() {}, stopPropagation() {}, target: this, ...event });
      }
    },
    listenerCount(name) {
      return (listeners[name] || []).length;
    },
    querySelectorAll() { return []; },
  };
}

function videoCard(number) {
  const card = element();
  card.dataset.mediaFormat = "video";
  const fields = {
    ".title": { textContent: `Video ${number}` },
    ".post-excerpt": { innerHTML: "" },
    ".post-meta .byline": { textContent: "Author" },
    ".post-meta .date": { textContent: "Today" },
    ".shorts-media-embed": { innerHTML: `player-${number}` },
  };
  card.querySelector = (selector) => fields[selector];
  card.closest = () => card;
  return card;
}

test("dynamically loaded videos open the player and retain working navigation", async () => {
  const cards = Array.from({ length: 5 }, (_, i) => videoCard(i + 1));
  const videoBody = element();
  videoBody.querySelector = () => null;
  const videoDialog = element();
  videoDialog.querySelector = () => videoBody;
  videoDialog.showModal = () => { videoDialog.open = true; };
  videoDialog.close = () => { videoDialog.open = false; videoDialog.emit("close"); };
  const share = element();
  const dialog = element();
  const prev = element();
  const next = element();
  const loading = element();
  const container = element();
  let pendingChildren = [];
  container.scrollLeft = 100;
  container.clientWidth = 100;
  container.scrollWidth = 200;
  container.getAttribute = (name) => ({ "data-page": "1", "data-has-more": "true" })[name];
  container.setAttribute = () => {};
  container.insertBefore = (child) => {
    cards.push(child);
    pendingChildren.shift();
  };
  const selectors = {
    "#shorts-dialog": dialog,
    "#shorts-video-dialog": videoDialog,
    ".shorts-video-modal-body": videoBody,
    "a.close-button": element(),
    "a.close-video-button": element(),
    ".shorts-video-prev": prev,
    ".shorts-video-next": next,
    "a.back-button": element(),
    "a.share": element(),
    "#shorts-overview": element(),
    "#shorts-share": share,
  };
  const document = {
    readyState: "complete",
    querySelector: (selector) => selectors[selector],
    querySelectorAll: (selector) => selector === ".shorts-trigger" || selector === ".shorts-video-card" ? cards : [],
    getElementById: (id) => ({
      "shorts-share": share,
      "short-videos-listing": container,
      "short-videos-loading": loading,
    })[id],
    createElement() {
      pendingChildren = [];
      return {
        set innerHTML(html) { pendingChildren.push(videoCard(Number(html))); },
        get firstChild() { return pendingChildren[0]; },
      };
    },
  };
  let page = 5;
  const context = {
    document,
    window: { addEventListener() {} },
    console: { log() {}, error: assert.fail },
    FormData: class { append() {} },
    fetch: async () => ({
      json: async () => ({ success: true, data: { html: String(++page), has_more: page < 7 } }),
    }),
  };
  vm.runInNewContext(dialogScript, context);
  vm.runInNewContext(scrollScript, context);

  cards[0].emit("click");
  assert.equal(videoDialog.open, true);
  assert.equal(videoBody.innerHTML, "player-1");
  videoDialog.close();

  container.emit("scroll");
  await new Promise(setImmediate);
  assert.equal(cards.length, 6);
  cards[5].emit("click");
  assert.equal(videoDialog.open, true);
  assert.equal(videoBody.innerHTML, "player-6");
  videoDialog.close();

  container.emit("scroll");
  await new Promise(setImmediate);
  assert.equal(cards.length, 7);
  cards[6].emit("click");
  assert.equal(videoDialog.open, true);
  assert.equal(videoBody.innerHTML, "player-7");
  videoDialog.close();
  cards[5].emit("click");
  next.emit("click");
  assert.equal(videoBody.innerHTML, "player-7");
  prev.emit("click");
  assert.equal(videoBody.innerHTML, "player-6");
  assert.equal(cards[0].listenerCount("click"), 1);
  assert.equal(cards[5].listenerCount("click"), 1);
  assert.equal(next.listenerCount("click"), 1);
});
