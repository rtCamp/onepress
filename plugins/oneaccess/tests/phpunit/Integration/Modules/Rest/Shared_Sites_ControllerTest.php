<?php
/**
 * Tests for the /shared-sites routes.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Shared_Sites_Controller;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * A governing site's admin manages its brand sites through the governing site, which connects and disconnects them with the stored keys.
 */
#[CoversClass( Shared_Sites_Controller::class )]
final class Shared_Sites_ControllerTest extends TestCase {
	/**
	 * Brand A, as stored.
	 */
	private const BRAND_A = [
		'id'      => 'brand-a-id',
		'name'    => 'Brand A',
		'url'     => 'https://brand-a.example.org',
		'api_key' => 'brand-a-key',
	];

	/**
	 * Brand A's new URL.
	 */
	private const MOVED_URL = 'https://brand-a-moved.example.org';

	/**
	 * Brand B, which isn't listed yet.
	 */
	private const BRAND_B = [
		'name'    => 'Brand B',
		'url'     => 'https://brand-b.example.org',
		'api_key' => 'brand-b-key',
	];

	/**
	 * The requests sent to brand sites, as "METHOD URL key".
	 *
	 * @var string[]
	 */
	private array $sent = [];

	/**
	 * The status code each brand site answers, by "METHOD URL". Anything else answers 200.
	 *
	 * @var array<string,int>
	 */
	private array $answers = [];

	/**
	 * The last request sent, as [ URL, arguments ].
	 *
	 * @var array{string,array<string,mixed>}
	 */
	private array $last_request;

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		( new Shared_Sites_Controller() )->register_hooks();

		global $wp_rest_server;
		$wp_rest_server = null;

		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		update_option( Settings::OPTION_GOVERNING_SHARED_SITES, [ self::BRAND_A ] );

		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( $admin->ID );

		$this->sent    = [];
		$this->answers = [];
		add_filter( 'pre_http_request', [ $this, 'answer_as_brand_site' ], 10, 3 );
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
	 * A new site is connected with the typed key, then saved, and the answer leaves out every key.
	 */
	public function test_connects_a_new_site_before_saving_it(): void {
		$response = $this->save_sites( [ $this->listed_site(), self::BRAND_B ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ 'POST https://brand-b.example.org governing-site brand-b-key' ], $this->sent );
		$this->assertSame( 'brand-b-key', Settings::get_shared_site_by_url( self::BRAND_B['url'] )['api_key'] ?? null );
		$this->assertSame( 'brand-a-key', Settings::get_shared_site_by_url( self::BRAND_A['url'] )['api_key'] ?? null );

		$sites = $response->get_data()['shared_sites'];
		$this->assertCount( 2, $sites );
		foreach ( $sites as $site ) {
			$this->assertSame( [ 'id', 'name', 'url' ], array_keys( $site ) );
		}
		$this->assertArrayNotHasKey( 'message', $response->get_data() );

		[ , $args ] = $this->last_request;
		$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
	}

	/**
	 * A site the brand site refuses isn't saved.
	 */
	public function test_does_not_save_a_site_that_could_not_be_connected(): void {
		$this->answers['POST https://brand-b.example.org'] = 401;

		$response = $this->save_sites( [ $this->listed_site(), self::BRAND_B ] );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'oneaccess_bad_key', $response->get_data()['code'] );
		$this->assertNull( Settings::get_shared_site_by_url( self::BRAND_B['url'] ) );
	}

	/**
	 * A new site that was connected but couldn't be saved is disconnected again.
	 */
	public function test_disconnects_a_new_site_that_could_not_be_saved(): void {
		$this->fail_saves();

		$response = $this->save_sites( [ $this->listed_site(), self::BRAND_B ] );

		$this->assertSame( 500, $response->get_status() );
		$this->assertSame( 'oneaccess_save_failed', $response->get_data()['code'] );
		$this->assertSame(
			[
				'POST https://brand-b.example.org governing-site brand-b-key',
				'DELETE https://brand-b.example.org governing-site brand-b-key',
			],
			$this->sent
		);
	}

	/**
	 * The admin learns when the new site couldn't be disconnected either.
	 */
	public function test_reports_a_new_site_that_could_not_be_disconnected_after_a_failed_save(): void {
		$this->fail_saves();
		$this->answers['DELETE https://brand-b.example.org'] = 500;

		$response = $this->save_sites( [ $this->listed_site(), self::BRAND_B ] );

		$this->assertSame( 500, $response->get_status() );
		$this->assertStringContainsString( 'did not confirm disconnection', $response->get_data()['message'] );
	}

	/**
	 * A rename keeps the stored key and needs no request to the brand site.
	 */
	public function test_keeps_the_stored_key_of_a_renamed_site(): void {
		$response = $this->save_sites( [ $this->listed_site( [ 'name' => 'Brand A renamed' ] ) ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [], $this->sent );
		$site = Settings::get_shared_site_by_url( self::BRAND_A['url'] );
		$this->assertSame( 'Brand A renamed', $site['name'] ?? null );
		$this->assertSame( 'brand-a-key', $site['api_key'] ?? null );
	}

	/**
	 * A new key for a listed site is checked by connecting with it.
	 */
	public function test_connects_with_a_new_key(): void {
		$response = $this->save_sites( [ $this->listed_site( [ 'api_key' => 'new-key' ] ) ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ 'POST https://brand-a.example.org governing-site new-key' ], $this->sent );
		$this->assertSame( 'new-key', Settings::get_shared_site_by_url( self::BRAND_A['url'] )['api_key'] ?? null );
	}

	/**
	 * A site that only changes its URL's scheme or trailing slash keeps its stored key and isn't disconnected.
	 */
	public function test_treats_a_scheme_change_as_the_same_site(): void {
		$response = $this->save_sites( [ $this->listed_site( [ 'url' => 'http://brand-a.example.org/' ] ) ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ 'POST http://brand-a.example.org governing-site brand-a-key' ], $this->sent );
	}

	/**
	 * A moved site disconnects its old URL before connecting the new one.
	 */
	public function test_disconnects_the_old_url_before_connecting_the_new_one(): void {
		$response = $this->save_sites( [ $this->moved_site() ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			[
				'DELETE https://brand-a.example.org governing-site brand-a-key',
				'POST https://brand-a-moved.example.org governing-site brand-a-key',
			],
			$this->sent
		);
		$this->assertNotNull( Settings::get_shared_site_by_url( self::MOVED_URL ) );
		$this->assertNull( Settings::get_shared_site_by_url( self::BRAND_A['url'] ) );
	}

	/**
	 * A moved site needs its key typed again.
	 */
	public function test_a_moved_site_needs_a_key(): void {
		$response = $this->save_sites( [ $this->listed_site( [ 'url' => self::MOVED_URL ] ) ] );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'oneaccess_missing_api_key', $response->get_data()['code'] );
		$this->assertSame( [], $this->sent );
	}

	/**
	 * A moved site is saved even when its old URL doesn't confirm disconnection, with a warning.
	 */
	public function test_warns_when_the_old_url_could_not_be_disconnected(): void {
		$this->answers['DELETE https://brand-a.example.org'] = 500;

		$response = $this->save_sites( [ $this->moved_site() ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( 'Its previous URL (https://brand-a.example.org/) could not be disconnected.', $response->get_data()['message'] );
		$this->assertNotNull( Settings::get_shared_site_by_url( self::MOVED_URL ) );
	}

	/**
	 * The old URL is connected again when the new one can't be connected.
	 */
	public function test_reconnects_the_old_url_when_the_new_one_could_not_be_connected(): void {
		$this->answers['POST https://brand-a-moved.example.org'] = 401;

		$response = $this->save_sites( [ $this->moved_site() ] );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame(
			[
				'DELETE https://brand-a.example.org governing-site brand-a-key',
				'POST https://brand-a-moved.example.org governing-site brand-a-key',
				'POST https://brand-a.example.org governing-site brand-a-key',
			],
			$this->sent
		);
		$this->assertNotNull( Settings::get_shared_site_by_url( self::BRAND_A['url'] ) );
	}

	/**
	 * When a move can't be saved, the new URL is disconnected and the old one connected again.
	 */
	public function test_undoes_a_move_that_could_not_be_saved(): void {
		$this->fail_saves();

		$response = $this->save_sites( [ $this->moved_site() ] );

		$this->assertSame( 500, $response->get_status() );
		$this->assertSame(
			[
				'DELETE https://brand-a.example.org governing-site brand-a-key',
				'POST https://brand-a-moved.example.org governing-site brand-a-key',
				'DELETE https://brand-a-moved.example.org governing-site brand-a-key',
				'POST https://brand-a.example.org governing-site brand-a-key',
			],
			$this->sent
		);
	}

	/**
	 * The admin learns when the old URL couldn't be connected again.
	 */
	public function test_reports_an_old_url_that_could_not_be_reconnected(): void {
		$this->fail_saves();
		$this->answers['POST https://brand-a.example.org'] = 502;

		$response = $this->save_sites( [ $this->moved_site() ] );

		$this->assertSame( 500, $response->get_status() );
		$this->assertStringContainsString( 'Its previous URL (https://brand-a.example.org/) could not be connected again.', $response->get_data()['message'] );
	}

	/**
	 * A site left out of the list is disconnected once the list is saved.
	 */
	public function test_disconnects_a_site_left_out(): void {
		$this->answers['DELETE https://brand-a.example.org'] = 500;

		$response = $this->save_sites( [ self::BRAND_B ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertContains( 'DELETE https://brand-a.example.org governing-site brand-a-key', $this->sent );
		$this->assertStringContainsString( 'Brand A was removed, but did not confirm disconnection.', $response->get_data()['message'] );
		$this->assertNull( Settings::get_shared_site_by_url( self::BRAND_A['url'] ) );
	}

	/**
	 * Two sites can't share a URL, whatever its scheme.
	 */
	public function test_rejects_duplicate_urls(): void {
		$response = $this->save_sites( [ $this->listed_site(), array_merge( self::BRAND_B, [ 'url' => 'http://brand-a.example.org' ] ) ] );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'oneaccess_duplicate_site_url', $response->get_data()['code'] );
		$this->assertSame( [], $this->sent );
	}

	/**
	 * Removing a site disconnects it with its stored key.
	 */
	public function test_removes_a_site_and_disconnects_it(): void {
		$response = rest_do_request( new \WP_REST_Request( 'DELETE', '/oneaccess/v1/shared-sites/brand-a-id' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['governing_site_notified'] );
		$this->assertSame( [], $response->get_data()['shared_sites'] );
		$this->assertSame( [ 'DELETE https://brand-a.example.org governing-site brand-a-key' ], $this->sent );
		$this->assertSame( [], Settings::get_shared_sites() );
	}

	/**
	 * A site that doesn't confirm disconnection is still removed, with a warning.
	 */
	public function test_removes_a_site_that_did_not_confirm_disconnection(): void {
		$this->answers['DELETE https://brand-a.example.org'] = 401;

		$response = rest_do_request( new \WP_REST_Request( 'DELETE', '/oneaccess/v1/shared-sites/brand-a-id' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertFalse( $response->get_data()['governing_site_notified'] );
		$this->assertStringContainsString( 'Brand A was removed, but did not confirm disconnection.', $response->get_data()['message'] );
		$this->assertSame( [], Settings::get_shared_sites() );
	}

	/**
	 * An unknown site isn't removed.
	 */
	public function test_does_not_remove_an_unknown_site(): void {
		$response = rest_do_request( new \WP_REST_Request( 'DELETE', '/oneaccess/v1/shared-sites/unknown-id' ) );

		$this->assertSame( 404, $response->get_status() );
		$this->assertSame( [], $this->sent );
	}

	/**
	 * Only a governing site's OneAccess admins manage its brand sites.
	 */
	public function test_needs_a_governing_site_admin(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		$this->assertSame( 403, $this->save_sites( [ self::BRAND_B ] )->get_status() );
		$this->assertSame( 403, rest_do_request( new \WP_REST_Request( 'DELETE', '/oneaccess/v1/shared-sites/brand-a-id' ) )->get_status() );

		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( $admin->ID );
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		$this->assertSame( 403, $this->save_sites( [ self::BRAND_B ] )->get_status() );

		$this->assertSame( [], $this->sent );
	}

	/**
	 * The stored sites, with their keys, aren't exposed through the core settings route.
	 */
	public function test_core_settings_route_does_not_expose_the_sites(): void {
		( new Settings() )->register_hooks();

		$response = rest_do_request( new \WP_REST_Request( 'GET', '/wp/v2/settings' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertArrayNotHasKey( Settings::OPTION_GOVERNING_SHARED_SITES, $response->get_data() );
	}

	/**
	 * Answers a request as the brand site, and records it.
	 *
	 * @internal Hook callback
	 *
	 * @param mixed               $pre  Whether to preempt the request.
	 * @param array<string,mixed> $args The request arguments.
	 * @param string              $url  The request URL.
	 *
	 * @return array<string,mixed>
	 */
	public function answer_as_brand_site( $pre, array $args, string $url ): array { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		$site  = (string) preg_replace( '#/wp-json/oneaccess/v1/.*$#', '', $url );
		$route = (string) preg_replace( '#^.*/wp-json/oneaccess/v1/#', '', $url );

		$this->sent[]       = sprintf( '%s %s %s %s', $args['method'], $site, $route, $args['headers']['X-OneAccess-Token'] ?? '' );
		$this->last_request = [ $url, $args ];

		return [
			'response' => [
				'code'    => $this->answers[ $args['method'] . ' ' . $site ] ?? 200,
				'message' => '',
			],
			'body'     => '{}',
			'headers'  => [],
			'cookies'  => [],
		];
	}

	/**
	 * Brand A as the browser sends it: without its key.
	 *
	 * @param array<string,string> $changes What the admin changed.
	 *
	 * @return array<string,string>
	 */
	private function listed_site( array $changes = [] ): array {
		return array_merge( self::BRAND_A, [ 'api_key' => '' ], $changes );
	}

	/**
	 * Brand A moved to its new URL, with its key typed again.
	 *
	 * @return array<string,string>
	 */
	private function moved_site(): array {
		return $this->listed_site(
			[
				'url'     => self::MOVED_URL,
				'api_key' => 'brand-a-key',
			]
		);
	}

	/**
	 * Makes every save of the brand sites fail.
	 */
	private function fail_saves(): void {
		add_filter( 'pre_update_option_' . Settings::OPTION_GOVERNING_SHARED_SITES, static fn ( $value, $old_value ) => $old_value, 10, 2 ); // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
	}

	/**
	 * Saves the brand sites through the route.
	 *
	 * @param array<array<string,string>> $sites The sites.
	 */
	private function save_sites( array $sites ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'POST', '/oneaccess/v1/shared-sites' );
		$request->set_param( 'sites_data', $sites );

		return rest_do_request( $request );
	}
}
