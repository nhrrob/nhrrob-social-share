<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Keys;
use NHRRob\SocialShare\PostFields;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * The post's own networks over REST: null when it has no list, an empty list
 * stored when sent, and the save WordPress 6.6 skips.
 */
class PostFieldsTest extends TestCase {

	protected function setUp(): void {
		WP_Mock::setUp();
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	private function request( $meta ) {
		return new class( $meta ) {
			private $meta;

			public function __construct( $meta ) {
				$this->meta = $meta;
			}

			public function get_param( $name ) {
				return 'meta' === $name ? $this->meta : null;
			}
		};
	}

	private function post() {
		return (object) array(
			'ID'        => 1,
			'post_type' => 'post',
		);
	}

	public function test_it_hooks_the_rest_save_and_response() {
		$fields = new PostFields();

		WP_Mock::expectActionAdded( 'init', array( $fields, 'register' ) );
		WP_Mock::expectActionAdded( 'enqueue_block_editor_assets', array( $fields, 'enqueue' ) );
		WP_Mock::expectActionAdded( 'rest_after_insert_post', array( $fields, 'store_empty_networks' ), 10, 2 );
		WP_Mock::expectFilterAdded( 'rest_prepare_post', array( $fields, 'rest_networks' ), 10, 2 );

		$fields->init();

		$this->addToAssertionCount( 1 );
	}

	public function test_a_post_without_a_list_reports_null_over_rest() {
		WP_Mock::userFunction( 'metadata_exists' )->with( 'post', 1, Keys::NETWORKS )->andReturn( false );

		$response = (object) array( 'data' => array( 'meta' => array( Keys::NETWORKS => array() ) ) );
		$result   = ( new PostFields() )->rest_networks( $response, (object) array( 'ID' => 1 ) );

		$this->assertNull( $result->data['meta'][ Keys::NETWORKS ] );
	}

	public function test_a_stored_list_is_reported_as_it_is() {
		WP_Mock::userFunction( 'metadata_exists' )->with( 'post', 1, Keys::NETWORKS )->andReturn( true );

		$response = (object) array( 'data' => array( 'meta' => array( Keys::NETWORKS => array() ) ) );
		$result   = ( new PostFields() )->rest_networks( $response, (object) array( 'ID' => 1 ) );

		$this->assertSame( array(), $result->data['meta'][ Keys::NETWORKS ] );
	}

	public function test_an_empty_list_sent_without_a_stored_row_is_saved() {
		WP_Mock::userFunction( 'metadata_exists' )->with( 'post', 1, Keys::NETWORKS )->andReturn( false );
		WP_Mock::userFunction( 'update_post_meta' )->with( 1, Keys::NETWORKS, array() )->once()->andReturn( 5 );

		( new PostFields() )->store_empty_networks( $this->post(), $this->request( array( Keys::NETWORKS => array() ) ) );

		$this->addToAssertionCount( 1 );
	}

	public function test_a_stored_list_is_left_alone() {
		WP_Mock::userFunction( 'metadata_exists' )->with( 'post', 1, Keys::NETWORKS )->andReturn( true );
		WP_Mock::userFunction( 'update_post_meta' )->never();

		( new PostFields() )->store_empty_networks( $this->post(), $this->request( array( Keys::NETWORKS => array() ) ) );

		$this->addToAssertionCount( 1 );
	}

	public function test_a_null_or_non_empty_list_is_not_stored_here() {
		WP_Mock::userFunction( 'metadata_exists' )->andReturn( false );
		WP_Mock::userFunction( 'update_post_meta' )->never();

		$fields = new PostFields();

		$fields->store_empty_networks( $this->post(), $this->request( array( Keys::NETWORKS => null ) ) );
		$fields->store_empty_networks( $this->post(), $this->request( array( Keys::NETWORKS => array( 'x' ) ) ) );
		$fields->store_empty_networks( $this->post(), $this->request( array() ) );

		$this->addToAssertionCount( 1 );
	}
}
