<?php

$actions = array();
$fields = array();

function add_action($hook, $callback)
{
    $GLOBALS['actions'][$hook][] = $callback;
}
function add_filter($hook, $callback, ...$args) {}
function __($text, $domain) { return $text; }
function register_graphql_enum_type($name, $config) {}
function register_graphql_field($type, $name, $config)
{
    $GLOBALS['fields'][$type][$name] = $config;
}
function mongabay_ocean_topic_details()
{
    return array('term_id' => $GLOBALS['ocean_topic_id']);
}
function mongabay_location_term_is_ocean_related($term, $field)
{
    $GLOBALS['location_checks'][] = array($term, $field);
    return in_array($term, $GLOBALS['ocean_location_values'], true);
}

require __DIR__ . '/../custom-code/graphql.php';

foreach (array(
    array(10, 'oceans', 'Indian Ocean', 'indian-ocean'),
    array(20, 'oceanos', 'Océano Pacífico', 'oceano-pacifico'),
) as [$ocean_topic_id, $topic_slug, $location_name, $location_slug]) {
    $ocean_location_values = array($location_name, $location_slug);
    $location_checks = array();
    foreach ($actions['graphql_register_types'] as $callback) {
        $callback();
    }

    $topic = $fields['Topic']['isOceanRelated']['resolve'];
    $location = $fields['Location']['isOceanRelated']['resolve'];
    if (!$topic((object) array('term_id' => $ocean_topic_id, 'slug' => $topic_slug))) {
        throw new RuntimeException("Translated ocean topic was not flagged: $topic_slug");
    }
    if ($topic((object) array('term_id' => 999, 'slug' => 'forests'))) {
        throw new RuntimeException('Unrelated topic was flagged');
    }
    if (!$location((object) array('slug' => $location_slug, 'name' => $location_name))) {
        throw new RuntimeException('Ocean location slug did not use the existing matcher');
    }
    if (!$location((object) array('slug' => 'custom-slug', 'name' => $location_name))) {
        throw new RuntimeException('Ocean location name did not use the existing matcher');
    }
    if ($location((object) array('slug' => 'forest', 'name' => 'Forest'))) {
        throw new RuntimeException('Unrelated location was flagged');
    }
    if (!in_array(array($location_name, 'name'), $location_checks, true)) {
        throw new RuntimeException('Translated location name was not passed to the existing matcher');
    }
}

echo "PASS: GraphQL ocean flags reuse the existing topic identity and location matchers for English and translated terms.\n";
