<?php
/**
 * Title: Frame readouts
 * Slug: starship-console/frame-top-readouts
 * Inserter: no
 *
 * Mission date clock and status messages in the bar above the content. Both can be switched off under
 * Appearance → Starship Console → Extras; the browser keeps them up to date (assets/js/console.js).
 *
 * @package starship-console
 */

?>
<!-- wp:paragraph {"className":"starship-stardate-clock","style":{"typography":{"lineHeight":"1","textTransform":"uppercase"},"layout":{"selfStretch":"fixedNoShrink","flexSize":"auto"}},"textColor":"accent-1","fontSize":"x-small"} -->
<p class="has-accent-1-color has-text-color has-x-small-font-size starship-stardate-clock" style="line-height:1;text-transform:uppercase"><?php echo esc_html__( 'Mission date', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:group {"style":{"dimensions":{"minHeight":"var(--wp--custom--starship--bar)"},"layout":{"selfStretch":"fixed","flexSize":"4%"}},"backgroundColor":"accent-5","layout":{"type":"default"}} -->
<div class="wp-block-group has-accent-5-background-color has-background" style="min-height:var(--wp--custom--starship--bar)"></div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"starship-status-messages","style":{"typography":{"lineHeight":"1","textTransform":"uppercase"},"layout":{"selfStretch":"fit","flexSize":null}},"textColor":"accent-3","fontSize":"x-small"} -->
<p class="has-accent-3-color has-text-color has-x-small-font-size starship-status-messages" style="line-height:1;text-transform:uppercase"><?php echo esc_html__( 'Navigation array calibrated', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
