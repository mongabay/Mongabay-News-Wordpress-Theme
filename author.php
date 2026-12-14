<?php

/**
 * The template for displaying author's page
 * as an archive
 */

defined('ABSPATH') || exit; // Exit if accessed directly

get_header();

$author_biography = get_the_author_meta('description');
$author_x = get_the_author_meta('twitter');
$author_fb = get_the_author_meta('facebook');
$author_web = get_the_author_meta('website');
$author_in = get_the_author_meta('linkedin');
$author_insta = get_the_author_meta('instagram');
$author_email = get_the_author_meta('email');
$author_username = get_the_author_meta('user_login');
$author_role = get_the_author_meta('job_title');
?>

<div class="container in-column in-row ph--40 pv--40 gap--80">
	<div class="col--20">
		<div class="byline--overview byline-avatar">
			<?php echo get_avatar(get_the_author_meta('ID')); ?>
		</div>
	</div>
	<div class="container in-column byline--info col--80 gap--20">
		<h1 class=""><?php the_author(); ?></h1>
		<div class="container role-email in-row">
			<?php if ($author_role) { ?>
				<span class="role"><?php echo $author_role; ?></span>
			<?php } ?>
			<?php if ($author_email) { ?>
				<span class="email"><a href="mailto:<?php echo $author_email; ?>">Email address</a></span>
			<?php } ?>
		</div>
		<div class="container in-row gap--20">
			<?php if ($author_x) { ?>
				<span><a href="https://x.com/@<?php echo $author_x; ?>" target="_blank">X</a></span>

			<?php } ?>
			<?php if ($author_fb) { ?>
				<span><a href="<?php echo $author_fb; ?>" target="_blank">Facebook</a></span>
			<?php } ?>
			<?php if ($author_insta) { ?>
				<span><a href="<?php echo $author_insta; ?>" target="_blank">Instagram</a></span>
			<?php } ?>
			<?php if ($author_in) { ?>
				<span><a href="<?php echo $author_in; ?>" target="_blank">Linkedin</a></span>
			<?php } ?>
		</div>
		<?php if ($author_biography) { ?>
			<div class="section-title gap--16">
				<h4><?php _e('About', 'mongabay'); ?></h4>
				<div class="divider"></div>
			</div>
			<p><?php echo wpautop($author_biography); ?></p>
		<?php } ?>

	</div>
</div>
<div class="container in-column ph--40 pv--40">
	<?php if (have_posts()) { ?>
		<?php
		//get query object
		$author_id = get_queried_object_id();
		$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

		$args = array(
			'author'        => $author_id,
			'post_type'     => array('post', 'short-article', 'videos', 'podcasts', 'custom-story', 'specials'),
			'posts_per_page' => 32,
			'paged'         => $paged
		);

		$wp_query = new WP_Query($args);
		$total = $wp_query->found_posts;
		?>
		<div id="results">
			<div id="results-header">
				<div id="results-header-left">
					<a href="<?php echo home_url() . '/author/' . $author_username . '/feed'; ?>" target="_blank" id="results-rss" class="theme--button primary simple">RSS</a>
					<div id="results-total"><?php echo $total; ?> <?php _e($total > 1 ? 'stories' : 'story', 'mongabay'); ?></div>
				</div>
				<div id="results-view-toggles" class="md-hide">
					<button id="list-view">L</button>
					<button id="grid-view" class="active">G</button>
				</div>
			</div>
			<div id="post-results" class="container grid--4 gap--20 grid-view">
				<?php
				// Start the Loop
				$shorts_card_index = 0;
				while (have_posts()) :
					the_post();
					$post_id = get_the_ID();
					if (get_post_type($post_id) === 'short-article') {
						$shorts_format_terms = get_the_terms($post_id, 'shorts_format');
						$shorts_format = is_array($shorts_format_terms) && isset($shorts_format_terms[0]->slug)
							? $shorts_format_terms[0]->slug
							: '';
						$shorts_card_index = ($shorts_card_index % 9) + 1;
						echo '<div class="shorts archive-shorts-context">';
						shorts_article_card($post_id, false, '', $shorts_card_index, $shorts_format);
						echo '</div>';
					} else {
				?>
					<div class="article--container pv--8">
						<a href="<?php the_permalink(); ?>">
							<?php if (has_post_thumbnail()) { ?>
								<div class="featured-image">
									<?php echo get_icon(get_the_ID()); ?>
									<?php the_post_thumbnail('medium') ?>
								</div>
							<?php }; ?>
							<div class="title headline pv--8">
								<h3><?php the_title(); ?></h3>
							</div>
							<div class="post-meta pv--8">
								<span class="byline"><?php echo getPostBylines(get_the_ID()); ?></span>
								<span class="date"><?php the_time('j M Y'); ?></span>
							</div>
						</a>
					</div>
				<?php
					}
				endwhile; ?>
			</div>
			<?php get_shorts_dialog(); ?>
			<script>
				const gridViewButton = document.getElementById("grid-view");
				const listViewButton = document.getElementById("list-view");
				const resultsList = document.getElementById("post-results");

				gridViewButton.addEventListener("click", () => {
					resultsList.classList.remove("list-view");
					resultsList.classList.add("grid-view");
					gridViewButton.classList.add("active");
					listViewButton.classList.remove("active");
				});

				listViewButton.addEventListener("click", () => {
					resultsList.classList.remove("grid-view");
					resultsList.classList.add("list-view");
					listViewButton.classList.add("active");
					gridViewButton.classList.remove("active");
				});
			</script>
		</div>
		<div class="pagination container pv--40 centered gap--20">
			<?php mongabay_pagination(); ?>
		</div>
	<?php } else {
		_e('No results found', 'mongabay');
	}
	?>
</div>
<?php app_banner(1); ?>
<?php inspiration_banner(); ?>
<?php get_footer(); ?>