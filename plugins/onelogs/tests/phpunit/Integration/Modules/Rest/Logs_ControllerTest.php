<?php
/**
 * Tests for Logs_Controller.
 *
 * @package OneLogs\Tests\Integration\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneLogs\Tests\Integration\Modules\Rest;

use OneLogs\Modules\Rest\Abstract_REST_Controller;
use OneLogs\Modules\Rest\Logs_Controller;
use OneLogs\Modules\Rest\Remote_Client;
use OneLogs\Modules\Settings\Settings;
use OneLogs\Tests\TestCase;
use OneLogs\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use WP_REST_Request;

/**
 * Tests for the /logs routes.
 */
#[CoversClass( Logs_Controller::class )]
#[CoversClass( Abstract_REST_Controller::class )]
#[CoversClass( Remote_Client::class )]
final class Logs_ControllerTest extends TestCase {
	private const GOVERNING_URL = 'https://governing.example.com';

	private const BRAND = [
		'id'      => 'brand-1',
		'name'    => 'Brand One',
		'url'     => 'https://brand.example.org/',
		'api_key' => 'brand-key',
	];

	/**
	 * The routes.
	 */
	private const ROUTES = [ '/logs', '/logs/contexts', '/logs/actions', '/logs/users' ];

	/**
	 * REST server.
	 */
	private \WP_REST_Server $server;

	/**
	 * {@inheritDoc}
	 */
	public function setUp(): void {
		parent::setUp();

		global $wp_rest_server;
		$wp_rest_server = new \WP_REST_Server();
		$this->server   = $wp_rest_server;

		( new Logs_Controller() )->register_hooks();
		do_action( 'rest_api_init', $this->server );

		$this->log_in( 'administrator' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function tearDown(): void {
		global $wp_rest_server;
		$wp_rest_server = null;

		parent::tearDown();
	}

	/**
	 * Only an admin of the site and, on a brand site, its governing site with the brand site's key read the logs.
	 *
	 * @param string  $site_type The site type.
	 * @param ?string $role      The role of the logged-in user, or null for none.
	 * @param ?string $site_url  The site URL header, or null for none.
	 * @param ?string $token     The token header, 'key' for the site's own key, or null for none.
	 * @param int     $status    The response status.
	 */
	#[DataProvider( 'requester_provider' )]
	public function test_permissions( string $site_type, ?string $role, ?string $site_url, ?string $token, int $status ): void {
		$this->insert_stream_record( [] );
		Settings::set_parent_site_url( self::GOVERNING_URL );
		Settings::set_shared_sites( [ self::BRAND ] );
		update_option( Settings::OPTION_SITE_TYPE, $site_type );
		$api_key = Settings::get_api_key();
		$this->log_in( $role );

		foreach ( self::ROUTES as $route ) {
			$request = new WP_REST_Request( 'GET', '/onelogs/v1' . $route );
			if ( null !== $site_url ) {
				$request->set_header( 'X-OneLogs-Site-URL', $site_url );
			}
			if ( null !== $token ) {
				$request->set_header( 'X-OneLogs-Token', 'key' === $token ? $api_key : $token );
			}

			$this->assertSame( $status, $this->server->dispatch( $request )->get_status(), $route );
		}
	}

	/**
	 * Who asks for the logs of which site.
	 *
	 * @return array<string,array{string, ?string, ?string, ?string, int}>
	 */
	public static function requester_provider(): array {
		return [
			'brand site, admin'              => [ Settings::SITE_TYPE_CONSUMER, 'administrator', null, null, 200 ],
			'brand site, editor'             => [ Settings::SITE_TYPE_CONSUMER, 'editor', null, null, 403 ],
			'brand site, logged out'         => [ Settings::SITE_TYPE_CONSUMER, null, null, null, 401 ],
			'brand site, its governing site' => [ Settings::SITE_TYPE_CONSUMER, null, self::GOVERNING_URL, 'key', 200 ],
			'brand site, wrong token'        => [ Settings::SITE_TYPE_CONSUMER, null, self::GOVERNING_URL, 'wrong', 401 ],
			'governing site, its brand site' => [ Settings::SITE_TYPE_GOVERNING, null, self::BRAND['url'], self::BRAND['api_key'], 401 ],
		];
	}

	/**
	 * A brand site without a governing site gives its logs to no other site, even one that has its key.
	 */
	public function test_a_disconnected_brand_site_refuses_every_site(): void {
		update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
		$this->log_in( null );

		foreach ( [ null, '', self::GOVERNING_URL ] as $site_url ) {
			$request = new WP_REST_Request( 'GET', '/onelogs/v1/logs' );
			$request->set_header( 'X-OneLogs-Token', Settings::get_api_key() );
			if ( null !== $site_url ) {
				$request->set_header( 'X-OneLogs-Site-URL', $site_url );
			}

			$this->assertSame( 401, $this->server->dispatch( $request )->get_status() );
		}
	}

	/**
	 * A log has Stream's columns, and what OneLogs adds: the user, and the object with its edit link.
	 */
	public function test_get_logs_returns_the_log_with_its_user_and_object(): void {
		$user_id = self::factory()->user->create( [ 'display_name' => 'Ada' ] );
		$post_id = self::factory()->post->create( [ 'post_title' => 'Hello' ] );
		$log_id  = $this->insert_stream_record(
			[
				'user_id'   => $user_id,
				'user_role' => 'editor',
				'object_id' => $post_id,
				'summary'   => '&quot;Hello&quot; post',
				'action'    => 'updated',
			]
		);

		$response = $this->get( '/logs' );
		$body     = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ 'status', 'data', 'meta', 'message' ], array_keys( $body ) );
		$this->assertSame( 'success', $body['status'] );
		$this->assertSame(
			[
				'total'       => 1,
				'page'        => 1,
				'per_page'    => 20,
				'total_pages' => 1,
			],
			$body['meta']
		);
		$this->assertCount( 1, $body['data'] );

		$log = $body['data'][0];
		$this->assertSame( $log_id, $log['ID'] );
		$this->assertSame( $post_id, $log['object_id'] );
		$this->assertSame( '"Hello" post', $log['summary'] );
		$this->assertSame( 'Ada', $log['user']['display_name'] );
		$this->assertSame( 'post', $log['context'] );
		$this->assertSame( 'Hello', $log['object_data']['title'] );
		$this->assertSame( admin_url( "post.php?post=$post_id&action=edit" ), $log['object_data']['edit_link'] );
	}

	/**
	 * Text comes HTML-escaped, however Stream stored it. Markup that someone typed as text stays text.
	 */
	public function test_text_is_escaped(): void {
		$user_id = self::factory()->user->create( [ 'display_name' => 'Tom & Jerry' ] );
		$this->insert_stream_record(
			[
				'user_id' => $user_id,
				'summary' => '"Tom & Jerry"',
			]
		);
		$this->insert_stream_record( [ 'summary' => '"Tom &amp; Jerry"' ] );
		$this->insert_stream_record( [ 'summary' => '"Using &lt;b&gt;" &lt;img src=x onerror=alert(1)&gt;' ] );

		$logs = $this->get( '/logs' )->get_data()['data'];

		$this->assertSame( [ '"Using &lt;b&gt;" &lt;img src=x onerror=alert(1)&gt;', '"Tom &amp; Jerry"', '"Tom &amp; Jerry"' ], array_column( $logs, 'summary' ) );
		$this->assertSame( 'Tom &amp; Jerry', $logs[2]['user']['display_name'] );
	}

	/**
	 * Objects other than posts have their title and edit link too. The links are URLs, not HTML.
	 */
	public function test_get_logs_returns_the_objects_of_each_type(): void {
		$post_id    = self::factory()->post->create();
		$comment_id = self::factory()->comment->create(
			[
				'comment_post_ID' => $post_id,
				'comment_content' => 'Nice',
			]
		);
		$user_id    = self::factory()->user->create( [ 'display_name' => 'Ada' ] );
		$term_id    = self::factory()->category->create( [ 'name' => 'News' ] );
		$menu_id    = (int) wp_create_nav_menu( 'Main menu' );
		$media_id   = self::factory()->attachment->create_object(
			[
				'file'           => 'cat.jpg',
				'post_title'     => 'Cat',
				'post_mime_type' => 'image/jpeg',
			]
		);

		$objects = [
			'comments'   => [ $comment_id, 'comment', 'Nice', get_edit_comment_link( $comment_id ) ],
			'users'      => [ $user_id, 'user', 'Ada', admin_url( "user-edit.php?user_id=$user_id" ) ],
			'taxonomies' => [ $term_id, 'term', 'News', get_edit_term_link( $term_id, 'category' ) ],
			'menus'      => [ $menu_id, 'menu', 'Main menu', admin_url( "nav-menus.php?action=edit&menu=$menu_id" ) ],
			'media'      => [ $media_id, 'media', 'Cat', admin_url( "post.php?post=$media_id&action=edit" ) ],
		];

		foreach ( $objects as $connector => [ $object_id, $type, $title, $edit_link ] ) {
			$this->insert_stream_record(
				[
					'connector' => $connector,
					'context'   => 'any',
					'object_id' => $object_id,
				]
			);
			$log = $this->get( '/logs' )->get_data()['data'][0];

			$this->assertSame( $type, $log['object_type'] );
			$this->assertSame( [ $title, $edit_link ], [ $log['object_data']['title'], $log['object_data']['edit_link'] ], $connector );
		}
	}

	/**
	 * The log of a deleted user is still listed, without the user.
	 */
	public function test_the_log_of_a_deleted_user_is_listed(): void {
		$user_id = self::factory()->user->create();
		$this->insert_stream_record( [ 'user_id' => $user_id ] );
		self::delete_user( $user_id );

		$log = $this->get( '/logs' )->get_data()['data'][0];

		$this->assertSame( $user_id, $log['user_id'] );
		$this->assertNull( $log['user'] );
		$this->assertSame( [], $this->get( '/logs/users' )->get_data()['data'] );
	}

	/**
	 * Each filter only leaves the logs that match it, and the total counts those.
	 *
	 * @param array<string,mixed> $filter   The filter.
	 * @param string[]            $expected The summaries of the logs, newest first.
	 */
	#[DataProvider( 'filter_provider' )]
	public function test_get_logs_filters( array $filter, array $expected ): void {
		$this->insert_stream_record(
			[
				'summary'   => 'First 100% post',
				'user_id'   => 7,
				'object_id' => 4321,
				'created'   => '2026-01-01 10:00:00',
			]
		);
		$this->insert_stream_record(
			[
				'summary'   => 'Second page',
				'context'   => 'page',
				'action'    => 'created',
				'user_id'   => 7,
				'object_id' => 5,
				'created'   => '2026-01-02 10:00:00',
			]
		);
		$this->insert_stream_record(
			[
				'summary'   => 'Third login',
				'connector' => 'users',
				'context'   => 'sessions',
				'action'    => 'login',
				'user_id'   => 8,
				'created'   => '2026-01-03 10:00:00',
			]
		);

		$body = $this->get( '/logs', $filter )->get_data();

		$this->assertSame( $expected, array_column( $body['data'], 'summary' ) );
		$this->assertSame( count( $expected ), $body['meta']['total'] );
	}

	/**
	 * Filters, and the logs they leave.
	 *
	 * @return array<string,array{array<string,mixed>, string[]}>
	 */
	public static function filter_provider(): array {
		return [
			'none'                => [ [], [ 'Third login', 'Second page', 'First 100% post' ] ],
			'connector'           => [ [ 'connector' => 'users' ], [ 'Third login' ] ],
			'unknown connector'   => [ [ 'connector' => 'nope' ], [] ],
			'context'             => [ [ 'context' => 'page' ], [ 'Second page' ] ],
			'action'              => [ [ 'action' => 'updated' ], [ 'First 100% post' ] ],
			'user'                => [ [ 'user_id' => '7' ], [ 'Second page', 'First 100% post' ] ],
			'search in summary'   => [ [ 'search' => 'page' ], [ 'Second page' ] ],
			'search in object ID' => [ [ 'search' => '4321' ], [ 'First 100% post' ] ],
			'search for a %'      => [ [ 'search' => '%' ], [ 'First 100% post' ] ],
			'from a date'         => [ [ 'date_from' => '2026-01-02 00:00:00' ], [ 'Third login', 'Second page' ] ],
			'to a date'           => [ [ 'date_to' => '2026-01-02 23:59:59' ], [ 'Second page', 'First 100% post' ] ],
			'between dates'       => [
				[
					'date_from' => '2026-01-02 00:00:00',
					'date_to'   => '2026-01-02 23:59:59',
				],
				[ 'Second page' ],
			],
			'two filters'         => [
				[
					'user_id' => 7,
					'action'  => 'created',
				],
				[ 'Second page' ],
			],
			'oldest first'        => [ [ 'order' => 'asc' ], [ 'First 100% post', 'Second page', 'Third login' ] ],
			'by context'          => [
				[
					'orderby' => 'context',
					'order'   => 'asc',
				],
				[ 'Second page', 'First 100% post', 'Third login' ],
			],
		];
	}

	/**
	 * Arguments that make no sense are refused. So is a search with nothing left of it after cleaning, which would find every log.
	 */
	public function test_get_logs_refuses_invalid_arguments(): void {
		$queries = [
			[ 'page' => 0 ],
			[ 'per_page' => 'many' ],
			[ 'user_id' => -1 ],
			[ 'search' => ' ' ],
			[ 'search' => str_repeat( 'a', 256 ) ],
			[ 'date_from' => 'yesterday' ],
		];

		foreach ( $queries as $query ) {
			$response = $this->get( '/logs', $query );

			$this->assertSame( 400, $response->get_status(), (string) wp_json_encode( $query ) );
			$this->assertSame( 'rest_invalid_param', $response->get_data()['code'] );
		}
	}

	/**
	 * The pages hold every log once, also when all of them have the same date.
	 */
	public function test_get_logs_pagination(): void {
		$ids = [];
		for ( $i = 0; $i < 5; $i++ ) {
			$ids[] = $this->insert_stream_record( [ 'created' => '2026-01-01 10:00:00' ] );
		}

		$pages = [];
		foreach ( [ 1, 2, 3, 4 ] as $page ) {
			$body    = $this->get(
				'/logs',
				[
					'page'     => $page,
					'per_page' => 2,
				]
			)->get_data();
			$pages[] = array_column( $body['data'], 'ID' );

			$this->assertSame( [ 5, $page, 2, 3 ], array_values( $body['meta'] ) );
		}

		$this->assertSame( [ [ $ids[4], $ids[3] ], [ $ids[2], $ids[1] ], [ $ids[0] ], [] ], $pages );
	}

	/**
	 * The lists for the filters hold each value once, in order.
	 */
	public function test_lists_of_filter_values(): void {
		foreach ( [ [ 'posts', 'post', 'updated' ], [ 'posts', 'post', 'created' ], [ 'comments', 'page', 'created' ] ] as [ $connector, $context, $action ] ) {
			$this->insert_stream_record(
				[
					'connector' => $connector,
					'context'   => $context,
					'action'    => $action,
				]
			);
		}

		$contexts = $this->get( '/logs/contexts' )->get_data();
		$this->assertSame( [ 'success', [ 'page', 'post' ] ], [ $contexts['status'], $contexts['data'] ] );

		$actions = $this->get( '/logs/actions' )->get_data();
		$this->assertSame( [ 'success', [ 'created', 'updated' ] ], [ $actions['status'], $actions['data'] ] );
	}

	/**
	 * The list of users holds those who have logs, by name.
	 */
	public function test_get_users_returns_users_with_logs(): void {
		$this->assertSame( [], $this->get( '/logs/users' )->get_data()['data'] );

		$ids = [];
		foreach ( [ 'Zoe', 'Ada', 'Nobody' ] as $name ) {
			$ids[ $name ] = self::factory()->user->create( [ 'display_name' => $name ] );
		}
		$this->insert_stream_record( [ 'user_id' => $ids['Zoe'] ] );
		$this->insert_stream_record( [ 'user_id' => $ids['Zoe'] ] );
		$this->insert_stream_record( [ 'user_id' => $ids['Ada'] ] );

		$body = $this->get( '/logs/users' )->get_data();
		$this->assertSame( [ 'Ada', 'Zoe' ], array_column( $body['data'], 'display_name' ) );
		$this->assertSame( [ 'id', 'display_name', 'user_login', 'user_email', 'avatar_url' ], array_keys( $body['data'][0] ) );
	}

	/**
	 * A governing site gets a brand site's logs from its server, signed with that brand site's key, and says which site they're from.
	 */
	public function test_get_logs_reads_a_brand_site(): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$this->insert_stream_record( [ 'summary' => 'Own log' ] );

		$sent = $this->answer_as_brand_site(
			200,
			[
				'status' => 'success',
				'data'   => [
					[
						'ID'          => 3,
						'summary'     => 'Brand log',
						'object_data' => [
							'title'     => 'Hello',
							'edit_link' => 'https://brand.example.org/wp-admin/post.php?post=1&action=edit',
						],
						'site_url'    => 'https://elsewhere.example.org',
					],
					'not a log',
				],
				'meta'   => [
					'total'       => 41,
					'page'        => 2,
					'per_page'    => 20,
					'total_pages' => 3,
				],
			]
		);

		$response = $this->get(
			'/logs',
			[
				'site'      => self::BRAND['id'],
				'page'      => 2,
				'search'    => 'a & b=100%',
				'connector' => 'only-on-the-brand-site',
				'date_from' => '2026-01-02 00:00:00',
				'_locale'   => 'user',
			]
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 1, $sent );
		$this->assertSame( 'GET', $sent[0]['args']['method'] );
		$this->assertSame( 'brand-key', $sent[0]['args']['headers']['X-OneLogs-Token'] );
		$this->assertSame( Utils::get_current_site_url(), $sent[0]['args']['headers']['X-OneLogs-Site-URL'] );
		$this->assertSame( 'https://brand.example.org/wp-json/onelogs/v1/logs', strtok( $sent[0]['url'], '?' ) );

		$query = [];
		wp_parse_str( (string) wp_parse_url( $sent[0]['url'], PHP_URL_QUERY ), $query );
		$this->assertSame(
			[
				'page'      => '2',
				'search'    => 'a & b=100%',
				'connector' => 'only-on-the-brand-site',
				'date_from' => '2026-01-02 00:00:00',
			],
			$query
		);

		$body = $response->get_data();
		$this->assertSame( 'success', $body['status'] );
		$this->assertSame( 41, $body['meta']['total'] );
		$this->assertSame(
			[
				[
					'ID'          => 3,
					'summary'     => 'Brand log',
					'object_data' => [
						'title'     => 'Hello',
						'edit_link' => 'https://brand.example.org/wp-admin/post.php?post=1&action=edit',
					],
					'site_url'    => 'https://brand.example.org/',
					'site_name'   => 'Brand One',
					'is_remote'   => true,
				],
			],
			$body['data']
		);
		$this->assertStringNotContainsString( 'brand-key', (string) wp_json_encode( $body ) );
	}

	/**
	 * A brand site can't put a script into the governing site's dashboard.
	 */
	public function test_logs_of_a_brand_site_are_made_safe(): void {
		$this->set_up_governing_site( [ self::BRAND ] );

		$log = [
			'ID'          => 3,
			'summary'     => 'Tom &amp; <a href="https://evil.example.org" style="position:fixed">Jerry</a> <img src=x onerror=alert(1)>',
			'object_data' => [ 'edit_link' => 'javascript:alert(1)' ],
		];
		$this->answer_as_brand_site( 200, [ 'data' => [ $log, [ 'object_data' => [ 'edit_link' => [ 'https://brand.example.org' ] ] ] ] ] );

		$safe_logs = $this->get( '/logs', [ 'site' => self::BRAND['id'] ] )->get_data()['data'];
		$this->assertSame( 'Tom &amp; Jerry', $safe_logs[0]['summary'] );
		$this->assertSame( '', $safe_logs[0]['object_data']['edit_link'] );
		$this->assertNull( $safe_logs[1]['object_data']['edit_link'] );
	}

	/**
	 * The other routes read a brand site too.
	 *
	 * @param string       $route    The route.
	 * @param array<mixed> $answer   The brand site's answer.
	 * @param array<mixed> $expected The response.
	 */
	#[DataProvider( 'brand_site_route_provider' )]
	public function test_other_routes_read_a_brand_site( string $route, array $answer, array $expected ): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$this->insert_stream_record( [] );
		$sent = $this->answer_as_brand_site( 200, $answer );

		$response = $this->get( $route, [ 'site' => self::BRAND['id'] ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [ 'https://brand.example.org/wp-json/onelogs/v1' . $route ], array_column( (array) $sent, 'url' ) );
		$this->assertSame( $expected, array_diff_key( $response->get_data(), [ 'message' => 0 ] ) );
	}

	/**
	 * The routes other than /logs, a brand site's answer, and the response.
	 *
	 * @return array<string,array{string, array<mixed>, array<mixed>}>
	 */
	public static function brand_site_route_provider(): array {
		$list = static fn ( array $data ): array => [
			'status' => 'success',
			'data'   => $data,
			'meta'   => [],
		];
		$user = [
			'id'           => 1,
			'display_name' => 'Ada',
		];

		return [
			'contexts' => [ '/logs/contexts', $list( [ 'page', 'post', [ 'x' ] ] ), $list( [ 'page', 'post' ] ) ],
			'actions'  => [ '/logs/actions', $list( [ 'updated' ] ), $list( [ 'updated' ] ) ],
			'users'    => [ '/logs/users', $list( [ $user, 'x' ] ), $list( [ $user ] ) ],
		];
	}

	/**
	 * A governing site sends nothing to a site that isn't one of its brand sites.
	 */
	public function test_an_unknown_brand_site_is_not_found(): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$sent = $this->answer_as_brand_site( 200, [] );

		foreach ( self::ROUTES as $route ) {
			$response = $this->get( $route, [ 'site' => 'unknown' ] );

			$this->assertSame( 404, $response->get_status(), $route );
			$this->assertSame( 'onelogs_site_not_found', $response->get_data()['code'], $route );
		}
		$this->assertCount( 0, $sent );
	}

	/**
	 * What goes wrong on the way to a brand site is an error, not an empty list.
	 *
	 * @param int|\WP_Error $answer The brand site's status, or why it can't be reached.
	 * @param int           $status The response status.
	 * @param string        $code   The error code.
	 */
	#[DataProvider( 'brand_site_failure_provider' )]
	public function test_brand_site_failures_are_errors( int|\WP_Error $answer, int $status, string $code ): void {
		$this->set_up_governing_site( [ self::BRAND ] );

		foreach ( self::ROUTES as $route ) {
			$sent     = $this->answer_as_brand_site( $answer, null );
			$response = $this->get( $route, [ 'site' => self::BRAND['id'] ] );

			$this->assertSame( $status, $response->get_status(), $route );
			$this->assertSame( $code, $response->get_data()['code'], $route );
			$this->assertCount( 1, $sent, $route );
			$this->assertStringNotContainsString( 'brand-key', (string) wp_json_encode( $response->get_data() ) );
		}
	}

	/**
	 * A brand site's failures, and the error for each.
	 *
	 * @return array<string,array{int|\WP_Error, int, string}>
	 */
	public static function brand_site_failure_provider(): array {
		return [
			'unreachable'  => [ new \WP_Error( 'http_request_failed', 'cURL error 7' ), 502, 'http_request_failed' ],
			'rejected key' => [ 401, 400, 'onelogs_bad_key' ],
		];
	}

	/**
	 * A list without its data is an error too, such as when another plugin answers.
	 */
	public function test_a_brand_site_answer_without_data_is_an_error(): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$this->answer_as_brand_site(
			200,
			[
				'status' => 'error',
				'data'   => null,
			]
		);

		foreach ( self::ROUTES as $route ) {
			$response = $this->get( $route, [ 'site' => self::BRAND['id'] ] );

			$this->assertSame( 500, $response->get_status(), $route );
			$this->assertSame( 'onelogs_rest_invalid_response', $response->get_data()['code'] ?? null, $route );
		}
	}

	/**
	 * A brand site's own routes give a governing site what the brand site's administrator gets, also for values that need encoding in a URL.
	 *
	 * One WordPress is both sites: it is switched to a brand site while it answers a request.
	 */
	public function test_a_brand_site_answers_its_governing_site_as_its_own_admin(): void {
		foreach ( [ [ 'One 100% a', 'Ada', '09:00:00' ], [ 'Tom & Jerry on &lt;b&gt; and &amp;#39;', 'Eve', '11:00:00' ] ] as [ $summary, $name, $time ] ) {
			$this->insert_stream_record(
				[
					'summary' => $summary,
					'user_id' => self::factory()->user->create( [ 'display_name' => $name ] ),
					'created' => "2026-01-04 $time",
				]
			);
		}

		$this->set_up_brand_site( Utils::get_current_site_url() );
		$this->set_up_governing_site( [ [ 'api_key' => Settings::get_api_key() ] + self::BRAND ] );
		$this->answer_with_own_routes();

		foreach ( [ [ 'search' => '100% a' ], [ 'search' => 'Tom & Jerry' ], [ 'date_to' => '2026-01-04T12:00:00+02:00' ] ] as $query ) {
			$own   = $this->get( '/logs', $query )->get_data()['data'];
			$brand = $this->get( '/logs', $query + [ 'site' => self::BRAND['id'] ] )->get_data()['data'];

			$this->assertCount( 1, $own );
			$this->assertSame( $own, array_map( static fn ( array $item ): array => array_diff_key( $item, array_flip( [ 'site_name', 'site_url', 'is_remote' ] ) ), $brand ), (string) wp_json_encode( $query ) );
		}
	}

	/**
	 * Logs in as a user with a role, or logs out.
	 *
	 * @param ?string $role The role, or null for no user.
	 */
	private function log_in( ?string $role ): void {
		wp_set_current_user( null === $role ? 0 : self::factory()->user->create( [ 'role' => $role ] ) );
	}

	/**
	 * Requests one of the plugin's routes.
	 *
	 * @param string              $route The route, relative to the OneLogs namespace.
	 * @param array<string,mixed> $query The query.
	 */
	private function get( string $route, array $query = [] ): \WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/onelogs/v1' . $route );
		$request->set_query_params( $query );

		return $this->server->dispatch( $request );
	}

	/**
	 * Answers every request with this site's own routes, as the brand site it would be sent to.
	 */
	private function answer_with_own_routes(): void {
		$admin = get_current_user_id();

		add_filter(
			'pre_http_request',
			function ( $preempt, array $args, string $url ) use ( $admin ): array {
				parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
				$request = new WP_REST_Request( $args['method'], substr( (string) wp_parse_url( $url, PHP_URL_PATH ), strlen( '/wp-json' ) ) );
				$request->set_query_params( $query );
				$request->set_headers( $args['headers'] );

				update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_CONSUMER );
				wp_set_current_user( 0 );
				$response = $this->server->dispatch( $request );
				wp_set_current_user( $admin );
				update_option( Settings::OPTION_SITE_TYPE, Settings::SITE_TYPE_GOVERNING );

				return [
					'response' => [
						'code'    => $response->get_status(),
						'message' => '',
					],
					'body'     => (string) wp_json_encode( $response->get_data() ),
					'headers'  => [],
					'cookies'  => [],
				];
			},
			10,
			3
		);
	}

	/**
	 * Answers every request as a brand site, and collects them.
	 *
	 * @param int|\WP_Error $status The status, or why the brand site can't be reached.
	 * @param mixed         $body   The body, which is sent as JSON.
	 *
	 * @return \ArrayObject<int,array{url: string, args: array<string,mixed>}> The requests.
	 */
	private function answer_as_brand_site( int|\WP_Error $status, mixed $body ): \ArrayObject {
		$sent = new \ArrayObject();
		remove_all_filters( 'pre_http_request' );
		add_filter(
			'pre_http_request',
			static function ( $preempt, array $args, string $url ) use ( $status, $body, $sent ): array|\WP_Error {
				$sent[] = [
					'url'  => $url,
					'args' => $args,
				];

				return is_wp_error( $status ) ? $status : [
					'response' => [
						'code'    => $status,
						'message' => '',
					],
					'body'     => (string) wp_json_encode( $body ),
					'headers'  => [ 'location' => 'https://elsewhere.example.org/' ],
					'cookies'  => [],
				];
			},
			10,
			3
		);

		return $sent;
	}
}
