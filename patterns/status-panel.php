<?php
/**
 * Title: LCARS status panel
 * Slug: starship-console/status-panel
 * Categories: starship-console
 * Description: Bracket panel with a heading and three status columns.
 *
 * @package starship-console
 */

?>
<!-- wp:group {"metadata":{"name":"Status panel"},"className":"is-style-lcars-bracket","layout":{"type":"constrained","justifyContent":"left"}} -->
<div class="wp-block-group is-style-lcars-bracket">
<!-- wp:heading {"level":2,"className":"is-style-lcars-label"} -->
<h2 class="wp-block-heading is-style-lcars-label"><?php echo esc_html__( 'System status', 'starship-console' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"1.5rem"}}}} -->
<div class="wp-block-columns">
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Warp core', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"accent-1","style":{"typography":{"textTransform":"uppercase"}}} -->
<p class="has-accent-1-color has-text-color" style="text-transform:uppercase"><?php echo esc_html__( 'Output 98.4 %', 'starship-console' ); ?><br><?php echo esc_html__( 'Temperature 2,410 K', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Shields', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"accent-3","style":{"typography":{"textTransform":"uppercase"}}} -->
<p class="has-accent-3-color has-text-color" style="text-transform:uppercase"><?php echo esc_html__( 'Status: ready', 'starship-console' ); ?><br><?php echo esc_html__( 'Frequency 257.4 MHz', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Life support', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"accent-5","style":{"typography":{"textTransform":"uppercase"}}} -->
<p class="has-accent-5-color has-text-color" style="text-transform:uppercase"><?php echo esc_html__( 'All decks nominal', 'starship-console' ); ?><br><?php echo esc_html__( 'O₂ 21.0 %', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
