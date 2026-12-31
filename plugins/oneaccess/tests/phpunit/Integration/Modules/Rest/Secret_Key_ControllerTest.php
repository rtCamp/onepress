<?php
/**
 * Tests for Secret_Key_Controller.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Secret_Key_Controller;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the /secret-key route.
 */
#[CoversClass( Secret_Key_Controller::class )]
final class Secret_Key_ControllerTest extends TestCase {
	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		( new Secret_Key_Controller() )->register_hooks();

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
	 * Only OneAccess admins regenerate the key, and they get the new one back.
	 */
	public function test_regenerates_the_key_for_oneaccess_admins(): void {
		$old_key = Settings::get_api_key();
		$admin   = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		wp_set_current_user( $admin->ID );

		$request = new \WP_REST_Request( 'POST', '/oneaccess/v1/secret-key' );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
		$this->assertSame( $old_key, Settings::get_api_key() );

		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( 0 );
		wp_set_current_user( $admin->ID );
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertNotSame( $old_key, $response->get_data()['secret_key'] );
		$this->assertSame( Settings::get_api_key(), $response->get_data()['secret_key'] );
	}
}
