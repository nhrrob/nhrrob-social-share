<?php
/**
 * Sends requests to the dev.to (Forem) API with the saved API key.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare\Devto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Api Class
 */
class Api {

	const BASE = 'https://dev.to/api/';

	/**
	 * The authenticated user: checks the key and gives the account name.
	 *
	 * @return array|\WP_Error
	 */
	public static function me() {
		return self::send( 'GET', self::BASE . 'users/me' );
	}

	/**
	 * Publishes an article.
	 *
	 * @param array $article Article fields.
	 * @return array|\WP_Error The created article.
	 */
	public static function post( $article ) {
		return self::send( 'POST', self::BASE . 'articles', array( 'article' => $article ) );
	}

	/**
	 * Sends one request with the saved API key.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $url    Address.
	 * @param array|null $data   JSON body, or null.
	 * @return array|\WP_Error The answer, or an error for any status but 2xx.
	 */
	public static function send( $method, $url, $data = null ) {
		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'api-key'      => Settings::get()['api_key'],
				'Accept'       => 'application/vnd.forem.api-v1+json',
				'Content-Type' => 'application/json',
			),
		);

		if ( null !== $data ) {
			$args['body'] = wp_json_encode( $data );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$body = is_array( $body ) ? $body : array();

		if ( $code < 200 || $code > 299 ) {
			$detail = isset( $body['error'] ) ? sanitize_text_field( (string) $body['error'] ) : '';
			$detail = '' !== $detail ? $detail : ( isset( $body['message'] ) ? sanitize_text_field( (string) $body['message'] ) : '' );

			return new \WP_Error(
				'nhrrob_social_share_devto_api',
				sprintf(
					/* translators: 1: HTTP status code, 2: error message from dev.to */
					__( 'dev.to answered %1$d: %2$s', 'nhrrob-social-share' ),
					$code,
					'' !== $detail ? $detail : __( 'no details', 'nhrrob-social-share' )
				)
			);
		}

		return $body;
	}
}
