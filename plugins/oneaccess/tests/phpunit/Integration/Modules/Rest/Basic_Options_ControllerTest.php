<?php
/**
 * Tests for connecting a brand site to its governing site, and disconnecting it.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Basic_Options_Controller;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * A governing site's admin connects and disconnects a brand site through the governing site.
 */
#[CoversClass( Basic_Options_Controller::class )]
final class Basic_Options_ControllerTest extends TestCase {
	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		( new Basic_Options_Controller() )->register_hooks();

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
	 * A governing site's admin connects a brand site through the governing site, which signs the request.
	 */
	public function test_connect_brand_site_connects_through_this_site(): void {
		$this->set_up_governing_admin();
		$sent = $this->answer_brand_site( 200 );

		$response = $this->connect_brand_site();

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['success'] );
		$this->assertCount( 1, $sent->requests );
		[ $url, $args ] = $sent->requests[0];
		$this->assertSame( 'https://brand.example.org/wp-json/oneaccess/v1/governing-site', $url );
		$this->assertSame( 'brand-key', $args['headers']['X-OneAccess-Token'] );
		$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
	}

	/**
	 * The admin learns when the brand site belongs to another governing site.
	 */
	public function test_connect_brand_site_reports_another_governing_site(): void {
		$this->set_up_governing_admin();
		$this->answer_brand_site( 409 );

		$response = $this->connect_brand_site();

		$this->assertSame( 409, $response->get_status() );
		$this->assertSame( 'oneaccess_already_connected', $response->get_data()['code'] );
	}

	/**
	 * Only a governing site's OneAccess admins can connect brand sites.
	 */
	public function test_connect_brand_site_needs_a_governing_site_admin(): void {
		$sent = $this->answer_brand_site( 200 );

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertSame( 403, $this->connect_brand_site()->get_status() );

		$this->set_up_governing_admin();
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		$this->assertSame( 403, $this->connect_brand_site()->get_status() );

		$this->assertSame( [], $sent->requests );
	}

	/**
	 * A governing site's admin disconnects a brand site through the governing site, which signs the request.
	 */
	public function test_disconnect_brand_site_disconnects_through_this_site(): void {
		$this->set_up_governing_admin();
		$sent = $this->answer_brand_site( 200 );

		$response = $this->brand_site_request( '/disconnect-brand-site' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['success'] );
		$this->assertCount( 1, $sent->requests );
		[ $url, $args ] = $sent->requests[0];
		$this->assertSame( 'https://brand.example.org/wp-json/oneaccess/v1/governing-site', $url );
		$this->assertSame( 'DELETE', $args['method'] );
		$this->assertSame( 'brand-key', $args['headers']['X-OneAccess-Token'] );
		$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
	}

	/**
	 * The admin learns when the brand site couldn't be disconnected.
	 */
	public function test_disconnect_brand_site_reports_a_failure(): void {
		$this->set_up_governing_admin();
		$this->answer_brand_site( 401 );

		$response = $this->brand_site_request( '/disconnect-brand-site' );

		$this->assertSame( 502, $response->get_status() );
		$this->assertSame( 'oneaccess_disconnect_failed', $response->get_data()['code'] );
	}

	/**
	 * Only a governing site's OneAccess admins can disconnect brand sites.
	 */
	public function test_disconnect_brand_site_needs_a_governing_site_admin(): void {
		$sent = $this->answer_brand_site( 200 );

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertSame( 403, $this->brand_site_request( '/disconnect-brand-site' )->get_status() );

		$this->set_up_governing_admin();
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		$this->assertSame( 403, $this->brand_site_request( '/disconnect-brand-site' )->get_status() );

		$this->assertSame( [], $sent->requests );
	}

	/**
	 * Makes this a governing site, and logs in one of its OneAccess admins.
	 */
	private function set_up_governing_admin(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );

		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( $admin->ID );
	}

	/**
	 * Answers every outgoing request as the brand site, and records them.
	 *
	 * @param int $code The brand site's status code.
	 *
	 * @return object{requests: array<array{string,array<string,mixed>}>} The recorded requests.
	 */
	private function answer_brand_site( int $code ): object {
		$sent = new class() {
			/**
			 * The requests, as [ URL, arguments ] pairs.
			 *
			 * @var array<array{string,array<string,mixed>}>
			 */
			public array $requests = [];
		};

		add_filter(
			'pre_http_request',
			static function ( $pre, array $args, string $url ) use ( $sent, $code ): array {
				$sent->requests[] = [ $url, $args ];

				return [
					'response' => [
						'code'    => $code,
						'message' => '',
					],
					'body'     => '{}',
					'headers'  => [],
					'cookies'  => [],
				];
			},
			10,
			3
		);

		return $sent;
	}

	/**
	 * Asks this governing site to connect the test brand site.
	 */
	private function connect_brand_site(): \WP_REST_Response {
		return $this->brand_site_request( '/connect-brand-site' );
	}

	/**
	 * Asks this governing site to send a request about the test brand site.
	 *
	 * @param string $route The route, relative to the OneAccess namespace.
	 */
	private function brand_site_request( string $route ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'POST', '/oneaccess/v1' . $route );
		$request->set_param( 'url', 'https://brand.example.org' );
		$request->set_param( 'api_key', 'brand-key' );

		return rest_do_request( $request );
	}
}
