<?php
function app_banner($number_of_phones = 1)
{
  if ($number_of_phones === 0) { ?>
  <div class="banner accent ph--20 pv--20 full-width gap--16">
    <div class="inner">
      <div class="title">
        <h1 class="lh--tightest"><?php _e('Get the Mongabay App', 'mongabay'); ?></h1>
      </div>
      <div class="copy"><?php _e('Personalise your news feed and follow the environmental topics and regions that matter most to you.', 'mongabay'); ?></div>
      <div class="in-column gap--8">
        <a href="https://play.google.com/store/apps/details?id=com.newsmongabay&hl=en" target="_blank"><img class="app-banner-store-badge" src="<?php echo get_stylesheet_directory_uri(); ?>/img/google-play.svg" alt="Download on Google Play"></a>
        <a href="https://apps.apple.com/us/app/mongabay-environmental-news/id6802597016" target="_blank"><img class="app-banner-store-badge" src="<?php echo get_stylesheet_directory_uri(); ?>/img/appstore.svg" alt="Download on the App Store"></a>
      </div>
    </div>
  </div>
<?php return;
  } ?>
  <div id="app-banner" class="full-width <?php echo $number_of_phones === 1 ? 'bg-theme-accent' : 'bg-theme-secondary'; ?>">
    <div class="container">
      <div class="title column--40 in-column pv--80 ph--40 gap--16 justify-center">
        <h1><? echo __('Get the Mongabay App', 'mongabay'); ?></h1>
        <p><? echo __('Personalise your news feed and follow the environmental topics and regions that matter most to you.', 'mongabay'); ?></p>
        <div class="container gap--20 in-row actions">
          <a href="https://play.google.com/store/apps/details?id=com.newsmongabay&hl=en" target="_blank"><img class="app-banner-store-badge" src="<?php echo get_stylesheet_directory_uri(); ?>/img/google-play.svg" alt="Download on Google Play"></a>
          <a href="https://apps.apple.com/us/app/mongabay-environmental-news/id6802597016" target="_blank"><img class="app-banner-store-badge" src="<?php echo get_stylesheet_directory_uri(); ?>/img/appstore.svg" alt="Download on the App Store"></a>
        </div>
      </div>
      <div class="column--60 align-self-end">
        <?php if ($number_of_phones === 1) { ?>
          <div class="container centered phones mt--40">
            <img src="<?php echo get_stylesheet_directory_uri(); ?>/img/iphone_mongabay_app.png" alt="Mongabay App">
          </div>
        <?php } else { ?>
        <div class="container in-row phones">
          <img class="left" src="<?php echo get_stylesheet_directory_uri(); ?>/img/iphone_mongabay_app_left.png" alt="Mongabay App">
          <img class="right" src="<?php echo get_stylesheet_directory_uri(); ?>/img/iphone_mongabay_app_right.png" alt="Mongabay App">
        </div>
        <?php } ?>
      </div>
    </div>
  </div>
<?php }
