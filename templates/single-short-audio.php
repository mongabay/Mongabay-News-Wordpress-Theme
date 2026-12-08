<?php get_header(); ?>
<main role="main">
  <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <?php
    $post_id = get_the_ID();
    $audio_url = get_post_meta($post_id, 'audio_link', true);
    ?>
    <div class="container in-row ph--40 pv--80 gap--40">
      <div class="column--30">
        <?php if (has_post_thumbnail($post_id)) : ?>
          <?php the_post_thumbnail('medium', array('class' => 'full-height rounded')); ?>
        <?php endif; ?>
      </div>
      <div class="column--70 in-column gap--20">
        <?php if (mongabay_short_is_ai_generated($post_id)) : ?>
          <div class="shorts-audio-label"><span>&#10022;</span> <?php esc_html_e('AI Voice Narration', 'mongabay'); ?></div>
        <?php endif; ?>
        <?php article_headline(); ?>
        <?php if (!empty($audio_url)) : ?>
          <div class="shorts-audio-player-host">
            <?php
            ob_start();
            mongabay_render_embed_url($audio_url);
            $player = ob_get_clean();
            if ($player !== '') {
              echo $player;
            } else {
              echo '<a href="' . esc_url($audio_url) . '">' . esc_html($audio_url) . '</a>';
            }
            ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="container in-column ph--40">
      <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
        <?php mongabay_sanitized_content($post_id); ?>
        <div id="single-article-footer">
          <?php article_credits($post_id); ?>
          <div id="single-article-tags">
            <?php article_terms($post_id); ?>
          </div>
        </div>
        <?php mongabay_comments(); ?>
      </article>
    </div>
  <?php endwhile; else : ?>
    <article>
      <h1><?php esc_html_e('Sorry, nothing to display.', 'mongabay'); ?></h1>
    </article>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
