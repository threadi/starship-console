<?php
/**
 * Title: Frame readouts (LCARS)
 * Slug: starship-console/frame-top-readouts
 * Inserter: no
 *
 * Stardate clock and status messages in the bar above the content. Both can be switched off under
 * Appearance → Starship Console → Extras; the browser keeps them up to date (assets/js/lcars.js).
 *
 * @package starship-console
 */

?>
<!-- wp:paragraph {"className":"lcars-stardate-clock","style":{"typography":{"lineHeight":"1","textTransform":"uppercase"},"layout":{"selfStretch":"fixedNoShrink","flexSize":"auto"}},"textColor":"accent-1","fontSize":"x-small"} -->
<p class="has-accent-1-color has-text-color has-x-small-font-size lcars-stardate-clock" style="line-height:1;text-transform:uppercase"><?php echo esc_html__( 'Stardate', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:group {"style":{"dimensions":{"minHeight":"var(--wp--custom--lcars--bar)"},"layout":{"selfStretch":"fixed","flexSize":"4%"}},"backgroundColor":"accent-5","layout":{"type":"default"}} -->
<div class="wp-block-group has-accent-5-background-color has-background" style="min-height:var(--wp--custom--lcars--bar)"></div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"lcars-status-messages","style":{"typography":{"lineHeight":"1","textTransform":"uppercase"},"layout":{"selfStretch":"fit","flexSize":null}},"textColor":"accent-3","fontSize":"x-small"} -->
<p class="has-accent-3-color has-text-color has-x-small-font-size lcars-status-messages" style="line-height:1;text-transform:uppercase"><?php echo esc_html__( 'Deflector array calibrated', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
