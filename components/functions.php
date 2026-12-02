<?php

function getPostBylines($post_id)
{
  return strip_tags(get_the_term_list($post_id, 'byline', '', ', ', ''));
}

// utils
include(get_template_directory() . '/components/lib/utils.php');

// article
include(get_template_directory() . '/components/lib/article/article-credits.php');
include(get_template_directory() . '/components/lib/article/article-headline.php');
include(get_template_directory() . '/components/lib/article/article-bulletpoints.php');
include(get_template_directory() . '/components/lib/article/article-terms.php');
include(get_template_directory() . '/components/lib/article/social-share.php');
include(get_template_directory() . '/components/lib/article/shorts-article-card.php');
include(get_template_directory() . '/components/lib/article/article-card.php');

// banners
include(get_template_directory() . '/components/lib/banners/banner.php');
include(get_template_directory() . '/components/lib/banners/inspiration-banner.php');
include(get_template_directory() . '/components/lib/banners/podcasts-banner.php');

// lists
include(get_template_directory() . '/components/lib/lists/articles-listing.php');
include(get_template_directory() . '/components/lib/lists/featured-articles-listing.php');
include(get_template_directory() . '/components/lib/lists/articles-listing-condensed.php');
include(get_template_directory() . '/components/lib/lists/articles-listing-in-columns.php');
include(get_template_directory() . '/components/lib/lists/shorts-listing.php');

// sliders
include(get_template_directory() . '/components/lib/sliders/featured-articles-slider.php');
include(get_template_directory() . '/components/lib/sliders/formats-slider.php');
include(get_template_directory() . '/components/lib/sliders/specials-slider.php');
include(get_template_directory() . '/components/lib/sliders/series-articles-slider.php');

// misc
include(get_template_directory() . '/components/lib/mega-menu.php');
include(get_template_directory() . '/components/lib/topics-section.php');
include(get_template_directory() . '/components/lib/videos-latest.php');
include(get_template_directory() . '/components/lib/short-videos-latest.php');
include(get_template_directory() . '/components/lib/short-audios-latest.php');
include(get_template_directory() . '/components/lib/podcasts-topics-section.php');
include(get_template_directory() . '/components/lib/specials-latest.php');
include(get_template_directory() . '/components/lib/post-icon.php');
include(get_template_directory() . '/components/lib/share-icons-grid.php');
include(get_template_directory() . '/components/lib/shorts-dialog.php');
include(get_template_directory() . '/components/lib/banners/app-banner.php');

function mongabay_taxonomy_explorer_scripts()
{
  if (!is_page_template('taxonomy-explorer-page.php')) {
    return;
  }

  wp_enqueue_style(
    'taxonomy-explorer',
    get_template_directory_uri() . '/css/taxonomy-explorer.css',
    array('framework'),
    filemtime(get_template_directory() . '/css/taxonomy-explorer.css')
  );
  wp_enqueue_script('plotly', 'https://cdn.plot.ly/plotly-3.3.0.min.js', array(), '3.3.0', true);
  wp_enqueue_script(
    'taxonomy-explorer',
    get_template_directory_uri() . '/js/lib/taxonomy-explorer.js',
    array('plotly'),
    filemtime(get_template_directory() . '/js/lib/taxonomy-explorer.js'),
    true
  );
  wp_localize_script('taxonomy-explorer', 'taxonomyExplorerConfig', array(
    'graphqlEndpoint' => esc_url(home_url('/graphql')),
    'taxonomy' => mongabay_taxonomy_explorer_taxonomy(),
    'locationsLabel' => __('Locations', 'mongabay'),
    'topicsLabel' => __('Topics', 'mongabay'),
    'loadingLabel' => __('Loading terms...', 'mongabay'),
    'emptyLabel' => __('No terms found for this taxonomy.', 'mongabay'),
    'errorLabel' => __('Could not load the taxonomy explorer. Please try again.', 'mongabay'),
    'readyLabel' => __('Select a segment or a term to explore the hierarchy.', 'mongabay'),
  ));
}
add_action('wp_enqueue_scripts', 'mongabay_taxonomy_explorer_scripts');
