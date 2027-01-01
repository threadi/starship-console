<?php
/**
 * Title: 404 content
 * Slug: starship-console/404-content
 * Inserter: no
 *
 * @package starship-console
 */

?>
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php echo esc_html__( 'Error 404', 'starship-console' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:heading {"level":2,"className":"is-style-starship-label"} -->
<h2 class="wp-block-heading is-style-starship-label"><?php echo esc_html__( 'Record not found', 'starship-console' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo esc_html__( 'The requested record is not listed in the library. Please enter a new search query.', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"starship-self-destruct","style":{"typography":{"textTransform":"uppercase"}},"textColor":"accent-4"} -->
<p class="has-accent-4-color has-text-color starship-self-destruct" style="text-transform:uppercase"><?php echo esc_html__( 'Self-destruct sequence armed.', 'starship-console' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:search {"label":"<?php echo esc_html__( 'Search', 'starship-console' ); ?>","showLabel":false,"placeholder":"<?php echo esc_html__( 'Search the database …', 'starship-console' ); ?>","buttonText":"<?php echo esc_html__( 'Search', 'starship-console' ); ?>"} /-->
