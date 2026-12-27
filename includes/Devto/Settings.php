<?php
/**
 * The stored dev.to API key and the account it belongs to.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare\Devto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings Class
 */
class Settings {

	const OPTION = 'nhrrob_social_share_devto';

	/**
	 * Stored settings: the API key and the account name last seen when the key
	 * was tested.
	 *
	 * @return array
	 */
	public static function get() {
		return wp_parse_args(
			get_option( self::OPTION, array() ),
			array(
				'api_key'  => '',
				'name'     => '',
				'username' => '',
			)
		);
	}

	/**
	 * Saves settings without autoloading them, since they hold the key.
	 *
	 * @param array $settings Settings to store.
	 * @return void
	 */
	public static function update( $settings ) {
		update_option( self::OPTION, $settings, false );
	}

	/**
	 * Whether an API key is saved.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		return '' !== self::get()['api_key'];
	}
}
