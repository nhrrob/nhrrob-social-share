<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Destinations;
use NHRRob\SocialShare\Keys;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * Where a post goes: the rules, a post's own list, the filter, and the list
 * saved when a post first goes live.
 */
class DestinationsTest extends TestCase {

	private $settings = array();

	private $meta = array();

	private $terms = array();

	protected function setUp(): void {
		WP_Mock::setUp();

		WP_Mock::userFunction( 'sanitize_hex_color' )->andReturnUsing(
			function ( $color ) {
				return preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : null;
			}
		);
		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function () {
				return $this->settings;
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
		WP_Mock::userFunction( 'is_object_in_term' )->andReturnUsing(
			function ( $id, $taxonomy, $terms ) {
				return (bool) array_intersect( isset( $this->terms[ $id ] ) ? $this->terms[ $id ] : array(), $terms );
			}
		);
		WP_Mock::userFunction( 'update_post_meta' )->andReturnUsing(
			function ( $id, $key, $value ) {
				$this->meta[ $id ][ $key ] = $value;
				return true;
			}
		);
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	private function post( $id = 1, $status = 'publish' ) {
		return (object) array(
			'ID'          => $id,
			'post_type'   => 'post',
			'post_status' => $status,
		);
	}

	private function rules( $devto ) {
		return array(
			array(
				'mode'     => 'choose',
				'linkedin' => 'all',
				'x'        => 'off',
				'facebook' => array( 3 ),
				'reddit'   => array( 4 ),
				'medium'   => 'all',
				'devto'    => $devto,
			),
		);
	}

	public function test_every_post_goes_to_every_network_by_default() {
		$this->assertSame( Destinations::NETWORKS, Destinations::for_post( $this->post() ) );
	}

	public function test_rules_pick_all_off_or_the_chosen_categories() {
		$this->terms[1] = array( 3 );
		$this->settings = array( 'networks' => $this->rules( array( 3, 4 ) )[0] );

		$this->assertSame( array( 'linkedin', 'facebook', 'medium', 'devto' ), Destinations::for_post( $this->post() ) );
		$this->assertTrue( Destinations::allows( $this->post(), 'linkedin' ) );
		$this->assertFalse( Destinations::allows( $this->post(), 'x' ) );

		// A post in none of the chosen categories gets only the networks set to every post.
		$this->terms[2] = array( 9 );
		$this->assertSame( array( 'linkedin', 'medium' ), Destinations::for_post( $this->post( 2 ) ) );
	}

	public function test_a_category_rule_with_no_categories_picks_no_post() {
		$this->terms[1] = array( 3, 4 );
		$this->settings = array( 'networks' => $this->rules( array() )[0] );

		$this->assertSame( array( 'linkedin', 'facebook', 'reddit', 'medium' ), Destinations::for_post( $this->post() ) );
	}

	public function test_a_posts_own_list_wins_even_when_empty() {
		$this->meta[1][ Keys::NETWORKS ] = array( 'x', 'myspace', 'x' );
		$this->assertSame( array( 'x' ), Destinations::for_post( $this->post() ) );

		$this->meta[1][ Keys::NETWORKS ] = array();
		$this->assertSame( array(), Destinations::for_post( $this->post() ) );
	}

	public function test_the_filter_changes_a_posts_networks() {
		$post = $this->post();

		WP_Mock::onFilter( 'nhrrob_social_share_networks' )
			->with( Destinations::NETWORKS, $post )
			->reply( array( 'devto', 'linkedin', 'myspace' ) );

		$this->assertSame( array( 'linkedin', 'devto' ), Destinations::for_post( $post ) );
	}

	public function test_the_rules_pick_is_saved_on_the_first_publish_only() {
		$this->terms[1] = array( 3 );
		$this->settings = array( 'networks' => $this->rules( array( 4 ) )[0] );

		// Draft to publish: the post keeps the list the rules gave it.
		Destinations::freeze( 1, $this->post(), true, (object) array( 'post_status' => 'draft' ) );
		$this->assertSame( array( 'linkedin', 'facebook', 'medium' ), $this->meta[1][ Keys::NETWORKS ] );

		// A later edit of a published post does not change it.
		$this->terms[2] = array( 4 );
		Destinations::freeze( 2, $this->post( 2 ), true, (object) array( 'post_status' => 'publish' ) );
		$this->assertArrayNotHasKey( 2, $this->meta );
	}

	public function test_a_scheduled_post_gets_its_list_when_it_goes_live() {
		$this->terms[1] = array( 4 );
		$this->settings = array( 'networks' => $this->rules( array( 3 ) )[0] );

		Destinations::freeze( 1, $this->post(), true, (object) array( 'post_status' => 'future' ) );

		$this->assertSame( array( 'linkedin', 'reddit', 'medium' ), $this->meta[1][ Keys::NETWORKS ] );
	}

	public function test_only_published_posts_of_their_own_get_a_frozen_list() {
		$this->meta[1][ Keys::NETWORKS ] = array( 'x' );
		Destinations::freeze( 1, $this->post( 1 ), false, null );
		$this->assertSame( array( 'x' ), $this->meta[1][ Keys::NETWORKS ] );

		Destinations::freeze( 2, $this->post( 2, 'draft' ), false, null );
		$this->assertArrayNotHasKey( 2, $this->meta );

		$page = $this->post( 3 );
		$page->post_type = 'page';
		Destinations::freeze( 3, $page, false, null );
		$this->assertArrayNotHasKey( 3, $this->meta );
	}
}
