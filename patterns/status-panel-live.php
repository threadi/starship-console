<?php
/**
 * Title: Console status panel (live)
 * Slug: starship-console/status-panel-live
 * Categories: starship-console
 * Description: Bracket panel with live values of this website: versions, Site Health, updates and content. Versions and updates are only shown to administrators.
 *
 * @package starship-console
 */

?>
<!-- wp:group {"metadata":{"name":"Status panel (live)"},"className":"is-style-starship-bracket","layout":{"type":"constrained","justifyContent":"left"}} -->
<div class="wp-block-group is-style-starship-bracket">
<!-- wp:heading {"level":2,"className":"is-style-starship-label"} -->
<h2 class="wp-block-heading is-style-starship-label"><?php echo esc_html__( 'Site status', 'starship-console' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"1.5rem"}}}} -->
<div class="wp-block-columns">
<!-- wp:column {"style":{"spacing":{"blockGap":"0.25rem"}}} -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Main reactor', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'WordPress', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"wp_version"}}},"name":"WordPress version"},"align":"right","textColor":"accent-1","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-1-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'PHP', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"php_version"}}},"name":"PHP version"},"align":"right","textColor":"accent-1","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-1-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Commissioned', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"online_since"}}},"name":"Online since"},"align":"right","textColor":"accent-1","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-1-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"style":{"spacing":{"blockGap":"0.25rem"}}} -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Shields', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Site Health', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"site_health"}}},"name":"Site Health status"},"align":"right","textColor":"accent-3","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-3-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Updates', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"updates"}}},"name":"Available updates"},"align":"right","textColor":"accent-3","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-3-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column {"style":{"spacing":{"blockGap":"0.25rem"}}} -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Life support', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Posts', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"post_count"}}},"name":"Number of posts"},"align":"right","textColor":"accent-5","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-5-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Pages', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"page_count"}}},"name":"Number of pages"},"align":"right","textColor":"accent-5","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-5-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Comments', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"comment_count"}}},"name":"Number of comments"},"align":"right","textColor":"accent-5","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-5-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"},"style":{"spacing":{"blockGap":"0.5rem"}}} -->
<div class="wp-block-group">
<!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase"}}} -->
<p style="text-transform:uppercase"><?php echo esc_html__( 'Mission date', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"starship-console/site-status","args":{"key":"latest_post_stardate"}}},"name":"Mission date of the latest post"},"align":"right","textColor":"accent-5","style":{"layout":{"selfStretch":"fill","flexSize":null},"typography":{"textTransform":"uppercase"}}} -->
<p class="has-text-align-right has-accent-5-color has-text-color" style="text-transform:uppercase">—</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
