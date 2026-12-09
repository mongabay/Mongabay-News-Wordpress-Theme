<?php

function add_action(...$args) {}
function add_filter(...$args) {}
function is_singular($type) { return $GLOBALS['post_type'] === $type; }
function get_queried_object_id() { return 42; }
function has_term($term, $taxonomy, $id)
{
    return $term === $GLOBALS['format'] && $taxonomy === 'shorts_format' && $id === 42;
}
function locate_template($name)
{
    return $GLOBALS['template_available'] ? dirname(__DIR__) . '/' . $name : '';
}
function get_header() { echo '<header></header>'; }
function get_footer() { echo '<footer></footer>'; }
function have_posts() { return $GLOBALS['remaining_posts'] > 0; }
function the_post() { $GLOBALS['remaining_posts']--; }
function get_the_ID() { return 42; }
function the_ID() { echo get_the_ID(); }
function get_post_meta($id, $key, $single) { return $key === 'audio_link' ? $GLOBALS['audio_url'] : ''; }
function has_post_thumbnail($id) { return $GLOBALS['thumbnail']; }
function the_post_thumbnail($size, $attributes) { echo '<img src="cover.jpg">'; }
function mongabay_short_is_ai_generated($id) { return $GLOBALS['ai_generated']; }
function esc_html_e($text, $domain) { echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function article_headline() { echo '<h1>Audio headline</h1>'; }
function post_class() { echo 'class="short-article"'; }
function mongabay_sanitized_content($id) { echo '<p>Short content</p>'; }
function article_credits($id) { echo 'Credits'; }
function article_terms($id) { echo 'Tags'; }
function mongabay_comments() { echo '<div>Comments</div>'; }
function esc_url($url) { return htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); }
function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function do_shortcode($shortcode) { return '<audio data-shortcode="' . esc_url($shortcode) . '"></audio>'; }
function wp_oembed_get($url, $args) { return $GLOBALS['embed_available'] ? '<iframe src="' . esc_url($url) . '"></iframe>' : false; }

require __DIR__ . '/../custom-code/taxonomy-shorts-format.php';
require __DIR__ . '/../components/lib/article/shorts-article-card.php';

class Test_Embed
{
    public function run_shortcode($shortcode) { return '<iframe></iframe>'; }
}
$wp_embed = new Test_Embed();

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$GLOBALS['post_type'] = 'short-article';
$GLOBALS['format'] = 'audio';
$GLOBALS['template_available'] = true;
$original = '/theme/single.php';
$template = mongabay_short_audio_template($original);
check($template === dirname(__DIR__) . '/templates/single-short-audio.php', 'Audio shorts must select the audio template.');
foreach (array('video', 'content', '') as $format) {
    $GLOBALS['format'] = $format;
    check(mongabay_short_audio_template($original) === $original, 'Other short formats must retain their template.');
}
$GLOBALS['format'] = 'audio';
$GLOBALS['post_type'] = 'post';
check(mongabay_short_audio_template($original) === $original, 'Other post types must retain their template.');
$GLOBALS['post_type'] = 'short-article';
$GLOBALS['template_available'] = false;
check(mongabay_short_audio_template($original) === $original, 'Missing template must retain the original.');

foreach (array('https://example.com/audio.mp3' => '<audio', 'https://example.com/episode' => '<iframe') as $url => $player) {
    $GLOBALS['remaining_posts'] = 1;
    $GLOBALS['audio_url'] = $url;
    $GLOBALS['thumbnail'] = true;
    $GLOBALS['ai_generated'] = true;
    $GLOBALS['embed_available'] = true;
    ob_start();
    require $template;
    $html = ob_get_clean();
    check(strpos($html, $player) !== false, 'The audio URL must render the appropriate player.');
    check(strpos($html, 'Audio headline') !== false && strpos($html, 'Short content') !== false, 'Headline and content must be shown.');
    check(strpos($html, 'AI Voice Narration') !== false && strpos($html, 'cover.jpg') !== false, 'AI label and thumbnail must be shown when present.');
}
$GLOBALS['remaining_posts'] = 1;
$GLOBALS['audio_url'] = 'https://example.com/episode';
$GLOBALS['embed_available'] = false;
ob_start();
require $template;
$html = ob_get_clean();
check(strpos($html, '<a href="https://example.com/episode">https://example.com/episode</a>') !== false, 'An unsupported embed must provide a link to the audio.');

$GLOBALS['remaining_posts'] = 1;
$GLOBALS['audio_url'] = '';
$GLOBALS['thumbnail'] = false;
$GLOBALS['ai_generated'] = false;
ob_start();
require $template;
$html = ob_get_clean();
check(strpos($html, 'shorts-audio-player-host') === false && strpos($html, 'AI Voice Narration') === false, 'Missing audio and AI label must not render empty elements.');
check(strpos($html, 'Short content') !== false, 'Content must still render without audio.');

echo "PASS: audio template selection, direct and embedded players, and optional fields.\n";
