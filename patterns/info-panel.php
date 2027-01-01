<?php
/**
 * Title: Console info panel
 * Slug: starship-console/info-panel
 * Categories: starship-console
 * Description: Colored panel for notices.
 *
 * @package starship-console
 */

?>
<!-- wp:group {"metadata":{"name":"Info panel"},"className":"is-style-starship-panel","layout":{"type":"constrained","justifyContent":"left"}} -->
<div class="wp-block-group is-style-starship-panel">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html__( 'Notice', 'starship-console' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo esc_html__( 'This panel uses the block style "Console Panel". Color, spacing and corners can be adjusted directly in the editor.', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
