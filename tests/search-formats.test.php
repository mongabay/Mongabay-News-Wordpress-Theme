<?php

$filters = array();
$actions = array();

function add_action($name, $callback, ...$args) { $GLOBALS['actions'][$name][] = $callback; }
function add_filter($name, $callback, $priority = 10, ...$args) { $GLOBALS['filters'][$name][$priority][] = $callback; }
function __($text, $domain = null) { return $text; }
function register_graphql_field($type, $name, $config) { $GLOBALS['fields'][$type][$name] = $config; }
function register_graphql_enum_type($name, $config) {}
function feed_content_type($type) { return 'application/rss+xml'; }
function get_option($name) { return 'UTF-8'; }
function get_query_var($name) { return $GLOBALS['query_vars'][$name] ?? ''; }
function do_action(...$args) {}
function bloginfo_rss($name) {}
function self_link() {}
function mysql2date(...$args) { return ''; }
function get_lastpostmodified($timezone) { return ''; }
function apply_filters($name, $value) { return $value; }

class CapturedQuery extends Exception {}
class WP_Query
{
    public function __construct($args)
    {
        $GLOBALS['feed_args'] = $args;
        throw new CapturedQuery();
    }
}

require __DIR__ . '/../custom-code/taxonomy-shorts-format.php';
require __DIR__ . '/../custom-code/graphql.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function capture_feed($vars)
{
    $GLOBALS['query_vars'] = $vars;
    ob_start();
    try {
        include __DIR__ . '/../custom-code/feed-rss2.php';
    } catch (CapturedQuery $exception) {
        ob_end_clean();
        return $GLOBALS['feed_args'];
    }
    ob_end_clean();
    throw new RuntimeException('Feed did not create its query');
}

$format = mongabay_shorts_format_tax_query(array('audio', 'content'), false);
check($format['terms'] === array('audio', 'content') && $format['operator'] === 'IN', 'Short-only filter lost its selected formats');

$mixed = mongabay_shorts_format_tax_query(array('audio', 'content'), true);
check($mixed['relation'] === 'OR' && $mixed[0] === $format, 'Mixed filter does not include selected short formats');
check($mixed[1]['taxonomy'] === 'shorts_format' && $mixed[1]['operator'] === 'NOT EXISTS', 'Mixed filter excludes other post types');

foreach ($actions['graphql_register_types'] as $callback) {
    $callback();
}
check(isset($fields['RootQueryToContentNodeConnectionWhereArgs']['mixedShortsFormats']), 'GraphQL mixed-format argument is not registered');
$graphql_filter = $filters['graphql_map_input_fields_to_wp_query'][20][0];
$topic_query = array(array('taxonomy' => 'topic', 'terms' => array('forests')));
$graphql_args = $graphql_filter(
    array('tax_query' => $topic_query),
    array('mixedShortsFormats' => array('audio', 'content'))
);
check($graphql_args['tax_query'] === array('relation' => 'AND', $topic_query, $mixed), 'GraphQL did not preserve the existing taxonomy query');

$feed_args = capture_feed(array(
    'type' => 'post,short-article', 'shorts_format' => 'audio,content',
    'topic' => 'forests', 'location' => 'asia', 's' => 'forest',
));
check($feed_args['post_type'] === array('post', 'short-article'), 'Feed lost selected post types');
check($feed_args['tax_query']['relation'] === 'AND', 'Feed does not combine taxonomy filters');
check($feed_args['tax_query'][0]['taxonomy'] === 'location' && $feed_args['tax_query'][1]['taxonomy'] === 'topic', 'Feed lost location or topic');
check($feed_args['tax_query'][2] === $mixed && $feed_args['s'] === 'forest', 'Feed lost mixed formats or search');

$short_feed = capture_feed(array('type' => 'short-article', 'shorts_format' => 'content'));
check($short_feed['tax_query'][0] === mongabay_shorts_format_tax_query(array('content'), false), 'Short-article feed includes unselected formats');

$byline_feed = capture_feed(array('byline' => 'example-author', 'topic' => 'forests'));
check($byline_feed['post_type'] === array('post', 'custom-story', 'videos', 'podcasts', 'specials', 'short-article'), 'Byline feed lost editorial post types');
check($byline_feed['tax_query']['relation'] === 'AND', 'Byline feed does not combine taxonomy filters');
check($byline_feed['tax_query'][1] === array('taxonomy' => 'byline', 'field' => 'slug', 'terms' => 'example-author'), 'Feed does not filter by the selected byline');

echo "PASS: Mixed GraphQL and RSS searches preserve selected short formats and other filters.\n";
