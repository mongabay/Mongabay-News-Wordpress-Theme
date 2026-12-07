<?php
/**
 * Import map meta for existing short articles (run from the WordPress directory).
 *
 * Preview: wp eval-file wp-content/themes/YOUR_THEME/scripts/import-short-article-maps.php "/path/to/file.csv" dry-run
 * Import:  wp eval-file wp-content/themes/YOUR_THEME/scripts/import-short-article-maps.php "/path/to/file.csv"
 *
 * CSV columns: url,latitude,longitude,Zoom level,Basemap (extra columns ignored).
 * Sets alert to 1 for each imported article.
 * Matches short articles by URL slug, independently of domain and rewrite rules.
 * Existing values are overwritten; no articles are created.
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run this script with wp eval-file.\n");
}

$csv_path = $args[0] ?? '';
$dry_run = ($args[1] ?? '') === 'dry-run';
if (count($args) > 2 || (isset($args[1]) && !$dry_run)) {
    WP_CLI::error('Expected a CSV path and optionally dry-run.');
}
if (!is_file($csv_path) || !is_readable($csv_path)) {
    WP_CLI::error('Provide a readable CSV file path.');
}

$styles = array(
    'Oceans Mongabay' => 'cmv6jpgkt00u401s0bp824pko',
    'Forest Streets Mongabay' => 'cmu5fb8iz003t01sg94d3e5lp',
    'Outdoors Mongabay' => 'cmu5dbfs1003o01sa1cp63rrk',
    'Satellite Streets Mongabay' => 'cmugswdmb004401qvdhv89ok0',
);

$handle = fopen($csv_path, 'r');
if ($handle === false) {
    WP_CLI::error('Could not open the CSV file.');
}
$header = fgetcsv($handle, 0, ',', '"', '');
if ($header !== false) {
    $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
}
if ($header === false || array_slice(array_map('trim', $header), 0, 5) !== array('url', 'latitude', 'longitude', 'Zoom level', 'Basemap')) {
    fclose($handle);
    WP_CLI::error('Expected CSV columns: url,latitude,longitude,Zoom level,Basemap.');
}

$row_number = 1;
$processed = 0;
$failed = 0;
while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    $row_number++;
    if ($row === array(null)) {
        continue;
    }
    if (count($row) < 5) {
        WP_CLI::warning("Row $row_number: missing columns.");
        $failed++;
        continue;
    }

    list($url, $latitude, $longitude, $zoom, $basemap) = array_map('trim', array_slice($row, 0, 5));
    if (!is_numeric($latitude) || !is_numeric($longitude) || !is_numeric($zoom)
        || abs((float) $latitude) > 90 || abs((float) $longitude) > 180
        || (float) $zoom < 0 || (float) $zoom > 22 || !isset($styles[$basemap])) {
        WP_CLI::warning("Row $row_number: invalid coordinates, zoom level or basemap.");
        $failed++;
        continue;
    }

    $path = wp_parse_url($url, PHP_URL_PATH);
    $post_id = 0;
    if (is_string($path) && preg_match('#^/short-article/(?:[0-9]{4}/[0-9]{2}/)?([^/]+)/?$#', $path, $matches)) {
        $post = get_page_by_path($matches[1], OBJECT, 'short-article');
        $post_id = $post ? $post->ID : 0;
    }
    if (!$post_id || get_post_type($post_id) !== 'short-article') {
        WP_CLI::warning("Row $row_number: short article not found: $url");
        $failed++;
        continue;
    }

    $meta = array(
        'alert' => 1,
        'alert_map_source' => 'mapbox',
        'alert_map_coordinates' => "$latitude, $longitude",
        'alert_map_zoom_level' => (float) $zoom,
        'styles_url' => 'mapbox://styles/mongabay/' . $styles[$basemap],
    );
    if (!$dry_run) {
        foreach ($meta as $key => $value) {
            // WordPress also returns false when the value is already unchanged.
            if (update_post_meta($post_id, $key, $value) === false
                && (string) get_post_meta($post_id, $key, true) !== (string) $value) {
                WP_CLI::error("Row $row_number: failed updating $key for post $post_id.");
            }
        }
    }
    WP_CLI::log(($dry_run ? 'Would update' : 'Updated') . " post $post_id: $url");
    $processed++;
}
$read_failed = !feof($handle);
fclose($handle);
if ($read_failed) {
    WP_CLI::error('Failed reading the CSV file.');
}
if ($failed) {
    WP_CLI::error("$processed articles processed; $failed rows failed (see warnings above).");
}
WP_CLI::success("$processed articles " . ($dry_run ? 'would be updated (dry run).' : 'updated.'));
