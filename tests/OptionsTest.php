<?php
namespace NHRRob\SocialShare\Tests;

use NHRRob\SocialShare\Options;
use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * The settings fall back to their defaults and keep only what each may be.
 */
class OptionsTest extends TestCase {

	protected function setUp(): void {
		WP_Mock::setUp();
		WP_Mock::userFunction( 'sanitize_hex_color' )->andReturnUsing(
			function ( $color ) {
				return preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : null;
			}
		);
	}

	protected function tearDown(): void {
		WP_Mock::tearDown();
	}

	public function test_nothing_saved_gives_every_post_to_every_network() {
		$settings = Options::clean( [] );

		$this->assertSame( Options::BUTTONS, $settings['buttons'] );
		$this->assertSame( 'auto', $settings['previews'] );
		$this->assertSame( Options::CARD, $settings['card'] );
		$this->assertSame(
			[
				'mode'     => 'all',
				'linkedin' => 'all',
				'x'        => 'all',
				'facebook' => 'all',
				'reddit'   => 'all',
				'medium'   => 'all',
				'devto'    => 'all',
			],
			$settings['networks']
		);
		$this->assertSame( Options::HAND, $settings['hand'] );
		$this->assertSame( [], $settings['devto'] );
		$this->assertSame( [], $settings['reddit'] );
		$this->assertTrue( $settings['rotate'] );
	}

	public function test_unknown_values_are_dropped_and_order_is_kept() {
		$settings = Options::clean(
			[
				'buttons'  => [ 'email', 'myspace', 'x', 'email' ],
				'previews' => 'sometimes',
				'card'     => [ 'background' => '#ffffff', 'text' => 'red', 'extra' => '#000000' ],
				'networks' => [
					'mode'     => 'choose',
					'linkedin' => 'all',
					'x'        => 'off',
					'facebook' => [ '3', 3, 0, -4, 'news', 12 ],
					'reddit'   => 'sometimes',
					'medium'   => [],
					'devto'    => [ 7 ],
				],
				'rotate'   => false,
			]
		);

		$this->assertSame( [ 'email', 'x' ], $settings['buttons'] );
		$this->assertSame( 'auto', $settings['previews'] );
		$this->assertSame( '#FFFFFF', $settings['card']['background'] );
		$this->assertSame( Options::CARD['text'], $settings['card']['text'] );
		$this->assertArrayNotHasKey( 'extra', $settings['card'] );
		$this->assertSame( 'choose', $settings['networks']['mode'] );
		$this->assertSame( 'all', $settings['networks']['linkedin'] );
		$this->assertSame( 'off', $settings['networks']['x'] );
		$this->assertSame( [ 3, 4, 12 ], $settings['networks']['facebook'] );
		$this->assertSame( 'all', $settings['networks']['reddit'] );
		$this->assertSame( [], $settings['networks']['medium'] );
		$this->assertSame( [ 7 ], $settings['networks']['devto'] );
		$this->assertSame( [ 'facebook', 'reddit', 'medium', 'devto' ], $settings['hand'] );
		$this->assertSame( [ 7 ], $settings['devto'] );
		$this->assertFalse( $settings['rotate'] );
	}

	public function test_every_post_mode_turns_every_row_to_every_post() {
		$settings = Options::clean(
			[
				'networks' => [
					'mode'     => 'all',
					'x'        => 'off',
					'facebook' => [ 3 ],
					'devto'    => 'off',
				],
			]
		);

		$this->assertSame( 'all', $settings['networks']['mode'] );

		foreach ( [ 'linkedin', 'x', 'facebook', 'reddit', 'medium', 'devto' ] as $network ) {
			$this->assertSame( 'all', $settings['networks'][ $network ] );
		}

		$this->assertSame( Options::HAND, $settings['hand'] );
		$this->assertSame( [], $settings['devto'] );
	}

	public function test_the_old_hand_list_and_devto_categories_become_rules() {
		$settings = Options::clean(
			[
				'hand'  => [ 'x', 'devto', 'myspace' ],
				'devto' => [ '3', 0, 12 ],
			]
		);

		$this->assertSame(
			[
				'mode'     => 'choose',
				'linkedin' => 'all',
				'x'        => 'all',
				'facebook' => 'off',
				'reddit'   => 'off',
				'medium'   => 'off',
				'devto'    => [ 3, 12 ],
			],
			$settings['networks']
		);
		$this->assertSame( [ 'x', 'devto' ], $settings['hand'] );
		$this->assertSame( [ 3, 12 ], $settings['devto'] );
	}

	public function test_devto_in_the_old_hand_list_without_categories_takes_every_post() {
		$settings = Options::clean( [ 'hand' => [ 'devto' ] ] );

		$this->assertSame( 'all', $settings['networks']['devto'] );
		$this->assertSame( [ 'devto' ], $settings['hand'] );
		$this->assertSame( [], $settings['devto'] );
	}

	public function test_an_update_keeps_saved_values_and_turns_old_keys_into_rules() {
		$saved = [
			'previews' => 'off',
			'buttons'  => [ 'x' ],
			'rotate'   => false,
			'reddit'   => [ 'r/Wordpress' ],
		];

		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function () use ( &$saved ) {
				return $saved;
			}
		);
		WP_Mock::userFunction( 'update_option' )->andReturnUsing(
			function ( $name, $value ) use ( &$saved ) {
				$saved = $value;
				return true;
			}
		);

		$settings = Options::update( [ 'hand' => [ 'x', 'devto' ], 'devto' => [ 3 ] ] );

		$this->assertSame( 'off', $settings['previews'] );
		$this->assertSame( [ 'x' ], $settings['buttons'] );
		$this->assertFalse( $settings['rotate'] );
		$this->assertSame( [ 'r/Wordpress' ], $settings['reddit'] );
		$this->assertSame( 'choose', $settings['networks']['mode'] );
		$this->assertSame( 'all', $settings['networks']['linkedin'] );
		$this->assertSame( 'all', $settings['networks']['x'] );
		$this->assertSame( 'off', $settings['networks']['facebook'] );
		$this->assertSame( [ 3 ], $settings['networks']['devto'] );
		$this->assertSame( $settings, $saved );
	}

	public function test_a_partial_legacy_update_keeps_the_rules_of_other_networks() {
		$saved = [
			'networks' => [
				'mode'     => 'choose',
				'linkedin' => 'all',
				'x'        => [ 7 ],
				'facebook' => [ 8 ],
				'reddit'   => 'off',
				'medium'   => 'off',
				'devto'    => [ 9 ],
			],
			'hand'     => [ 'x', 'facebook', 'devto' ],
			'devto'    => [ 9 ],
		];

		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function () use ( &$saved ) {
				return $saved;
			}
		);
		WP_Mock::userFunction( 'update_option' )->andReturnUsing(
			function ( $name, $value ) use ( &$saved ) {
				$saved = $value;
				return true;
			}
		);

		$settings = Options::update( [ 'devto' => [ 10 ] ] );

		$this->assertSame( 'choose', $settings['networks']['mode'] );
		$this->assertSame( 'all', $settings['networks']['linkedin'] );
		$this->assertSame( [ 7 ], $settings['networks']['x'] );
		$this->assertSame( [ 8 ], $settings['networks']['facebook'] );
		$this->assertSame( [ 10 ], $settings['networks']['devto'] );
		$this->assertSame( 'off', $settings['networks']['reddit'] );

		$settings = Options::update( [ 'hand' => [ 'x', 'devto' ] ] );

		$this->assertSame( [ 7 ], $settings['networks']['x'] );
		$this->assertSame( 'off', $settings['networks']['facebook'] );
		$this->assertSame( [ 10 ], $settings['networks']['devto'] );
		$this->assertSame( [ 'x', 'devto' ], $settings['hand'] );
	}

	public function test_a_networks_update_beats_the_old_keys_sent_with_it() {
		$saved = [
			'networks' => Options::clean( [] )['networks'],
			'hand'     => Options::HAND,
			'devto'    => [],
		];

		WP_Mock::userFunction( 'get_option' )->andReturnUsing(
			function () use ( &$saved ) {
				return $saved;
			}
		);
		WP_Mock::userFunction( 'update_option' )->andReturnUsing(
			function ( $name, $value ) use ( &$saved ) {
				$saved = $value;
				return true;
			}
		);

		$settings = Options::update(
			[
				'networks' => [ 'mode' => 'choose', 'linkedin' => 'all', 'x' => 'off' ],
				'hand'     => [ 'x', 'devto' ],
				'devto'    => [ 3 ],
			]
		);

		$this->assertSame( 'off', $settings['networks']['x'] );
		$this->assertSame( 'all', $settings['networks']['facebook'] );
		$this->assertSame( [ 'facebook', 'reddit', 'medium', 'devto' ], $settings['hand'] );
		$this->assertSame( [], $settings['devto'] );
	}

	public function test_reddit_targets_are_subreddits_and_profiles() {
		$this->assertSame(
			[ 'r/Wordpress', 'r/ClaudeAI', 'u/nhrrob' ],
			Options::reddit_targets( [ 'r/Wordpress', 'ClaudeAI', 'u/nhrrob', '/user/nhrrob', 'r/not valid', 'r/Wordpress', 'u/x' ] )
		);
		$this->assertSame( [ 'u/someone', 'r/laravel' ], Options::reddit_targets( 'u/someone, r/laravel' ) );
	}
}
