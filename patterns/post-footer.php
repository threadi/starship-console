<?php
/**
 * Title: Post footer (LCARS)
 * Slug: starship-console/post-footer
 * Inserter: no
 *
 * @package starship-console
 */

?>
<!-- wp:post-terms {"term":"post_tag","prefix":"<?php echo esc_html__( 'Tags: ', 'starship-console' ); ?>"} /-->
<!-- wp:group {"metadata":{"name":"Post navigation"},"style":{"spacing":{"blockGap":"1rem"}},"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group">
<!-- wp:post-navigation-link {"type":"previous","label":"<?php echo esc_html__( 'Previous entry', 'starship-console' ); ?>","showTitle":true} /-->
<!-- wp:post-navigation-link {"label":"<?php echo esc_html__( 'Next entry', 'starship-console' ); ?>","showTitle":true} /-->
</div>
<!-- /wp:group -->
