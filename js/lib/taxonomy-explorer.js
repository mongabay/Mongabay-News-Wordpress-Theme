(function () {
  const explorer = document.getElementById("taxonomy-explorer");
  if (!explorer) return;

  const config = window.taxonomyExplorerConfig;
  const select = document.getElementById("taxonomy-explorer-taxonomy");
  const status = document.getElementById("taxonomy-explorer-status");
  const retry = document.getElementById("taxonomy-explorer-retry");
  const results = document.getElementById("taxonomy-explorer-results");
  const chart = document.getElementById("taxonomy-explorer-chart");
  const breadcrumbs = document.getElementById("taxonomy-explorer-breadcrumbs");
  const heading = document.getElementById("taxonomy-explorer-selected");
  const termsList = document.getElementById("taxonomy-explorer-terms");
  const archive = document.getElementById("taxonomy-explorer-archive");
  const leaf = document.getElementById("taxonomy-explorer-leaf");
  const cache = new Map();
  let hierarchy;
  let busy = false;
  let chartReady = false;

  function escapeLabel(label) {
    return label.replace(/[&<>"']/g, (character) => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
    })[character]);
  }

  function buildHierarchy(terms, taxonomy, label) {
    const root = { id: taxonomy, name: label, children: [], parent: null, url: null };
    const nodes = new Map([[root.id, root]]);
    const decoder = document.createElement("textarea");
    terms.forEach((term) => {
      if (!Number.isInteger(term.databaseId) || term.databaseId <= 0 || typeof term.name !== "string") {
        throw new Error("Invalid taxonomy term");
      }
      const id = `${taxonomy}:${term.databaseId}`;
      if (nodes.has(id)) throw new Error("Duplicate taxonomy term");
      decoder.innerHTML = term.name;
      let url = null;
      if (term.uri) {
        const parsed = new URL(term.uri, window.location.origin);
        if (parsed.origin !== window.location.origin || !["http:", "https:"].includes(parsed.protocol)) {
          throw new Error("Invalid taxonomy archive URL");
        }
        url = parsed.href;
      }
      nodes.set(id, {
        id, name: decoder.value, url, children: [],
        isOceanRelated: term.isOceanRelated === true,
        parentId: term.parent?.node ? `${taxonomy}:${term.parent.node.databaseId}` : root.id,
      });
    });

    for (const node of nodes.values()) {
      if (node === root) continue;
      node.parent = nodes.get(node.parentId);
      if (!node.parent) throw new Error("Taxonomy parent is missing");
      node.parent.children.push(node);
    }

    const visiting = new Set();
    function weigh(node) {
      if (visiting.has(node.id)) throw new Error("Taxonomy hierarchy contains a cycle");
      if (node.value !== undefined) return node.value;
      visiting.add(node.id);
      node.children.sort((a, b) => a.name.localeCompare(b.name, document.documentElement.lang || undefined));
      node.value = node.children.length ? node.children.reduce((sum, child) => sum + weigh(child), 0) : 1;
      visiting.delete(node.id);
      return node.value;
    }
    // Visit every node so a disconnected cycle cannot silently disappear.
    for (const node of nodes.values()) weigh(node);
    return { root, nodes };
  }

  async function fetchTerms(taxonomy) {
    const field = { locations: "locations", topics: "topics" }[taxonomy];
    if (!field) throw new Error("Unsupported taxonomy");
    const query = `
      query TaxonomyExplorer($after: String) {
        ${field}(first: 100, after: $after, where: { hideEmpty: false, orderby: NAME, order: ASC }) {
          nodes { databaseId name uri isOceanRelated parent { node { databaseId } } }
          pageInfo { hasNextPage endCursor }
        }
      }
    `;
    const terms = [];
    const cursors = new Set();
    let after = null;
    while (true) {
      const response = await fetch(config.graphqlEndpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ query, variables: { after } }),
      });
      if (!response.ok) throw new Error(`Taxonomy request failed with status ${response.status}`);
      const result = await response.json();
      if (result.errors?.length) throw new Error(result.errors.map((error) => error.message).join(", "));
      const connection = result.data?.[field];
      if (!Array.isArray(connection?.nodes) || typeof connection.pageInfo?.hasNextPage !== "boolean") {
        throw new Error("Taxonomy connection is unavailable");
      }
      terms.push(...connection.nodes);
      if (!connection.pageInfo.hasNextPage) return terms;
      const cursor = connection.pageInfo.endCursor;
      if (typeof cursor !== "string" || !cursor || cursors.has(cursor)) {
        throw new Error("Taxonomy pagination returned an invalid cursor");
      }
      cursors.add(cursor);
      after = cursor;
    }
  }

  function renderNavigation(node) {
    heading.textContent = node.name;
    archive.hidden = !node.url;
    if (node.url) archive.href = node.url;
    else archive.removeAttribute("href");
    const path = [];
    for (let ancestor = node; ancestor; ancestor = ancestor.parent) path.unshift(ancestor);
    breadcrumbs.replaceChildren(...path.map((ancestor) => {
      const item = document.createElement("li");
      if (ancestor === node) {
        item.textContent = ancestor.name;
        item.setAttribute("aria-current", "location");
      } else {
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = ancestor.name;
        button.addEventListener("click", () => focusNode(ancestor));
        item.appendChild(button);
      }
      return item;
    }));
    termsList.replaceChildren(...node.children.map((child) => {
      const item = document.createElement("li");
      const button = document.createElement("button");
      button.type = "button";
      button.textContent = child.name;
      button.addEventListener("click", () => focusNode(child));
      item.appendChild(button);
      return item;
    }));
    leaf.hidden = node.children.length > 0;
  }

  function showError(error) {
    console.error("Unable to display the taxonomy explorer.", error);
    status.textContent = config?.errorLabel || "Could not load the taxonomy explorer. Please try again.";
    retry.hidden = false;
    results.hidden = true;
  }

  async function focusNode(node) {
    if (busy) return;
    busy = true;
    if (select) select.disabled = true;
    try {
      // Leaves remain in their parent's ring while their archive link is selected.
      const level = node.children.length ? node.id : node.parent.id;
      if (chart.data[0].level !== level) {
        const ancestors = [];
        for (let ancestor = hierarchy.nodes.get(chart.data[0].level).parent; ancestor; ancestor = ancestor.parent) {
          ancestors.push(ancestor.id);
          if (ancestor.id === level) break;
        }
        // Plotly cannot interpolate exits safely when an upward jump skips visible rings.
        const levels = ancestors.at(-1) === level ? ancestors : [level];
        const duration = window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 400 / levels.length;
        for (const nextLevel of levels) {
          await window.Plotly.animate(chart, {
            data: [{ level: nextLevel }],
            traces: [0],
          }, {
            frame: { duration, redraw: false },
            transition: { duration, easing: "cubic-in-out" },
            mode: "immediate",
            fromcurrent: true,
          });
        }
      }
      renderNavigation(node);
      heading.focus({ preventScroll: true });
    } catch (error) {
      showError(error);
    } finally {
      busy = false;
      if (select) select.disabled = false;
    }
  }

  async function loadTaxonomy() {
    if (busy) return;
    busy = true;
    if (select) select.disabled = true;
    retry.hidden = true;
    results.hidden = true;
    results.setAttribute("aria-busy", "true");
    status.textContent = config?.loadingLabel || "Loading terms...";
    try {
      if (!config?.graphqlEndpoint) throw new Error("Taxonomy explorer configuration is missing");
      if (!window.Plotly) throw new Error("Plotly is unavailable");
      const taxonomy = config.taxonomy || select?.value;
      const label = taxonomy === "locations" ? config.locationsLabel : config.topicsLabel;
      if (!cache.has(taxonomy)) {
        cache.set(taxonomy, buildHierarchy(await fetchTerms(taxonomy), taxonomy, label));
      }
      hierarchy = cache.get(taxonomy);
      if (hierarchy.nodes.size === 1) {
        status.textContent = config.emptyLabel;
        return;
      }
      const nodes = Array.from(hierarchy.nodes.values());
      const style = getComputedStyle(document.body);
      const oceanColor = style.getPropertyValue(
        document.body.classList.contains("dark-mode") ? "--ocean-primary-color-dark" : "--ocean-primary-color"
      ).trim();
      results.hidden = false;
      await window.Plotly.react(chart, [{
        type: "sunburst",
        ids: nodes.map((node) => node.id),
        labels: nodes.map((node) => escapeLabel(node.name)),
        parents: nodes.map((node) => node.parent?.id || ""),
        values: nodes.map((node) => node.value),
        branchvalues: "total",
        level: hierarchy.root.id,
        maxdepth: 3,
        sort: false,
        insidetextorientation: "auto",
        hovertemplate: "%{label}<extra></extra>",
        marker: {
          colors: nodes.map((node) => node.isOceanRelated ? oceanColor : null),
          line: { width: 1, color: style.backgroundColor },
        },
      }], {
        margin: { t: 12, r: 12, b: 12, l: 12 },
        paper_bgcolor: "rgba(0,0,0,0)",
        font: { family: style.fontFamily, color: style.color },
        sunburstcolorway: ["#006a54", "#738b87", "#87b37a", "#c5a547", "#558da0", "#aa7967"],
        extendsunburstcolors: true,
        transition: { duration: 0 },
      }, { responsive: true, displayModeBar: false, displaylogo: false });
      if (!chartReady) {
        chart.on("plotly_sunburstclick", (event) => {
          const node = hierarchy.nodes.get(event.points?.[0]?.id);
          if (node) focusNode(node);
          return false;
        });
        chartReady = true;
      }
      renderNavigation(hierarchy.root);
      status.textContent = config.readyLabel;
    } catch (error) {
      showError(error);
    } finally {
      busy = false;
      if (select) select.disabled = false;
      results.setAttribute("aria-busy", "false");
    }
  }

  if (select) select.addEventListener("change", loadTaxonomy);
  retry.addEventListener("click", loadTaxonomy);
  loadTaxonomy();
})();
