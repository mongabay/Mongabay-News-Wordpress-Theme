<!DOCTYPE html>
<!--[if IE 7]>
<html class="ie ie7" <?php language_attributes(); ?> class="no-js">
<![endif]-->
<!--[if IE 8]>
<html class="ie ie8" <?php language_attributes(); ?> class="no-js">
<![endif]-->
<!--[if !(IE 7) | !(IE 8) ]><!-->





<html <?php language_attributes(); ?> class="no-js">
<!--<![endif]-->

<head>
	<meta charset="<?php bloginfo('charset'); ?>" />
	<title><?php mongabay_custom_title(); ?></title>
	<link href="//www.google-analytics.com" rel="dns-prefetch">

	<!-- Google tag (gtag.js) -->
	<script async src="https://www.googletagmanager.com/gtag/js?id=UA-12973256-1"></script>
	<script>
		window.dataLayer = window.dataLayer || [];
		function gtag() {
			dataLayer.push(arguments);
		}
		gtag('js', new Date());
		gtag('config', 'UA-12973256-1');
	</script>
	<script async src="https://news.google.com/swg/js/v1/publisher.js"></script>
	<link rel="icon" href="<?php echo get_template_directory_uri(); ?>/favicon.ico" sizes="any">
	<link rel="icon" href="<?php echo get_template_directory_uri(); ?>/favicon.svg" type="image/svg+xml">
	<link rel="manifest" href="<?php echo get_template_directory_uri(); ?>/manifest.webmanifest">
	<link rel="apple-touch-icon-precomposed" href="<?php echo get_template_directory_uri(); ?>/img/icons/ico-s2.jpg">
	<link rel="apple-touch-icon-precomposed" sizes="114x114" href="<?php echo get_template_directory_uri(); ?>/img/icons/ico-l2.jpg">
	<link rel="apple-touch-icon-precomposed" sizes="72x72" href="<?php echo get_template_directory_uri(); ?>/img/icons/ico-s.jpg">
	<link rel="apple-touch-icon-precomposed" sizes="144x144" href="<?php echo get_template_directory_uri(); ?>/img/icons/ico-l.jpg">
	<link rel="preconnect" href="https://fonts.googleapis.com" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
	<link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
	<meta name="referrer" content="always" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
	<meta name="description" content="<?php bloginfo('description'); ?>" />
	<meta property="fb:pages" content="24436227877" />
	<?php
	if (is_home()) {
		echo '<link rel="stylesheet" type="text/css" href="//cdnjs.cloudflare.com/ajax/libs/cookieconsent2/3.0.3/cookieconsent.min.css" />';
		echo '<script src="//cdnjs.cloudflare.com/ajax/libs/cookieconsent2/3.0.3/cookieconsent.min.js"></script>';
		echo '<script>window.addEventListener("load", function(){window.cookieconsent.initialise({
	"palette": {"popup": {"background": "#000"},"button": {"background": "#f1d600"}}})});</script>';
	}
	?>
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<header class="header sticky" role="banner">
		<?php mongabay_mega_menu(); ?>
		<script>
			document.addEventListener('DOMContentLoaded', function() {
				const isThemeStored = window.localStorage.getItem("mongabay-theme");
				const isDarkMode = isThemeStored && window.localStorage.getItem("mongabay-theme") === "dark-mode";

				function brandingDisplay(mode) {
					isDark = mode === 'dark-mode';
					const body = document.body;
					const themeSwitch = document.getElementById("theme-switch");

					// Toggle classes on body and theme switch
					[body, themeSwitch].forEach(el => {
						el.classList.toggle('dark-mode', isDark);
						el.classList.toggle('light-mode', !isDark);
					});

					// Toggle branding visibility
					const lightEls = document.querySelectorAll("a.theme-light");
					const darkEls = document.querySelectorAll("a.theme-dark");

					lightEls.forEach(el => el.style.display = isDark ? "none" : "block");
					darkEls.forEach(el => el.style.display = isDark ? "block" : "none");

					// Persist theme preference
					window.localStorage.setItem("mongabay-theme", mode);
				}

				if (isThemeStored) {
					brandingDisplay(isDarkMode ? 'dark-mode' : 'light-mode');
				} else {
					brandingDisplay('light-mode');
				}

				document.getElementById("theme-switch").addEventListener("click", (e) => {
					e.preventDefault;
					e.stopPropagation;
					const currentTheme = document.querySelector("body").classList.contains("dark-mode") ? "dark-mode" : "light-mode";

					brandingDisplay(currentTheme === "dark-mode" ? 'light-mode' : 'dark-mode');
				});

				document.getElementById("secondary-menu").addEventListener("click", (e) => {
					e.preventDefault;
					e.stopPropagation;
					document.getElementById("off-canvas").classList.add("active");
					document.querySelector("body").classList.add("no-scroll");
				});

				document.querySelectorAll(".icon-cancel").forEach((el) => {
					el.addEventListener("click", (e) => {
						e.preventDefault;
						e.stopPropagation;
						document.getElementById("off-canvas").classList.remove("active");
						document.querySelector("body").classList.remove("no-scroll");
					});
				});
			});
		</script>
	</header>