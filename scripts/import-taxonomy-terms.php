<?php
/**
 * Import taxonomy terms from a CSV file (run from the WordPress directory).
 *
 * Preview: wp eval-file wp-content/themes/YOUR_THEME/scripts/import-taxonomy-terms.php "/path/to/file.csv" dry-run --url=SITE_URL
 * Import:  wp eval-file wp-content/themes/YOUR_THEME/scripts/import-taxonomy-terms.php "/path/to/file.csv" --url=SITE_URL
 *
 * On multisite, --url selects the site the terms are imported into.
 * CSV columns used: taxonomy, translation (other columns ignored).
 * Terms that already exist in the taxonomy are skipped.
 * The theme's mongabay_prevent_terms guard is disabled while this script runs.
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

// The theme blocks new topic/tag/location terms for non-admins; allow them for this import only.
remove_action('pre_insert_term', 'mongabay_prevent_terms', 1);

$handle = fopen($csv_path, 'r');
if ($handle === false) {
    WP_CLI::error('Could not open the CSV file.');
}
$header = fgetcsv($handle, 0, ',', '"', '');
if ($header !== false) {
    $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
    $header = array_map('trim', $header);
}
$taxonomy_col = $header === false ? false : array_search('taxonomy', $header, true);
$term_col = $header === false ? false : array_search('translation', $header, true);
if ($taxonomy_col === false || $term_col === false) {
    fclose($handle);
    WP_CLI::error('Expected CSV columns: taxonomy, translation.');
}

$row_number = 1;
$created = 0;
$skipped = 0;
$failed = 0;
$seen = array();
while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
    $row_number++;
    if ($row === array(null)) {
        continue;
    }
    $taxonomy = trim($row[$taxonomy_col] ?? '');
    $name = trim($row[$term_col] ?? '');
    if ($taxonomy === '' || $name === '') {
        WP_CLI::warning("Row $row_number: missing taxonomy or translation.");
        $failed++;
        continue;
    }
    if (!taxonomy_exists($taxonomy)) {
        WP_CLI::warning("Row $row_number: taxonomy '$taxonomy' does not exist.");
        $failed++;
        continue;
    }
    if (isset($seen[$taxonomy][$name]) || term_exists($name, $taxonomy)) {
        WP_CLI::log("Row $row_number: '$name' already exists in $taxonomy, skipped.");
        $skipped++;
        continue;
    }
    $seen[$taxonomy][$name] = true;
    if ($dry_run) {
        WP_CLI::log("Row $row_number: would create '$name' in $taxonomy.");
        $created++;
        continue;
    }
    $result = wp_insert_term($name, $taxonomy);
    if (is_wp_error($result)) {
        WP_CLI::warning("Row $row_number: " . $result->get_error_message());
        $failed++;
        continue;
    }
    WP_CLI::log("Row $row_number: created '$name' in $taxonomy (ID {$result['term_id']}).");
    $created++;
}
fclose($handle);

$label = $dry_run ? 'Would create' : 'Created';
WP_CLI::success("$label $created, skipped $skipped, failed $failed.");
