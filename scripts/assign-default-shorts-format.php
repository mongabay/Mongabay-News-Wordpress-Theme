<?php
/**
 * Assign the "content" shorts format to short articles that have no format (run from the WordPress directory).
 *
 * Preview: wp eval-file wp-content/themes/YOUR_THEME/scripts/assign-default-shorts-format.php dry-run --url=SITE_URL
 * Assign:  wp eval-file wp-content/themes/YOUR_THEME/scripts/assign-default-shorts-format.php --url=SITE_URL
 *
 * On multisite, --url selects the site. Articles that already have any format (audio, video, content) are left untouched.
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit("Run this script with wp eval-file.\n");
}

$dry_run = ($args[0] ?? '') === 'dry-run';
if (count($args) > 1 || (isset($args[0]) && !$dry_run)) {
    WP_CLI::error('Expected no arguments or dry-run.');
}

$content_term = get_term_by('slug', 'content', 'shorts_format');
if (!$content_term) {
    WP_CLI::error("The 'content' term does not exist in shorts_format.");
}

$post_ids = get_posts(array(
    'post_type' => 'short-article',
    'post_status' => 'any',
    'posts_per_page' => -1,
    'fields' => 'ids',
    'no_found_rows' => true,
    'suppress_filters' => true,
    'tax_query' => array(
        array(
            'taxonomy' => 'shorts_format',
            'operator' => 'NOT EXISTS',
        ),
    ),
));

$updated = 0;
$failed = 0;
foreach ($post_ids as $post_id) {
    if ($dry_run) {
        WP_CLI::log("Would assign content to post $post_id.");
        $updated++;
        continue;
    }
    $result = wp_set_object_terms($post_id, array((int) $content_term->term_id), 'shorts_format', false);
    if (is_wp_error($result)) {
        WP_CLI::warning("Post $post_id: " . $result->get_error_message());
        $failed++;
        continue;
    }
    WP_CLI::log("Assigned content to post $post_id.");
    $updated++;
}

$label = $dry_run ? 'Would update' : 'Updated';
WP_CLI::success("$label $updated short articles, failed $failed.");
