<?php

$actions = array();
$rewrites = array();
$admin = false;

function add_action($name, $callback, ...$args) { $GLOBALS['actions'][$name][] = $callback; }
function add_filter(...$args) {}
function is_admin() { return $GLOBALS['admin']; }
function get_queried_object() { return (object) array('taxonomy' => 'topic'); }
function get_taxonomy($name) { return (object) array('object_type' => array('post', 'short-article')); }
function get_terms($args) { return array(1, 2, 3); }
function get_page_by_path($path) { return null; }
function sanitize_title($text) { return $text; }
function __($text, $domain = null) { return $text; }
function add_rewrite_rule($pattern, $target, $position) { $GLOBALS['rewrites'][$pattern] = $target; }

class ArchiveQuery
{
    public $vars = array('paged' => 2);
    public $taxonomy;
    public $main;

    public function __construct($taxonomy, $main = true)
    {
        $this->taxonomy = $taxonomy;
        $this->main = $main;
    }

    public function is_main_query() { return $this->main; }
    public function is_tax($taxonomy = null)
    {
        return $taxonomy === null ? $this->taxonomy !== null : $this->taxonomy === $taxonomy;
    }
    public function get($name) { return $this->vars[$name] ?? null; }
    public function set($name, $value) { $this->vars[$name] = $value; }
}

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require __DIR__ . '/../custom-code/taxonomy-shorts-format.php';
require __DIR__ . '/../custom-code/url-rewrites.php';

$archive_filter = $actions['pre_get_posts'][0];
$byline = new ArchiveQuery('byline');
$archive_filter($byline);
check($byline->vars['post_type'] === array('post', 'custom-story', 'videos', 'podcasts', 'short-article', 'specials'), 'Byline archive does not include every editorial post type');
check(!isset($byline->vars['tax_query']) && $byline->vars['paged'] === 2, 'Byline archive filters shorts or changes pagination');

$topic = new ArchiveQuery('topic');
$archive_filter($topic);
check($topic->vars['tax_query'][0]['operator'] === 'NOT IN', 'Other taxonomy archives should still exclude formatted shorts');
check(!isset($topic->vars['post_type']), 'Other taxonomy post types were changed');

foreach (array(new ArchiveQuery('byline', false), new ArchiveQuery(null)) as $query) {
    $archive_filter($query);
    check($query->vars === array('paged' => 2), 'A secondary or non-taxonomy query was changed');
}
$admin = true;
$admin_query = new ArchiveQuery('byline');
$archive_filter($admin_query);
check($admin_query->vars === array('paged' => 2), 'An admin query was changed');

add_rewrite_url();
$pattern = '^by/([^/]*)/page/([0-9]{1,})/?$';
check(isset($rewrites[$pattern]) && $rewrites[$pattern] === 'index.php?byline=$matches[1]&paged=$matches[2]', 'Byline pagination rewrite is missing');
check(preg_match('~' . $pattern . '~', 'by/example-author/page/2/', $matches) === 1 && $matches[1] === 'example-author' && $matches[2] === '2', 'Byline pagination rewrite does not match');

echo "PASS: Byline archives include all editorial types and preserve pagination; other archives are unchanged.\n";
