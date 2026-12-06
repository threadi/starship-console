<?php
/**
 * Title: Post list (LCARS)
 * Slug: starship-console/post-loop
 * Inserter: no
 *
 * @package starship-console
 */

?>
<!-- wp:query {"queryId":0,"query":{"inherit":true,"perPage":10},"layout":{"type":"default"}} -->
<div class="wp-block-query">
<!-- wp:post-template {"style":{"spacing":{"blockGap":"2rem"}},"layout":{"type":"default"}} -->
<!-- wp:group {"className":"is-style-lcars-bracket","layout":{"type":"constrained","justifyContent":"left"}} -->
<div class="wp-block-group is-style-lcars-bracket">
<!-- wp:post-title {"level":2,"isLink":true} /-->
<!-- wp:group {"metadata":{"name":"Post meta"},"style":{"spacing":{"blockGap":"0.4rem 1.25rem"}},"layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group">
<!-- wp:post-date {"format":"d.m.Y"} /-->
<!-- wp:post-author-name /-->
<!-- wp:post-terms {"term":"category"} /-->
</div>
<!-- /wp:group -->
<!-- wp:post-excerpt {"moreText":"<?php echo esc_html__( 'Read more', 'starship-console' ); ?>","excerptLength":40} /-->
</div>
<!-- /wp:group -->
<!-- /wp:post-template -->
<!-- wp:query-pagination {"paginationArrow":"arrow","layout":{"type":"flex","justifyContent":"space-between"}} -->
<!-- wp:query-pagination-previous {"label":"<?php echo esc_html__( 'Newer entries', 'starship-console' ); ?>"} /-->
<!-- wp:query-pagination-numbers /-->
<!-- wp:query-pagination-next {"label":"<?php echo esc_html__( 'Older entries', 'starship-console' ); ?>"} /-->
<!-- /wp:query-pagination -->
<!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p><?php echo esc_html__( 'No records found.', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
