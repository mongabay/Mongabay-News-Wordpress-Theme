<?php

$source = str_replace("\r\n", "\n", file_get_contents(__DIR__ . '/../functions.php'));
foreach (array('mongabay_get_list_term', 'mongabay_mega_query') as $function) {
    if (!preg_match('/^function ' . $function . '\(.*?^\}$/ms', $source, $match)) {
        throw new RuntimeException("Missing $function");
    }
    eval($match[0]);
}

class WP_Term
{
    public function __construct(public string $slug, public string $taxonomy) {}
}

class ListingQuery
{
    public array $vars = array();
    public function is_home() { return true; }
    public function is_main_query() { return true; }
    public function get($key) { return $this->vars[$key] ?? null; }
    public function set($key, $value) { $this->vars[$key] = $value; }
}

function is_admin() { return false; }
function esc_url($url) { return $url; }
function home_url($path = '') { return 'https://news.example' . $path; }
function is_wp_error($value) { return false; }
function get_query_var($key) { return $GLOBALS['query_vars'][$key] ?? ''; }
function get_term_by($field, $slug, $taxonomy)
{
    $terms = array('forests' => 'topic', 'brazil' => 'location');
    return ($terms[$slug] ?? null) === $taxonomy ? new WP_Term($slug, $taxonomy) : false;
}

$cases = array(
    'all' => array(array('nc1' => 'all'), array()),
    'unknown pair' => array(array('nc1' => 'foo', 'nc2' => 'bar'), array()),
    'known' => array(array('nc1' => 'forests'), array('forests')),
    'known with unknown' => array(array('nc1' => 'forests', 'nc2' => 'all'), array('forests')),
);

foreach ($cases as $name => [$vars, $expected_slugs]) {
    $GLOBALS['query_vars'] = array('section' => 'list') + $vars;
    $query = new ListingQuery();
    mongabay_mega_query($query);

    if (isset($query->vars['post__in'])) {
        throw new RuntimeException("$name: listing was emptied");
    }
    $actual_slugs = array_column(array_slice($query->vars['tax_query'] ?? array(), 1), 'terms');
    if ($actual_slugs !== $expected_slugs || $query->vars['posts_per_page'] !== 20) {
        throw new RuntimeException("$name: unexpected query " . var_export($query->vars, true));
    }
}

echo "PASS: unknown listing slugs fall back to the latest posts and known terms still filter.\n";
