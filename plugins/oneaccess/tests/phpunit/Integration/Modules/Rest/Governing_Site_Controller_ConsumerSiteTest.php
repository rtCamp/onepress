<?php
/**
 * Tests for Governing_Site_Controller on a brand (consumer) site.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Governing_Site_Controller;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A governing site connects a brand site through the brand's /governing-site route, signed with the brand's key and its own URL.
 */
#[CoversClass( Governing_Site_Controller::class )]
final class Governing_Site_Controller_ConsumerSiteTest extends TestCase {
	/**
	 * The governing site's URL.
	 */
	private const GOVERNING_URL = 'https://governing.example.org';

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		( new Governing_Site_Controller() )->register_hooks();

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

		$response = $this->serve( 'POST', $api_key, self::GOVERNING_URL );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( self::GOVERNING_URL, Settings::get_parent_site_url() );
	}

	/**
	 * Its own governing site can connect again, whichever way it writes its URL.
	 */
	public function test_its_governing_site_can_connect_again(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$response = $this->serve( 'POST', $api_key, self::GOVERNING_URL . '/' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( self::GOVERNING_URL, Settings::get_parent_site_url() );
	}

	/**
	 * A brand site connected to another governing site isn't repointed.
	 */
	public function test_does_not_repoint_a_connected_brand_site(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );

		$response = $this->serve( 'POST', $api_key, 'https://other.example.org' );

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

		$response = $this->serve( 'POST', $token ?? $api_key, $site_url );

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

		$response = $this->serve( 'POST', Settings::get_api_key(), self::GOVERNING_URL );

		$this->assertSame( 404, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
	}

	/**
	 * Its governing site can disconnect the brand site, and isn't told about it in turn.
	 */
	public function test_its_governing_site_can_disconnect_it(): void {
		$api_key = $this->set_up_brand_site( self::GOVERNING_URL );
		$sent    = $this->answer_requests( 200 );

		$response = $this->serve( 'DELETE', $api_key, self::GOVERNING_URL . '/' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertNull( Settings::get_parent_site_url() );
		$this->assertSame( [], $sent->requests );
	}

	/**
	 * Only the authenticated governing site can repeat a disconnect after the brand is already disconnected.
	 */
	public function test_its_governing_site_can_disconnect_it_when_already_disconnected(): void {
		$api_key  = $this->set_up_brand_site();
		$rejected = $this->serve( 'DELETE', 'wrong-key', self::GOVERNING_URL );
		$this->assertSame( 401, $rejected->get_status() );

		$response = $this->serve( 'DELETE', $api_key, self::GOVERNING_URL );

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

		$response = $this->serve( 'DELETE', '' === $token ? $api_key : $token, $site_url );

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
	 * When the brand site's admin disconnects it, the governing site is told. If that fails, it's still disconnected here and the admin learns what's left to do.
	 *
	 * @param int    $code             The governing site's status code, or 0 if it can't be reached.
	 * @param bool   $notified         Whether the governing site was notified.
	 * @param string $expected_message Part of the message shown to the admin.
	 */
	#[DataProvider( 'governing_site_answer_provider' )]
	public function test_brand_site_admin_disconnects_it_and_the_governing_site_is_told( int $code, bool $notified, string $expected_message ): void {
		$this->set_up_brand_site( self::GOVERNING_URL );
		$sent  = $this->answer_requests( $code );
		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( $admin->ID );

		$response = rest_do_request( new \WP_REST_Request( 'DELETE', '/oneaccess/v1/governing-site' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $notified, $response->get_data()['governing_site_notified'] );
		$this->assertStringContainsString( $expected_message, $response->get_data()['message'] );
		$this->assertNull( Settings::get_parent_site_url() );
		$this->assertCount( 1, $sent->requests );
		[ $url, $args ] = $sent->requests[0];
		$this->assertSame( self::GOVERNING_URL . '/wp-json/oneaccess/v1/brand-site', $url );
		$this->assertSame( 'DELETE', $args['method'] );
	}

	/**
	 * Provides the governing site's answers to a brand site that disconnects.
	 *
	 * @return array<string,array{int,bool,string}>
	 */
	public static function governing_site_answer_provider(): array {
		return [
			'removed it'            => [ 200, true, 'removed successfully' ],
			'does not recognize it' => [ 401, false, 'did not recognize it' ],
			'server error'          => [ 500, false, 'could not be notified' ],
			'unreachable'           => [ 0, false, 'could not be notified' ],
		];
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
	 * Answers every outgoing request, and records them.
	 *
	 * @param int $code The status code, or 0 if the other site can't be reached.
	 *
	 * @return object{requests: array<array{string,array<string,mixed>}>} The recorded requests.
	 */
	private function answer_requests( int $code ): object {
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
			static function ( $pre, array $args, string $url ) use ( $sent, $code ): array|\WP_Error {
				$sent->requests[] = [ $url, $args ];

				if ( 0 === $code ) {
					return new \WP_Error( 'http_request_failed', 'cURL error 7' );
				}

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
	 * Sends a `/governing-site` request signed with OneAccess's headers.
	 *
	 * @param string  $method   The method.
	 * @param string  $token    The token header.
	 * @param ?string $site_url The site URL header, if any.
	 */
	private function serve( string $method, string $token, ?string $site_url ): \WP_REST_Response {
		$request = new \WP_REST_Request( $method, '/oneaccess/v1/governing-site' );
		$request->set_header( 'X-OneAccess-Token', $token );

		if ( null !== $site_url ) {
			$request->set_header( 'X-OneAccess-Site-URL', $site_url );
		}

		return rest_do_request( $request );
	}
}
