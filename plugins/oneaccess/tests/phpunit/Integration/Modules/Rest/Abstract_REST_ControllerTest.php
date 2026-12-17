<?php
/**
 * Tests for Abstract_REST_Controller.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Abstract_REST_Controller;
use OneAccess\Modules\Rest\Basic_Options_Controller;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The framework's site-to-site checks, fed by OneAccess's settings.
 */
#[CoversClass( Abstract_REST_Controller::class )]
final class Abstract_REST_ControllerTest extends TestCase {
	/**
	 * A governing site accepts a request from one of its brand sites, signed with that brand's key.
	 */
	public function test_is_brand_request_matches_a_stored_brand_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		update_option(
			Settings::OPTION_GOVERNING_SHARED_SITES,
			[
				[
					'id'      => 'brand-1',
					'name'    => 'Brand',
					'url'     => 'https://brand.example.org',
					'api_key' => 'brand-key',
				],
			]
		);

		$controller = new Basic_Options_Controller();

		$this->assertTrue( $controller->is_brand_request( $this->request( 'https://brand.example.org', 'brand-key' ) ) );
		$this->assertFalse( $controller->is_brand_request( $this->request( 'https://brand.example.org', 'other-key' ) ) );
		$this->assertFalse( $controller->is_brand_request( $this->request( 'https://other.example.org', 'brand-key' ) ) );

		// The URL is normalized before it's matched.
		$this->assertTrue( $controller->is_brand_request( $this->request( 'https://brand.example.org/', 'brand-key' ) ) );

		// Both headers are needed.
		$this->assertFalse( $controller->is_brand_request( $this->request( null, 'brand-key' ) ) );
		$this->assertFalse( $controller->is_brand_request( $this->request( 'https://brand.example.org', null ) ) );
	}

	/**
	 * A brand site accepts a request from its governing site, signed with the brand's own key.
	 */
	public function test_is_governing_request_matches_the_parent_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		update_option( Settings::OPTION_CONSUMER_PARENT_SITE_URL, 'https://governing.example.org' );
		$api_key = Settings::get_api_key();

		$controller = new Basic_Options_Controller();

		$this->assertTrue( $controller->is_governing_request( $this->request( 'https://governing.example.org', $api_key ) ) );
		$this->assertFalse( $controller->is_governing_request( $this->request( 'https://other.example.org', $api_key ) ) );
		$this->assertFalse( $controller->is_brand_request( $this->request( 'https://governing.example.org', $api_key ) ) );
	}

	/**
	 * On a brand site, the routes for its governing site take only signed requests from it.
	 */
	public function test_check_api_permissions_on_a_brand_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		update_option( Settings::OPTION_CONSUMER_PARENT_SITE_URL, 'https://governing.example.org' );
		$api_key = Settings::get_api_key();

		$controller = new Basic_Options_Controller();

		$this->assertTrue( $controller->check_api_permissions( $this->request( 'https://governing.example.org/', $api_key ) ) );
		$this->assertFalse( $controller->check_api_permissions( $this->request( 'https://governing.example.org', 'wrong-key' ) ) );
		$this->assertFalse( $controller->check_api_permissions( $this->request( null, $api_key ) ) );

		// The Origin and User-Agent headers no longer identify the governing site.
		$request = $this->request( null, $api_key );
		$request->set_header( 'Origin', 'https://governing.example.org' );
		$request->set_header( 'User-Agent', 'WordPress; https://governing.example.org' );
		$this->assertFalse( $controller->check_api_permissions( $request ) );

		// Nor does a request from the brand site itself.
		$request->set_header( 'Origin', home_url() );
		$this->assertFalse( $controller->check_api_permissions( $request ) );
	}

	/**
	 * On a governing site, the same routes are for its OneAccess admins.
	 */
	public function test_check_api_permissions_on_a_governing_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		$controller = new Basic_Options_Controller();
		$request    = $this->request( 'https://governing.example.org', 'any-key' );

		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertFalse( $controller->check_api_permissions( $request ) );

		wp_get_current_user()->add_cap( 'oneaccess_manage_settings' );
		$this->assertTrue( $controller->check_api_permissions( $request ) );
	}

	/**
	 * Builds a request signed with OneAccess's headers.
	 *
	 * @param ?string $site_url The URL of the site sending the request, if any.
	 * @param ?string $token    The API key it sends, if any.
	 *
	 * @return \WP_REST_Request<array<string,mixed>>
	 */
	private function request( ?string $site_url, ?string $token ): \WP_REST_Request {
		$request = new \WP_REST_Request( 'GET', '/' . Abstract_REST_Controller::NAMESPACE . '/health-check' );

		if ( null !== $site_url ) {
			$request->set_header( 'X-OneAccess-Site-URL', $site_url );
		}

		if ( null !== $token ) {
			$request->set_header( 'X-OneAccess-Token', $token );
		}

		return $request;
	}
}
