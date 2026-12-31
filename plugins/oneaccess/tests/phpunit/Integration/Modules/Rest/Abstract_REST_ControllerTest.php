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
	 * Builds a request signed with OneAccess's headers.
	 *
	 * @param string $site_url The URL of the site sending the request.
	 * @param string $token    The API key it sends.
	 *
	 * @return \WP_REST_Request<array<string,mixed>>
	 */
	private function request( string $site_url, string $token ): \WP_REST_Request {
		$request = new \WP_REST_Request( 'GET', '/' . Abstract_REST_Controller::NAMESPACE . '/health-check' );
		$request->set_header( 'X-OneAccess-Site-URL', $site_url );
		$request->set_header( 'X-OneAccess-Token', $token );

		return $request;
	}
}
