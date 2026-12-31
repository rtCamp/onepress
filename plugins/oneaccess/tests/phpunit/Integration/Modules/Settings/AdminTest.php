<?php
/**
 * Admin settings screen tests.
 *
 * @package OneAccess\Tests\Integration\Modules\Settings
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Settings;

use OneAccess\Modules\Settings\Admin;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the settings admin screen.
 */
#[CoversClass( Admin::class )]
final class AdminTest extends TestCase {
	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		set_current_screen( 'dashboard' );
	}

	/**
	 * Administrators open the settings page to choose the site type, since no one has the OneAccess roles yet.
	 */
	public function test_settings_capability_is_manage_options_before_setup(): void {
		$this->assertSame( 'manage_options', Admin::get_settings_capability() );
	}

	/**
	 * Once the site type is set, only the OneAccess roles open the settings page.
	 */
	public function test_settings_capability_is_oneaccess_manage_settings_after_setup(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );

		$this->assertSame( 'oneaccess_manage_settings', Admin::get_settings_capability() );
	}

	/**
	 * The setup notice links to the settings page until the site type is set.
	 */
	public function test_render_notices_shows_setup_notice_until_site_type_is_set(): void {
		$output = $this->get_notices();

		$this->assertStringContainsString( 'OneAccess needs to be set up', $output );
		$this->assertStringContainsString( 'admin.php?page=' . Admin::SCREEN_ID, $output );

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );

		$this->assertSame( '', $this->get_notices() );
	}

	/**
	 * Renders the admin notices.
	 */
	private function get_notices(): string {
		ob_start();
		( new Admin() )->render_notices();

		return (string) ob_get_clean();
	}
}
