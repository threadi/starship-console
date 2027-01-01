<?php
/**
 * Title: Console red alert button
 * Slug: starship-console/red-alert-button
 * Categories: starship-console
 * Description: Button that switches the console to red alert for a few seconds (CSS class "starship-red-alert-toggle"). Can be switched off under Appearance → Starship Console → Extras.
 *
 * @package starship-console
 */

?>
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"right"}} -->
<div class="wp-block-buttons">
<!-- wp:button {"tagName":"button","backgroundColor":"accent-4","textColor":"base","fontSize":"x-small","className":"starship-red-alert-toggle","style":{"spacing":{"padding":{"top":"0.2rem","right":"0.6rem","bottom":"0.2rem","left":"0.6rem"}}}} -->
<div class="wp-block-button starship-red-alert-toggle"><button type="button" class="wp-block-button__link has-base-color has-accent-4-background-color has-text-color has-background has-x-small-font-size has-custom-font-size wp-element-button" style="padding-top:0.2rem;padding-right:0.6rem;padding-bottom:0.2rem;padding-left:0.6rem"><?php echo esc_html__( 'Red alert', 'starship-console' ); ?></button></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
