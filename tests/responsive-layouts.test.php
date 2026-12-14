<?php

$post_count = 8;
$current_post_id = 0;
$queries = array();

class WP_Query
{
    private $posts;
    private $index = 0;

    public function __construct($args)
    {
        $GLOBALS['queries'][] = $args;
        $count = min($GLOBALS['post_count'], $args['posts_per_page']);
        if (($args['tax_query'][0]['terms'] ?? '') === 'missing') {
            $count = 0;
        }
        $this->posts = $count > 0 ? range(1, $count) : array();
    }

    public function have_posts() { return $this->index < count($this->posts); }
    public function the_post() { $GLOBALS['current_post_id'] = $this->posts[$this->index++]; }
}

function get_the_ID() { return $GLOBALS['current_post_id']; }
function get_the_title() { return 'Story ' . get_the_ID(); }
function the_title() { echo get_the_title(); }
function get_the_permalink($id = null) { return '/post/' . ($id ?? get_the_ID()); }
function the_permalink() { echo get_the_permalink(); }
function get_the_time($format) { return '14 Dec 2026'; }
function the_time($format) { echo get_the_time($format); }
function getPostBylines($id) { return 'Author'; }
function get_icon($id) { return ''; }
function get_the_post_thumbnail($id, $size) { return '<img src="/image/' . $id . '" alt="">'; }
function the_post_thumbnail($size) { echo get_the_post_thumbnail(get_the_ID(), $size); }
function has_post_thumbnail() { return true; }
function wp_reset_postdata() {}
function __($text, $domain = null) { return 'translated:' . $text; }
function _e($text, $domain = null) { echo __($text, $domain); }
function get_enabled_features($feature) { return true; }
function get_donate_link() { return '/donate'; }
function get_subscribe_link_local($id) { return '/subscribe'; }
function get_current_blog_id() { return 1; }
function mongabay_featured_posts_query($args) { return new WP_Query($args); }
function banner($url, $title, $copy, $label, $classes, $headline_class = '')
{
    echo '<div class="banner ' . $classes . '">' . __($title, 'mongabay') . '</div>';
}
function get_term_by($field, $name, $taxonomy)
{
    return (object) array('name' => 'Series ' . $name, 'count' => 12);
}
function pods($type, $id)
{
    return new class {
        public function field($name) { return array('slug' => 'series', 'name' => 'Series'); }
    };
}
function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function render($callback)
{
    ob_start();
    $callback();
    return ob_get_clean();
}
function visible_items($html, $mobile)
{
    $document = new DOMDocument();
    $document->loadHTML('<html><body>' . $html . '</body></html>');
    $xpath = new DOMXPath($document);
    $hidden_class = $mobile ? 'md-hide' : 'desktop-hide';
    $items = $xpath->query(
        '//*[contains(concat(" ", normalize-space(@class), " "), " article--container ") or ' .
        'contains(concat(" ", normalize-space(@class), " "), " banner ")]' .
        '[not(ancestor-or-self::*[contains(concat(" ", normalize-space(@class), " "), " ' . $hidden_class . ' ")])]'
    );
    $result = array();
    foreach ($items as $item) {
        $link = $item->getElementsByTagName('a')->item(0);
        $result[] = str_contains(' ' . $item->getAttribute('class') . ' ', ' banner ') ? 'banner' : $link->getAttribute('href');
    }
    return $result;
}

require __DIR__ . '/../components/lib/specials-latest.php';
require __DIR__ . '/../components/lib/videos-latest.php';
require __DIR__ . '/../components/lib/lists/featured-articles-listing.php';
require __DIR__ . '/../components/lib/lists/articles-listing-in-columns.php';

foreach (array(0, 1, 2, 3, 4, 5, 6, 8) as $post_count) {
    foreach (array(null, array_merge(array('missing'), array_fill(0, $post_count, 'series'))) as $terms) {
        $html = render(function () use ($terms) { specials_latest($terms); });
        check(substr_count($html, '<div') === substr_count($html, '</div>'), 'Specials grid is unbalanced for ' . $post_count . ' posts');
        $desktop = visible_items($html, false);
        $mobile = visible_items($html, true);
        check(count($desktop) === $post_count + ($post_count >= 5 ? 1 : 0), 'Desktop specials count changed');
        check(count($mobile) === min(3, $post_count) + ($post_count >= 2 ? 1 : 0), 'Mobile specials should show at most three cards and a banner');
        if ($post_count >= 3) {
            check($mobile[2] === 'banner' && $mobile[3] !== 'banner', 'Mobile specials banner must follow the second card');
        }
        if ($post_count >= 5) {
            check($desktop[5] === 'banner', 'Desktop specials banner must follow the fifth card');
        }
        if ($post_count === 8 && $terms === null) {
            $specials_fixture = $html;
        }
    }
}
check($queries[0]['posts_per_page'] === 8, 'Specials queries must not depend on device detection');

$post_count = 5;
$videos_fixture = render(function () { videos_latest(); });
check(visible_items($videos_fixture, false) === array('/post/1', '/post/2', '/post/3', '/post/4', 'banner', '/post/5'), 'Desktop video cards or banner order changed');
check(visible_items($videos_fixture, true) === array('/post/1', '/post/2', '/post/3', 'banner', '/post/4', '/post/5'), 'Mobile video cards or newsletter order changed');
check(str_contains($videos_fixture, 'translated:Subscribe'), 'Newsletter translation was lost');
check(str_contains($videos_fixture, 'translated:We’re a nonprofit'), 'Donation translation was lost');

$post_count = 1;
$featured_fixture = render(function () { featured_articles_listing(array('post'), 1, 0, 'medium', 3); });
$taxonomy_fixture = render(function () { featured_articles_listing(array('post'), 1, 0, 'medium', 3, false, 'serial', 'series'); });
check(str_contains($featured_fixture, 'title headline md-hide text-center'), 'Desktop featured title must be centered for post-only listings');
check(str_contains($featured_fixture, 'featured-listing-mobile-title'), 'Cached featured HTML is missing its mobile title');
check(!str_contains($taxonomy_fixture, 'md-hide') && str_contains($taxonomy_fixture, 'featured-listing-taxonomy-title'), 'Taxonomy title must remain below its image at every viewport');

$post_count = 6;
$columns_fixture = render(function () { articles_listing_in_columns(array('post'), 6, 0, 'medium', null, false); });
check(substr_count($columns_fixture, '<h1 class="md-hide">') === 2, 'The first two column cards need desktop headlines');
check(substr_count($columns_fixture, '<h3 class="desktop-hide">') === 2, 'The first two column cards need mobile headlines');

$fixture_path = getenv('RESPONSIVE_FIXTURE_OUTPUT');
if ($fixture_path) {
    file_put_contents($fixture_path, '<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="theme.css">' .
        '<main style="max-width:1000px;margin:auto"><section id="specials">' . $specials_fixture . '</section>' .
        '<section id="videos">' . $videos_fixture . '</section>' .
        '<section id="featured">' . $featured_fixture . '</section>' .
        '<section id="taxonomy">' . $taxonomy_fixture . '</section>' .
        '<section id="columns">' . $columns_fixture . '</section></main>');
}

echo "PASS: Shared HTML preserves responsive specials, videos, featured titles, and column headings.\n";
