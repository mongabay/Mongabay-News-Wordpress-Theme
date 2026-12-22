<?php get_header(); ?>

<main role="main">
	<?php
	$section = get_query_var('section');
	$firstvar = get_query_var('nc1');
	$secondvar = get_query_var('nc2');

	$line_end = '';

	if ($section === 'list' && !empty($firstvar) && empty($secondvar) && $firstvar !== 'specials') {
		$item1 = get_terms(array('topic', 'location'), array('slug' => $firstvar));
		if (!is_wp_error($item1) && isset($item1[0])) {
			$title = $item1[0]->name;
			$description = $item1[0]->description;
			$line_end = ' News';
		}
	}

	if ($section === 'list' && !empty($firstvar) && !empty($secondvar) && $firstvar !== 'specials') {
		$item1 = get_terms(array('topic', 'location'), array('slug' => $firstvar));
		$item2 = get_terms(array('topic', 'location'), array('slug' => $secondvar));
		if (!is_wp_error($item1) && isset($item1[0]) && !is_wp_error($item2) && isset($item2[0])) {
			$title1 = $item1[0]->name;
			$title2 = $item2[0]->name;
			$title = $title1 . ' and ' . $title2;
			$line_end = ' News';
		}
	}
	?>

	<?php
	if (is_tax('serial')) {
		get_template_part('templates/taxonomy', 'specials');
		exit;
	} else if (is_tax('byline')) {
		get_template_part('templates/taxonomy', 'byline');
		exit;
	} else {
		get_template_part('templates/taxonomy', 'custom');
		exit;
	}
	?>
	<div class="row">
		<div id="main" class="col-lg-8">
			<div class="tag-line">
				<h1><?php echo urldecode($title); ?><?php _e($line_end, 'mongabay'); ?></h1>
				<p><?php echo $description; ?></p>
			</div>
			<!-- section -->
			<section>

				<div class="post-wrapper-news">
				</div>
				<div class="pagination container pv--40 centered gap--20">
					<?php mongabay_pagination(); ?>
				</div>
			</section>
		</div>
	</div>
</main>
</div>
<!-- /container -->
<?php get_footer(); ?>