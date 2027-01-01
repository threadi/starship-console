<?php
/**
 * Tests for class StarshipConsole\Theme\Legacy_Markup.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests\Unit\Theme;

use StarshipConsole\Tests\starshipConsoleTests;

/**
 * Object to test functions in class StarshipConsole\Theme\Legacy_Markup.
 */
class Legacy_Markup extends starshipConsoleTests {

	/**
	 * Test that content of version 1.0.0 gets the current names, also in inner blocks.
	 *
	 * @return void
	 */
	public function test_old_names(): void {
		$html = do_blocks(
			'<!-- wp:group {"className":"is-style-lcars-bracket","style":{"dimensions":{"minHeight":"var(--wp--custom--lcars--bar)"}}} --><div class="wp-block-group is-style-lcars-bracket" style="min-height:var(--wp--custom--lcars--bar)">'
			. '<!-- wp:paragraph {"className":"lcars-stardate-clock"} --><p class="lcars-stardate-clock">x</p><!-- /wp:paragraph --></div><!-- /wp:group -->'
		);

		$this->assertStringContainsString( 'is-style-starship-bracket', $html );
		$this->assertStringContainsString( 'var(--wp--custom--starship--bar)', $html );
		$this->assertMatchesRegularExpression( '#<p class="[^"]*starship-stardate-clock[^"]*">Mission date \d{5}\.\d</p>#', $html );
		$this->assertStringNotContainsString( 'lcars', $html );
	}

	/**
	 * Test that texts, links and other classes stay as they are.
	 *
	 * @return void
	 */
	public function test_other_content(): void {
		$content = '<p class="my-lcars-fan">lcars-text <a href="https://example.com/lcars-page/">lcars-link</a></p>';
		$this->assertSame( $content, trim( do_blocks( '<!-- wp:html -->' . $content . '<!-- /wp:html -->' ) ) );
	}
}
