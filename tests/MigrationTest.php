<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Destinations;
use NHRRob\SocialShare\Keys;
use NHRRob\SocialShare\Migration;
use NHRRob\SocialShare\Options;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * The migration copies the old keys once, never over what the plugin saved,
 * and turns the old hand list and dev.to categories into rules once.
 */
class MigrationTest extends TestCase {

	private $options = [];

	private $meta = [];

	private $terms = [];

	private $fail_id = 0;

	protected function setUp(): void {
		WP_Mock::setUp();

		$this->options = [];
		$this->meta    = [];
		$this->terms   = [];

		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function ( $name, $fallback = false ) {
				return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
			}
		);
		WP_Mock::userFunction( 'update_option' )->andReturnUsing(
			function ( $name, $value ) {
				$this->options[ $name ] = $value;
				return true;
			}
		);
		WP_Mock::userFunction( 'get_posts' )->andReturnUsing(
			function ( $args ) {
				if ( isset( $args['meta_query'] ) ) {
					$key = $args['meta_query'][0]['key'];
					$ids = [];

					foreach ( array_keys( $this->meta ) as $id ) {
						if ( ! isset( $this->meta[ $id ] ) || ! array_key_exists( $key, $this->meta[ $id ] ) ) {
							$ids[] = $id;
						}
					}

					return $ids;
				}

				$ids = [];
				foreach ( $this->meta as $id => $keys ) {
					if ( isset( $keys[ $args['meta_key'] ] ) ) {
						$ids[] = $id;
					}
				}
				return $ids;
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
		WP_Mock::userFunction( 'update_post_meta' )->andReturnUsing(
			function ( $id, $key, $value ) {
				if ( $id === $this->fail_id ) {
					return false;
				}

				$this->meta[ $id ][ $key ] = $value;
				return true;
			}
		);
		WP_Mock::userFunction( 'get_post' )->andReturnUsing(
			function ( $id ) {
				return (object) array(
					'ID'          => $id,
					'post_type'   => 'post',
					'post_status' => 'publish',
				);
			}
		);
		WP_Mock::userFunction( 'is_object_in_term' )->andReturnUsing(
			function ( $id, $taxonomy, $terms ) {
				return (bool) array_intersect( isset( $this->terms[ $id ] ) ? $this->terms[ $id ] : [], $terms );
			}
		);
		WP_Mock::userFunction( 'sanitize_hex_color' )->andReturnUsing(
			function ( $color ) {
				return preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : null;
			}
		);
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	public function test_old_keys_are_copied_once_and_new_ones_are_kept() {
		$this->options['nazmulrobin_linkedin'] = [ 'access_token' => 'old' ];
		$this->meta                            = [
			1 => [
				'_nazmulrobin_linkedin_share' => [ 'id' => 'urn:li:share:1' ],
				'_nazmulrobin_reddit'         => [ 'r/Wordpress' ],
			],
			2 => [
				'_nazmulrobin_x_text' => 'Old text',
				Keys::X_TEXT          => 'New text',
			],
		];

		Migration::run();

		$this->assertSame( [ 'access_token' => 'old' ], $this->options['nhrrob_social_share_linkedin'] );
		$this->assertSame( [ 'id' => 'urn:li:share:1' ], $this->meta[1][ Keys::LINKEDIN_SHARE ] );
		$this->assertSame( [ 'r/Wordpress' ], $this->meta[1][ Keys::REDDIT ] );
		$this->assertSame( 'New text', $this->meta[2][ Keys::X_TEXT ] );
		$this->assertSame( 2, $this->options[ Migration::DONE ]['copied']['meta'] );

		// A second run does nothing.
		$this->meta[3] = [ '_nazmulrobin_x_text' => 'Later' ];
		Migration::run();
		$this->assertArrayNotHasKey( Keys::X_TEXT, $this->meta[3] );
	}

	public function test_a_saved_connection_is_not_overwritten() {
		$this->options['nazmulrobin_linkedin']         = [ 'access_token' => 'old' ];
		$this->options['nhrrob_social_share_linkedin'] = [ 'access_token' => 'new' ];

		Migration::run();

		$this->assertSame( [ 'access_token' => 'new' ], $this->options['nhrrob_social_share_linkedin'] );
	}

	public function test_the_old_settings_become_rules_and_published_posts_keep_the_list_they_get() {
		$this->options[ Options::OPTION ] = [
			'hand'   => [ 'x', 'devto' ],
			'devto'  => [ 7 ],
			'rotate' => false,
		];
		$this->terms[1]                   = [ 7 ];
		$this->meta                       = [
			1 => [ Keys::X_TEXT => 'Text' ],
			2 => [ Keys::NETWORKS => [ 'x' ] ],
			3 => [ Keys::NETWORKS => [] ],
		];

		Migration::networks();

		$this->assertSame(
			[
				'mode'     => 'choose',
				'linkedin' => 'all',
				'x'        => 'all',
				'facebook' => 'off',
				'reddit'   => 'off',
				'medium'   => 'off',
				'devto'    => [ 7 ],
			],
			$this->options[ Options::OPTION ]['networks']
		);
		$this->assertFalse( $this->options[ Options::OPTION ]['rotate'] );
		$this->assertSame( [ 'linkedin', 'x', 'devto' ], $this->meta[1][ Keys::NETWORKS ] );

		// A post that already has its own list, even an empty one, keeps it.
		$this->assertSame( [ 'x' ], $this->meta[2][ Keys::NETWORKS ] );
		$this->assertSame( [], $this->meta[3][ Keys::NETWORKS ] );
		$this->assertArrayHasKey( Migration::NETWORKS_DONE, $this->options );

		// A second run does nothing.
		$this->meta[4] = [ Keys::X_TEXT => 'Later' ];
		Migration::networks();
		$this->assertArrayNotHasKey( Keys::NETWORKS, $this->meta[4] );
	}

	public function test_a_failed_write_leaves_the_migration_to_try_again() {
		$this->options[ Options::OPTION ] = [
			'hand'  => [ 'x' ],
			'devto' => [],
		];
		$this->meta                       = [
			1 => [ Keys::X_TEXT => 'Text' ],
			2 => [ Keys::X_TEXT => 'Text' ],
		];
		$this->fail_id                    = 2;

		Migration::networks();

		$this->assertSame( [ 'linkedin', 'x' ], $this->meta[1][ Keys::NETWORKS ] );
		$this->assertArrayNotHasKey( Keys::NETWORKS, $this->meta[2] );
		$this->assertArrayNotHasKey( Migration::NETWORKS_DONE, $this->options );

		// The next load fills only the post that was missed.
		$this->fail_id = 0;
		Migration::networks();

		$this->assertSame( [ 'linkedin', 'x' ], $this->meta[2][ Keys::NETWORKS ] );
		$this->assertArrayHasKey( Migration::NETWORKS_DONE, $this->options );
	}

	public function test_a_fresh_site_gives_published_posts_every_network() {
		$this->meta = [ 1 => [ Keys::X_TEXT => 'Text' ] ];

		Migration::networks();

		$this->assertSame( Destinations::NETWORKS, $this->meta[1][ Keys::NETWORKS ] );
		$this->assertArrayNotHasKey( Options::OPTION, $this->options );
		$this->assertArrayHasKey( Migration::NETWORKS_DONE, $this->options );
	}
}
