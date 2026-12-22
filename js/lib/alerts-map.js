(function () {
  const config = window.alertsMapConfig || {};
  const GRAPHQL_ENDPOINT = config.graphqlEndpoint || "/graphql";
  const INDEX_ENDPOINT = config.indexEndpoint || "";
  const MAPBOX_TOKEN = config.mapboxToken || "";
  const mobileViewport = window.matchMedia("(max-width: 768px)");
  const markerSourceId = "alerts-markers";
  const markerLayerId = "alerts-marker-circles";
  const DEFAULT_MAP_STYLE = "mapbox://styles/mapbox/satellite-streets-v12";

  let map;
  let currentMapStyle = DEFAULT_MAP_STYLE;
  let mapReady = false;
  let indexReady = false;
  let mapAlerts = [];
  let filteredAlerts = [];
  let filteredMapAlerts = [];
  let selectedAlertId = null;
  let articleDetailsRequest = 0;
  let nextCursor = null;
  let hasMore = true;
  let loading = false;
  let loadFailed = false;
  let requestGeneration = 0;
  let articleRequest;
  let nearPageEnd = false;
  let nearPaneEnd = false;
  let mobileFocusFrame = null;
  const articleDetailsCache = new Map();

  function buildQuery(location, topic) {
    const taxFilters = [];
    if (location !== "all") {
      taxFilters.push(`{taxonomy: LOCATION, terms: [${JSON.stringify(location)}], field: SLUG, operator: IN, includeChildren: false}`);
    }
    if (topic !== "all") {
      taxFilters.push(`{taxonomy: TOPIC, terms: [${JSON.stringify(topic)}], field: SLUG, operator: IN, includeChildren: false}`);
    }
    const taxQuery = taxFilters.length ? `taxQuery: { relation: AND, taxArray: [${taxFilters.join(", ")}] },` : "";
    return `
      query AlertArticles($after: String) {
        shortArticles(first: 20, after: $after, where: { hasAlert: true, status: PUBLISH, ${taxQuery} orderby: { field: DATE, order: DESC } }) {
          nodes {
            databaseId
            title
            uri
            date
            excerpt
            alert
            alertMapCoordinates
            alertMapZoom
            alertMapSource
            mapBoxStyle
            articleLink
            byline { nodes { name } }
            featuredImage {
              node {
                sourceUrl(size: MEDIUM)
              }
            }
            topics { nodes { name slug } }
            locations {
              nodes {
                name slug
              }
            }
          }
          pageInfo { hasNextPage endCursor }
        }
      }
    `;
  }

  async function fetchConnection(query, after, signal) {
    const response = await fetch(GRAPHQL_ENDPOINT, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ query, variables: { after } }),
      signal,
    });
    if (!response.ok) {
      throw new Error(`Alert request failed with status ${response.status}`);
    }
    const result = await response.json();
    if (result.errors?.length || !result.data?.shortArticles) {
      throw new Error(result.errors?.map((error) => error.message).join(", ") || "Alert data is unavailable");
    }
    const connection = result.data.shortArticles;
    if (connection.pageInfo.hasNextPage && (!connection.pageInfo.endCursor || connection.pageInfo.endCursor === after)) {
      throw new Error("Alert pagination returned an invalid cursor");
    }
    return connection;
  }

  function parseCoordinates(coordString) {
    if (!coordString) return null;
    const parts = coordString.split(",").map((part) => Number.parseFloat(part.trim()));
    return parts.length >= 2 && parts.every(Number.isFinite) ? [parts[1], parts[0]] : null;
  }

  function formatDate(dateString) {
    const date = new Date(dateString);
    return Number.isNaN(date.getTime())
      ? ""
      : date.toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" });
  }

  function getTerms(alert, taxonomy) {
    return alert[taxonomy]?.nodes || [];
  }

  function getTermLabel(term) {
    return term.name || term.slug?.replace(/-/g, " ").replace(/\b\w/g, (letter) => letter.toUpperCase()) || "";
  }

  function getTermValue(term) {
    return term.slug || getTermLabel(term).toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
  }

  function getThemeColor(name, fallback) {
    return getComputedStyle(document.body).getPropertyValue(name).trim() || fallback;
  }

  function getMarkerColorExpression() {
    return [
      "case",
      ["==", ["get", "id"], selectedAlertId ?? -1],
      getThemeColor("--theme-emerald-green", "#006a54"),
      getThemeColor("--theme-red", "#e63946"),
    ];
  }

  function isMapboxStyleUrl(value) {
    if (typeof value !== "string") return false;
    const trimmed = value.trim();
    return /^mapbox:\/\/styles\/\S+$/.test(trimmed) ||
      /^https:\/\/api\.mapbox\.com\/styles\/v1\/\S+$/.test(trimmed);
  }

  function applyMapStyle(styleUrl) {
    const nextStyle = isMapboxStyleUrl(styleUrl) ? styleUrl.trim() : DEFAULT_MAP_STYLE;
    if (!map || nextStyle === currentMapStyle) return;
    currentMapStyle = nextStyle;
    map.setStyle(nextStyle);
  }

  function addMarkersLayer() {
    if (map.getSource(markerSourceId)) return;
    map.addSource(markerSourceId, {
      type: "geojson",
      data: { type: "FeatureCollection", features: [] },
    });
    map.addLayer({
      id: markerLayerId,
      type: "circle",
      source: markerSourceId,
      paint: {
        "circle-color": getMarkerColorExpression(),
        "circle-radius": ["case", ["==", ["get", "id"], selectedAlertId ?? -1], 12, 8],
        "circle-stroke-color": getThemeColor("--theme-body-white", "#ffffff"),
        "circle-stroke-width": 2,
      },
    });
  }

  function initMap() {
    window.mapboxgl.accessToken = MAPBOX_TOKEN;
    map = new window.mapboxgl.Map({
      container: "alerts-globe",
      style: currentMapStyle,
      projection: "globe",
      center: [20, 20],
      zoom: 1.5,
    });

    map.addControl(new window.mapboxgl.NavigationControl(), "top-right");
    map.on("error", function (event) {
      console.error("Mapbox alert map error.", event.error || event);
      showMapMessage(config.mapUnavailable || "The map is unavailable.");
    });
    map.on("style.load", function () {
      map.setFog({
        color: "rgb(10, 20, 40)",
        "high-color": "rgb(20, 30, 60)",
        "horizon-blend": 0.08,
        "space-color": "rgb(10, 15, 30)",
        "star-intensity": 0.6,
      });
      // Re-add the markers after a per-alert style switch wipes sources and layers.
      if (mapReady) {
        addMarkersLayer();
        renderMarkers();
      }
    });

    map.on("load", function () {
      addMarkersLayer();
      map.on("click", markerLayerId, function (event) {
        if (!event.features?.length) return;
        const id = Number(event.features[0].properties.id);
        const alert = filteredMapAlerts.find((item) => item.databaseId === id);
        if (alert) openArticle(alert);
      });
      map.on("mouseenter", markerLayerId, function () {
        map.getCanvas().style.cursor = "pointer";
      });
      map.on("mouseleave", markerLayerId, function () {
        map.getCanvas().style.cursor = "";
      });

      mapReady = true;
      renderMarkers();
      focusVisibleMobileAlert();
    });
  }

  function populateFilter(selectId, taxonomy, defaultLabel) {
    const select = document.getElementById(selectId);
    const terms = new Map();
    mapAlerts.forEach((alert) => {
      getTerms(alert, taxonomy).forEach((term) => {
        const value = getTermValue(term);
        if (value) terms.set(value, getTermLabel(term));
      });
    });

    Array.from(terms.entries())
      .sort((a, b) => a[1].localeCompare(b[1]))
      .forEach(([slug, name]) => {
        const option = document.createElement("option");
        option.value = slug;
        option.textContent = name;
        select.appendChild(option);
      });
    select.options[0].textContent = defaultLabel;
    select.closest("label").hidden = terms.size === 0;
    select.disabled = false;
  }

  function applyFilters() {
    const locationFilter = document.getElementById("alerts-location-filter");
    const topicFilter = document.getElementById("alerts-topic-filter");
    const location = locationFilter.value;
    const topic = topicFilter.value;
    const format = document.getElementById("alerts-format-filter")?.value || "all";

    const locationLabel = location === "all" ? "" : locationFilter.selectedOptions[0].textContent;
    const topicLabel = topic === "all" ? "" : topicFilter.selectedOptions[0].textContent;
    let title = config.allNewsLabel || "All News";
    if (locationLabel && topicLabel) {
      title = (config.locationTopicNewsTitle || "%1$s and %2$s News")
        .replace("%1$s", () => locationLabel)
        .replace("%2$s", () => topicLabel);
    } else if (locationLabel || topicLabel) {
      title = (config.filteredNewsTitle || "%s News").replace("%s", () => locationLabel || topicLabel);
    }
    document.getElementById("alerts-page-title").textContent = title;

    filteredMapAlerts = mapAlerts.filter((alert) =>
      (location === "all" || getTerms(alert, "locations").some((term) => getTermValue(term) === location)) &&
      (topic === "all" || getTerms(alert, "topics").some((term) => getTermValue(term) === topic)) &&
      format === "all"
    );
    selectedAlertId = null;
    applyMapStyle(null);
    renderMarkers();
    resetArticles();
  }

  function initFilterDropdown() {
    const toggle = document.getElementById("alerts-filter-toggle");
    const filters = document.getElementById("alerts-filters");

    function closeFilters() {
      filters.hidden = true;
      toggle.setAttribute("aria-expanded", "false");
    }

    closeFilters();
    toggle.hidden = false;
    toggle.addEventListener("click", () => {
      const opening = filters.hidden;
      filters.hidden = !opening;
      toggle.setAttribute("aria-expanded", String(opening));
    });
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && !filters.hidden) {
        closeFilters();
        toggle.focus();
      }
    });
  }

  function createArticleCard(alert) {
    const card = document.createElement("div");
    card.classList.add("article--container", "pv--8");
    card.dataset.alertId = String(alert.databaseId);
    const byline = alert.byline?.nodes?.map((author) => author.name).filter(Boolean).join(", ") || "";
    const link = document.createElement("a");
    link.href = alert.articleLink || alert.uri || "#";

    const imageUrl = alert.featuredImage?.node?.sourceUrl;
    const imageContainer = document.createElement("div");
    imageContainer.classList.add("featured-image", "mb--8");
    const image = document.createElement("img");
    image.src = imageUrl || `${window.location.origin}/gql-src/no-image.png`;
    image.alt = "";
    image.loading = "lazy";
    imageContainer.appendChild(image);
    link.appendChild(imageContainer);

    const title = document.createElement("div");
    title.classList.add("title", "headline");
    const heading = document.createElement("h4");
    heading.textContent = alert.title;
    title.appendChild(heading);
    link.appendChild(title);

    const meta = document.createElement("div");
    meta.classList.add("post-meta", "pv--8");
    if (byline) {
      const author = document.createElement("span");
      author.classList.add("byline");
      author.textContent = byline;
      meta.appendChild(author);
    }
    const date = document.createElement("span");
    date.classList.add("date");
    date.textContent = formatDate(alert.date);
    meta.appendChild(date);
    link.appendChild(meta);
    card.appendChild(link);

    link.addEventListener("click", (event) => {
      event.preventDefault();
      openArticle(alert);
    });

    const mobileCard = document.createElement("div");
    mobileCard.classList.add("alerts-card", "alerts-mobile-card");
    if (imageUrl) {
      const imageWrapper = document.createElement("div");
      imageWrapper.classList.add("alerts-card-image-wrapper");
      const mobileImageContainer = document.createElement("div");
      mobileImageContainer.classList.add("alerts-card-image");
      const mobileImage = document.createElement("img");
      mobileImage.src = imageUrl;
      mobileImage.alt = "";
      mobileImage.loading = "lazy";
      mobileImageContainer.appendChild(mobileImage);
      imageWrapper.appendChild(mobileImageContainer);
      const location = getTerms(alert, "locations")[0];
      if (location) {
        const locationLabel = document.createElement("div");
        locationLabel.classList.add("alerts-card-location");
        locationLabel.textContent = getTermLabel(location);
        imageWrapper.appendChild(locationLabel);
      }
      mobileCard.appendChild(imageWrapper);
    }

    const inner = document.createElement("div");
    inner.classList.add("alerts-card-inner");
    const cardMeta = document.createElement("div");
    cardMeta.classList.add("alerts-card-meta");
    const topic = getTerms(alert, "topics")[0];
    if (topic) {
      const topicLabel = document.createElement("span");
      topicLabel.classList.add("alerts-card-topic");
      topicLabel.textContent = getTermLabel(topic);
      cardMeta.appendChild(topicLabel);
    }
    const authorDate = document.createElement("span");
    authorDate.classList.add("alerts-card-author-date");
    if (byline) {
      const cardByline = document.createElement("span");
      cardByline.classList.add("alerts-card-byline");
      cardByline.textContent = byline;
      authorDate.appendChild(cardByline);
    }
    const cardDate = document.createElement("span");
    cardDate.classList.add("alerts-card-date");
    cardDate.textContent = formatDate(alert.date);
    authorDate.appendChild(cardDate);
    cardMeta.appendChild(authorDate);
    inner.appendChild(cardMeta);

    const cardTitle = document.createElement("h3");
    cardTitle.classList.add("alerts-card-title");
    cardTitle.textContent = alert.title;
    inner.appendChild(cardTitle);
    if (alert.excerpt) {
      const excerpt = document.createElement("p");
      excerpt.classList.add("alerts-card-excerpt");
      excerpt.textContent = new DOMParser().parseFromString(alert.excerpt, "text/html").body.textContent.trim();
      inner.appendChild(excerpt);
    }
    const readLink = document.createElement("a");
    readLink.classList.add("theme--button", "outlined", "full-width", "alerts-card-link");
    readLink.href = link.href;
    readLink.textContent = config.readFullArticle || "Read full article";
    const arrow = document.createElement("span");
    arrow.classList.add("icon", "icon-right");
    arrow.setAttribute("aria-hidden", "true");
    readLink.appendChild(arrow);
    readLink.addEventListener("click", (event) => {
      event.preventDefault();
      openArticle(alert);
    });
    inner.appendChild(readLink);
    mobileCard.appendChild(inner);
    card.appendChild(mobileCard);
    return card;
  }

  function renderMarkers() {
    if (!mapReady) return;
    const source = map.getSource(markerSourceId);
    if (!source) return;

    const features = [];
    filteredMapAlerts.forEach((alert) => {
      const coordinates = parseCoordinates(alert.alertMapCoordinates);
      if (!coordinates) return;
      features.push({
        type: "Feature",
        properties: { id: alert.databaseId },
        geometry: { type: "Point", coordinates },
      });
    });

    source.setData({ type: "FeatureCollection", features });
    if (map.getLayer(markerLayerId)) {
      map.setPaintProperty(markerLayerId, "circle-color", getMarkerColorExpression());
      map.setPaintProperty(markerLayerId, "circle-radius", [
        "case",
        ["==", ["get", "id"], selectedAlertId ?? -1],
        12,
        8,
      ]);
    }
  }

  async function fetchArticleDetails(databaseId) {
    if (articleDetailsCache.has(databaseId)) return articleDetailsCache.get(databaseId);
    const query = `
      query AlertArticleDetails($id: ID!) {
        shortArticle(idType: DATABASE_ID, id: $id) {
          content
          articleLink
          featuredImage { node { sourceUrl(size: MEDIUM) } }
          byline { nodes { name } }
        }
      }
    `;
    const response = await fetch(GRAPHQL_ENDPOINT, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ query, variables: { id: databaseId } }),
    });

    if (!response.ok) {
      throw new Error(`Article detail request failed with status ${response.status}`);
    }

    const result = await response.json();
    if (result.errors?.length || !result.data?.shortArticle) {
      throw new Error(result.errors?.map((error) => error.message).join(", ") || "Article details are unavailable");
    }
    articleDetailsCache.set(databaseId, result.data.shortArticle);
    return result.data.shortArticle;
  }

  function focusAlertOnMap(alert) {
    selectedAlertId = alert.databaseId;
    renderMarkers();
    applyMapStyle(alert.mapBoxStyle);
    const coordinates = parseCoordinates(alert.alertMapCoordinates);
    if (coordinates && map) {
      const savedZoom = Number.parseFloat(alert.alertMapZoom);
      map.flyTo({
        center: coordinates,
        zoom: Number.isFinite(savedZoom) && savedZoom >= 0 && savedZoom <= 22 ? savedZoom : 4,
        duration: 1000,
      });
    }
  }

  function focusVisibleMobileAlert(force = false) {
    if (!mobileViewport.matches || !mapReady || document.getElementById("alerts-article-dialog").open) return;
    const grid = document.getElementById("alerts-article-grid");
    const bounds = grid.getBoundingClientRect();
    const center = (bounds.left + bounds.right) / 2;
    let closestCard = null;
    let closestDistance = Infinity;
    grid.querySelectorAll(".article--container:not(.alerts-loading-card)").forEach((card) => {
      const cardBounds = card.getBoundingClientRect();
      const distance = Math.abs((cardBounds.left + cardBounds.right) / 2 - center);
      if (distance < closestDistance) {
        closestCard = card;
        closestDistance = distance;
      }
    });
    const alert = closestCard && filteredAlerts.find((item) => String(item.databaseId) === closestCard.dataset.alertId);
    if (alert && (force || alert.databaseId !== selectedAlertId)) {
      focusAlertOnMap(alert);
    }
  }

  async function openArticle(alert) {
    const requestId = ++articleDetailsRequest;

    const dialog = document.getElementById("alerts-article-dialog");
    const imageContainer = document.getElementById("alerts-dialog-image");
    const imageUrl = alert.featuredImage?.node?.sourceUrl;
    const articleUrl = alert.articleLink || alert.uri || "#";

    document.getElementById("alerts-dialog-title").textContent = alert.title;
    document.getElementById("alerts-dialog-byline").textContent = "";
    document.getElementById("alerts-dialog-date").textContent = formatDate(alert.date);
    imageContainer.replaceChildren();
    if (imageUrl) {
      const image = document.createElement("img");
      image.src = imageUrl;
      image.alt = "";
      imageContainer.appendChild(image);
    }
    document.getElementById("alerts-dialog-content").innerHTML = alert.excerpt || "";
    document.getElementById("alerts-dialog-link").href = articleUrl;
    const content = document.getElementById("alerts-dialog-content");
    content.innerHTML = alert.excerpt || "";

    if (!dialog.open) dialog.showModal();
    focusAlertOnMap(alert);

    try {
      const details = await fetchArticleDetails(alert.databaseId);
      if (requestId !== articleDetailsRequest || !dialog.open) return;
      content.innerHTML = details.content || alert.excerpt || "";
      if (!imageUrl && details.featuredImage?.node?.sourceUrl) {
        const image = document.createElement("img");
        image.src = details.featuredImage.node.sourceUrl;
        image.alt = "";
        imageContainer.appendChild(image);
      }
      if (details.articleLink) document.getElementById("alerts-dialog-link").href = details.articleLink;
      document.getElementById("alerts-dialog-byline").textContent =
        details.byline?.nodes?.map((author) => author.name).filter(Boolean).join(", ") || "";
    } catch (error) {
      console.error("Unable to load full alert article.", error);
    }
  }

  function initDialog() {
    const dialog = document.getElementById("alerts-article-dialog");
    document.getElementById("alerts-dialog-close").addEventListener("click", () => dialog.close());
    dialog.addEventListener("click", (event) => {
      if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener("close", () => {
      if (mobileViewport.matches) {
        focusVisibleMobileAlert(true);
      } else {
        applyMapStyle(null);
      }
    });
  }

  function showMapMessage(message) {
    const mapMessage = document.getElementById("alerts-map-message");
    mapMessage.textContent = message;
    mapMessage.hidden = false;
  }

  function initStickyHeader() {
    const header = document.querySelector("header.header");
    if (!header) return;
    const page = document.getElementById("alerts-page");
    const updateOffset = () => {
      const top = Number.parseFloat(getComputedStyle(header).top);
      const offset = header.getBoundingClientRect().height + (Number.isFinite(top) ? Math.max(top, 0) : 0);
      page.style.setProperty("--alerts-site-header-offset", `${offset}px`);
    };
    updateOffset();
    window.addEventListener("resize", updateOffset);
    if (window.ResizeObserver) new ResizeObserver(updateOffset).observe(header);
  }

  async function fetchMapIndexFromEndpoint() {
    const response = await fetch(INDEX_ENDPOINT);
    if (!response.ok) {
      throw new Error(`Alert index request failed with status ${response.status}`);
    }
    const alerts = await response.json();
    if (!Array.isArray(alerts)) {
      throw new Error("Alert index is unavailable");
    }
    return alerts.filter((alert) => alert.alertMapCoordinates);
  }

  async function loadMapIndex() {
    const status = document.getElementById("alerts-index-status");
    const retry = document.getElementById("alerts-index-retry");
    status.classList.add("loading-spinner");
    status.textContent = config.loadingMapLabel || "Loading map and filters...";
    retry.hidden = true;
    indexReady = false;
    mapAlerts = [];
    filteredMapAlerts = [];
    renderMarkers();
    updateResultsStatus();
    const query = `
      query AlertMapIndex($after: String) {
        shortArticles(first: 100, after: $after, where: { hasAlert: true, status: PUBLISH, orderby: { field: DATE, order: DESC } }) {
          nodes {
            databaseId title uri date alertMapCoordinates alertMapZoom mapBoxStyle
            topics { nodes { name slug } }
            locations { nodes { name slug } }
          }
          pageInfo { hasNextPage endCursor }
        }
      }
    `;
    try {
      if (INDEX_ENDPOINT) {
        mapAlerts = await fetchMapIndexFromEndpoint();
        filteredMapAlerts = mapAlerts.slice();
        renderMarkers();
      } else {
        let after = null;
        let more = true;
        while (more) {
          const connection = await fetchConnection(query, after);
          mapAlerts.push(...connection.nodes.filter((alert) => alert.alertMapCoordinates));
          filteredMapAlerts = mapAlerts.slice();
          renderMarkers();
          more = connection.pageInfo.hasNextPage;
          after = connection.pageInfo.endCursor;
        }
      }
      populateFilter("alerts-location-filter", "locations", config.allLocationsLabel || "All locations");
      populateFilter("alerts-topic-filter", "topics", config.allTopicsLabel || "All topics");
      indexReady = true;
      updateResultsStatus();
      status.textContent = "";
    } catch (error) {
      console.error("Unable to load the alert map index.", error);
      status.textContent = config.mapIndexUnavailable || "Could not load all map markers and filters.";
      retry.hidden = false;
    } finally {
      status.classList.remove("loading-spinner");
    }
  }

  function updateResultsStatus() {
    if (loadFailed) return;
    const status = document.getElementById("alerts-results-status");
    const noMatches = !hasMore || (indexReady && !filteredMapAlerts.length);
    if (!loading && !filteredAlerts.length && noMatches) {
      status.textContent = config.noAlertsLabel || "No alerts found";
      return;
    }
    const total = indexReady ? String(filteredMapAlerts.length) : "...";
    let message = (config.alertsProgressLabel || "Alerts %1$s/%2$s")
      .replace("%1$s", () => String(filteredAlerts.length))
      .replace("%2$s", () => total);
    if (!loading && !filteredAlerts.length) {
      message += ` ${config.noLoadedAlertsLabel || "No alerts in this batch. Load more to continue."}`;
    }
    status.textContent = message;
  }

  function resetArticles() {
    requestGeneration++;
    if (articleRequest) articleRequest.abort();
    nextCursor = null;
    hasMore = true;
    loading = false;
    loadFailed = false;
    nearPageEnd = false;
    nearPaneEnd = false;
    filteredAlerts = [];
    const grid = document.getElementById("alerts-article-grid");
    grid.replaceChildren();
    grid.scrollLeft = 0;
    updateSliderNavigation();
    loadMoreArticles();
  }

  function updateLoadMoreButton() {
    document.getElementById("alerts-load-more").hidden =
      loading || !hasMore || mobileViewport.matches;
  }

  function updateMobileLoadingCard(state) {
    const grid = document.getElementById("alerts-article-grid");
    let card = grid.querySelector(".alerts-loading-card");
    if (!state) {
      if (card) card.remove();
      return;
    }
    if (!card) {
      card = document.createElement("div");
      card.className = "article--container alerts-loading-card";
      grid.appendChild(card);
    }
    const content = document.createElement("div");
    content.className = "alerts-card alerts-mobile-card alerts-loading-card-content";
    if (state === "loading") {
      const status = document.createElement("p");
      status.setAttribute("role", "status");
      status.appendChild(document.querySelector("#alerts-loading .loading-spinner").cloneNode(true));
      content.appendChild(status);
    } else {
      const message = document.createElement("p");
      message.textContent = config.alertsUnavailable || "Alerts could not be loaded. Please try again later.";
      const retry = document.createElement("button");
      retry.type = "button";
      retry.className = "theme--button outlined";
      retry.textContent = config.retryAlertsLabel || "Retry loading alerts";
      retry.addEventListener("click", loadMoreArticles);
      content.append(message, retry);
    }
    card.replaceChildren(content);
  }

  function loadMoreIfSliderCannotScroll(emptyBatch = false) {
    if (mobileViewport.matches && !loadFailed && hasMore && (emptyBatch || filteredAlerts.length < 2)) {
      loadMoreArticles();
    }
  }

  async function loadMoreArticles() {
    if (loading || !hasMore) return;
    const generation = requestGeneration;
    const location = document.getElementById("alerts-location-filter").value;
    const topic = document.getElementById("alerts-topic-filter").value;
    const status = document.getElementById("alerts-results-status");
    const indicator = document.getElementById("alerts-loading");
    const button = document.getElementById("alerts-load-more");
    const grid = document.getElementById("alerts-article-grid");
    let emptyBatch = false;
    loading = true;
    loadFailed = false;
    updateResultsStatus();
    articleRequest = new AbortController();
    indicator.hidden = false;
    button.hidden = true;
    grid.setAttribute("aria-busy", "true");
    updateMobileLoadingCard("loading");
    updateSliderNavigation();
    try {
      const connection = await fetchConnection(buildQuery(location, topic), nextCursor, articleRequest.signal);
      if (generation !== requestGeneration) return;
      const alerts = connection.nodes.filter((alert) => alert.alertMapCoordinates);
      emptyBatch = alerts.length === 0;
      filteredAlerts.push(...alerts);
      const loadingCard = grid.querySelector(".alerts-loading-card");
      alerts.forEach((alert) => grid.insertBefore(createArticleCard(alert), loadingCard));
      nextCursor = connection.pageInfo.endCursor;
      hasMore = connection.pageInfo.hasNextPage;
      button.textContent = config.loadMoreLabel || "Load more alerts";
    } catch (error) {
      if (generation !== requestGeneration) return;
      console.error("Unable to load alerts.", error);
      status.textContent = config.alertsUnavailable || "Alerts could not be loaded. Please try again later.";
      button.textContent = config.retryAlertsLabel || "Retry loading alerts";
      loadFailed = true;
    } finally {
      if (generation === requestGeneration) {
        loading = false;
        indicator.hidden = true;
        updateMobileLoadingCard(loadFailed ? "error" : null);
        updateLoadMoreButton();
        grid.removeAttribute("aria-busy");
        updateResultsStatus();
        updateSliderNavigation();
        focusVisibleMobileAlert();
        loadMoreIfSliderCannotScroll(emptyBatch);
      }
    }
  }

  function initLoadMore() {
    const pane = document.querySelector(".alerts-content-pane");
    const grid = document.getElementById("alerts-article-grid");
    const button = document.getElementById("alerts-load-more");
    const boundary = document.querySelector(".alerts-article-viewport");
    button.addEventListener("click", loadMoreArticles);
    window.addEventListener("resize", () => {
      updateLoadMoreButton();
      loadMoreIfSliderCannotScroll();
    });
    document.getElementById("alerts-index-retry").addEventListener("click", loadMapIndex);
    document.getElementById("alerts-location-filter").addEventListener("change", applyFilters);
    document.getElementById("alerts-topic-filter").addEventListener("change", applyFilters);
    let lastPageScroll = window.scrollY;
    let lastPaneScroll = pane.scrollTop;
    window.addEventListener("scroll", () => {
      const current = window.scrollY;
      const nearEnd = boundary.getBoundingClientRect().bottom <= window.innerHeight + 100;
      if (current > lastPageScroll && mobileViewport.matches &&
          nearEnd && !nearPageEnd && !loadFailed) {
        loadMoreArticles();
      }
      nearPageEnd = nearEnd;
      lastPageScroll = current;
    });
    pane.addEventListener("scroll", () => {
      const current = pane.scrollTop;
      const nearEnd = current + pane.clientHeight >= pane.scrollHeight - 100;
      if (current > lastPaneScroll && !mobileViewport.matches &&
          nearEnd && !nearPaneEnd && !loadFailed) {
        loadMoreArticles();
      }
      nearPaneEnd = nearEnd;
      lastPaneScroll = current;
    });
    grid.addEventListener("scroll", () => {
      if (mobileViewport.matches && grid.scrollLeft > 0 &&
          grid.scrollLeft + grid.clientWidth >= grid.scrollWidth - 10 && !loadFailed) {
        loadMoreArticles();
      }
    });
  }

  function updateSliderNavigation() {
    const grid = document.getElementById("alerts-article-grid");
    const navigation = document.querySelector(".alerts-slider-navigation");
    const prevBtn = document.getElementById("alerts-slider-prev");
    const nextBtn = document.getElementById("alerts-slider-next");
    navigation.hidden = !grid.querySelector(".article--container:not(.alerts-loading-card)");
    prevBtn.disabled = grid.scrollLeft <= 1;
    nextBtn.disabled = grid.scrollLeft + grid.clientWidth >= grid.scrollWidth - 1;
  }

  function initSliderNavigation() {
    const grid = document.getElementById("alerts-article-grid");
    const prevBtn = document.getElementById("alerts-slider-prev");
    const nextBtn = document.getElementById("alerts-slider-next");
    let wasMobile = mobileViewport.matches;

    function scroll(direction) {
      const card = grid.querySelector(".article--container");
      if (!card) return;
      const gap = Number.parseFloat(getComputedStyle(grid).columnGap) || 0;
      const scrollAmount = card.offsetWidth + gap;
      grid.scrollBy({
        left: direction === "next" ? scrollAmount : -scrollAmount,
        behavior: "smooth",
      });
    }

    prevBtn.addEventListener("click", () => scroll("prev"));
    nextBtn.addEventListener("click", () => scroll("next"));
    grid.addEventListener("scroll", () => {
      updateSliderNavigation();
      if (mobileFocusFrame !== null) return;
      mobileFocusFrame = window.requestAnimationFrame(() => {
        mobileFocusFrame = null;
        focusVisibleMobileAlert();
      });
    });
    window.addEventListener("resize", () => {
      updateSliderNavigation();
      const changedViewport = wasMobile !== mobileViewport.matches;
      wasMobile = mobileViewport.matches;
      if (mobileViewport.matches) {
        focusVisibleMobileAlert(changedViewport);
      } else if (changedViewport && !document.getElementById("alerts-article-dialog").open) {
        selectedAlertId = null;
        applyMapStyle(null);
        renderMarkers();
      }
    });
    updateSliderNavigation();
  }

  async function init() {
    initDialog();
    initFilterDropdown();
    initStickyHeader();
    initSliderNavigation();
    initLoadMore();
    if (MAPBOX_TOKEN) {
      try {
        if (!window.mapboxgl) throw new Error("Mapbox GL JS is unavailable.");
        initMap();
      } catch (error) {
        console.error("Unable to initialize the alerts map.", error);
        showMapMessage(config.mapUnavailable || "The map is unavailable.");
      }
    } else {
      showMapMessage(config.mapUnavailable || "The map is unavailable.");
    }

    resetArticles();
    loadMapIndex();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
