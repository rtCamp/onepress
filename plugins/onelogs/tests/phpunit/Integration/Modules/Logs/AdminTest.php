<?php
/**
 * Logs admin screen unit tests.
 *
 * @package OneLogs\Tests\Integration\Modules\Logs
 */

declare( strict_types = 1 );

namespace OneLogs\Tests\Integration\Modules\Logs;

use OneLogs\Modules\Core\Assets;
use OneLogs\Modules\Logs\Admin;
use OneLogs\Modules\Settings\Admin as Settings_Admin;
use OneLogs\Modules\Settings\Settings;
use OneLogs\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the logs admin screen.
 */
#[CoversClass( \OneLogs\Modules\Logs\Admin::class )]
final class AdminTest extends TestCase {
	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		set_current_screen( 'dashboard' );

		( new \ReflectionProperty( Assets::class, 'localized_data' ) )->setValue( null, [] );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function tearDown(): void {
		// So that the next test registers and prints its own assets.
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );
		( new \ReflectionProperty( Assets::class, 'localized_data' ) )->setValue( null, [] );

		parent::tearDown();
	}

	/**
	 * The logs page loads the dashboard with OneLogs' data, and nothing else does.
	 */
	public function test_scripts_load_on_the_logs_page_only(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );

		foreach ( [ 'index.php', 'plugins.php', Settings_Admin::MENU_SLUG . '_page_' . Settings_Admin::SCREEN_ID ] as $hook ) {
			$this->enqueue( $hook );

			$this->assertFalse( wp_script_is( Assets::LOGS_DASHBOARD_SCRIPT_HANDLE ), $hook );
			$this->assertFalse( wp_style_is( Assets::LOGS_DASHBOARD_SCRIPT_HANDLE ), $hook );
		}

		$this->enqueue( Admin::LOGS_HOOK );

		$this->assertTrue( wp_script_is( Assets::LOGS_DASHBOARD_SCRIPT_HANDLE ) );
		$this->assertTrue( wp_style_is( Assets::LOGS_DASHBOARD_SCRIPT_HANDLE ) );
		$this->assertStringContainsString( 'var OneLogsData = {', $this->get_page_data() );
	}

	/**
	 * Screens outside of OneLogs get none of its scripts and styles on a site that is set up.
	 */
	public function test_other_screens_load_no_assets(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );

		( new Assets() )->register_hooks();
		( new Admin() )->register_hooks();
		( new Settings_Admin() )->register_hooks();
		do_action( 'admin_enqueue_scripts', 'index.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress' own hook.

		$handles = array_merge( wp_scripts()->queue, wp_styles()->queue );

		$this->assertSame( [], array_values( array_filter( $handles, static fn ( string $handle ): bool => str_starts_with( $handle, 'onelogs-' ) ) ) );
	}

	/**
	 * Ensures the screen callback renders the dashboard's mount point.
	 */
	public function test_screen_callback_outputs_expected_html(): void {
		ob_start();
		( new Admin() )->screen_callback();
		$output = (string) ob_get_clean();

		$this->assertStringContainsString( 'id="onelogs-logs-dashboard"', $output );
		$this->assertStringContainsString( 'wrap', $output );
	}

	/**
	 * Registers the assets and runs the logs page's part of `admin_enqueue_scripts`.
	 *
	 * @param string $hook The page hook.
	 */
	private function enqueue( string $hook ): void {
		( new Assets() )->register_assets();
		( new Admin() )->enqueue_scripts( $hook );
	}

	/**
	 * Gets the script that the page prints before the dashboard's.
	 */
	private function get_page_data(): string {
		return (string) wp_scripts()->get_data( Assets::LOGS_DASHBOARD_SCRIPT_HANDLE, 'data' );
	}
}
