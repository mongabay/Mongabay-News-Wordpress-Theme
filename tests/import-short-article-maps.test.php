<?php

define('WP_CLI', true);
define('OBJECT', 'OBJECT');

class WP_CLI
{
    public static $warnings = array();
    public static function error($message) { throw new RuntimeException($message); }
    public static function warning($message) { self::$warnings[] = $message; }
    public static function log($message) {}
    public static function success($message) {}
}

function wp_parse_url($url, $component) { return parse_url($url, $component); }
function get_page_by_path($path, $output, $post_type)
{
    check($post_type === 'short-article', 'Slug lookup must be restricted to short articles.');
    return in_array($path, array('example', 'rhinos-reintroduced-to-indian-park-are-breeding-but-still-need-support'), true)
        ? (object) array('ID' => 42)
        : null;
}
function get_post_type($id) { return 'short-article'; }
function update_post_meta($id, $key, $value)
{
    if (isset($GLOBALS['meta'][$key]) && $GLOBALS['meta'][$key] === $value) {
        return false;
    }
    $GLOBALS['meta'][$key] = $value;
    return true;
}
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$key] ?? ''; }

function import_maps($path, $dry_run = false)
{
    $args = $dry_run ? array($path, 'dry-run') : array($path);
    require __DIR__ . '/../scripts/import-short-article-maps.php';
}

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$path = tempnam(sys_get_temp_dir(), 'short-maps-');
try {
    file_put_contents($path, "url,latitude,longitude,Zoom level,Basemap,\n"
        . "https://news.mongabay.com/short-article/2026/10/example/,-28.51534,17.09328,3,Satellite Streets Mongabay  ,\"Title, with comma\"\n");
    $GLOBALS['meta'] = array();
    import_maps($path, true);
    check($GLOBALS['meta'] === array(), 'Dry run must not write meta.');

    import_maps($path);
    check($GLOBALS['meta'] === array(
        'alert' => 1,
        'alert_map_source' => 'mapbox',
        'alert_map_coordinates' => '-28.51534, 17.09328',
        'alert_map_zoom_level' => 3.0,
        'styles_url' => 'mapbox://styles/mongabay/cmugswdmb004401qvdhv89ok0',
    ), 'Import must write exactly the requested meta and trim the basemap.');
    import_maps($path);

    file_put_contents($path, "url,latitude,longitude,Zoom level,Basemap\n"
        . "https://news.mongabaynewstg.wpenginepowered.com/short-article/2026/06/rhinos-reintroduced-to-indian-park-are-breeding-but-still-need-support/,26.72279,90.97789,3,Satellite Streets Mongabay\n");
    import_maps($path);
    check($GLOBALS['meta']['alert_map_coordinates'] === '26.72279, 90.97789',
        'Dated staging URLs must resolve by slug without relying on rewrite rules.');

    $expected_meta = $GLOBALS['meta'];
    file_put_contents($path, "url,latitude,longitude,Zoom level,Basemap\n"
        . "https://news.mongabay.com/short-article/missing/,0,0,3,Oceans Mongabay\n"
        . "https://news.mongabay.com/short-article/2026/10/example/,91,0,3,Oceans Mongabay\n"
        . "https://news.mongabay.com/short-article/2026/10/example/,0,0,3,Unknown\n");
    try {
        import_maps($path);
        throw new RuntimeException('Invalid rows must fail the import.');
    } catch (RuntimeException $error) {
        check(strpos($error->getMessage(), '3 rows failed') !== false, $error->getMessage());
    }
    check(count(WP_CLI::$warnings) === 3, 'Each rejected row must produce a warning.');
    check($GLOBALS['meta'] === $expected_meta, 'Invalid rows must not write meta.');
} finally {
    unlink($path);
}

echo "PASS: dry run, meta format, staging URLs, repeat imports and invalid rows.\n";
