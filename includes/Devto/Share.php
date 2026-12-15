<?php
/**
 * Shares one post on dev.to through its API and remembers the article with
 * the post.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare\Devto;

use NHRRob\SocialShare\Hand\Links;
use NHRRob\SocialShare\Hand\Markdown;
use NHRRob\SocialShare\Keys;
use NHRRob\SocialShare\Linkedin\Image;
use NHRRob\SocialShare\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Share Class
 */
class Share {

	/**
	 * Whether a post is sent to dev.to: the network is ticked in the settings
	 * and the post is in the chosen categories (none: every post).
	 *
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	public static function eligible( $post ) {
		$options = Options::get();

		return in_array( 'devto', $options['hand'], true ) && Links::in_categories( $post->ID, $options['devto'] );
	}

	/**
	 * Publishes a post on dev.to and saves the article's id and address with
	 * the post. A failure is retried once, then kept on the post.
	 *
	 * @param int $post_id Post ID.
	 * @return true|\WP_Error
	 */
	public static function post( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return new \WP_Error( 'nhrrob_social_share_devto_post', __( 'Only published, public posts can be shared.', 'nhrrob-social-share' ) );
		}

		$shared = get_post_meta( $post_id, Keys::DEVTO_SHARE, true );

		if ( ! empty( $shared['id'] ) ) {
			return new \WP_Error( 'nhrrob_social_share_devto_shared', __( 'This post is already shared on dev.to.', 'nhrrob-social-share' ) );
		}

		if ( ! Settings::is_configured() ) {
			$result = new \WP_Error( 'nhrrob_social_share_devto_key', __( 'Save a dev.to API key in Settings → Social Share → dev.to first.', 'nhrrob-social-share' ) );
		} else {
			$article = self::article( $post );
			$result  = Api::post( $article );

			// Retry once: a failure can be temporary, such as a timeout or a 5xx answer.
			if ( is_wp_error( $result ) ) {
				$result = Api::post( $article );
			}
		}

		if ( is_wp_error( $result ) ) {
			update_post_meta( $post_id, Keys::DEVTO_SHARE, array( 'error' => $result->get_error_message() ) );

			return $result;
		}

		$id  = isset( $result['id'] ) ? absint( $result['id'] ) : 0;
		$url = isset( $result['url'] ) ? esc_url_raw( (string) $result['url'] ) : '';

		if ( ! $id ) {
			$error = new \WP_Error( 'nhrrob_social_share_devto_api', __( 'dev.to did not return the article.', 'nhrrob-social-share' ) );
			update_post_meta( $post_id, Keys::DEVTO_SHARE, array( 'error' => $error->get_error_message() ) );

			return $error;
		}

		update_post_meta(
			$post_id,
			Keys::DEVTO_SHARE,
			array(
				'id'   => $id,
				'url'  => $url,
				'time' => time(),
			)
		);

		if ( '' !== $url ) {
			$posted          = array_filter( (array) get_post_meta( $post_id, Keys::HAND_URL, true ) );
			$posted['devto'] = $url;

			update_post_meta( $post_id, Keys::HAND_URL, $posted );
		}

		/** This action is documented in includes/Hand/RowActions.php */
		do_action( 'nhrrob_social_share_shared', $post_id, 'devto' );

		return true;
	}

	/**
	 * The article fields: the post's title, its Markdown body, published at
	 * once, the canonical URL back to the site, up to four tags and the
	 * picture.
	 *
	 * @param \WP_Post $post Post.
	 * @return array
	 */
	public static function article( $post ) {
		$tags  = Markdown::tags( $post->ID );
		$image = Image::url( $post );
		$data  = array(
			'title'         => Markdown::title( $post ),
			'body_markdown' => Markdown::body( $post ),
			'published'     => true,
			'canonical_url' => get_permalink( $post ),
			'tags'          => implode( ', ', $tags ),
		);

		if ( '' !== $image ) {
			$data['main_image'] = $image;
		}

		return array_filter(
			$data,
			static function ( $value ) {
				return '' !== $value && null !== $value;
			}
		);
	}
}
