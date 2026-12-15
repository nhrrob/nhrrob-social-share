<?php
/**
 * Shares posts on dev.to through its API: automatically when one is first
 * published on a production site, or from the "Share on dev.to" link in the
 * Posts list. Shows the result.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare\Devto;

use NHRRob\SocialShare\Keys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PostActions Class
 */
class PostActions {

	const ACTION = 'nhrrob_social_share_devto_share';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_after_insert_post', array( $this, 'share_on_publish' ), 10, 4 );
		add_filter( 'post_row_actions', array( $this, 'row_action' ), 10, 2 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_share' ) );
		add_action( 'all_admin_notices', array( $this, 'notices' ) );
	}

	/**
	 * Auto share: publish a post on dev.to the first time it goes live. Only
	 * on a production site, like LinkedIn, and only when a dev.to API key is
	 * saved.
	 *
	 * @param int           $post_id     Post ID.
	 * @param \WP_Post      $post        Post.
	 * @param bool          $update      Whether an existing post was updated.
	 * @param \WP_Post|null $post_before The post before the update.
	 * @return void
	 */
	public function share_on_publish( $post_id, $post, $update, $post_before ) {
		if ( 'publish' !== $post->post_status || ( $post_before && 'publish' === $post_before->post_status ) ) {
			return;
		}

		if ( 'post' !== $post->post_type || '' !== $post->post_password || ! Settings::is_configured() || ! Share::eligible( $post ) ) {
			return;
		}

		/** This filter is documented in includes/Linkedin/PostActions.php */
		if ( apply_filters( 'nhrrob_social_share_auto_share', 'production' === wp_get_environment_type(), $post ) ) {
			Share::post( $post_id );
		}
	}

	/**
	 * The published post's row action: "Share on dev.to", "Retry dev.to
	 * share" with the failure, or a link to the article once it is up.
	 *
	 * @param array    $actions Row actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public function row_action( $actions, $post ) {
		if ( 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		if ( ! Settings::is_configured() || ! Share::eligible( $post ) ) {
			return $actions;
		}

		$shared = (array) get_post_meta( $post->ID, Keys::DEVTO_SHARE, true );

		if ( ! empty( $shared['id'] ) ) {
			$posted = (array) get_post_meta( $post->ID, Keys::HAND_URL, true );
			$url    = ! empty( $shared['url'] ) ? $shared['url'] : ( ! empty( $posted['devto'] ) ? $posted['devto'] : '' );

			if ( '' !== $url ) {
				$actions['nhrrob_social_share_devto'] = sprintf(
					'<a href="%s" target="_blank" rel="noopener">%s</a>',
					esc_url( $url ),
					esc_html__( 'Shared on dev.to', 'nhrrob-social-share' )
				);
			}

			return $actions;
		}

		$url   = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . '&post=' . $post->ID ), self::ACTION . '_' . $post->ID );
		$error = empty( $shared['error'] ) ? '' : (string) $shared['error'];

		$actions['nhrrob_social_share_devto'] = sprintf(
			'<a href="%s"%s>%s</a>',
			esc_url( $url ),
			'' === $error ? '' : sprintf( ' title="%s"', esc_attr( $error ) ),
			esc_html( '' === $error ? __( 'Share on dev.to', 'nhrrob-social-share' ) : __( 'Retry dev.to share', 'nhrrob-social-share' ) )
		);

		if ( '' !== $error ) {
			$actions['nhrrob_social_share_devto_error'] = sprintf( '<span class="nhrrob-social-share-error">%s</span>', esc_html( $error ) );
		}

		return $actions;
	}

	/**
	 * Share the post named in the request, then go back to the Posts list.
	 *
	 * @return void
	 */
	public function handle_share() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		check_admin_referer( self::ACTION . '_' . $post_id );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to share this post.', 'nhrrob-social-share' ), 403 );
		}

		$result = Share::post( $post_id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'nhrrob_social_share' => is_wp_error( $result ) ? 'devto_failed' : 'devto_shared',
					'shared_post'         => $post_id,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * Result notices for a dev.to share from the Posts list.
	 *
	 * @return void
	 */
	public function notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display of a result code.
		$message = isset( $_GET['nhrrob_social_share'] ) ? sanitize_key( $_GET['nhrrob_social_share'] ) : '';
		$post_id = isset( $_GET['shared_post'] ) ? absint( $_GET['shared_post'] ) : 0;
		// phpcs:enable

		if ( 'devto_shared' === $message ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Post shared on dev.to.', 'nhrrob-social-share' ) );
			return;
		}

		if ( 'devto_failed' === $message && current_user_can( 'edit_post', $post_id ) ) {
			$shared = (array) get_post_meta( $post_id, Keys::DEVTO_SHARE, true );
			$error  = empty( $shared['error'] ) ? __( 'The dev.to share failed.', 'nhrrob-social-share' ) : $shared['error'];

			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $error ) );
		}
	}
}
