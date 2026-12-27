<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Devto\PostActions;
use NHRRob\SocialShare\Devto\Settings;
use NHRRob\SocialShare\Devto\Share;
use NHRRob\SocialShare\Keys;
use NHRRob\SocialShare\Rest;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * dev.to through its API: the article payload, a single retry, no second
 * publish, the saved article, the key check and the Posts list action.
 */
class DevtoTest extends TestCase {

	private $meta = array();

	private $options = array();

	private $requests = array();

	private $responses = array();

	private $post;

	protected function setUp(): void {
		WP_Mock::setUp();

		$this->meta      = array();
		$this->requests  = array();
		$this->responses = array();
		$this->options   = array(
			'nhrrob_social_share_devto'    => array(
				'api_key'  => 'secret-key',
				'name'     => '',
				'username' => '',
			),
			'nhrrob_social_share_settings' => array(
				'hand'  => array( 'devto' ),
				'devto' => array( 7 ),
				'card'  => array(),
			),
		);
		$this->post      = (object) array(
			'ID'            => 5,
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_password' => '',
			'post_content'  => '<p>Hello</p>',
		);

		WP_Mock::userFunction( 'wp_parse_args' )->andReturnUsing(
			function ( $args, $defaults ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function ( $name, $default = false ) {
				return isset( $this->options[ $name ] ) ? $this->options[ $name ] : $default;
			}
		);
		WP_Mock::userFunction( 'update_option' )->andReturnUsing(
			function ( $name, $value ) {
				$this->options[ $name ] = $value;
				return true;
			}
		);
		WP_Mock::userFunction( 'get_post' )->andReturnUsing(
			function () {
				return $this->post;
			}
		);
		WP_Mock::userFunction( 'get_post_meta' )->andReturnUsing(
			function ( $id, $key ) {
				return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
			}
		);
		WP_Mock::userFunction( 'update_post_meta' )->andReturnUsing(
			function ( $id, $key, $value ) {
				$this->meta[ $key ] = $value;
				return true;
			}
		);
		WP_Mock::userFunction( 'is_wp_error' )->andReturnUsing(
			function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		WP_Mock::userFunction( 'wp_remote_request' )->andReturnUsing(
			function ( $url, $args ) {
				$this->requests[] = array( $url, $args );
				return array_shift( $this->responses );
			}
		);
		WP_Mock::userFunction( 'wp_remote_retrieve_response_code' )->andReturnUsing(
			function ( $response ) {
				return $response['response']['code'];
			}
		);
		WP_Mock::userFunction( 'wp_remote_retrieve_body' )->andReturnUsing(
			function ( $response ) {
				return $response['body'];
			}
		);
		WP_Mock::userFunction( 'wp_json_encode' )->andReturnUsing(
			function ( $data ) {
				return json_encode( $data );
			}
		);
		WP_Mock::userFunction( 'absint' )->andReturnUsing(
			function ( $value ) {
				return abs( (int) $value );
			}
		);
		WP_Mock::userFunction( 'esc_url_raw' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'sanitize_text_field' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'get_the_title' )->andReturn( 'A post &amp; more' );
		WP_Mock::userFunction( 'get_permalink' )->andReturn( 'https://example.com/blog/a-post/' );
		WP_Mock::userFunction( 'get_the_tags' )->andReturn(
			array(
				(object) array( 'name' => 'WordPress' ),
				(object) array( 'name' => 'PHP 8' ),
			)
		);
		WP_Mock::userFunction( 'has_blocks' )->andReturn( false );
		WP_Mock::userFunction( 'wpautop' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'do_shortcode' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'has_post_thumbnail' )->andReturn( true );
		WP_Mock::userFunction( 'get_the_post_thumbnail_url' )->andReturn( 'https://example.com/cover.png' );
		WP_Mock::userFunction( 'wp_get_post_categories' )->andReturn( array( 7 ) );
		WP_Mock::userFunction( 'sanitize_hex_color' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'get_posts' )->andReturn( array() );
		WP_Mock::userFunction( 'get_categories' )->andReturn( array() );
		WP_Mock::userFunction( 'wp_get_environment_type' )->andReturn( 'production' );
		WP_Mock::userFunction( 'rest_ensure_response' )->andReturnArg( 0 );
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	private function response( $code, $body ) {
		return array(
			'response' => array( 'code' => $code ),
			'body'     => is_string( $body ) ? $body : json_encode( $body ),
		);
	}

	public function test_share_publishes_the_article_and_saves_its_id_and_url() {
		$this->responses = array(
			$this->response(
				201,
				array(
					'id'  => 123,
					'url' => 'https://dev.to/nhrrob/a-post-123',
				)
			),
		);

		WP_Mock::onFilter( 'nhrrob_social_share_markdown' )->with( 'Hello', $this->post )->reply( 'Hello' );
		WP_Mock::expectAction( 'nhrrob_social_share_shared', 5, 'devto' );

		$this->assertTrue( Share::post( 5 ) );
		$this->assertCount( 1, $this->requests );

		list( $url, $args ) = $this->requests[0];

		$this->assertSame( 'https://dev.to/api/articles', $url );
		$this->assertSame( 'POST', $args['method'] );
		$this->assertSame( 'secret-key', $args['headers']['api-key'] );
		$this->assertSame( 'application/vnd.forem.api-v1+json', $args['headers']['Accept'] );

		$payload = json_decode( $args['body'], true );
		$article = $payload['article'];

		$this->assertSame( 'A post & more', $article['title'] );
		$this->assertSame( 'Hello', $article['body_markdown'] );
		$this->assertTrue( $article['published'] );
		$this->assertSame( 'https://example.com/blog/a-post/', $article['canonical_url'] );
		$this->assertSame( 'wordpress, php8', $article['tags'] );
		$this->assertSame( 'https://example.com/cover.png', $article['main_image'] );
		$this->assertStringNotContainsString( '---', $article['body_markdown'] );

		$this->assertSame( 123, $this->meta[ Keys::DEVTO_SHARE ]['id'] );
		$this->assertSame( 'https://dev.to/nhrrob/a-post-123', $this->meta[ Keys::DEVTO_SHARE ]['url'] );
		$this->assertIsInt( $this->meta[ Keys::DEVTO_SHARE ]['time'] );
		$this->assertSame( array( 'devto' => 'https://dev.to/nhrrob/a-post-123' ), $this->meta[ Keys::HAND_URL ] );
	}

	public function test_share_retries_once_and_keeps_the_error() {
		$this->responses = array(
			$this->response( 500, array( 'error' => 'boom' ) ),
			$this->response( 422, array( 'error' => 'title too long' ) ),
		);

		WP_Mock::onFilter( 'nhrrob_social_share_markdown' )->with( 'Hello', $this->post )->reply( 'Hello' );

		$result = Share::post( 5 );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertCount( 2, $this->requests );
		$this->assertSame( 'dev.to answered 422: title too long', $result->get_error_message() );
		$this->assertSame( array( 'error' => 'dev.to answered 422: title too long' ), $this->meta[ Keys::DEVTO_SHARE ] );
		$this->assertArrayNotHasKey( Keys::HAND_URL, $this->meta );
	}

	public function test_share_succeeds_on_the_retry() {
		$this->responses = array(
			$this->response( 503, '{}' ),
			$this->response(
				201,
				array(
					'id'  => 9,
					'url' => 'https://dev.to/nhrrob/again-9',
				)
			),
		);

		WP_Mock::onFilter( 'nhrrob_social_share_markdown' )->with( 'Hello', $this->post )->reply( 'Hello' );
		WP_Mock::expectAction( 'nhrrob_social_share_shared', 5, 'devto' );

		$this->assertTrue( Share::post( 5 ) );
		$this->assertCount( 2, $this->requests );
		$this->assertSame( 9, $this->meta[ Keys::DEVTO_SHARE ]['id'] );
	}

	public function test_share_never_publishes_a_post_with_an_article_id_twice() {
		$this->meta[ Keys::DEVTO_SHARE ] = array(
			'id'  => 123,
			'url' => 'https://dev.to/nhrrob/a-post-123',
		);

		$result = Share::post( 5 );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertCount( 0, $this->requests );
	}

	public function test_eligible_needs_devto_ticked_and_the_category() {
		$this->assertTrue( Share::eligible( $this->post ) );

		$this->options['nhrrob_social_share_settings']['devto'] = array( 3 );
		$this->assertFalse( Share::eligible( $this->post ) );

		$this->options['nhrrob_social_share_settings']['devto'] = array();
		$this->options['nhrrob_social_share_settings']['hand']  = array( 'x' );
		$this->assertFalse( Share::eligible( $this->post ) );
	}

	public function test_settings_need_an_api_key() {
		$this->options['nhrrob_social_share_devto'] = array();
		$this->assertFalse( Settings::is_configured() );

		$this->options['nhrrob_social_share_devto'] = array( 'api_key' => 'abc' );
		$this->assertTrue( Settings::is_configured() );
	}

	public function test_row_action_shows_share_retry_or_the_shared_link() {
		WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		WP_Mock::userFunction( 'esc_url' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'esc_attr' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'esc_html' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'esc_html__' )->andReturnArg( 0 );
		WP_Mock::userFunction( 'admin_url' )->andReturn( 'https://example.com/wp-admin/edit.php' );
		WP_Mock::userFunction( 'wp_nonce_url' )->andReturnUsing(
			function ( $url ) {
				return $url . '&_wpnonce=n';
			}
		);

		$actions = new PostActions();

		$this->meta[ Keys::DEVTO_SHARE ] = array(
			'id'  => 123,
			'url' => 'https://dev.to/nhrrob/a-post-123',
		);
		$shared = $actions->row_action( array(), $this->post );
		$this->assertStringContainsString( 'https://dev.to/nhrrob/a-post-123', $shared['nhrrob_social_share_devto'] );
		$this->assertStringContainsString( 'Shared on dev.to', $shared['nhrrob_social_share_devto'] );

		$this->meta[ Keys::DEVTO_SHARE ] = array( 'error' => 'dev.to answered 422: bad' );
		$failed = $actions->row_action( array(), $this->post );
		$this->assertStringContainsString( 'Retry dev.to share', $failed['nhrrob_social_share_devto'] );
		$this->assertStringContainsString( 'dev.to answered 422: bad', $failed['nhrrob_social_share_devto_error'] );

		$this->meta[ Keys::DEVTO_SHARE ] = '';
		$fresh = $actions->row_action( array(), $this->post );
		$this->assertStringContainsString( 'Share on dev.to', $fresh['nhrrob_social_share_devto'] );
	}

	public function test_row_action_stays_out_when_no_key_is_saved() {
		$this->options['nhrrob_social_share_devto'] = array( 'api_key' => '' );
		WP_Mock::userFunction( 'current_user_can' )->andReturn( true );

		$actions = ( new PostActions() )->row_action( array(), $this->post );

		$this->assertArrayNotHasKey( 'nhrrob_social_share_devto', $actions );
	}

	public function test_saving_the_key_and_the_categories_stay_out_of_each_others_way() {
		$this->options['nhrrob_social_share_devto'] = array(
			'api_key'  => 'old-key',
			'name'     => 'Old Name',
			'username' => 'oldname',
		);

		$request = new class( array( 'devto_key' => 'new-key' ) ) {
			private $params;

			public function __construct( $params ) {
				$this->params = $params;
			}

			public function get_json_params() {
				return $this->params;
			}
		};

		( new Rest() )->save_settings( $request );

		$this->assertSame( 'new-key', $this->options['nhrrob_social_share_devto']['api_key'] );
		$this->assertSame( '', $this->options['nhrrob_social_share_devto']['name'] );
		$this->assertSame( array( 7 ), $this->options['nhrrob_social_share_settings']['devto'] );

		$request = new class( array( 'devto' => array( 3 ) ) ) {
			private $params;

			public function __construct( $params ) {
				$this->params = $params;
			}

			public function get_json_params() {
				return $this->params;
			}
		};

		( new Rest() )->save_settings( $request );

		$this->assertSame( array( 3 ), $this->options['nhrrob_social_share_settings']['devto'] );
		$this->assertSame( 'new-key', $this->options['nhrrob_social_share_devto']['api_key'] );

		$request = new class( array( 'devto_key' => '' ) ) {
			private $params;

			public function __construct( $params ) {
				$this->params = $params;
			}

			public function get_json_params() {
				return $this->params;
			}
		};

		( new Rest() )->save_settings( $request );

		$this->assertSame( 'new-key', $this->options['nhrrob_social_share_devto']['api_key'] );
	}
}
