<?php
/**
 * Settings tests.
 *
 * @package OneAccess\Tests\Integration\Modules\Settings
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Settings;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the stored settings.
 */
#[CoversClass( Settings::class )]
final class SettingsTest extends TestCase {
	/**
	 * Two brand sites, with their keys.
	 */
	private const BRAND_SITES = [
		[
			'id'      => 'brand-1',
			'name'    => 'Brand One',
			'url'     => 'https://brand-one.example',
			'api_key' => 'brand-one-key',
		],
		[
			'id'      => 'brand-2',
			'name'    => 'Brand Two',
			'url'     => 'https://brand-two.example',
			'api_key' => 'brand-two-key',
		],
	];

	/**
	 * Neither a brand site's own key nor the keys of a governing site's brand sites are exposed through the core settings route.
	 *
	 * @param string $site_type The site type that registers the setting.
	 * @param string $option    The setting that holds the keys.
	 */
	#[DataProvider( 'key_setting_provider' )]
	public function test_keys_are_not_in_the_rest_settings( string $site_type, string $option ): void {
		update_option( Settings::OPTION_SITE_TYPE, $site_type );

		( new Settings() )->register_settings();

		$this->assertFalse( get_registered_settings()[ $option ]['show_in_rest'] );
	}

	/**
	 * Provides the settings that hold keys.
	 *
	 * @return array<string,array{string,string}>
	 */
	public static function key_setting_provider(): array {
		return [
			'its own key'            => [ Settings::SITE_TYPE_CONSUMER, Settings::OPTION_CONSUMER_API_KEY ],
			'its brand sites\' keys' => [ Settings::SITE_TYPE_GOVERNING, Settings::OPTION_GOVERNING_SHARED_SITES ],
		];
	}

	/**
	 * The brand sites' keys are encrypted in the database, and decrypted when they're read.
	 */
	public function test_shared_sites_keys_are_stored_encrypted(): void {
		Settings::set_shared_sites( self::BRAND_SITES );

		$this->assertStringNotContainsString( 'brand-one-key', (string) wp_json_encode( get_option( Settings::OPTION_GOVERNING_SHARED_SITES ) ) );
		$this->assertSame( 'brand-one-key', Settings::get_shared_site_by_url( 'https://brand-one.example' )['api_key'] ?? null );
	}

	/**
	 * Removing a site by URL leaves the others alone, whether or not the URL ends in a slash.
	 */
	public function test_remove_shared_site_removes_only_the_matching_site(): void {
		Settings::set_shared_sites( self::BRAND_SITES );

		$this->assertFalse( Settings::remove_shared_site( 'https://unknown.example' ) );
		$this->assertTrue( Settings::remove_shared_site( 'https://brand-one.example/' ) );
		$this->assertSame( [ 'https://brand-two.example/' ], array_keys( Settings::get_shared_sites() ) );
		$this->assertSame( 'brand-two-key', Settings::get_shared_site_by_url( 'https://brand-two.example' )['api_key'] ?? null );
	}
}
