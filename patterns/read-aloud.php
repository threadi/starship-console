<?php
/**
 * Title: Console read aloud button
 * Slug: starship-console/read-aloud
 * Categories: starship-console
 * Description: Button that lets the computer read the post with the speech output of the browser (CSS class "starship-read-aloud"). Hidden in browsers without a voice installed on the device and if switched off under Appearance → Starship Console → Extras.
 *
 * @package starship-console
 */

?>
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"tagName":"button","backgroundColor":"accent-3","textColor":"base","fontSize":"x-small","className":"starship-read-aloud","style":{"spacing":{"padding":{"top":"0.2rem","right":"0.9rem","bottom":"0.2rem","left":"0.9rem"}}}} -->
<div class="wp-block-button starship-read-aloud"><button type="button" class="wp-block-button__link has-base-color has-accent-3-background-color has-text-color has-background has-x-small-font-size has-custom-font-size wp-element-button" style="padding-top:0.2rem;padding-right:0.9rem;padding-bottom:0.2rem;padding-left:0.9rem"><?php echo esc_html__( 'Computer, read the log', 'starship-console' ); ?></button></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
