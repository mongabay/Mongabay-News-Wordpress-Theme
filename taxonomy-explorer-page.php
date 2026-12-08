<?php

/**
 * Template Name: Taxonomy Explorer
 *
 * Assign this template to a page to explore the location and topic hierarchies.
 * Locations/Topics pages (including translated names) select their taxonomy automatically.
 * Chart segments are weighted by leaf terms, not article counts.
 * Ocean branches inherit the theme's translation-aware ocean colors.
 *
 * @package WordPress
 * @subpackage Mongabay_v2
 */
$taxonomy = mongabay_taxonomy_explorer_taxonomy();
get_header(); ?>

<main class="taxonomy-explorer" id="taxonomy-explorer">
  <header class="taxonomy-explorer-header">
    <h1><?php the_title(); ?></h1>
    <p id="taxonomy-explorer-instructions"><?php esc_html_e("Explore the locations and topics included in Mongabay's journalism. Select a segment or a term in the chart below to explore details of Mongabay's taxonomy, and use the breadcrumbs to go back. Each term has equal weight so segment sizes do not represent article counts.\n\nSelect a segment or a term to explore the hierarchy of. Click the \"view articles\" button to see all the stories tagged to the topics and locations you're interested in.", "mongabay"); ?></p>
    <?php if (!$taxonomy) : ?>
    <label class="taxonomy-explorer-switch">
      <span><?php esc_html_e('Explore by', 'mongabay'); ?></span>
      <select id="taxonomy-explorer-taxonomy" disabled>
        <option value="locations"><?php esc_html_e('Locations', 'mongabay'); ?></option>
        <option value="topics"><?php esc_html_e('Topics', 'mongabay'); ?></option>
      </select>
    </label>
    <?php endif; ?>
  </header>

  <p id="taxonomy-explorer-status" role="status" aria-live="polite"><?php esc_html_e('Loading terms...', 'mongabay'); ?></p>
  <button class="theme--button outlined" id="taxonomy-explorer-retry" type="button" hidden><?php esc_html_e('Retry', 'mongabay'); ?></button>

  <section id="taxonomy-explorer-results" aria-busy="true" hidden>
    <nav aria-label="<?php esc_attr_e('Taxonomy breadcrumb', 'mongabay'); ?>">
      <ol class="taxonomy-explorer-breadcrumbs" id="taxonomy-explorer-breadcrumbs"></ol>
    </nav>
    <div class="taxonomy-explorer-layout">
      <div class="taxonomy-explorer-chart" id="taxonomy-explorer-chart" role="img" aria-label="<?php esc_attr_e('Taxonomy sunburst chart. The same terms are available as buttons alongside the chart.', 'mongabay'); ?>" aria-describedby="taxonomy-explorer-instructions"></div>
      <aside class="taxonomy-explorer-details" aria-labelledby="taxonomy-explorer-selected">
        <h2 id="taxonomy-explorer-selected" tabindex="-1"></h2>
        <a class="theme--button outlined" id="taxonomy-explorer-archive" hidden><?php esc_html_e('View articles', 'mongabay'); ?></a>
        <h3><?php esc_html_e('Explore terms', 'mongabay'); ?></h3>
        <ul class="taxonomy-explorer-terms" id="taxonomy-explorer-terms"></ul>
        <p id="taxonomy-explorer-leaf" hidden><?php esc_html_e('This term has no narrower terms. Use the article link to explore its coverage.', 'mongabay'); ?></p>
      </aside>
    </div>
  </section>
  <noscript><p><?php esc_html_e('Please enable JavaScript to explore locations and topics.', 'mongabay'); ?></p></noscript>
</main>

<?php get_footer(); ?>
