<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Keys;
use NHRRob\SocialShare\Linkedin\PostActions;
use NHRRob\SocialShare\Linkedin\Settings;
use NHRRob\SocialShare\Options;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * LinkedIn's automatic share, row link and handler follow the post's networks.
 */
class PostActionsTest extends TestCase {

	private $meta = array();

	private $settings = array();

	private $linkedin = array( 'mode' => 'manual' );

	private $can = true;

	private $lookups = 0;

	private $died = 0;

	protected function setUp(): void {
		WP_Mock::setUp();

		$this->meta     = array();
		$this->settings = array();
		$this->linkedin = array( 'mode' => 'manual' );
		$this->can      = true;
		$this->lookups  = 0;
		$this->died     = 0;

		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function ( $name, $fallback = false ) {
				if ( Settings::OPTION === $name ) {
					return $this->linkedin;
				}

				if ( Options::OPTION === $name ) {
					return $this->settings;
				}

				return $fallback;
			}
		);
		WP_Mock::userFunction( 'wp_parse_args' )->andReturnUsing(
			function ( $args, $defaults ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		WP_Mock::userFunction( 'sanitize_hex_color' )->andReturnUsing(
			function ( $color ) {
				return preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : null;
			}
		);
		WP_Mock::userFunction( 'metadata_exists' )->andReturnUsing(
			function ( $type, $id, $key ) {
				return isset( $this->meta[ $id ] ) && array_key_exists( $key, $this->meta[ $id ] );
			}
		);
		WP_Mock::userFunction( 'get_post_meta' )->andReturnUsing(
			function ( $id, $key ) {
				return isset( $this->meta[ $id ][ $key ] ) ? $this->meta[ $id ][ $key ] : '';
			}
		);
		WP_Mock::userFunction( 'is_object_in_term' )->andReturn( false );
		WP_Mock::userFunction( 'current_user_can' )->andReturnUsing(
			function () {
				return $this->can;
			}
		);
		WP_Mock::userFunction( 'wp_get_environment_type' )->andReturn( 'production' );
		WP_Mock::userFunction( 'get_post' )->andReturnUsing(
			function ( $id ) {
				++$this->lookups;
				return (object) array(
					'ID'            => $id,
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_password' => '',
				);
			}
		);
		WP_Mock::userFunction( 'admin_url' )->andReturn( 'https://example.test/wp-admin/' );
		WP_Mock::userFunction( 'wp_nonce_url' )->andReturn( 'https://example.test/nonce' );
		WP_Mock::userFunction( 'check_admin_referer' )->andReturn( true );
		WP_Mock::userFunction( 'absint' )->andReturnUsing( 'abs' );
		WP_Mock::userFunction( 'wp_die' )->andReturnUsing(
			function ( $message, $code = 0 ) {
				$this->died = $code;
				throw new \RuntimeException( 'wp_die' );
			}
		);
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	private function post( $id = 1 ) {
		return (object) array(
			'ID'          => $id,
			'post_type'   => 'post',
			'post_status' => 'publish',
		);
	}

	private function networks( $overrides = array() ) {
		return array(
			'networks' => array_merge(
				array(
					'mode'     => 'choose',
					'linkedin' => 'all',
					'x'        => 'all',
					'facebook' => 'all',
					'reddit'   => 'all',
					'medium'   => 'all',
					'devto'    => 'all',
				),
				$overrides
			),
		);
	}

	public function test_auto_share_skips_a_post_whose_networks_leave_linkedin_out() {
		$this->linkedin = array( 'mode' => 'auto' );
		$this->settings = $this->networks( array( 'linkedin' => 'off' ) );

		( new PostActions() )->share_on_publish( 1, $this->post(), false, null );

		$this->assertSame( 0, $this->lookups );
	}

	public function test_auto_share_shares_a_post_that_goes_to_linkedin() {
		$this->linkedin = array( 'mode' => 'auto' );
		$this->settings = $this->networks();
		$this->meta[1][ Keys::LINKEDIN_SHARE ] = array( 'id' => 'urn:li:share:1' );

		( new PostActions() )->share_on_publish( 1, $this->post(), false, null );

		$this->assertSame( 1, $this->lookups );
	}

	public function test_the_auto_share_filter_can_still_skip_the_share() {
		$this->linkedin = array( 'mode' => 'auto' );
		$this->settings = $this->networks();
		$post           = $this->post();

		WP_Mock::onFilter( 'nhrrob_social_share_auto_share' )->with( true, $post )->reply( false );

		( new PostActions() )->share_on_publish( 1, $post, false, null );

		$this->assertSame( 0, $this->lookups );
	}

	public function test_a_posts_own_list_can_leave_linkedin_out_of_auto_share() {
		$this->linkedin = array( 'mode' => 'auto' );
		$this->settings = $this->networks();
		$this->meta[1][ Keys::NETWORKS ] = array( 'x' );

		( new PostActions() )->share_on_publish( 1, $this->post(), false, null );

		$this->assertSame( 0, $this->lookups );
	}

	public function test_manual_mode_does_not_share_by_itself() {
		$this->linkedin = array( 'mode' => 'manual' );
		$this->settings = $this->networks();

		( new PostActions() )->share_on_publish( 1, $this->post(), false, null );

		$this->assertSame( 0, $this->lookups );
	}

	public function test_row_action_shows_the_share_link_only_when_the_post_goes_to_linkedin() {
		$this->settings = $this->networks( array( 'linkedin' => 'off' ) );
		$this->assertArrayNotHasKey( 'nhrrob_social_share_linkedin', ( new PostActions() )->row_action( array(), $this->post() ) );

		$this->settings = $this->networks();
		$this->assertArrayHasKey( 'nhrrob_social_share_linkedin', ( new PostActions() )->row_action( array(), $this->post() ) );
	}

	public function test_a_shared_linkedin_post_keeps_its_link_even_when_linkedin_is_off_now() {
		$this->settings = $this->networks( array( 'linkedin' => 'off' ) );
		$this->meta[1][ Keys::LINKEDIN_SHARE ] = array( 'id' => 'urn:li:share:1' );

		$this->assertArrayHasKey( 'nhrrob_social_share_linkedin', ( new PostActions() )->row_action( array(), $this->post() ) );
	}

	public function test_handle_share_refuses_a_post_that_does_not_go_to_linkedin() {
		$this->settings = $this->networks( array( 'linkedin' => 'off' ) );
		$_GET['post']   = 1;

		try {
			( new PostActions() )->handle_share();
			$this->fail( 'Expected wp_die to stop the request.' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'wp_die', $e->getMessage() );
		} finally {
			unset( $_GET['post'] );
		}

		$this->assertSame( 403, $this->died );
		$this->assertSame( 1, $this->lookups ); // Only Destinations' get_post(), never Share::post()'s.
	}
}
