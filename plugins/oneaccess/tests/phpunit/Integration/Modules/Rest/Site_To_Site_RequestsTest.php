<?php
/**
 * Tests that every request between OneAccess sites carries the key and site URL headers.
 *
 * @package OneAccess\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Tests\Integration\Modules\Rest;

use OneAccess\Modules\Rest\Abstract_REST_Controller;
use OneAccess\Modules\Rest\Actions_Controller;
use OneAccess\Modules\Rest\Brand_Site_Controller;
use OneAccess\Modules\Rest\Governing_Site_Controller;
use OneAccess\Modules\Rest\Remote_Client;
use OneAccess\Modules\Settings\Settings;
use OneAccess\Tests\TestCase;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The governing site signs its requests with each brand site's key, and a brand site with its own key; both send their URL.
 */
#[CoversClass( Abstract_REST_Controller::class )]
#[CoversClass( Actions_Controller::class )]
#[CoversClass( Brand_Site_Controller::class )]
#[CoversClass( Governing_Site_Controller::class )]
#[CoversClass( Remote_Client::class )]
final class Site_To_Site_RequestsTest extends TestCase {
	/**
	 * The brand site's URL, as stored on the governing site.
	 */
	private const BRAND_URL = 'https://brand.example.org';

	/**
	 * The governing site's URL, as stored on the brand site.
	 */
	private const GOVERNING_URL = 'https://governing.example.org';

	/**
	 * The requests sent, as [ URL, arguments ] pairs.
	 *
	 * @var array<array{string,array<string,mixed>}>
	 */
	private array $sent = [];

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		foreach ( [ Actions_Controller::class, Brand_Site_Controller::class, Governing_Site_Controller::class ] as $class_name ) {
			( new $class_name() )->register_hooks();
		}

		global $wp_rest_server;
		$wp_rest_server = null;

		// Every site answers that it did nothing, so no request has side effects here.
		add_filter(
			'pre_http_request',
			function ( $pre, array $args, string $url ): array {
				$this->sent[] = [ $url, $args ];

				return [
					'response' => [
						'code'    => 200,
						'message' => '',
					],
					'body'     => '{"success":false}',
					'headers'  => [],
					'cookies'  => [],
				];
			},
			10,
			3
		);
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
	 * Each governing site route that calls a brand site signs the call with the brand's key and the governing site's URL.
	 *
	 * @param string              $method      The route's method.
	 * @param string              $route       The governing site route.
	 * @param array<string,mixed> $params      The route's parameters.
	 * @param string              $brand_route The brand site route it calls.
	 */
	#[DataProvider( 'governing_site_route_provider' )]
	public function test_governing_site_signs_its_requests_to_brand_sites( string $method, string $route, array $params, string $brand_route ): void {
		$this->set_up_governing_site();

		$request = new \WP_REST_Request( $method, '/oneaccess/v1/' . $route );
		foreach ( $params as $name => $value ) {
			$request->set_param( $name, $value );
		}
		rest_do_request( $request );

		$this->assertNotEmpty( $this->sent, 'The route should call the brand site.' );
		foreach ( $this->sent as [ $url, $args ] ) {
			$this->assertStringStartsWith( self::BRAND_URL . '/wp-json/oneaccess/v1/' . $brand_route, $url );
			$this->assertSame( 'brand-key', $args['headers']['X-OneAccess-Token'] );
			$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
		}
	}

	/**
	 * Provides the governing site routes that call brand sites.
	 *
	 * Brand sites are named by URL with and without a trailing slash, as the screens send them.
	 *
	 * @return array<string,array{string,string,array<string,mixed>,string}>
	 */
	public static function governing_site_route_provider(): array {
		$user = [
			'email'    => 'user@example.org',
			'username' => 'user',
		];

		return [
			'create a user'           => [
				'POST',
				'create-user-for-sites',
				[
					'userdata' => $user + [
						'password' => 'secret',
						'fullName' => 'A User',
						'role'     => 'editor',
					],
					'sites'    => [ [ 'url' => self::BRAND_URL ] ],
				],
				'new-users',
			],
			'add a user to sites'     => [
				'POST',
				'add-user-to-sites',
				$user + [
					'fullName' => 'A User',
					'password' => 'secret',
					'sites'    => [
						[
							'url'  => self::BRAND_URL . '/',
							'role' => 'editor',
						],
					],
				],
				'new-users',
			],
			'update user roles'       => [
				'POST',
				'update-user-roles',
				$user + [ 'roles' => [ self::BRAND_URL => 'editor' ] ],
				'update-user',
			],
			'delete a user'           => [
				'DELETE',
				'delete-user-from-sites',
				$user + [ 'sites' => [ [ 'site_url' => self::BRAND_URL . '/' ] ] ],
				'delete-user',
			],
			'approve a profile'       => [
				'POST',
				'approve-profile-request',
				[
					'site_name'  => 'Brand',
					'user_email' => 'user@example.org',
					'user_id'    => '2',
				],
				'approve-profile',
			],
			'reject a profile'        => [
				'POST',
				'reject-profile-request',
				[
					'site_name'         => 'Brand',
					'user_email'        => 'user@example.org',
					'rejection_comment' => 'No.',
				],
				'reject-profile',
			],
			'list profile requests'   => [ 'GET', 'get-profile-requests', [], 'get-brand-site-profile-requests' ],
			'rebuild the users index' => [ 'POST', 'rebuild-deduplicated-users-index', [], 'rebuild-brand-sites-index' ],
		];
	}

	/**
	 * A brand site signs the users it sends with its own key and URL, and lists them under that URL, even with WordPress in a subdirectory.
	 */
	public function test_brand_site_signs_its_requests_to_the_governing_site(): void {
		$api_key = $this->set_up_brand_site();
		add_filter( 'option_siteurl', static fn (): string => home_url( '/wp' ) );

		( new Actions_Controller() )->send_users_for_deduplication();
		( new Actions_Controller() )->send_single_user_for_deduplication( self::factory()->user->create() );

		$this->assertNotEmpty( $this->sent );
		foreach ( $this->sent as [ $url, $args ] ) {
			$this->assertSame( self::GOVERNING_URL . '/wp-json/oneaccess/v1/add-deduplicated-users', $url );
			$this->assertSame( $api_key, $args['headers']['X-OneAccess-Token'] );
			$this->assertSame( Utils::get_current_site_url(), $args['headers']['X-OneAccess-Site-URL'] );
			$this->assertSame( 'application/json', $args['headers']['Content-Type'] );
			$this->assertSame(
				[ Utils::get_current_site_url() ],
				array_unique( array_column( json_decode( $args['body'], true )['users'], 'site_url' ) )
			);
		}
	}

	/**
	 * The governing site only takes users from its brand sites, each signed with that brand's key.
	 *
	 * @param string  $token    The token header.
	 * @param ?string $site_url The site URL header.
	 * @param bool    $allowed  Whether the request is allowed.
	 */
	#[DataProvider( 'brand_request_provider' )]
	public function test_governing_site_takes_users_only_from_its_brand_sites( string $token, ?string $site_url, bool $allowed ): void {
		$this->set_up_governing_site();
		wp_set_current_user( 0 );

		$request = new \WP_REST_Request( 'POST', '/oneaccess/v1/add-deduplicated-users' );
		$request->set_param( 'users', [] );
		$request->set_header( 'X-OneAccess-Token', $token );
		if ( null !== $site_url ) {
			$request->set_header( 'X-OneAccess-Site-URL', $site_url );
		}

		$status = rest_do_request( $request )->get_status();

		if ( $allowed ) {
			$this->assertNotSame( 401, $status );
		} else {
			$this->assertSame( 401, $status );
		}
	}

	/**
	 * Provides requests from brand sites.
	 *
	 * @return array<string,array{string,?string,bool}>
	 */
	public static function brand_request_provider(): array {
		return [
			'its brand site'            => [ 'brand-key', self::BRAND_URL, true ],
			'normalized brand URL'      => [ 'brand-key', self::BRAND_URL . '/', true ],
			'wrong key'                 => [ 'wrong-key', self::BRAND_URL, false ],
			'another site with its key' => [ 'brand-key', 'https://other.example.org', false ],
			'no site URL'               => [ 'brand-key', null, false ],
		];
	}

	/**
	 * A brand site only takes the governing site routes from its governing site.
	 *
	 * @param ?string $token    The token header, or null for the brand's key.
	 * @param ?string $site_url The site URL header.
	 * @param bool    $allowed  Whether the request is allowed.
	 */
	#[DataProvider( 'governing_request_provider' )]
	public function test_brand_site_takes_requests_only_from_its_governing_site( ?string $token, ?string $site_url, bool $allowed ): void {
		$api_key = $this->set_up_brand_site();

		$request = new \WP_REST_Request( 'POST', '/oneaccess/v1/rebuild-brand-sites-index' );
		$request->set_header( 'X-OneAccess-Token', $token ?? $api_key );
		if ( null !== $site_url ) {
			$request->set_header( 'X-OneAccess-Site-URL', $site_url );
		}

		$this->assertSame( $allowed ? 200 : 401, rest_do_request( $request )->get_status() );
	}

	/**
	 * Provides requests from governing sites.
	 *
	 * @return array<string,array{?string,?string,bool}>
	 */
	public static function governing_request_provider(): array {
		return [
			'its governing site'   => [ null, self::GOVERNING_URL, true ],
			'normalized URL'       => [ null, self::GOVERNING_URL . '/', true ],
			'wrong key'            => [ 'wrong-key', self::GOVERNING_URL, false ],
			'other governing site' => [ null, 'https://other.example.org', false ],
			'no site URL'          => [ null, null, false ],
		];
	}

	/**
	 * The routes a governing site calls on its brand sites aren't open to the governing site's own admins.
	 *
	 * @param string              $method The route's method.
	 * @param string              $route  The brand site route.
	 * @param array<string,mixed> $params The route's required parameters.
	 */
	#[DataProvider( 'brand_only_route_provider' )]
	public function test_governing_site_admin_cannot_use_the_brand_only_routes( string $method, string $route, array $params = [] ): void {
		$this->set_up_governing_site();

		$request = new \WP_REST_Request( $method, '/oneaccess/v1/' . $route );
		foreach ( $params as $name => $value ) {
			$request->set_param( $name, $value );
		}

		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}

	/**
	 * Provides the routes a governing site calls on its brand sites.
	 *
	 * @return array<string,array{0:string,1:string,2?:array<string,mixed>}>
	 */
	public static function brand_only_route_provider(): array {
		$user = [
			'email'    => 'user@example.org',
			'username' => 'user',
		];

		return [
			'create a user'         => [ 'POST', 'new-users', $user + [ 'password' => 'secret' ] ],
			'update a user'         => [ 'POST', 'update-user', $user + [ 'role' => 'editor' ] ],
			'delete a user'         => [ 'DELETE', 'delete-user', $user ],
			'approve a profile'     => [ 'POST', 'approve-profile', [ 'user_id' => '2' ] ],
			'reject a profile'      => [
				'POST',
				'reject-profile',
				[
					'user_email'        => 'user@example.org',
					'rejection_comment' => 'No.',
				],
			],
			'list profile requests' => [ 'GET', 'get-brand-site-profile-requests' ],
			'send the users'        => [ 'POST', 'send-users-for-deduplication' ],
			'rebuild the index'     => [ 'POST', 'rebuild-brand-sites-index' ],
		];
	}

	/**
	 * Makes this a governing site with one brand site, and logs in one of its OneAccess admins.
	 */
	private function set_up_governing_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );
		update_option(
			Settings::OPTION_GOVERNING_SHARED_SITES,
			[
				[
					'id'      => 'brand-1',
					'name'    => 'Brand',
					'url'     => self::BRAND_URL,
					'api_key' => 'brand-key',
				],
			]
		);

		$admin = self::factory()->user->create_and_get( [ 'role' => 'administrator' ] );
		$this->assertInstanceOf( \WP_User::class, $admin );
		$admin->add_cap( 'oneaccess_manage_settings' );
		wp_set_current_user( $admin->ID );
	}

	/**
	 * Makes this a brand site connected to the governing site.
	 *
	 * @return string The brand site's API key.
	 */
	private function set_up_brand_site(): string {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		update_option( Settings::OPTION_CONSUMER_PARENT_SITE_URL, self::GOVERNING_URL );

		return Settings::get_api_key();
	}
}
