<?php

require __DIR__ . '/../components/lib/utils.php';

function __($text, $domain)
{
    return $GLOBALS['translations'][$text] ?? $text;
}

function sanitize_title($title)
{
    $ascii = str_replace("'", '', iconv('UTF-8', 'ASCII//TRANSLIT', $title));
    return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii), '-'));
}

function is_page($pages)
{
    return in_array($GLOBALS['page_slug'], $pages, true)
        || in_array($GLOBALS['page_title'], $pages, true);
}

function get_header() {}
function get_footer() {}
function the_title() { echo htmlspecialchars($GLOBALS['page_title'], ENT_QUOTES); }
function esc_html_e($text, $domain) { echo htmlspecialchars(__($text, $domain), ENT_QUOTES); }
function esc_attr_e($text, $domain) { esc_html_e($text, $domain); }

$cases = array(
    array('locations', 'Locations', array(), 'locations'),
    array('topics', 'Topics', array(), 'topics'),
    array('regiones', 'Regiones', array('Locations' => 'Regiones', 'Topics' => 'Temas'), 'locations'),
    array('temas', 'Temas', array('Locations' => 'Regiones', 'Topics' => 'Temas'), 'topics'),
    array('topicos', 'Coverage', array('Topics' => 'Tópicos'), 'topics'),
    array('custom-slug', 'Regiones', array('Locations' => 'Regiones'), 'locations'),
    array('locations', 'Coverage', array('Locations' => 'Regiones'), 'locations'),
    array('explorer', 'Explorer', array('Locations' => 'Regiones', 'Topics' => 'Temas'), null),
);

foreach ($cases as [$page_slug, $page_title, $translations, $expected]) {
    $actual = mongabay_taxonomy_explorer_taxonomy();
    if ($actual !== $expected) {
        throw new RuntimeException("Wrong taxonomy for page $page_slug: " . var_export($actual, true));
    }

    ob_start();
    require __DIR__ . '/../taxonomy-explorer-page.php';
    $html = ob_get_clean();
    $has_selector = strpos($html, 'id="taxonomy-explorer-taxonomy"') !== false;
    if ($has_selector !== ($expected === null)) {
        throw new RuntimeException("Wrong selector visibility for page $page_slug");
    }
}

echo "PASS: English and translated page titles/slugs select the taxonomy and omit the selector; generic pages retain it.\n";
