<?php get_header(); ?>
<main role="main">
    <?php
    $post_id = get_the_ID();
    $img_url = wp_get_attachment_url(get_post_thumbnail_id());
    $cover_image_16_9 = get_post_meta($post_id, 'cover_image_169', true);
    $short_video_url = '';
    if (get_post_type($post_id) === 'short-article' && has_term('video', 'shorts_format', $post_id)) {
        $short_video_url = trim((string) get_post_meta($post_id, 'video_link', true));
    }
    ?>
    <div class="container in-column ph--40">
        <div class="single">
            <?php
            article_headline();
            ?>
            <?php if (!empty($short_video_url)) : ?>
                <div class="container full-width video pv--24">
                    <?php mongabay_render_embed_url($short_video_url); ?>
                </div>
            <?php elseif (!empty($img_url)) : ?>
                <div role="img" class="article-cover-image <?php echo $cover_image_16_9 === '1' ? 'cover-image-16-9' : ''; ?>" aria-label="<?php echo get_post_meta(get_post_thumbnail_id(), '_wp_attachment_image_alt', true) ?: wp_get_attachment_caption(get_post_thumbnail_id()) ?: get_the_title($post_id); ?>">
                    <div
                        class="article-cover-image__bg"
                        style="--cover-image-large: url('<?php echo esc_url(get_the_post_thumbnail_url($post_id, 'cover-image-large')); ?>');
                            --cover-image-medium: url('<?php echo esc_url(get_the_post_thumbnail_url($post_id, 'medium')); ?>');">
                    </div>
                </div>
            <?php endif; ?>
            <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
                    <div class="inner">
                        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                            <?php
                            article_bulletpoints($post_id);
                            ?>

                            <?php mongabay_sanitized_content($post_id); ?>
                            <div id="single-article-footer">
                                <?php if (get_current_blog_id() === 20) echo do_shortcode('[crossref_doi]'); ?>
                                <?php article_credits($post_id); ?>

                                <div id="single-article-tags">
                                    <?php article_terms($post_id); ?>
                                </div>
                            </div>
                            <span class="article-comments"><a href=""></a></span>

                            <?php mongabay_comments(); ?>

                        </article>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="inner">
                    <article>
                        <h1><?php _e('Sorry, nothing to display.', 'mongabay'); ?></h1>
                    </article>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="container ph--40 pv--40 in-column">
        <?php series_articles_slider(false, 'specials'); ?>
        <div class="container full-width pv--40">
            <?php banner(home_url() . '/' . get_menu_item('about', 'slug'), 'Free and open access to credible information', '', 'Learn more', 'accent full-width ph--56 pv--56', 'extra-large'); ?>
        </div>
        <div id="section-post-latest" class="container pv--40 gap--20 in-column">
            <div class="container in-row full-width section--headline desktop-section-headline">
                <h1><?php _e('Latest articles', 'mongabay'); ?></h1>
                <a href="<?php echo home_url(); ?>/<?php echo get_menu_item('articles', 'slug'); ?>" class="theme--button primary md-hide"><?php _e('All articles', 'mongabay'); ?><span class="icon icon-right"></span></a>
            </div>
            <div class="grid--4 gap--20">
                <?php articles_listing(array('post'), 8, 0, true, 'medium', false, false, null); ?>
            </div>
            <div class="container centered pv--40">
                <a href="<?php echo home_url(); ?>/<?php echo get_menu_item('articles', 'slug'); ?>" class="theme--button primary"><?php _e('All articles', 'mongabay'); ?><span class="icon icon-right"></span></a>
            </div>
        </div>
        <div class="container pv--40 full-width">
            <?php banner(get_subscribe_link_local(get_current_blog_id()), 'Subscribe', 'Stay informed with news and inspiration from nature’s frontline.', 'Newsletter', 'accent ph--56 pv--56 full-width', 'extra-large'); ?>
        </div>
    </div>
</main>
<?php get_footer(); ?>