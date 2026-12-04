<?php
/**
 * Abstract_REST_Controller tests.
 *
 * @package rtCamp\OnePress\Framework\Tests\Integration\Rest
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Tests\Integration\Rest;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use rtCamp\OnePress\Framework\Connection\Site_Connection;
use rtCamp\OnePress\Framework\Rest\Abstract_REST_Controller;
use rtCamp\OnePress\Framework\Tests\TestCase;

/**
 * Class Abstract_REST_ControllerTest
 */
#[CoversClass( Abstract_REST_Controller::class )]
final class Abstract_REST_ControllerTest extends TestCase {
	/**
	 * The connection the controller authenticates against.
	 */
	private Site_Connection $connection;

	/**
	 * The controller under test.
	 */
	private Abstract_REST_Controller $controller;

	/**
	 * {@inheritDoc}
	 */
	public function set_up(): void {
		parent::set_up();

		$this->connection = new Site_Connection(
			site_type_option: 'onepress_test_site_type',
			api_key_option: 'onepress_test_api_key',
			parent_site_url_option: 'onepress_test_parent_site_url',
			shared_sites_option: 'onepress_test_shared_sites',
			consumer_site_type: 'brand-site',
			governing_site_type: 'governing-site'
		);

		$this->controller = new class( $this->connection ) extends Abstract_REST_Controller {
			/**
			 * The connection to authenticate against.
			 */
			private Site_Connection $connection;

			/**
			 * {@inheritDoc}
			 *
			 * @var string
			 */
			protected $namespace = 'test-plugin/v1';

			/**
			 * {@inheritDoc}
			 */
			protected string $token_header = 'X-Test-Token';

			/**
			 * {@inheritDoc}
			 */
			protected string $site_url_header = 'X-Test-Site-URL';

			/**
			 * Constructor.
			 *
			 * @param \rtCamp\OnePress\Framework\Connection\Site_Connection $connection The connection to authenticate against.
			 */
			public function __construct( Site_Connection $connection ) {
				$this->connection = $connection;
			}

			/**
			 * {@inheritDoc}
			 */
			public function register_routes(): void {
				// The tests call the authentication methods directly.
			}

			/**
			 * {@inheritDoc}
			 */
			protected function get_site_connection(): Site_Connection {
				return $this->connection;
			}
		};
	}

	/**
	 * Builds a request with the test plugin's headers.
	 *
	 * @param ?string $token    The token header, if any.
	 * @param ?string $site_url The site URL header, if any.
	 *
	 * @return \WP_REST_Request<array<string,mixed>>
	 */
	private static function request( ?string $token, ?string $site_url ): \WP_REST_Request {
		$request = new \WP_REST_Request( 'POST', '/test-plugin/v1/route' );

		if ( null !== $token ) {
			$request->set_header( 'X-Test-Token', $token );
		}

		if ( null !== $site_url ) {
			$request->set_header( 'X-Test-Site-URL', $site_url );
		}

		return $request;
	}

	/**
	 * A governing site accepts a request from one of its brand sites, signed with that brand's key.
	 */
	public function test_is_brand_request(): void {
		$this->connection->set_shared_sites(
			[
				[
					'url'     => 'https://brand.example',
					'api_key' => 'brand-key',
				],
			]
		);

		// Not a governing site yet.
		$this->assertFalse( $this->controller->is_brand_request( self::request( 'brand-key', 'https://brand.example' ) ) );

		update_option( 'onepress_test_site_type', 'governing-site' );

		$this->assertTrue( $this->controller->is_brand_request( self::request( 'brand-key', 'https://brand.example' ) ) );
		$this->assertTrue( $this->controller->is_brand_request( self::request( 'brand-key', 'https://brand.example/' ) ) );
		$this->assertFalse( $this->controller->is_brand_request( self::request( 'wrong-key', 'https://brand.example' ) ) );
		$this->assertFalse( $this->controller->is_brand_request( self::request( 'brand-key', 'https://other.example' ) ) );
		$this->assertFalse( $this->controller->is_brand_request( self::request( null, 'https://brand.example' ) ) );
		$this->assertFalse( $this->controller->is_brand_request( self::request( 'brand-key', null ) ) );
	}

	/**
	 * A brand site accepts a request from its governing site, signed with the brand site's own key.
	 */
	public function test_is_governing_request(): void {
		$api_key = $this->connection->get_api_key();
		$this->connection->set_parent_site_url( 'https://governing.example/' );

		// Not a brand site yet.
		$this->assertFalse( $this->controller->is_governing_request( self::request( $api_key, 'https://governing.example' ) ) );

		update_option( 'onepress_test_site_type', 'brand-site' );

		$this->assertTrue( $this->controller->is_governing_request( self::request( $api_key, 'https://governing.example' ) ) );
		$this->assertFalse( $this->controller->is_governing_request( self::request( 'wrong-key', 'https://governing.example' ) ) );
		$this->assertFalse( $this->controller->is_governing_request( self::request( $api_key, 'https://other.example' ) ) );
		$this->assertFalse( $this->controller->is_governing_request( self::request( $api_key, 'not-a-url' ) ) );
		$this->assertFalse( $this->controller->is_governing_request( self::request( $api_key, null ) ) );
	}

	/**
	 * Only the plugin's own headers count.
	 */
	public function test_ignores_other_plugins_headers(): void {
		$api_key = $this->connection->get_api_key();
		$this->connection->set_parent_site_url( 'https://governing.example' );
		update_option( 'onepress_test_site_type', 'brand-site' );

		$request = new \WP_REST_Request( 'POST', '/test-plugin/v1/route' );
		$request->set_header( 'X-Other-Token', $api_key );
		$request->set_header( 'X-Other-Site-URL', 'https://governing.example' );

		$this->assertFalse( $this->controller->is_governing_request( $request ) );
	}

	/**
	 * The controller registers its routes and the VIP filter.
	 */
	public function test_register_hooks(): void {
		$this->controller->register_hooks();

		$this->assertSame( 10, has_action( 'rest_api_init', [ $this->controller, 'register_routes' ] ) );
		$this->assertSame( 10, has_filter( 'rest_post_dispatch', [ $this->controller, 'handle_vip_reached_origin' ] ) );
	}

	/**
	 * Off VIP, a 502 doesn't get the header.
	 */
	public function test_leaves_errors_unmarked_off_vip(): void {
		$response = $this->controller->handle_vip_reached_origin( new \WP_REST_Response( null, 502 ), rest_get_server(), self::request( null, null ) );

		$this->assertArrayNotHasKey( 'x-vip-reached-origin', $response->get_headers() );
	}

	/**
	 * On VIP, the 502 and 503 errors of the controller's namespace carry x-vip-reached-origin, and nothing else does.
	 */
	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_marks_errors_of_its_namespace_on_vip(): void {
		define( 'VIP_GO_APP_ENVIRONMENT', 'production' );

		$server = rest_get_server();

		foreach ( [ 502, 503 ] as $status ) {
			$response = $this->controller->handle_vip_reached_origin( new \WP_REST_Response( null, $status ), $server, self::request( null, null ) );
			$this->assertSame( 'true', $response->get_headers()['x-vip-reached-origin'] ?? null );
		}

		$response = $this->controller->handle_vip_reached_origin( new \WP_REST_Response( null, 500 ), $server, self::request( null, null ) );
		$this->assertArrayNotHasKey( 'x-vip-reached-origin', $response->get_headers() );

		$other_route = new \WP_REST_Request( 'GET', '/other-plugin/v1/route' );
		$response    = $this->controller->handle_vip_reached_origin( new \WP_REST_Response( null, 502 ), $server, $other_route );
		$this->assertArrayNotHasKey( 'x-vip-reached-origin', $response->get_headers() );
	}
}
