<?php

function add_action(...$args) {}
function get_option($key, $default) { return $default; }
function wp_unique_id($prefix) { return $prefix . '1'; }
function get_template_directory() { return dirname(__DIR__); }
function get_template_directory_uri() { return 'https://example.com/theme'; }
function wp_enqueue_style(...$args) {}
function wp_enqueue_script(...$args) {}
function wp_print_styles(...$args) {}
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_url($value) { return esc_attr($value); }
function esc_attr_e($value, $domain) { echo esc_attr($value); }
function esc_html_e($value, $domain) { echo esc_html($value); }
function __($value, $domain) { return $value; }
function home_url($path) { return 'https://brasil.mongabay.com' . $path; }
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function get_bloginfo($name) { return 'Mongabay'; }
function get_enabled_features($feature) { return true; }
function get_donate_link() { return 'https://mongabay.org/donate'; }
function get_subscribe_link_local($id) { return 'https://example.com/subscribe'; }
function get_current_blog_id() { return 1; }
function get_menu_item($item, $field) { return ''; }

require __DIR__ . '/../components/lib/mega-menu.php';

ob_start();
mongabay_mega_menu();
$html = ob_get_clean();

if (!preg_match('/<div class="mongabay-mega-menu__languages">(.*?)<\/div>/s', $html, $settings)
    || !preg_match('/<div class="mongabay-mega-menu__navbar-languages">(.*?)<\/div>/s', $html, $navbar)) {
    throw new RuntimeException('Both language menus must be rendered.');
}
preg_match_all('/<a href="([^"]+)"([^>]*)>([^<]+)<\/a>/', $settings[1], $settings_links, PREG_SET_ORDER);
preg_match_all('/<a href="([^"]+)"([^>]*)>([^<]+)<\/a>/', $navbar[1], $navbar_links, PREG_SET_ORDER);
if ($settings_links !== $navbar_links || count($settings_links) !== 9) {
    throw new RuntimeException('Both menus must render the same nine languages in the same order.');
}
$brazil = array_values(array_filter($settings_links, function ($link) {
    return $link[1] === 'https://brasil.mongabay.com';
}));
if (count($brazil) !== 1 || $brazil[0][3] !== 'Brasil (Portuguese)'
    || strpos($brazil[0][2], 'aria-current="page"') === false) {
    throw new RuntimeException('Brazil must be present and marked as the current language.');
}

echo "PASS: both language menus share the same ordered list and current language.\n";
