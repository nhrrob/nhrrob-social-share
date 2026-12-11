<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Hand\RowActions;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * A used link goes on to the network's address with its encoded line breaks,
 * which dev.to's Markdown and the X text need, and only to the networks.
 */
class RowActionsTest extends TestCase {

	protected function setUp(): void {
		WP_Mock::setUp();

		WP_Mock::userFunction( 'wp_parse_url' )->andReturnUsing( 'parse_url' );
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	public function test_the_encoded_line_breaks_are_kept() {
		$url = 'https://dev.to/new?prefill=' . rawurlencode( "---\ntitle: \"A post\"\n---\n\nText." );

		$this->assertSame( $url, RowActions::location( $url ) );
		$this->assertStringContainsString( '%0A', RowActions::location( $url ) );
	}

	public function test_raw_line_breaks_are_removed() {
		$this->assertSame( 'https://x.com/intent/post?text=aLocation:b', RowActions::location( "https://x.com/intent/post?text=a\r\nLocation:b" ) );
	}

	public function test_only_the_networks_over_https() {
		$this->assertSame( '', RowActions::location( 'https://example.com/?u=dev.to' ) );
		$this->assertSame( '', RowActions::location( 'http://dev.to/new' ) );
		$this->assertSame( '', RowActions::location( 'https://dev.to.example.com/new' ) );
		$this->assertSame( 'https://www.reddit.com/r/wordpress/submit?url=a', RowActions::location( 'https://www.reddit.com/r/wordpress/submit?url=a' ) );
	}
}
