<?php
/**
 * Asset registration unit tests.
 *
 * @package OneLogs\Tests\Integration\Modules\Core
 */

declare( strict_types = 1 );

namespace OneLogs\Tests\Integration\Modules\Core;

use OneLogs\Modules\Core\Assets;
use OneLogs\Modules\Settings\Settings;
use OneLogs\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for asset registration and localization.
 */
#[CoversClass( \OneLogs\Modules\Core\Assets::class )]
final class AssetsTest extends TestCase {
	/**
	 * Tests no errors on class instantiation.
	 */
	public function test_assets_class_instantiation(): void {
		$assets = new Assets();

		$assets->register_hooks();
		$assets->register_assets();

		$this->assertTrue( true );
	}

	/**
	 * Registering a script again still gives it the dependencies from its asset file.
	 */
	public function test_registering_a_script_again_keeps_its_dependencies(): void {
		$assets = new Assets();

		$assets->register_assets();
		wp_deregister_script( Assets::LOGS_DASHBOARD_SCRIPT_HANDLE );
		$assets->register_assets();

		$asset = require ONELOGS_DIR . 'build/logs-dashboard.asset.php';

		$this->assertNotEmpty( $asset['dependencies'] );
		$this->assertSame( $asset['dependencies'], wp_scripts()->registered[ Assets::LOGS_DASHBOARD_SCRIPT_HANDLE ]->deps );
	}

	/**
	 * Ensures plugin scripts receive a defer attribute.
	 */
	public function test_defer_scripts_adds_defer_for_plugin_handles(): void {
		// Only this one, not that of the running plugin.
		remove_all_filters( 'script_loader_tag' );
		( new Assets() )->register_hooks();
		$tag = '<script src="https://example.com/script.js"></script>';

		foreach ( [ Assets::SETTINGS_SCRIPT_HANDLE, Assets::LOGS_DASHBOARD_SCRIPT_HANDLE ] as $handle ) {
			$this->assertSame( '<script defer src="https://example.com/script.js"></script>', apply_filters( 'script_loader_tag', $tag, $handle, 'https://example.com/script.js' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress' own.
		}
	}

	/**
	 * Ensures localized data exposes the expected keys and values.
	 */
	public function test_get_localized_data_returns_expected_keys(): void {
		$this->set_up_brand_site( 'https://governing.example.com' );
		update_option( Settings::OPTION_DELETE_DATA_ON_DEACTIVATION, true );

		$data = $this->get_localized_data();

		$this->assertEqualsCanonicalizing( [ 'api_key', 'currentSiteUrl', 'deleteDataOnDeactivation', 'parentSiteUrl', 'setupUrl', 'sharedSites', 'siteType' ], array_keys( $data ) );
		$this->assertSame( Settings::get_api_key(), $data['api_key'], 'A brand site shows its key on the settings screen.' );
		$this->assertSame( 'https://governing.example.com/', trailingslashit( $data['parentSiteUrl'] ) );
		$this->assertSame( home_url( '/' ), trailingslashit( $data['currentSiteUrl'] ) );
		$this->assertTrue( $data['deleteDataOnDeactivation'] );
	}

	/**
	 * A governing site puts no API key in the page: neither a brand site's, nor one of its own, which it doesn't create either.
	 */
	public function test_get_localized_data_has_no_key_on_a_governing_site(): void {
		$this->set_up_governing_site(
			[
				[
					'id'      => 'brand-1',
					'name'    => 'Brand One',
					'url'     => 'https://brand.example.org',
					'api_key' => 'brand-key',
				],
			]
		);

		$data = $this->get_localized_data();

		$this->assertSame( '', $data['api_key'] );
		$this->assertSame( [ 'https://brand.example.org/' ], array_map( 'trailingslashit', array_column( $data['sharedSites'], 'url' ) ) );
		$this->assertArrayNotHasKey( 'api_key', $data['sharedSites'][0] );
		$this->assertStringNotContainsString( 'brand-key', (string) wp_json_encode( $data ) );
		$this->assertFalse( get_option( Settings::OPTION_CONSUMER_API_KEY ) );
	}

	/**
	 * Builds the localized data for the current settings, instead of the data cached by an earlier test.
	 *
	 * @return array<string,mixed>
	 */
	private function get_localized_data(): array {
		( new \ReflectionProperty( Assets::class, 'localized_data' ) )->setValue( null, [] );

		return Assets::get_localized_data();
	}
}
