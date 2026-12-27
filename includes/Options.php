<?php
/**
 * The plugin's settings, kept in one option, with their defaults and how each
 * value is cleaned before it is saved.
 *
 * @package NHRRob\SocialShare
 */

namespace NHRRob\SocialShare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Options Class
 */
class Options {

	const OPTION = 'nhrrob_social_share_settings';

	/**
	 * The share buttons a reader sees, in this order.
	 */
	const BUTTONS = [ 'linkedin', 'x', 'reddit', 'facebook', 'whatsapp', 'email', 'copy' ];

	/**
	 * The networks shared to by hand from the Posts list.
	 */
	const HAND = [ 'x', 'facebook', 'reddit', 'medium', 'devto' ];

	/**
	 * The networks on until the settings are saved: dev.to suits developer posts only, so it is chosen.
	 */
	const HAND_DEFAULT = [ 'x', 'facebook', 'reddit', 'medium' ];

	/**
	 * Colours of the drawn card, as #rrggbb.
	 */
	const CARD = [
		'background' => '#11161C',
		'text'       => '#E8EDF2',
		'muted'      => '#A3AFBB',
		'accent'     => '#7BDB4F',
		'dot'        => '#62CB31',
	];

	/**
	 * The settings, with defaults for anything not saved.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, [] );

		return self::clean( is_array( $saved ) ? $saved : [] );
	}

	/**
	 * Save settings, cleaned. Values not given keep what is saved.
	 *
	 * @param array $values New values.
	 * @return array What is saved now.
	 */
	public static function update( $values ) {
		$values = (array) $values;

		// A screen or add-on from before the rules still sends the hand list and dev.to categories.
		if ( ! isset( $values['networks'] ) && ( isset( $values['hand'] ) || isset( $values['devto'] ) ) ) {
			$current  = self::get();
			$networks = $current['networks'];

			unset( $networks['mode'] );

			if ( isset( $values['hand'] ) ) {
				$hand = self::subset( $values['hand'], self::HAND );

				foreach ( self::HAND as $network ) {
					if ( ! in_array( $network, $hand, true ) ) {
						$networks[ $network ] = Destinations::OFF;
					} elseif ( Destinations::OFF === $networks[ $network ] ) {
						$networks[ $network ] = Destinations::ALL;
					}
				}
			}

			if ( isset( $values['devto'] ) && Destinations::OFF !== $networks['devto'] ) {
				$ids               = self::ids( $values['devto'] );
				$networks['devto'] = $ids ? $ids : Destinations::ALL;
			}

			$values['networks'] = self::networks( $networks );
		}

		$saved    = get_option( self::OPTION, [] );
		$settings = self::clean( array_merge( is_array( $saved ) ? $saved : [], $values ) );

		update_option( self::OPTION, $settings, false );

		return $settings;
	}

	/**
	 * Every value checked against what it may be; an unknown one falls back to its default.
	 *
	 * @param array $values Values.
	 * @return array
	 */
	public static function clean( $values ) {
		$card = isset( $values['card'] ) && is_array( $values['card'] ) ? $values['card'] : [];

		foreach ( self::CARD as $key => $default ) {
			$color        = isset( $card[ $key ] ) ? sanitize_hex_color( (string) $card[ $key ] ) : '';
			$card[ $key ] = $color ? strtoupper( $color ) : $default;
		}

		if ( isset( $values['networks'] ) ) {
			$networks = self::networks( $values['networks'] );
		} elseif ( isset( $values['hand'] ) || isset( $values['devto'] ) ) {
			$networks = self::networks_from_legacy(
				isset( $values['hand'] ) ? $values['hand'] : self::HAND_DEFAULT,
				isset( $values['devto'] ) ? $values['devto'] : []
			);
		} else {
			$networks = self::networks( [] );
		}

		// The hand list and the dev.to categories still read from the rules, for one release.
		$hand = [];

		foreach ( self::HAND as $network ) {
			if ( Destinations::OFF !== $networks[ $network ] ) {
				$hand[] = $network;
			}
		}

		return [
			'buttons'  => self::subset( isset( $values['buttons'] ) ? $values['buttons'] : self::BUTTONS, self::BUTTONS ),
			'previews' => isset( $values['previews'] ) && in_array( $values['previews'], [ 'auto', 'on', 'off' ], true ) ? $values['previews'] : 'auto',
			'card'     => array_intersect_key( $card, self::CARD ),
			'networks' => $networks,
			'hand'     => $hand,
			'reddit'   => self::reddit_targets( isset( $values['reddit'] ) ? $values['reddit'] : [] ),
			'rotate'   => ! isset( $values['rotate'] ) || (bool) $values['rotate'],
			'devto'    => is_array( $networks['devto'] ) ? $networks['devto'] : [],
		];
	}

	/**
	 * The "Where posts go" rules: a mode (`all` for every post to every
	 * network, `choose` for the rows) and each network's rule: `all`, `off` or
	 * a list of category IDs. In `all`, every row is `all`.
	 *
	 * @param mixed $values Mode and rules.
	 * @return array
	 */
	private static function networks( $values ) {
		$values = is_array( $values ) ? $values : [];
		$rules  = [];

		foreach ( Destinations::NETWORKS as $network ) {
			$rules[ $network ] = self::rule( isset( $values[ $network ] ) ? $values[ $network ] : Destinations::ALL );
		}

		if ( isset( $values['mode'] ) ) {
			$mode = 'choose' === $values['mode'] ? 'choose' : 'all';
		} else {
			$mode = 'all';

			foreach ( $rules as $rule ) {
				if ( Destinations::ALL !== $rule ) {
					$mode = 'choose';
					break;
				}
			}
		}

		if ( 'all' === $mode ) {
			$rules = array_fill_keys( Destinations::NETWORKS, Destinations::ALL );
		}

		return [ 'mode' => $mode ] + $rules;
	}

	/**
	 * The rules the old hand list and dev.to categories stand for: a network
	 * not in the hand list is off, dev.to takes its chosen categories (none:
	 * every post), and LinkedIn, which had no switch, is on for every post.
	 *
	 * @param mixed $hand       Networks shared by hand.
	 * @param mixed $devto      Category IDs for dev.to.
	 * @param mixed $linkedin   LinkedIn's rule.
	 * @return array
	 */
	private static function networks_from_legacy( $hand, $devto, $linkedin = Destinations::ALL ) {
		$hand  = self::subset( $hand, self::HAND );
		$devto = self::ids( $devto );
		$rules = [ 'linkedin' => $linkedin ];

		foreach ( self::HAND as $network ) {
			if ( ! in_array( $network, $hand, true ) ) {
				$rules[ $network ] = Destinations::OFF;
			} elseif ( 'devto' === $network && $devto ) {
				$rules[ $network ] = $devto;
			} else {
				$rules[ $network ] = Destinations::ALL;
			}
		}

		return self::networks( $rules );
	}

	/**
	 * One network's rule.
	 *
	 * @param mixed $value `all`, `off` or category IDs.
	 * @return string|int[]
	 */
	private static function rule( $value ) {
		if ( is_array( $value ) ) {
			return self::ids( $value );
		}

		return Destinations::OFF === $value ? Destinations::OFF : Destinations::ALL;
	}

	/**
	 * The known names from a list, in the list's order, each once.
	 *
	 * @param mixed $names Names.
	 * @param array $known Allowed names.
	 * @return array
	 */
	private static function subset( $names, $known ) {
		return array_values( array_unique( array_intersect( array_map( 'strval', (array) $names ), $known ) ) );
	}

	/**
	 * Positive whole numbers from a list, each once: category IDs.
	 *
	 * @param mixed $ids IDs.
	 * @return int[]
	 */
	private static function ids( $ids ) {
		$ids = array_map( 'abs', array_map( 'intval', array_filter( (array) $ids, 'is_numeric' ) ) );

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Valid Reddit targets: subreddits as `r/Name` (a bare name is a
	 * subreddit) and profiles as `u/name`. A string is split on commas.
	 *
	 * @param mixed $names Names.
	 * @return string[]
	 */
	public static function reddit_targets( $names ) {
		$targets = [];
		$names   = is_string( $names ) ? explode( ',', $names ) : (array) $names;

		foreach ( $names as $name ) {
			$name = trim( (string) $name );

			if ( preg_match( '#^/?u(?:ser)?/([A-Za-z0-9_-]{3,20})$#', $name, $match ) ) {
				$targets[] = 'u/' . $match[1];
			} elseif ( preg_match( '#^(?:/?r/)?([A-Za-z0-9_]{2,21})$#', $name, $match ) ) {
				$targets[] = 'r/' . $match[1];
			}
		}

		return array_values( array_unique( $targets ) );
	}
}
