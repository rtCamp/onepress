<?php
/**
 * Tests for Governing_Site_Controller.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Governing_Site_Controller;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The user routes a governing site calls on its brand sites.
 */
#[CoversClass( Governing_Site_Controller::class )]
final class Governing_Site_ControllerTest extends TestCase {
	/**
	 * Deleting a user goes by email, even when another user's login matches the username sent.
	 */
	public function test_delete_user_matches_on_email(): void {
		$same_login = self::factory()->user->create(
			[
				'user_login' => 'jane',
				'user_email' => 'jane@other.example.org',
			]
		);
		$same_email = self::factory()->user->create(
			[
				'user_login' => 'jdoe',
				'user_email' => 'jane@example.org',
			]
		);

		$request = new \WP_REST_Request( 'DELETE', '/oneaccess/v1/delete-user' );
		$request->set_param( 'username', 'jane' );
		$request->set_param( 'email', 'jane@example.org' );

		$response = ( new Governing_Site_Controller() )->delete_user( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertFalse( get_user_by( 'id', $same_email ) );
		$this->assertInstanceOf( \WP_User::class, get_user_by( 'id', $same_login ) );
	}
}
