<?php
/**
 * Brings over what the code this plugin grew out of saved (the site plugin of
 * nazmulrobin.com/blog), so a site that ran it keeps its LinkedIn connection
 * and every post's share history. Runs once, on activation or the first load
 * after it; never overwrites what the plugin has saved itself.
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
	 * Option: when the migration ran, and what it copied.
	 */
	const DONE = 'nhrrob_social_share_migrated';

	/**
	 * Option: when the saved hand list and dev.to categories became the
	 * "Where posts go" rules.
	 */
	const NETWORKS_DONE = 'nhrrob_social_share_networks_migrated';

	/**
	 * Old option => new option.
	 */
	const OPTIONS = [
		'nazmulrobin_linkedin' => Linkedin\Settings::OPTION,
	];

	/**
	 * Old post meta => new post meta.
	 */
	const META = [
		'_nazmulrobin_linkedin_share'      => Keys::LINKEDIN_SHARE,
		'_nazmulrobin_linkedin_text'       => Keys::LINKEDIN_TEXT,
		'_nazmulrobin_linkedin_pattern'    => Keys::LINKEDIN_LAYOUT,
		'_nazmulrobin_author_share'        => Keys::HAND_USED,
		'_nazmulrobin_author_share_url'    => Keys::HAND_URL,
		'_nazmulrobin_author_share_layout' => Keys::HAND_LAYOUT,
		'_nazmulrobin_x_text'              => Keys::X_TEXT,
		'_nazmulrobin_reddit'              => Keys::REDDIT,
	];

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_init', [ __CLASS__, 'run' ] );
		add_action( 'admin_init', [ __CLASS__, 'networks' ] );
	}

	/**
	 * Copy the old option and post meta to the plugin's keys, once.
	 *
	 * @return void
	 */
	public static function run() {
		if ( get_option( self::DONE ) ) {
			return;
		}

		$copied = [
			'options' => 0,
			'meta'    => 0,
		];

		foreach ( self::OPTIONS as $old => $new ) {
			$value = get_option( $old, null );

			if ( null !== $value && null === get_option( $new, null ) ) {
				update_option( $new, $value, false );
				++$copied['options'];
			}
		}

		foreach ( self::META as $old => $new ) {
			$copied['meta'] += self::copy_meta( $old, $new );
		}

		update_option(
			self::DONE,
			[
				'time'   => time(),
				'copied' => $copied,
			],
			false
		);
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

	/**
	 * Copy one post meta key to another on every post that has the old one and not the new one.
	 *
	 * @param string $from Old key.
	 * @param string $to   New key.
	 * @return int Posts copied.
	 */
	private static function copy_meta( $from, $to ) {
		$ids   = get_posts(
			[
				'post_type'      => 'any',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'meta_key'       => $from, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once, on activation.
			]
		);
		$count = 0;

		foreach ( $ids as $id ) {
			if ( metadata_exists( 'post', $id, $to ) ) {
				continue;
			}

			$value = get_post_meta( $id, $from, true );

			if ( '' !== $value && [] !== $value ) {
				update_post_meta( $id, $to, $value );
				++$count;
			}
		}

		return $count;
	}
}
