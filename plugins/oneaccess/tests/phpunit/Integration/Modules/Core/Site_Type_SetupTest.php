<?php
/**
 * Tests for choosing the site type from the settings screen.
 *
 * @package OneAccess\Tests\Integration\Modules\Core
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Core;

use OneAccess\Modules\Core\Site_Type_Setup;
use OneAccess\Modules\Core\User_Roles;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The admin who chooses the site type through /wp/v2/settings gets the OneAccess role for it.
 */
#[CoversClass( Site_Type_Setup::class )]
#[CoversClass( Settings::class )]
final class Site_Type_SetupTest extends TestCase {
	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$this->assertIsInt( $admin_id );
		if ( is_multisite() ) {
			grant_super_admin( $admin_id );
		}
		wp_set_current_user( $admin_id );

		// The settings and the setup, as the plugin registers them.
		( new Settings() )->register_hooks();
		( new Site_Type_Setup() )->register_hooks();

		global $wp_rest_server;
		$wp_rest_server = null;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function tearDown(): void {
		global $wp_rest_server;
		$wp_rest_server = null;

		parent::tearDown();
	}

	/**
	 * The first choice gives the admin the role for it, and with it the OneAccess settings.
	 *
	 * @param string $site_type The site type.
	 * @param string $role      The role it grants.
	 */
	#[DataProvider( 'site_type_provider' )]
	public function test_first_site_type_grants_its_role( string $site_type, string $role ): void {
		$this->assertFalse( current_user_can( 'oneaccess_manage_settings' ) );

		$response = $this->save_site_type( $site_type );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $site_type, Settings::get_site_type() );
		$this->assertContains( $role, wp_get_current_user()->roles );
		$this->assertTrue( current_user_can( 'oneaccess_manage_settings' ) );
	}

	/**
	 * Provides the site types and the roles they grant.
	 *
	 * @return array<string,array{string,string}>
	 */
	public static function site_type_provider(): array {
		return [
			'governing site' => [ Settings::SITE_TYPE_GOVERNING, User_Roles::NETWORK_ADMIN ],
			'brand site'     => [ Settings::SITE_TYPE_CONSUMER, User_Roles::BRAND_ADMIN ],
		];
	}

	/**
	 * The site type can't change once it's set, so the admin keeps the role they have.
	 */
	public function test_site_type_cannot_change_once_set(): void {
		$this->save_site_type( Settings::SITE_TYPE_GOVERNING );
		$this->save_site_type( Settings::SITE_TYPE_CONSUMER );

		$this->assertSame( Settings::SITE_TYPE_GOVERNING, Settings::get_site_type() );
		$this->assertNotContains( User_Roles::BRAND_ADMIN, wp_get_current_user()->roles );
	}

	/**
	 * Setting the site type outside the settings screen grants no role.
	 */
	public function test_site_type_saved_directly_grants_no_role(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );

		$this->assertNotContains( User_Roles::NETWORK_ADMIN, wp_get_current_user()->roles );
	}

	/**
	 * Saving over an empty site type counts as the first choice.
	 */
	public function test_site_type_saved_over_an_empty_one_grants_its_role(): void {
		add_option( Settings::OPTION_SITE_TYPE, '' );

		$this->save_site_type( Settings::SITE_TYPE_CONSUMER );

		$this->assertContains( User_Roles::BRAND_ADMIN, wp_get_current_user()->roles );
	}

	/**
	 * A settings save without the site type leaves a later direct save of it alone.
	 */
	public function test_other_settings_requests_grant_no_role(): void {
		$request = new \WP_REST_Request( 'POST', '/wp/v2/settings' );
		$request->set_body_params( [ 'blogname' => 'Renamed' ] );
		rest_do_request( $request );

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );

		$this->assertNotContains( User_Roles::NETWORK_ADMIN, wp_get_current_user()->roles );
	}

	/**
	 * Saves the site type as the settings screen does.
	 *
	 * @param string $site_type The site type.
	 */
	private function save_site_type( string $site_type ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'POST', '/wp/v2/settings' );
		$request->set_body_params( [ Settings::OPTION_SITE_TYPE => $site_type ] );

		return rest_do_request( $request );
	}
}
