<?php
add_filter('query_vars', function ($vars) {
    $vars[] = 'short';
    return $vars;
});

add_filter('redirect_canonical', function ($redirect_url) {
    return get_query_var('short') ? false : $redirect_url;
});

//add_action('init', 'custom_author_base');
function custom_author_base()
{
    global $wp_rewrite;
    $author_slug = 'by';
    $wp_rewrite->author_base = $author_slug;
}

add_action('init', 'add_rewrite_url');
function add_rewrite_url()
{
    $shorts_page = get_page_by_path(sanitize_title(__('shorts', 'mongabay')));
    if ($shorts_page) {
        add_rewrite_rule(
            '^' . preg_quote($shorts_page->post_name, '/') . '/([^/]+)/?$',
            'index.php?page_id=' . (int) $shorts_page->ID . '&short=$matches[1]',
            'top'
        );
    }

    // add_rewrite_rule(
    //     '^list/([^/]+)/?$',
    //     'index.php?location=$matches[1]',
    //     'bottom'
    // );

    // add_rewrite_rule(
    //     '^list/([^/]+)/?$',
    //     'index.php?topic=$matches[1]',
    //     'bottom'
    // );
    //pagination
    add_rewrite_rule('^list/([^/]*)/page/([0-9]{1,})/?$', 'index.php?section=list&nc1=$matches[1]&paged=$matches[2]', "top");
    add_rewrite_rule('^list/([^/]*)/([^/]*)/([^/]*)/page/([0-9]{1,})/?$', 'index.php?section=list&nc1=$matches[1]&nc2=$matches[2]&nc3=$matches[3]&paged=$matches[4]', "top");
    add_rewrite_rule('^list/([^/]*)/([^/]*)/page/([0-9]{1,})/?$', 'index.php?section=list&nc1=$matches[1]&nc2=$matches[2]&paged=$matches[3]', "top");

    //custom taxonomies
    add_rewrite_rule('^by/([^/]*)/page/([0-9]{1,})/?$', 'index.php?byline=$matches[1]&paged=$matches[2]', 'top');
    add_rewrite_rule('^by/([^/]*)/?$', 'byline=$matches[1]', 'top');
    //add_rewrite_rule( '^series/([^/]*)/?$', 'index.php?section=series&nc1=$matches[1]', 'top' );
    add_rewrite_rule('^topic/([^/]*)/?$', 'index.php?section=list&nc1=$matches[1]', 'top');
    add_rewrite_rule('^list/([^/]*)/([^/]*)/([^/]*)/?$', 'index.php?section=list&nc1=$matches[1]&nc2=$matches[2]&nc3=$matches[3]', 'top');
    add_rewrite_rule('^list/([^/]*)/([^/]*)/?$', 'index.php?section=list&nc1=$matches[1]&nc2=$matches[2]', 'top');
    add_rewrite_rule('^list/([^/]*)/?$', 'index.php?section=list&nc1=$matches[1]', 'top');
    add_rewrite_rule('^wildtech/([0-9]{4})/([0-9]{1,2})/([^/]*)/?$', 'index.php?year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');
    add_rewrite_rule('^list/?$', 'index.php?section=list', 'top');

    //legacy support
    add_rewrite_rule('news.xml$', 'index.php?section=movedxml&nc1=news', 'top');
    add_rewrite_rule('xml/([^/]*).xml$', 'index.php?section=movedxml&nc1=$matches[1]', 'top');

    add_rewrite_rule('([0-9]{4})/([^/]*).html$', 'index.php?section=moved&nc1=$matches[1]&nc2=$matches[2]', 'top');
    add_rewrite_rule('news/([0-9]{4})/([^/]*).html$', 'index.php?section=moved&nc1=$matches[1]&nc2=$matches[2]', 'top');
    add_rewrite_rule('([^/]*)/images/([^/]*).html$', 'index.php?section=moved&nc1=$matches[1]&nc2=$matches[2]', 'top');
    add_rewrite_rule('([^/]*)/images/([^/]*)/([^/]*).html$', 'index.php?section=moved&nc1=$matches[1]&nc2=$matches[2]', 'top');

    //wildtech posts
    add_rewrite_rule('wildtech/([0-9]{4})/([0-9]{1,2})/([^/]*)/?$', 'index.php?year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');

    //custom post types
    add_rewrite_rule('video/([0-9]{4})/([0-9]{2})/([^/]+)/embed/?$', 'index.php?post_type=videos&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]&embed=true', 'top');
    add_rewrite_rule('video/([0-9]{4})/([0-9]{2})/([^/]+)/?$', 'index.php?post_type=videos&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');
    add_rewrite_rule('short-article/([0-9]{4})/([0-9]{2})/([^/]+)/embed/?$', 'index.php?post_type=short-article&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]&embed=true', 'top');
    add_rewrite_rule('short-article/([0-9]{4})/([0-9]{2})/([^/]+)/?$', 'index.php?post_type=short-article&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');
    add_rewrite_rule('podcast/([0-9]{4})/([0-9]{2})/([^/]+)/embed/?$', 'index.php?post_type=podcasts&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]&embed=true', 'top');
    add_rewrite_rule('podcast/([0-9]{4})/([0-9]{2})/([^/]+)/?$', 'index.php?post_type=podcasts&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');
    add_rewrite_rule('specials/([0-9]{4})/([0-9]{2})/([^/]+)/embed/?$', 'index.php?post_type=specials&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]&embed=true', 'top');
    add_rewrite_rule('specials/([0-9]{4})/([0-9]{2})/([^/]+)/?$', 'index.php?post_type=specials&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');
    add_rewrite_rule('custom-story/([0-9]{4})/([0-9]{2})/([^/]+)/embed/?$', 'index.php?post_type=custom-story&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]&embed=true', 'top');
    add_rewrite_rule('custom-story/([0-9]{4})/([0-9]{2})/([^/]+)/?$', 'index.php?post_type=custom-story&year=$matches[1]&monthnum=$matches[2]&name=$matches[3]', 'top');
}
