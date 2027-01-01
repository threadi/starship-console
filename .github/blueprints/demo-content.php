<?php
/**
 * Demo content for the WordPress Playground (demo.json) and the browser tests. Not part of the theme.
 *
 * @package starship-console
 */

// phpcs:disable

/**
 * Create pages with sub-pages, posts and a menu; returns without changes if they exist.
 */
function starship_console_demo_install(): void {
	if ( get_option( 'starship_console_demo_ids' ) ) {
		return;
	}
	$p       = static fn( string $text ): string => "<!-- wp:paragraph -->\n<p>$text</p>\n<!-- /wp:paragraph -->\n\n";
	$label   = static fn( string $text, int $level = 2 ): string => '<!-- wp:heading {"level":' . $level . ',"className":"is-style-starship-label"} -->' . "\n<h$level class=\"wp-block-heading is-style-starship-label\">$text</h$level>\n<!-- /wp:heading -->\n\n";
	$pattern = static fn( string $slug ): string => '<!-- wp:pattern {"slug":"starship-console/' . $slug . '"} /-->' . "\n\n";

	$ids   = array();
	$pages = array(
		'bridge'         => array( 'Bridge', '', $p( 'Welcome aboard. This front page shows how panels, buttons and labels work together.' ) . $pattern( 'status-panel-live' ) . $label( 'Departments' ) . $pattern( 'button-grid' ) . $pattern( 'info-panel' ) ),
		'engineering'    => array( 'Engineering', '', $p( 'This page has sub-pages. In the navigation, the row of buttons rearranges itself when you click "Engineering".' ) . $pattern( 'status-panel' ) ),
		'main-reactor'   => array( 'Main reactor', 'engineering', $p( 'All values in the green range.' ) ),
		'cargo-bay'      => array( 'Cargo bay', 'engineering', $p( 'Cargo bay 3 is ready for use.' ) ),
		'service-shafts' => array( 'Service shafts', 'engineering', $p( 'Maintenance access to the ship’s systems.' ) ),
		'medical-bay'    => array( 'Medical bay', '', $label( 'Status' ) . $p( 'Beds available: 4 of 6. Next routine examination: deck 7.' ) ),
		'log'            => array( 'Log', '', '' ),
	);
	$order = 0;
	foreach ( $pages as $slug => $page ) {
		$ids[ $slug ] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $page[0], 'post_parent' => $ids[ $page[1] ] ?? 0, 'post_content' => $page[2], 'menu_order' => $order++ ) );
	}

	$term  = wp_insert_term( 'Log', 'category', array( 'slug' => 'starship-console-log' ) );
	$posts = array(
		'arrival-in-orbit'     => array( 'Arrival in orbit', $p( 'We have reached orbit. The landing party leaves at 0900 hours.' ) . $label( 'Mission objectives', 3 ) . "<!-- wp:list -->\n<ul class=\"wp-block-list\"><!-- wp:list-item -->\n<li>Establish contact with the government</li>\n<!-- /wp:list-item -->\n<!-- wp:list-item -->\n<li>Deliver medical supplies</li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->\n\n<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>A quiet shift is a good shift.</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->\n\n" ),
		'status-report-deck-3' => array( 'Status report deck 3', $p( 'All systems on deck 3 are operating within normal parameters.' ) ),
		'maintenance-schedule' => array( 'Maintenance schedule service shafts', $p( 'Maintenance of shafts 12 to 19 starts after the shift change. Please observe the barriers.' ) . $pattern( 'info-panel' ) ),
		'new-star-charts'      => array( 'New star charts have arrived', $p( 'Navigation has received updated charts of the sector.' ) ),
	);
	$day   = 0;
	foreach ( $posts as $slug => $post ) {
		$ids[ $slug ] = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $post[0], 'post_content' => $post[1], 'post_date' => gmdate( 'Y-m-d H:i:s', time() - $day++ * DAY_IN_SECONDS ), 'post_category' => array( (int) $term['term_id'] ) ) );
	}

	$item        = static fn( string $slug, string $block = 'link', string $end = ' /-->' ): string => "<!-- wp:navigation-$block " . wp_json_encode( array( 'label' => get_the_title( $ids[ $slug ] ), 'type' => 'page', 'id' => $ids[ $slug ], 'url' => get_permalink( $ids[ $slug ] ), 'kind' => 'post-type' ), JSON_UNESCAPED_SLASHES ) . $end;
	$ids['menu'] = wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Demo menu', 'post_content' => $item( 'bridge' ) . $item( 'engineering', 'submenu', ' -->' ) . $item( 'main-reactor' ) . $item( 'cargo-bay' ) . $item( 'service-shafts' ) . '<!-- /wp:navigation-submenu -->' . $item( 'medical-bay' ) . $item( 'log' ) ) );

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['bridge'] );
	update_option( 'page_for_posts', $ids['log'] );
	update_option( 'starship_console_demo_ids', array( 'posts' => $ids, 'term' => (int) $term['term_id'] ) );
}

/**
 * Remove the demo content.
 */
function starship_console_demo_remove(): void {
	$demo = get_option( 'starship_console_demo_ids' );
	if ( ! $demo ) {
		return;
	}
	update_option( 'show_on_front', 'posts' );
	array_map( static fn( int $id ) => wp_delete_post( $id, true ), $demo['posts'] );
	wp_delete_term( $demo['term'], 'category' );
	delete_option( 'starship_console_demo_ids' );
}
