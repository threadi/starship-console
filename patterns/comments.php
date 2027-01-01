<?php
/**
 * Title: Comments
 * Slug: starship-console/comments
 * Inserter: no
 *
 * @package starship-console
 */

?>
<!-- wp:comments {"className":"wp-block-comments-query-loop"} -->
<div class="wp-block-comments wp-block-comments-query-loop">
<!-- wp:heading {"level":2,"className":"is-style-starship-label"} -->
<h2 class="wp-block-heading is-style-starship-label"><?php echo esc_html__( 'Comments', 'starship-console' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:comment-template -->
<!-- wp:group {"className":"is-style-starship-bracket","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-starship-bracket">
<!-- wp:group {"style":{"spacing":{"blockGap":"0.4rem 1rem"}},"layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group">
<!-- wp:comment-author-name {"textColor":"accent-1"} /-->
<!-- wp:comment-date {"format":"d.m.Y H:i","textColor":"accent-5","fontSize":"small"} /-->
</div>
<!-- /wp:group -->
<!-- wp:comment-content /-->
<!-- wp:comment-reply-link {"fontSize":"small"} /-->
</div>
<!-- /wp:group -->
<!-- /wp:comment-template -->
<!-- wp:comments-pagination -->
<!-- wp:comments-pagination-previous /-->
<!-- wp:comments-pagination-numbers /-->
<!-- wp:comments-pagination-next /-->
<!-- /wp:comments-pagination -->
<!-- wp:post-comments-form /-->
</div>
<!-- /wp:comments -->
