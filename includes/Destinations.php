<?php
/**
 * Where a post goes: the "Where posts go" rules (per network: all posts, only
 * some categories, or off), the list a post keeps once it is first published,
 * and the filter that changes either.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Destinations Class
 */
class Destinations {

	/**
	 * Rule for a network: every post.
	 */
	const ALL = 'all';

	/**
	 * Rule for a network: no post.
	 */
	const OFF = 'off';

	/**
	 * The networks a post can go to, in the order the screens show them.
	 */
	const NETWORKS = [ 'linkedin', 'x', 'facebook', 'reddit', 'medium', 'devto' ];

	/**
	 * Register hooks.
	 *
	 * The list of a post that goes live is saved at priority 9, before
	 * `Linkedin\PostActions::share_on_publish()` reads it at priority 10.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_after_insert_post', [ __CLASS__, 'freeze' ], 9, 4 );
	}

	/**
	 * The names shown on screen.
	 *
	 * @return array Network key => name.
	 */
	public static function labels() {
		return [
			'linkedin' => __( 'LinkedIn', 'nhrrob-social-share' ),
			'x'        => __( 'X', 'nhrrob-social-share' ),
			'facebook' => __( 'Facebook', 'nhrrob-social-share' ),
			'reddit'   => __( 'Reddit', 'nhrrob-social-share' ),
			'medium'   => __( 'Medium', 'nhrrob-social-share' ),
			'devto'    => __( 'dev.to', 'nhrrob-social-share' ),
		];
	}

	/**
	 * The known networks from a list, in the screen's order, each once. An
	 * empty list is kept: the post goes nowhere.
	 *
	 * @param mixed $networks Networks.
	 * @return string[]
	 */
	public static function sanitize( $networks ) {
		$networks = array_map( 'strval', (array) $networks );

		return array_values( array_intersect( self::NETWORKS, $networks ) );
	}

	/**
	 * The networks a post goes to: its own list when it has one, else the
	 * rules checked against its categories; then the filter.
	 *
	 * @param int|\WP_Post $post Post.
	 * @return string[]
	 */
	public static function for_post( $post ) {
		if ( ! is_object( $post ) || empty( $post->ID ) ) {
			$post = get_post( $post );
		}

		if ( ! $post || empty( $post->ID ) ) {
			return [];
		}

		$networks = metadata_exists( 'post', $post->ID, Keys::NETWORKS )
			? self::sanitize( get_post_meta( $post->ID, Keys::NETWORKS, true ) )
			: self::from_rules( $post );

		/**
		 * The networks a post goes to: its automatic LinkedIn share and its
		 * links in the Posts list.
		 *
		 * @param string[] $networks Network keys.
		 * @param \WP_Post $post     The post.
		 */
		return self::sanitize( apply_filters( 'nhrrob_social_share_networks', $networks, $post ) );
	}

	/**
	 * Whether a post goes to a network.
	 *
	 * @param int|\WP_Post $post    Post.
	 * @param string       $network Network key.
	 * @return bool
	 */
	public static function allows( $post, $network ) {
		return in_array( $network, self::for_post( $post ), true );
	}

	/**
	 * The networks the rules pick for a post, before the filter.
	 *
	 * @param \WP_Post $post Post.
	 * @return string[]
	 */
	public static function from_rules( $post ) {
		$settings = Options::get();
		$rules    = $settings['networks'];

		if ( self::ALL === $rules['mode'] ) {
			return self::NETWORKS;
		}

		$networks = [];

		foreach ( self::NETWORKS as $network ) {
			$rule = isset( $rules[ $network ] ) ? $rules[ $network ] : self::ALL;

			if ( self::ALL === $rule ) {
				$networks[] = $network;
			} elseif ( is_array( $rule ) && $rule && true === is_object_in_term( $post->ID, 'category', array_map( 'intval', $rule ) ) ) {
				$networks[] = $network;
			}
		}

		return $networks;
	}

	/**
	 * Save the rules' pick on a post the first time it goes live, including a
	 * scheduled post when it goes live, unless the post already has a list of
	 * its own.
	 *
	 * @param int           $post_id     Post ID.
	 * @param \WP_Post      $post        Post.
	 * @param bool          $update      Whether an existing post was updated.
	 * @param \WP_Post|null $post_before The post before the update.
	 * @return void
	 */
	public static function freeze( $post_id, $post, $update, $post_before ) {
		if ( 'publish' !== $post->post_status || ( $post_before && 'publish' === $post_before->post_status ) ) {
			return;
		}

		if ( 'post' !== $post->post_type || metadata_exists( 'post', $post->ID, Keys::NETWORKS ) ) {
			return;
		}

		update_post_meta( $post->ID, Keys::NETWORKS, self::for_post( $post ) );
	}
}
