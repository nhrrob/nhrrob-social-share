<?php
/**
 * The per-post texts and choices: registered as post meta so the block
 * editor's Social Share panel (admin/src/editor.js) and the REST API can read
 * and write them, for those who may edit the post.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PostFields Class
 */
class PostFields {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', [ $this, 'register' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue' ] );
		add_action( 'rest_after_insert_post', [ $this, 'store_empty_networks' ], 10, 2 );
		add_filter( 'rest_prepare_post', [ $this, 'rest_networks' ], 10, 2 );
	}

	/**
	 * WordPress 6.6's REST meta handler does not store a value that matches
	 * the field's default, so a post sent with no networks would keep no list
	 * and follow the rules again. Store the empty list here when it was sent,
	 * before the response is prepared.
	 *
	 * @param \WP_Post         $post    Post.
	 * @param \WP_REST_Request $request Request.
	 * @return void
	 */
	public function store_empty_networks( $post, $request ) {
		if ( 'post' !== $post->post_type || metadata_exists( 'post', $post->ID, Keys::NETWORKS ) ) {
			return;
		}

		$meta = $request->get_param( 'meta' );

		if ( is_array( $meta ) && isset( $meta[ Keys::NETWORKS ] ) && is_array( $meta[ Keys::NETWORKS ] ) && array() === $meta[ Keys::NETWORKS ] ) {
			update_post_meta( $post->ID, Keys::NETWORKS, array() );
		}
	}

	/**
	 * A post without a list of its own reports `null` over REST. Core's meta
	 * handler removes the value when the editor sends it back, so the post
	 * keeps following the rules; an empty list the post has says it goes
	 * nowhere.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Post.
	 * @return \WP_REST_Response
	 */
	public function rest_networks( $response, $post ) {
		if ( isset( $response->data['meta'] ) && is_array( $response->data['meta'] ) && array_key_exists( Keys::NETWORKS, $response->data['meta'] ) && ! metadata_exists( 'post', $post->ID, Keys::NETWORKS ) ) {
			$response->data['meta'][ Keys::NETWORKS ] = null;
		}

		return $response;
	}

	/**
	 * Register the meta on posts.
	 *
	 * @return void
	 */
	public function register() {
		foreach ( Keys::EDITABLE as $key => $type ) {
			// Only in the `edit` context, so the public REST API does not show them.
			$schema = [
				'type'    => $type,
				'context' => [ 'edit' ],
			];

			if ( 'array' === $type ) {
				$schema['items'] = [ 'type' => 'string' ];
			}

			$sanitize = Keys::NETWORKS === $key ? 'sanitize_networks' : 'sanitize_' . $type;

			register_post_meta(
				'post',
				$key,
				[
					'type'              => $type,
					'single'            => true,
					'default'           => 'array' === $type ? [] : '',
					'show_in_rest'      => [ 'schema' => $schema ],
					'sanitize_callback' => [ $this, $sanitize ],
					'auth_callback'     => [ $this, 'can_edit' ],
				]
			);
		}
	}

	/**
	 * Only someone who may edit the post writes its share texts.
	 *
	 * @param bool   $allowed  Allowed so far.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Post ID.
	 * @return bool
	 */
	public function can_edit( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * A text, with its line breaks.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function sanitize_string( $value ) {
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * A list of Reddit targets.
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	public function sanitize_array( $value ) {
		return Options::reddit_targets( $value );
	}

	/**
	 * The networks a post goes to, in the screen's order.
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public function sanitize_networks( $value ) {
		return Destinations::sanitize( $value );
	}

	/**
	 * The panel in the block editor's sidebar, on posts.
	 *
	 * @return void
	 */
	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$file   = NHRROB_SOCIAL_SHARE_PATH . '/admin/build/editor.asset.php';

		if ( ! $screen || 'post' !== $screen->post_type || ! file_exists( $file ) ) {
			return;
		}

		$asset    = require $file;
		$settings = Options::get();
		$rules    = $settings['networks'];

		unset( $rules['mode'] );

		wp_enqueue_script( 'nhrrob-social-share-editor', plugins_url( 'admin/build/editor.js', NHRROB_SOCIAL_SHARE_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'nhrrob-social-share-editor', 'nhrrob-social-share' );
		wp_localize_script(
			'nhrrob-social-share-editor',
			'nhrrobSocialShareEditor',
			[
				'keys'     => [
					'linkedinText'   => Keys::LINKEDIN_TEXT,
					'linkedinLayout' => Keys::LINKEDIN_LAYOUT,
					'xText'          => Keys::X_TEXT,
					'facebookText'   => Keys::FACEBOOK_TEXT,
					'reddit'         => Keys::REDDIT,
					'networks'       => Keys::NETWORKS,
				],
				'reddit'   => $settings['reddit'],
				'rotate'   => $settings['rotate'],
				'linkedin' => Linkedin\Settings::is_connected(),
				'networks' => [
					'order'  => Destinations::NETWORKS,
					'labels' => Destinations::labels(),
					'rules'  => $rules,
				],
			]
		);
	}
}
