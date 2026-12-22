<?php
// Cached, cacheable (GET) index of alert markers for the alerts map. Replaces
// paging through the whole alert set with uncached GraphQL POSTs on every visit.

const MONGABAY_ALERTS_INDEX_CACHE_KEY = 'mongabay_alerts_map_index_v1';

function mongabay_alerts_index_terms($post_id, $taxonomy)
{
  $terms = get_the_terms($post_id, $taxonomy);
  if (empty($terms) || is_wp_error($terms)) {
    return array('nodes' => array());
  }

  return array('nodes' => array_map(function ($term) {
    return array('name' => $term->name, 'slug' => $term->slug);
  }, array_values($terms)));
}

function mongabay_build_alerts_map_index()
{
  $query = new WP_Query(array(
    'post_type'              => 'short-article',
    'post_status'            => 'publish',
    'posts_per_page'         => -1,
    'orderby'                => 'date',
    'order'                  => 'DESC',
    'no_found_rows'          => true,
    'update_post_meta_cache' => true,
    'update_post_term_cache' => true,
    'meta_query'             => array(
      array('key' => 'alert', 'value' => '1', 'compare' => '='),
    ),
  ));

  $alerts = array();
  foreach ($query->posts as $post) {
    $coordinates = get_post_meta($post->ID, 'alert_map_coordinates', true);
    if (empty($coordinates)) {
      continue;
    }
    $zoom = get_post_meta($post->ID, 'alert_map_zoom_level', true);
    $style = get_post_meta($post->ID, 'styles_url', true);
    $alerts[] = array(
      'databaseId'          => $post->ID,
      'title'               => get_the_title($post),
      'uri'                 => wp_parse_url(get_permalink($post), PHP_URL_PATH),
      'date'                => mysql2date('c', $post->post_date_gmt . ' +0000', false),
      'alertMapCoordinates' => $coordinates,
      'alertMapZoom'        => $zoom !== '' ? $zoom : null,
      'mapBoxStyle'         => $style !== '' ? $style : null,
      'topics'              => mongabay_alerts_index_terms($post->ID, 'topic'),
      'locations'           => mongabay_alerts_index_terms($post->ID, 'location'),
    );
  }

  return $alerts;
}

function mongabay_get_alerts_map_index()
{
  $cached = get_transient(MONGABAY_ALERTS_INDEX_CACHE_KEY);
  if (is_array($cached)) {
    return $cached;
  }

  $alerts = mongabay_build_alerts_map_index();
  set_transient(MONGABAY_ALERTS_INDEX_CACHE_KEY, $alerts, HOUR_IN_SECONDS);
  return $alerts;
}

function mongabay_flush_alerts_map_index()
{
  delete_transient(MONGABAY_ALERTS_INDEX_CACHE_KEY);
}

add_action('rest_api_init', function () {
  register_rest_route('mongabay/v1', '/alerts-map-index', array(
    'methods'             => 'GET',
    'permission_callback' => '__return_true',
    'callback'            => function () {
      $response = new WP_REST_Response(mongabay_get_alerts_map_index());
      $response->header('Cache-Control', 'public, max-age=300');
      return $response;
    },
  ));
});

add_action('save_post_short-article', 'mongabay_flush_alerts_map_index');
add_action('deleted_post', 'mongabay_flush_alerts_map_index');
add_action('trashed_post', 'mongabay_flush_alerts_map_index');
add_action('untrashed_post', 'mongabay_flush_alerts_map_index');
add_action('edited_term', 'mongabay_flush_alerts_map_index');
