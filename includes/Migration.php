<?php
/**
 * Turns the settings saved before "Where posts go" (the hand list and the
 * dev.to categories) into its rules, once.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Migration Class
 */
class Migration {

	/**
	 * Option: when the saved hand list and dev.to categories became the
	 * "Where posts go" rules.
	 */
	const NETWORKS_DONE = 'nhrrob_social_share_networks_migrated';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_init', [ __CLASS__, 'networks' ] );
	}

	/**
	 * Move the saved hand list and dev.to categories into the "Where posts
	 * go" rules once, and give every published post the list the rules pick
	 * for it, so the links it had stay. The old keys stay in the saved option
	 * for one release; a post that already has a list keeps it.
	 *
	 * @return void
	 */
	public static function networks() {
		if ( get_option( self::NETWORKS_DONE ) ) {
			return;
		}

		$saved = get_option( Options::OPTION, null );

		if ( is_array( $saved ) && ! isset( $saved['networks'] ) ) {
			Options::update( [] );
		}

		$ids = get_posts(
			[
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- once, on the first load after the update.
					[
						'key'     => Keys::NETWORKS,
						'compare' => 'NOT EXISTS',
					],
				],
			]
		);

		$failed = false;

		foreach ( $ids as $id ) {
			if ( false === update_post_meta( $id, Keys::NETWORKS, Destinations::for_post( $id ) ) ) {
				$failed = true;
			}
		}

		// A failed write is tried again on the next admin load; the posts that got their list are skipped then.
		if ( ! $failed ) {
			update_option( self::NETWORKS_DONE, time(), false );
		}
	}
}
