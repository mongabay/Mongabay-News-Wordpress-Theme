<?php
function specials_latest(array $series_array = null)
{
  echo '<div class="latest-series full-width in-column gap--40"><h1>';
  _e('Latest Specials', 'mongabay');
  echo '</h1>';

  $counter = 0;
  $group_open = false;

  if (!$series_array) {
    $args_specials = array(
      'post_type' => 'specials',
      'posts_per_page' => 8,
      'cache_results' => true,
    );

    $query_specials = new WP_Query($args_specials);

    if ($query_specials->have_posts()) {
      while ($query_specials->have_posts()) {
        $query_specials->the_post();
        $post_id = get_the_ID();
        $specials_serie_obj = pods('specials', $post_id)->field('specials_series');
        $tax_obj = get_term_by('slug', $specials_serie_obj['slug'], 'serial');
        $tax_name = $specials_serie_obj['name'];
        $stories_count = $tax_obj->count;
        $counter++;

        if ($counter === 1) {
          echo '<div class="grid--2 gap--40">';
          $group_open = true;
        }

        if ($counter === 3) {
          echo '</div><div class="grid--3 gap--40">';
        }

        if ($counter === 6) {
          echo '<div class="grid--3 gap--40 md-hide">';
          $group_open = true;
        }
?>
        <div class="article--container <?php echo $counter; ?> <?php echo $counter > 3 ? 'md-hide' : ''; ?>">
          <a href="<?php the_permalink(); ?>">
            <div class="featured-image full-height">
              <div class="img-overlay"></div>
              <?php the_post_thumbnail('large'); ?>
              <div class="article--container-headline">
                <div class="title headline gap--8 left">
                  <h1 class="<?php echo ($counter > 2) ? 'odd' : ''; ?>"><?php the_title(); ?></h1>
                  <div class="meta">
                    <span class="count"><?php echo $stories_count; ?> <?php _e('stories', 'mongabay'); ?></span>
                  </div>
                </div>
              </div>
            </div>
          </a>
        </div>
        <?php
        if ($counter === 5) {
          echo '</div>';
          $group_open = false;
        }

        if ($counter === 2 || $counter === 5) {
          echo '<div class="container full-width ' . ($counter === 2 ? 'desktop-hide' : 'pv--56 md-hide') . '">';
          banner(get_donate_link(), 'We’re a nonprofit', 'Help us tell impactful stories of biodiversity loss, climate change, and more', 'Donate', 'accent ph--56 pv--56 full-width', 'extra-large');
          echo '</div>';
        }

        if ($counter === 8) {
          echo '</div>';
          $group_open = false;
        }
      }
    }
  } else {
    foreach ($series_array as $name) {
      $args = array(
        'post_type' => 'specials',
        'posts_per_page' => 1,
        'cache_results' => true,
        'tax_query' => array(
          array(
            'taxonomy' => 'serial',
            'field' => 'slug',
            'terms' => $name,
          ),
        )
      );

      $query = new WP_Query($args);

      if ($query->have_posts()) {
        $counter++;
        if ($counter === 1) {
          echo '<div class="grid--2 gap--40">';
          $group_open = true;
        }

        if ($counter === 3) {
          echo '</div><div class="grid--3 gap--40">';
        }

        if ($counter === 6) {
          echo '<div class="grid--3 gap--40 md-hide">';
          $group_open = true;
        }

        while ($query->have_posts()) {
          $query->the_post();
          $tax_obj = get_term_by('slug', $name, 'serial');
          $tax_name = $tax_obj->name;
          $stories_count = $tax_obj->count;
        ?>
          <div class="article--container <?php echo $counter > 3 ? 'md-hide' : ''; ?>">
            <a href="<?php the_permalink(); ?>">
              <div class="featured-image full-height">
                <div class="img-overlay"></div>
                <?php the_post_thumbnail('large'); ?>
                <div class="article--container-headline">
                  <div class="title headline gap--8 left">
                    <h1><?php echo $tax_name; ?></h1>
                    <div class="meta">
                      <span class="count"><?php echo $stories_count; ?> stories</span>
                    </div>
                  </div>
                </div>
              </div>
            </a>
          </div>
          <?php
          if ($counter === 5) {
            echo '</div>';
            $group_open = false;
          }

          if ($counter === 2 || $counter === 5) {
            echo '<div class="container full-width ' . ($counter === 2 ? 'desktop-hide' : 'pv--56 md-hide') . '">';
            banner(get_donate_link(), 'We’re a nonprofit', 'Help us tell impactful stories of biodiversity loss, climate change, and more', 'Donate', 'accent ph--20 pv--56 full-width', 'extra-large');
            echo '</div>';
          }

          if ($counter === 8) {
            echo '</div>';
            $group_open = false;
          }
          ?>
<?php }
        wp_reset_postdata();
      }
    }
  }


  if ($group_open) {
    echo '</div>';
  }
  echo "</div>";
}
?>