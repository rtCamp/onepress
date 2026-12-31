<?php
/**
 * Tests for Brand_Site_Controller on a governing site.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Brand_Site_Controller;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A brand site that disconnects removes itself through the /brand-site route.
 */
#[CoversClass( Brand_Site_Controller::class )]
final class Brand_Site_Controller_GoverningSiteTest extends TestCase {
	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		update_option(
			Settings::OPTION_GOVERNING_SHARED_SITES,
			[
				[
					'id'      => 'brand-1',
					'name'    => 'Brand One',
					'url'     => 'https://brand-one.example.org',
					'api_key' => 'brand-one-key',
				],
				[
					'id'      => 'brand-2',
					'name'    => 'Brand Two',
					'url'     => 'https://brand-two.example.org',
					'api_key' => 'brand-two-key',
				],
			]
		);

		( new Brand_Site_Controller() )->register_hooks();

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
	 * A brand site presenting its own key removes itself, and only itself.
	 */
	public function test_brand_site_removes_itself(): void {
		$this->assertSame( 200, $this->remove_brand_one( 'brand-one-key' )->get_status() );
		$this->assertSame( [ 'https://brand-two.example.org/' ], array_keys( Settings::get_shared_sites() ) );
	}

	/**
	 * No one else can remove it, not even an admin of the governing site.
	 *
	 * @param ?string $token  The token header, if any.
	 * @param bool    $admin  Whether a OneAccess admin sends the request.
	 * @param int     $status The expected status.
	 */
	#[DataProvider( 'rejected_removal_provider' )]
	public function test_rejects_a_removal_without_the_brand_key( ?string $token, bool $admin, int $status ): void {
		if ( $admin ) {
			$user = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
			$this->assertInstanceOf( \WP_User::class, $user );
			$user->add_cap( 'oneaccess_manage_settings' );
			wp_set_current_user( $user->ID );
		}

		$this->assertSame( $status, $this->remove_brand_one( $token )->get_status() );
		$this->assertCount( 2, Settings::get_shared_sites() );
	}

	/**
	 * Provides removal requests a governing site rejects.
	 *
	 * @return array<string,array{?string,bool,int}>
	 */
	public static function rejected_removal_provider(): array {
		return [
			'wrong key'                 => [ 'wrong-key', false, 401 ],
			'another brand site\'s key' => [ 'brand-two-key', false, 401 ],
			'an admin without a key'    => [ null, true, 403 ],
		];
	}

	/**
	 * Asks this governing site to remove Brand One, as Brand One.
	 *
	 * @param ?string $token The token header, if any.
	 */
	private function remove_brand_one( ?string $token ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'DELETE', '/oneaccess/v1/brand-site' );
		$request->set_header( 'X-OneAccess-Site-URL', 'https://brand-one.example.org' );

		if ( null !== $token ) {
			$request->set_header( 'X-OneAccess-Token', $token );
		}

		return rest_do_request( $request );
	}
}
