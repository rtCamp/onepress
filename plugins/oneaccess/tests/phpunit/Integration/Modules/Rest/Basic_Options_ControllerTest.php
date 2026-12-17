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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A governing site connects a brand site through the brand's /governing-site route, signed with the brand's key and its own URL.
 */
#[CoversClass( Basic_Options_Controller::class )]
final class Basic_Options_ControllerTest extends TestCase {
	/**
	 * The governing site's URL.
	 */
	private const GOVERNING_URL = 'https://governing.example.org';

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
	 * An unconnected brand site connects to the governing site holding its key.
	 */
	public function test_connects_an_unconnected_brand_site(): void {
		$api_key = $this->set_up_brand_site();

		$response = $this->serve( 'POST', '/governing-site', $api_key, self::GOVERNING_URL );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( self::GOVERNING_URL, Settings::get_parent_site_url() );
	}

	/**
	 * Its own governing site can connect again, whichever way it writes its URL.
	 */
	public function test_its_governing_site_can_connect_again(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$response = $this->serve( 'POST', '/governing-site', $api_key, self::GOVERNING_URL . '/' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( self::GOVERNING_URL, Settings::get_parent_site_url() );
	}

	/**
	 * A brand site connected to another governing site isn't repointed.
	 */
	public function test_does_not_repoint_a_connected_brand_site(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$response = $this->serve( 'POST', '/governing-site', $api_key, 'https://other.example.org' );

		$this->assertSame( 409, $response->get_status() );
		$this->assertSame( 'oneaccess_already_connected', $response->get_data()['code'] );
		$this->assertSame( self::GOVERNING_URL, Settings::get_parent_site_url() );
	}

	/**
	 * A request without the brand's key or a valid site URL doesn't connect it.
	 *
	 * @param ?string $token    The token header, or null for the brand's key.
	 * @param ?string $site_url The site URL header.
	 */
	#[DataProvider( 'rejected_connection_provider' )]
	public function test_rejects_a_connection_without_the_key_and_site_url( ?string $token, ?string $site_url ): void {
		$api_key = $this->set_up_brand_site();

		$response = $this->serve( 'POST', '/governing-site', $token ?? $api_key, $site_url );

		$this->assertSame( 401, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * Provides connection requests a brand site rejects.
	 *
	 * @return array<string,array{?string,?string}>
	 */
	public static function rejected_connection_provider(): array {
		return [
			'wrong key'        => [ 'wrong-key', self::GOVERNING_URL ],
			'no key'           => [ '', self::GOVERNING_URL ],
			'no site URL'      => [ null, null ],
			'invalid site URL' => [ null, 'javascript:alert(1)' ],
		];
	}

	/**
	 * A governing site can't be connected to another governing site.
	 */
	public function test_a_governing_site_cannot_be_connected(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );

		$response = $this->serve( 'POST', '/governing-site', Settings::get_api_key(), self::GOVERNING_URL );

		$this->assertSame( 401, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * A health check never connects the brand site, even with its key.
	 */
	public function test_health_check_does_not_connect_a_brand_site(): void {
		$api_key = $this->set_up_brand_site();

		$response = $this->serve( 'GET', '/health-check', $api_key, self::GOVERNING_URL );

		$this->assertSame( 401, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * The health check answers the connected governing site, and nothing else.
	 */
	public function test_health_check_answers_only_the_governing_site(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$this->assertSame( 200, $this->serve( 'GET', '/health-check', $api_key, self::GOVERNING_URL )->get_status() );
		$this->assertSame( 401, $this->serve( 'GET', '/health-check', $api_key, 'https://other.example.org' )->get_status() );

		// The Origin header no longer identifies the governing site.
		$request = new \WP_REST_Request( 'GET', '/oneaccess/v1/health-check' );
		$request->set_header( 'X-OneAccess-Token', $api_key );
		$request->set_header( 'Origin', self::GOVERNING_URL );
		$this->assertSame( 401, rest_do_request( $request )->get_status() );
	}

	/**
	 * Its governing site can disconnect the brand site.
	 */
	public function test_its_governing_site_can_disconnect_it(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$response = $this->serve( 'DELETE', '/governing-site', $api_key, self::GOVERNING_URL . '/' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * Only the authenticated governing site can repeat a disconnect after the brand is already disconnected.
	 */
	public function test_its_governing_site_can_disconnect_it_when_already_disconnected(): void {
		$api_key  = $this->set_up_brand_site();
		$rejected = $this->serve( 'DELETE', '/governing-site', 'wrong-key', self::GOVERNING_URL );
		$this->assertSame( 401, $rejected->get_status() );

		$response = $this->serve( 'DELETE', '/governing-site', $api_key, self::GOVERNING_URL );

		$this->assertSame( 200, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * Only its governing site, with the brand's key, can disconnect it from outside.
	 *
	 * @param string  $token    The token header, or empty for the brand's key.
	 * @param ?string $site_url The site URL header.
	 */
	#[DataProvider( 'rejected_disconnection_provider' )]
	public function test_rejects_a_disconnection_from_another_site( string $token, ?string $site_url ): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$response = $this->serve( 'DELETE', '/governing-site', '' === $token ? $api_key : $token, $site_url );

		$this->assertSame( 401, $response->get_status() );
		$this->assertSame( self::GOVERNING_URL, Settings::get_parent_site_url() );
	}

	/**
	 * Provides disconnection requests a brand site rejects.
	 *
	 * @return array<string,array{string,?string}>
	 */
	public static function rejected_disconnection_provider(): array {
		return [
			'wrong key'            => [ 'wrong-key', self::GOVERNING_URL ],
			'other governing site' => [ '', 'https://other.example.org' ],
			'no site URL'          => [ '', null ],
		];
	}

	/**
	 * The brand site's OneAccess admins can still disconnect it themselves.
	 */
	public function test_brand_site_admin_can_disconnect_it(): void {
		$this->set_up_brand_site( self::GOVERNING_URL );
		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( $admin->ID );

		$response = rest_do_request( new \WP_REST_Request( 'DELETE', '/oneaccess/v1/governing-site' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * Makes this a brand site.
	 *
	 * @param ?string $governing_site_url The governing site it's connected to, if any.
	 *
	 * @return string The brand site's API key.
	 */
	private function set_up_brand_site( ?string $governing_site_url = null ): string {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );

		if ( null !== $governing_site_url ) {
			update_option( Settings::OPTION_CONSUMER_PARENT_SITE_URL, $governing_site_url );
		}

		return Settings::get_api_key();
	}

	/**
	 * Sends a request signed with OneAccess's headers.
	 *
	 * @param string  $method   The method.
	 * @param string  $route    The route, relative to the OneAccess namespace.
	 * @param string  $token    The token header.
	 * @param ?string $site_url The site URL header, if any.
	 */
	private function serve( string $method, string $route, string $token, ?string $site_url ): \WP_REST_Response {
		$request = new \WP_REST_Request( $method, '/oneaccess/v1' . $route );
		$request->set_header( 'X-OneAccess-Token', $token );

		if ( null !== $site_url ) {
			$request->set_header( 'X-OneAccess-Site-URL', $site_url );
		}

		return rest_do_request( $request );
	}
}
