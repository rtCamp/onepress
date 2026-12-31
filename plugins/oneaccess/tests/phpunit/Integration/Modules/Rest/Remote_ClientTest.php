<?php
/**
 * Tests for Remote_Client.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Remote_Client;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The requests OneAccess sends to other sites.
 */
#[CoversClass( Remote_Client::class )]
final class Remote_ClientTest extends TestCase {
	/**
	 * The requests sent, as [ URL, arguments ] pairs.
	 *
	 * @var array<array{string,array<string,mixed>}>
	 */
	private array $sent = [];

	/**
	 * The answer the other site gives.
	 *
	 * @var array<string,mixed>|\WP_Error
	 */
	private array|\WP_Error $answer;

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->answer = self::answer( 200 );
		add_filter(
			'pre_http_request',
			function ( $pre, array $args, string $url ) {
				$this->sent[] = [ $url, $args ];
				return $this->answer;
			},
			10,
			3
		);
	}

	/**
	 * A request is signed with the other site's key and this site's normalized URL, and keeps the caller's arguments.
	 */
	public function test_request_signs_with_the_key_and_this_site_url(): void {
		Remote_Client::request(
			'https://brand.example.org/',
			'delete-user',
			'brand-key',
			[
				'method'  => 'DELETE',
				'headers' => [ 'Content-Type' => 'application/json' ],
			]
		);

		$this->assertCount( 1, $this->sent );
		[ $url, $args ] = $this->sent[0];

		$this->assertSame( 'https://brand.example.org/wp-json/oneaccess/v1/delete-user', $url );
		$this->assertSame( 'DELETE', $args['method'] );
		$this->assertSame(
			[
				'Content-Type'         => 'application/json',
				'X-OneAccess-Token'    => 'brand-key',
				'X-OneAccess-Site-URL' => Utils::get_current_site_url(),
			],
			$args['headers']
		);
		$this->assertStringEndsWith( '/', $args['headers']['X-OneAccess-Site-URL'] );
	}

	/**
	 * A request can't be signed without the other site's URL and key, so it isn't sent.
	 *
	 * @param string $site_url The other site's URL.
	 * @param string $api_key  Its API key.
	 */
	#[DataProvider( 'missing_site_data_provider' )]
	public function test_request_without_url_or_key_is_not_sent( string $site_url, string $api_key ): void {
		$response = Remote_Client::request( $site_url, 'delete-user', $api_key );

		$this->assertWPError( $response );
		$this->assertSame( 'oneaccess_missing_site_data', $response->get_error_code() );
		$this->assertSame( [], $this->sent );
	}

	/**
	 * Provides requests missing the URL or the key.
	 *
	 * @return array<string,array{string,string}>
	 */
	public static function missing_site_data_provider(): array {
		return [
			'no URL' => [ '', 'brand-key' ],
			'no key' => [ 'https://brand.example.org', '' ],
		];
	}

	/**
	 * Connecting a brand site posts to its governing-site route.
	 */
	public function test_connect_brand_site_posts_to_the_brand_site(): void {
		$this->assertTrue( Remote_Client::connect_brand_site( 'https://brand.example.org', 'brand-key' ) );

		[ $url, $args ] = $this->sent[0];
		$this->assertSame( 'https://brand.example.org/wp-json/oneaccess/v1/governing-site', $url );
		$this->assertSame( 'POST', $args['method'] );
		$this->assertSame( 'brand-key', $args['headers']['X-OneAccess-Token'] );
	}

	/**
	 * The brand site's answer becomes an error the admin can act on.
	 *
	 * @param int    $code             The brand site's status code, or 0 if it can't be reached.
	 * @param string $error_code       The error.
	 * @param int    $status           The error's status.
	 * @param string $expected_message Part of the message shown to the admin.
	 */
	#[DataProvider( 'connect_error_provider' )]
	public function test_connect_brand_site_reports_why_it_failed(
		int $code,
		string $error_code,
		int $status,
		string $expected_message
	): void {
		$this->answer = 0 === $code ? new \WP_Error( 'http_request_failed', 'cURL error 6' ) : self::answer( $code );

		$result = Remote_Client::connect_brand_site( 'https://brand.example.org', 'brand-key' );

		$this->assertWPError( $result );
		$this->assertSame( $error_code, $result->get_error_code() );
		$this->assertSame( $status, $result->get_error_data()['status'] ?? null );

		$this->assertStringContainsString( $expected_message, $result->get_error_message() );
	}

	/**
	 * Provides the brand site's answers and the errors they become.
	 *
	 * @return array<string,array{int,string,int,string}>
	 */
	public static function connect_error_provider(): array {
		return [
			'wrong key'            => [ 401, 'oneaccess_bad_key', 400, 'rejected this API key' ],
			'forbidden'            => [ 403, 'oneaccess_bad_key', 400, 'rejected this API key' ],
			'other governing site' => [
				409,
				'oneaccess_already_connected',
				409,
				'already connected to a different governing site',
			],
			'server error'         => [ 500, 'oneaccess_remote_server_error', 502, 'HTTP 500 error' ],
			'unexpected response'  => [ 404, 'oneaccess_unexpected_response', 502, 'unexpected HTTP 404 response' ],
			'unreachable'          => [ 0, 'oneaccess_brand_site_unreachable', 502, 'Could not reach the brand site' ],
		];
	}

	/**
	 * Disconnecting a brand site deletes its governing site, signed like any other request.
	 */
	public function test_disconnect_brand_site_deletes_its_governing_site(): void {
		$this->assertTrue( Remote_Client::disconnect_brand_site( 'https://brand.example.org', 'brand-key' ) );

		[ $url, $args ] = $this->sent[0];
		$this->assertSame( 'https://brand.example.org/wp-json/oneaccess/v1/governing-site', $url );
		$this->assertSame( 'DELETE', $args['method'] );
		$this->assertSame( 'brand-key', $args['headers']['X-OneAccess-Token'] );
		$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
	}

	/**
	 * Any other answer means the brand site may still be connected.
	 *
	 * @param int $code The brand site's status code, or 0 if it can't be reached.
	 */
	#[DataProvider( 'disconnect_error_provider' )]
	public function test_disconnect_brand_site_reports_a_failure( int $code ): void {
		$this->answer = 0 === $code ? new \WP_Error( 'http_request_failed', 'cURL error 6' ) : self::answer( $code );

		$result = Remote_Client::disconnect_brand_site( 'https://brand.example.org', 'brand-key' );

		$this->assertWPError( $result );
		$this->assertSame( 'oneaccess_disconnect_failed', $result->get_error_code() );
		$this->assertSame( 502, $result->get_error_data()['status'] ?? null );
	}

	/**
	 * Provides the brand site's failed answers.
	 *
	 * @return array<string,array{int}>
	 */
	public static function disconnect_error_provider(): array {
		return [
			'wrong key or governing site' => [ 401 ],
			'server error'                => [ 500 ],
			'unreachable'                 => [ 0 ],
		];
	}

	/**
	 * A brand site asks its governing site to remove it, signed with its own key.
	 */
	public function test_deregister_from_governing_site_sends_authenticated_delete(): void {
		$api_key = $this->set_up_brand_site();

		$this->assertTrue( Remote_Client::deregister_from_governing_site() );

		$this->assertCount( 1, $this->sent );
		[ $url, $args ] = $this->sent[0];
		$this->assertSame( 'https://governing.example.org/wp-json/oneaccess/v1/brand-site', $url );
		$this->assertSame( 'DELETE', $args['method'] );
		$this->assertSame( $api_key, $args['headers']['X-OneAccess-Token'] );
		$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
	}

	/**
	 * Any other answer means the governing site may still list the brand site.
	 *
	 * @param int    $code       The governing site's status code, or 0 if it can't be reached.
	 * @param string $error_code The error.
	 */
	#[DataProvider( 'deregister_error_provider' )]
	public function test_deregister_from_governing_site_reports_why_it_failed( int $code, string $error_code ): void {
		$this->set_up_brand_site();
		$this->answer = 0 === $code ? new \WP_Error( 'http_request_failed', 'cURL error 7' ) : self::answer( $code );

		$result = Remote_Client::deregister_from_governing_site();

		$this->assertWPError( $result );
		$this->assertSame( $error_code, $result->get_error_code() );
	}

	/**
	 * Provides the governing site's failed answers and the errors they become.
	 *
	 * @return array<string,array{int,string}>
	 */
	public static function deregister_error_provider(): array {
		return [
			'wrong key'    => [ 401, 'oneaccess_unrecognized_site' ],
			'forbidden'    => [ 403, 'oneaccess_unrecognized_site' ],
			'server error' => [ 500, 'oneaccess_rest_failed_to_connect' ],
			'unreachable'  => [ 0, 'http_request_failed' ],
		];
	}

	/**
	 * Only a connected brand site has a governing site to ask.
	 */
	public function test_deregister_from_governing_site_needs_a_connected_brand_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		$not_a_brand_site = Remote_Client::deregister_from_governing_site();
		$this->assertWPError( $not_a_brand_site );
		$this->assertSame( 'oneaccess_unauthorized_site', $not_a_brand_site->get_error_code() );

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		$not_connected = Remote_Client::deregister_from_governing_site();
		$this->assertWPError( $not_connected );
		$this->assertSame( 'oneaccess_no_parent', $not_connected->get_error_code() );

		$this->assertSame( [], $this->sent );
	}

	/**
	 * Makes this a brand site connected to a governing site.
	 *
	 * @return string The brand site's API key.
	 */
	private function set_up_brand_site(): string {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		update_option( Settings::OPTION_CONSUMER_PARENT_SITE_URL, 'https://governing.example.org' );

		return Settings::get_api_key();
	}

	/**
	 * Builds an HTTP response.
	 *
	 * @param int $code The status code.
	 *
	 * @return array<string,mixed>
	 */
	private static function answer( int $code ): array {
		return [
			'response' => [
				'code'    => $code,
				'message' => '',
			],
			'body'     => '{}',
			'headers'  => [],
			'cookies'  => [],
		];
	}
}
