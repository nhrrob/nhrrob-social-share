<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Hand\Urls;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * The "Shared on" box says what it is for and shows, per network, an address
 * the box would keep.
 */
class UrlsTest extends TestCase {

	private $settings = array();

	protected function setUp(): void {
		WP_Mock::setUp();

		WP_Mock::userFunction( 'get_permalink' )->andReturn( 'https://nazmulrobin.com/blog/a-post/' );
		WP_Mock::userFunction( 'get_the_title' )->andReturn( 'A post' );
		WP_Mock::userFunction( 'get_the_excerpt' )->andReturn( 'The excerpt.' );
		WP_Mock::userFunction( 'wp_strip_all_tags' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'get_posts' )->andReturn( array() );
		WP_Mock::userFunction( 'get_post_meta' )->andReturn( '' );
		WP_Mock::userFunction( 'wp_parse_url' )->andReturnUsing( 'parse_url' );
		WP_Mock::userFunction( 'sanitize_hex_color' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'wp_nonce_field' );
		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function () {
				return $this->settings;
			}
		);
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	private function box() {
		ob_start();
		( new Urls() )->render( (object) array( 'ID' => 1 ) );

		return ob_get_clean();
	}

	public function test_each_placeholder_is_on_its_network() {
		$this->assertSame( array_keys( Urls::HOSTS ), array_keys( Urls::PLACEHOLDERS ) );

		foreach ( Urls::PLACEHOLDERS as $network => $placeholder ) {
			$this->assertTrue( Urls::on_network( $network, $placeholder ), $network );
		}
	}

	public function test_box_has_the_help_line_and_a_placeholder_per_field() {
		$html = $this->box();

		$this->assertStringContainsString( 'After you share this post by hand', $html );
		$this->assertStringContainsString( 'placeholder="' . Urls::PLACEHOLDERS['x'] . '"', $html );
		$this->assertStringContainsString( 'placeholder="' . Urls::PLACEHOLDERS['medium'] . '"', $html );
		$this->assertStringNotContainsString( 'placeholder="https://"', $html );
	}

	public function test_box_without_networks_has_no_help_line() {
		$this->settings = array( 'hand' => array() );

		$this->assertStringNotContainsString( 'After you share', $this->box() );
	}
}
