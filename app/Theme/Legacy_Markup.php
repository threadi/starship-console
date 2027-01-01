<?php
/**
 * File for the names of CSS classes and CSS variables used in version 1.0.0.
 *
 * @package starship-console
 */

namespace StarshipConsole\Theme;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

/**
 * Object that renders content saved with version 1.0.0.
 *
 * Posts and templates edited with this version contain its CSS classes ("lcars-…", "is-style-lcars-…") and CSS
 * variables. They get their current names when a block is rendered; the saved content is not changed.
 */
class Legacy_Markup {
	/**
	 * Instance of this object.
	 *
	 * @var ?Legacy_Markup
	 */
	private static ?Legacy_Markup $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return the instance of this Singleton object.
	 *
	 * @return Legacy_Markup
	 */
	public static function get_instance(): Legacy_Markup {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		// before WordPress reads the block styles from the classes (priority 10).
		add_filter( 'render_block_data', array( $this, 'update_block' ), 1, 3 );
	}

	/**
	 * Update a block with all its inner blocks.
	 *
	 * @param array<string,mixed> $block        The parsed block.
	 * @param array<string,mixed> $source_block The unchanged block (not used).
	 * @param \WP_Block|null      $parent_block The parent block: inner blocks are already updated.
	 *
	 * @return array<string,mixed>
	 */
	public function update_block( array $block, array $source_block = array(), ?\WP_Block $parent_block = null ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassBeforeLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		return null === $parent_block ? $this->update_recursive( $block ) : $block;
	}

	/**
	 * Update the attributes and the HTML of a block and its inner blocks.
	 *
	 * @param array<string,mixed> $block The parsed block.
	 *
	 * @return array<string,mixed>
	 */
	private function update_recursive( array $block ): array {
		if ( is_array( $block['attrs'] ?? null ) ) {
			$block['attrs'] = map_deep( $block['attrs'], array( $this, 'update_variables' ) );
			if ( is_string( $block['attrs']['className'] ?? null ) ) {
				$block['attrs']['className'] = $this->update_classes( $block['attrs']['className'] );
			}
		}
		if ( is_string( $block['innerHTML'] ?? null ) ) {
			$block['innerHTML'] = $this->update_html( $block['innerHTML'] );
		}
		foreach ( (array) ( $block['innerContent'] ?? array() ) as $index => $html ) {
			if ( is_string( $html ) ) {
				$block['innerContent'][ $index ] = $this->update_html( $html );
			}
		}
		foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $index => $inner_block ) {
			$block['innerBlocks'][ $index ] = $this->update_recursive( $inner_block );
		}
		return $block;
	}

	/**
	 * Update the CSS variables in a value.
	 *
	 * @param mixed $value The value.
	 *
	 * @return mixed
	 */
	public function update_variables( mixed $value ): mixed {
		return is_string( $value ) ? str_replace( array( '--wp--custom--lcars--', 'var:custom|lcars|' ), array( '--wp--custom--starship--', 'var:custom|starship|' ), $value ) : $value;
	}

	/**
	 * Update a list of CSS classes.
	 *
	 * @param string $classes The classes.
	 *
	 * @return string
	 */
	private function update_classes( string $classes ): string {
		return (string) preg_replace( '/(?<![\w-])(is-style-)?lcars-/', '$1starship-', $classes );
	}

	/**
	 * Update the CSS classes and CSS variables in HTML. Texts and links stay as they are.
	 *
	 * @param string $html The HTML.
	 *
	 * @return string
	 */
	private function update_html( string $html ): string {
		if ( ! str_contains( $html, 'lcars-' ) ) {
			return $html;
		}
		$html = (string) preg_replace_callback(
			'/(<[a-z][^>]*?\sclass=")([^"]*)"/i',
			fn( array $parts ): string => $parts[1] . $this->update_classes( $parts[2] ) . '"',
			$html
		);
		return (string) $this->update_variables( $html );
	}
}
