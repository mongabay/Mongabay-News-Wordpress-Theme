<?php

/**
 * Template Name: Alerts Page
 *
 * @package WordPress
 * @subpackage Mongabay_v2
 * @since Mongabay 1.0
 */
get_header(); ?>

<main id="alerts-page" class="alerts-page">
  <section class="alerts-content-pane" aria-label="<?php esc_attr_e('News alerts', 'mongabay'); ?>">
    <div class="alerts-slider-wrapper">
      <header class="alerts-content-header">
        <div class="alerts-content-heading">
          <h1 id="alerts-page-title"><?php esc_html_e('All News', 'mongabay'); ?></h1>
          <button type="button" class="alerts-filter-toggle" id="alerts-filter-toggle" aria-label="<?php esc_attr_e('Filter alerts', 'mongabay'); ?>" aria-controls="alerts-filters" aria-expanded="false" hidden>
            <span class="icon icon-sliders" aria-hidden="true"></span>
          </button>
        </div>
        <p class="alerts-results-status" id="alerts-results-status" role="status" aria-live="polite"></p>
        <div class="alerts-filters-section" id="alerts-filters">
          <div class="alerts-filter-controls">
            <label>
              <span class="screen-reader-text"><?php esc_html_e('Filter by location', 'mongabay'); ?></span>
              <select id="alerts-location-filter" disabled>
                <option value="all"><?php esc_html_e('All locations', 'mongabay'); ?></option>
              </select>
            </label>
            <label>
              <span class="screen-reader-text"><?php esc_html_e('Filter by topic', 'mongabay'); ?></span>
              <select id="alerts-topic-filter" disabled>
                <option value="all"><?php esc_html_e('All topics', 'mongabay'); ?></option>
              </select>
            </label>
            <!-- <label>
              <span class="screen-reader-text"><?php esc_html_e('Filter by format', 'mongabay'); ?></span>
              <select id="alerts-format-filter">
                <option value="all"><?php esc_html_e('All formats', 'mongabay'); ?></option>
              </select>
            </label> -->
          </div>
        </div>
      </header>
      <p class="alerts-index-status" id="alerts-index-status" role="status" aria-live="polite">
        <span class="loading-spinner"><?php esc_html_e('Loading map and filters...', 'mongabay'); ?></span>
      </p>
      <button class="theme--button outlined" id="alerts-index-retry" type="button" hidden><?php esc_html_e('Retry loading map and filters', 'mongabay'); ?></button>
      <div class="alerts-article-viewport">
        <div class="alerts-slider-navigation-track">
          <div class="alerts-slider-navigation" hidden>
            <button class="alerts-slider-nav alerts-slider-nav-prev" id="alerts-slider-prev" aria-label="<?php esc_attr_e('Previous articles', 'mongabay'); ?>" type="button">
              <span class="icon icon-left" aria-hidden="true"></span>
            </button>
            <button class="alerts-slider-nav alerts-slider-nav-next" id="alerts-slider-next" aria-label="<?php esc_attr_e('Next articles', 'mongabay'); ?>" type="button">
              <span class="icon icon-right" aria-hidden="true"></span>
            </button>
          </div>
        </div>
        <div class="alerts-article-grid" id="alerts-article-grid"></div>
      </div>
      <div class="alerts-load-more">
        <p id="alerts-loading" role="status" aria-live="polite" hidden><span class="loading-spinner"><?php esc_html_e('Loading alerts...', 'mongabay'); ?></span></p>
        <button class="theme--button outlined" id="alerts-load-more" type="button" hidden><?php esc_html_e('Load more alerts', 'mongabay'); ?></button>
      </div>
    </div>
  </section>
  <div class="alerts-globe" id="alerts-globe" aria-label="<?php esc_attr_e('Map of news alerts', 'mongabay'); ?>">
    <p class="alerts-map-message" id="alerts-map-message" hidden></p>
  </div>
</main>

<dialog class="alerts-article-dialog" id="alerts-article-dialog" aria-labelledby="alerts-dialog-title">
  <button class="alerts-dialog-close" id="alerts-dialog-close" type="button" aria-label="<?php esc_attr_e('Close article', 'mongabay'); ?>">
    <span class="icon icon-cancel" aria-hidden="true"></span>
  </button>
  <article class="alerts-dialog-article">
    <div class="alerts-dialog-meta">
      <span id="alerts-dialog-byline"></span>
      <time id="alerts-dialog-date"></time>
    </div>
    <h2 id="alerts-dialog-title"></h2>
    <div class="alerts-dialog-image" id="alerts-dialog-image"></div>
    <div class="alerts-dialog-content" id="alerts-dialog-content"></div>
    <a class="theme--button primary" id="alerts-dialog-link" href="#"><?php esc_html_e('Read full article', 'mongabay'); ?><span class="icon icon-right" aria-hidden="true"></span></a>
  </article>
</dialog>

<?php get_footer(); ?>