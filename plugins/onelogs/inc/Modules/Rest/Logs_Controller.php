<?php
/**
 * REST API Controller for managing WordPress Stream logs.
 *
 * This file contains the Logs_Controller class which provides REST API endpoints
 * to access and filter WordPress Stream plugin logs. It supports pagination, filtering,
 * and searching.
 *
 * @package OneLogs\Modules\Rest
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace OneLogs\Modules\Rest;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class - Logs_Controller
 */
final class Logs_Controller extends Abstract_REST_Controller {
	/**
	 * Maximum number of results per page.
	 *
	 * @var int
	 */
	private const MAX_PER_PAGE = 100;

	/**
	 * Default number of results per page.
	 *
	 * @var int
	 */
	private const DEFAULT_PER_PAGE = 20;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->rest_base = 'logs';
	}

	/**
	 * Register REST API routes.
	 */
	public function register_routes(): void {
		$site_arg = [
			'description'       => __( 'The ID of a brand site, to read its data instead of this site\'s.', 'onelogs' ),
			'type'              => 'string',
			'minLength'         => 1,
			'validate_callback' => 'rest_validate_request_arg',
		];

		register_rest_route(
			self::NAMESPACE,
			'/' . $this->rest_base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_logs' ],
					'permission_callback' => [ $this, 'can_read_logs' ],
					'args'                => $this->get_logs_args_schema() + [ 'site' => $site_arg ],
				],
			]
		);

		// Endpoint for available contexts.
		register_rest_route(
			self::NAMESPACE,
			'/' . $this->rest_base . '/contexts',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_contexts' ],
					'permission_callback' => [ $this, 'can_read_logs' ],
					'args'                => [ 'site' => $site_arg ],
				],
			]
		);

		// Endpoint for users.
		register_rest_route(
			self::NAMESPACE,
			'/' . $this->rest_base . '/users',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_users' ],
					'permission_callback' => [ $this, 'can_read_logs' ],
					'args'                => [ 'site' => $site_arg ],
				],
			]
		);

		// Endpoint for available actions.
		register_rest_route(
			self::NAMESPACE,
			'/' . $this->rest_base . '/actions',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_actions' ],
					'permission_callback' => [ $this, 'can_read_logs' ],
					'args'                => [ 'site' => $site_arg ],
				],
			]
		);
	}

	/**
	 * Whether the request may read the logs.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function can_read_logs( $request ): bool {
		return current_user_can( 'manage_options' ) || $this->is_governing_request( $request );
	}

	/**
	 * Sends a request on to the same route of a brand site, with the arguments that the route has.
	 *
	 * @param array{api_key: string, url: string} $brand_site The brand site.
	 * @param string                              $path       The path after the base of the logs routes, like `/contexts`.
	 * @param \WP_REST_Request                    $request    The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return array<int|string,mixed>|\WP_Error The brand site's answer.
	 */
	private function forward_to_brand_site( array $brand_site, string $path, WP_REST_Request $request ): array|\WP_Error {
		$args = array_intersect_key( $request->get_query_params(), $request->get_attributes()['args'] ?? [] );
		unset( $args['site'] );

		return Remote_Client::request_brand_site( $brand_site, add_query_arg( urlencode_deep( $args ), $this->rest_base . $path ) );
	}

	/**
	 * Gets a list from a brand site, which answers with it under `data`.
	 *
	 * @param array{api_key: string, url: string} $brand_site The brand site.
	 * @param string                              $path       The path after the base of the logs routes, like `/contexts`.
	 * @param \WP_REST_Request                    $request    The request object.
	 * @param callable                            $is_item    Whether a value is an item of the list. Anything else the brand site sends is left out.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 * @phpstan-param callable( mixed ): bool $is_item
	 *
	 * @return array{status: string, data: list<mixed>, meta: array<int|string,mixed>, message: string}|\WP_Error
	 */
	private function get_list_from_brand_site( array $brand_site, string $path, WP_REST_Request $request, callable $is_item ): array|\WP_Error {
		$body = $this->forward_to_brand_site( $brand_site, $path, $request );

		if ( is_wp_error( $body ) ) {
			return $body;
		}

		if ( ! is_array( $body['data'] ?? null ) ) {
			return new \WP_Error( 'onelogs_rest_invalid_response', __( 'The brand site returned an invalid response.', 'onelogs' ), [ 'status' => 500 ] );
		}

		return [
			'status'  => 'success',
			'data'    => array_values( array_filter( $body['data'], $is_item ) ),
			'meta'    => is_array( $body['meta'] ?? null ) ? $body['meta'] : [],
			'message' => __( 'Remote data fetched successfully.', 'onelogs' ),
		];
	}

	/**
	 * Prepares a log that a brand site sent: adds the site, removes HTML from the summary, and keeps only web addresses as links.
	 *
	 * The other fields stay as the brand site sent them, and can hold any type and any text.
	 *
	 * @param array<int|string,mixed>          $log        The log.
	 * @param array{name: string, url: string} $brand_site The brand site.
	 *
	 * @return array<int|string,mixed>
	 */
	private function prepare_brand_site_log( array $log, array $brand_site ): array {
		$log['summary'] = is_string( $log['summary'] ?? null ) ? htmlspecialchars( wp_strip_all_tags( $log['summary'] ), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8', false ) : '';

		if ( isset( $log['object_data']['edit_link'] ) ) {
			$log['object_data']['edit_link'] = is_string( $log['object_data']['edit_link'] ) ? esc_url_raw( $log['object_data']['edit_link'], [ 'http', 'https' ] ) : null;
		}

		$log['site_name'] = $brand_site['name'];
		$log['site_url']  = $brand_site['url'];
		$log['is_remote'] = true;

		return $log;
	}

	/**
	 * Get the schema for GET /logs endpoint arguments.
	 *
	 * @return array<string, array<string, mixed>> Argument schema.
	 */
	private function get_logs_args_schema(): array {
		return [
			'page'      => [
				'type'              => 'integer',
				'default'           => 1,
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
				'validate_callback' => [ $this, 'validate_positive_integer' ],
			],
			'per_page'  => [
				'type'              => 'integer',
				'default'           => self::DEFAULT_PER_PAGE,
				'minimum'           => 1,
				'maximum'           => self::MAX_PER_PAGE,
				'sanitize_callback' => 'absint',
				'validate_callback' => [ $this, 'validate_positive_integer' ],
			],
			'orderby'   => [
				'type'              => 'string',
				'default'           => 'created',
				'enum'              => [
					'ID',
					'site_id',
					'blog_id',
					'user_id',
					'object_id',
					'connector',
					'context',
					'action',
					'summary',
					'created',
					'ip',
				],
				'sanitize_callback' => 'sanitize_text_field',
			],
			'order'     => [
				'type'              => 'string',
				'default'           => 'desc',
				'enum'              => [ 'asc', 'desc' ],
				'sanitize_callback' => 'sanitize_text_field',
			],
			'site_id'   => [
				'type'              => 'integer',
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
				'validate_callback' => [ $this, 'validate_positive_integer' ],
			],
			'blog_id'   => [
				'type'              => 'integer',
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
				'validate_callback' => [ $this, 'validate_positive_integer' ],
			],
			'user_id'   => [
				'type'              => 'integer',
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
				'validate_callback' => [ $this, 'validate_positive_integer' ],
			],
			'connector' => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'context'   => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'action'    => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'search'    => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => [ $this, 'validate_search_term' ],
			],
			'date_from' => [
				'type'              => 'string',
				'format'            => 'date-time',
				'sanitize_callback' => [ $this, 'sanitize_datetime' ],
				'validate_callback' => [ $this, 'validate_datetime' ],
			],
			'date_to'   => [
				'type'              => 'string',
				'format'            => 'date-time',
				'sanitize_callback' => [ $this, 'sanitize_datetime' ],
				'validate_callback' => [ $this, 'validate_datetime' ],
			],
		];
	}

	/**
	 * Validate positive integer values.
	 *
	 * @param mixed $value The value to validate.
	 *
	 * @return bool True if valid, false otherwise.
	 */
	public function validate_positive_integer( $value ): bool {
		return is_numeric( $value ) && (int) $value > 0;
	}

	/**
	 * Validate search term.
	 *
	 * @param mixed $value The value to validate.
	 *
	 * @return bool True if valid, false otherwise.
	 */
	public function validate_search_term( $value ): bool {
		return is_string( $value ) && strlen( trim( $value ) ) > 0 && strlen( $value ) <= 255;
	}

	/**
	 * Validate datetime string.
	 *
	 * @param mixed $value The value to validate.
	 *
	 * @return bool True if valid, false otherwise.
	 */
	public function validate_datetime( $value ): bool {
		$timestamp = rest_parse_date( $value );

		return false !== $timestamp;
	}

	/**
	 * Sanitize datetime string.
	 *
	 * @param string $value The datetime string to sanitize.
	 *
	 * @return string Sanitized datetime string.
	 */
	public function sanitize_datetime( $value ): string {
		$value     = sanitize_text_field( $value );
		$timestamp = rest_parse_date( $value );

		if ( false === $timestamp ) {
			return '';
		}

		return gmdate( 'Y-m-d H:i:s', $timestamp );
	}

	/**
	 * Build WHERE clauses for SQL query.
	 *
	 * @param array<string, mixed> $args     The query arguments.
	 * @param array<int, mixed>    $sql_args Reference to SQL arguments array.
	 *
	 * @return array<int, string> WHERE clauses.
	 */
	private function build_where_clauses( array $args, array &$sql_args ): array {
		$where_clauses = [];

		if ( ! empty( $args['site_id'] ) ) {
			$where_clauses[] = 'site_id = %d';
			$sql_args[]      = $args['site_id'];
		}

		if ( ! empty( $args['blog_id'] ) ) {
			$where_clauses[] = 'blog_id = %d';
			$sql_args[]      = $args['blog_id'];
		}

		if ( ! empty( $args['user_id'] ) ) {
			$where_clauses[] = 'user_id = %d';
			$sql_args[]      = $args['user_id'];
		}

		if ( ! empty( $args['connector'] ) ) {
			$where_clauses[] = 'connector = %s';
			$sql_args[]      = $args['connector'];
		}

		if ( ! empty( $args['context'] ) ) {
			$where_clauses[] = 'context = %s';
			$sql_args[]      = $args['context'];
		}

		if ( ! empty( $args['action'] ) ) {
			$where_clauses[] = 'action = %s';
			$sql_args[]      = $args['action'];
		}

		if ( ! empty( $args['search'] ) ) {
			$where_clauses[] = '(summary LIKE %s OR object_id LIKE %s)';
			global $wpdb; // Add global $wpdb to access esc_like function.
			$search_term = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$sql_args[]  = $search_term;
			$sql_args[]  = $search_term;
		}

		if ( ! empty( $args['date_from'] ) ) {
			$where_clauses[] = 'created >= %s';
			$sql_args[]      = $args['date_from'];
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where_clauses[] = 'created <= %s';
			$sql_args[]      = $args['date_to'];
		}

		return $where_clauses;
	}

	/**
	 * Format log data for API response.
	 *
	 * The summary is HTML-escaped. Names and titles come as WordPress stores them: mostly escaped, but a post title can hold real markup. Decode them and print them as text, never as HTML.
	 *
	 * @param object{ID: int, site_id: int, blog_id: int, user_id: int, user_role: string, object_id: int|null, connector: string, context: string, action: string, summary: string, created: string, ip: string} $result Database result object.
	 *
	 * @return array<string, mixed> Formatted log data.
	 */
	private function format_log_data( $result ): array {

		$user_data = null;

		if ( ! empty( $result->user_id ) ) {
			$user = get_userdata( (int) $result->user_id );

			if ( $user ) {
				$user_data = [
					'id'           => (int) $user->ID,
					'display_name' => $user->display_name,
					'user_email'   => $user->user_email,
					'avatar_url'   => get_avatar_url( $user->ID ),
					'roles'        => $user->roles,
				];
			}
		}
		// Suppress object data for trashed items of trashable contexts.
		$trashable_contexts          = [ 'post', 'page', 'attachment' ];
		$should_populate_object_data = ! ( in_array( $result->context, $trashable_contexts, true ) && 'trashed' === $result->action );

		// The database returns it as a string.
		$object_id = $result->object_id ? (int) $result->object_id : null;

		$object_type = $should_populate_object_data ? $this->get_custom_object_type( $result->connector, $result->context ) : '';
		$object_data = $should_populate_object_data ? $this->get_object_data( $object_type, $object_id, $result->connector, $result->context ) : null;

		return [
			'ID'          => (int) $result->ID,
			'site_id'     => (int) $result->site_id,
			'blog_id'     => (int) $result->blog_id,
			'user_id'     => (int) $result->user_id,
			'user_role'   => $result->user_role,
			'object_id'   => $object_id,
			'connector'   => $result->connector,
			'context'     => $result->context,
			'action'      => $result->action,
			'summary'     => htmlspecialchars( html_entity_decode( $result->summary, ENT_QUOTES, 'UTF-8' ), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8' ),
			'created'     => $result->created,
			'ip'          => $result->ip,
			'user'        => $user_data,
			'object_type' => $object_type,
			'object_data' => $object_data,
		];
	}

	/**
	 * Get object type from connector and context
	 *
	 * @param string $connector The connector name.
	 * @param string $context   The context name.
	 */
	private function get_custom_object_type( string $connector, string $context ): string { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		// Map connector/context to object types.
		$type_map = [
			'posts'      => 'post',
			'pages'      => 'page',
			'media'      => 'media',
			'comments'   => 'comment',
			'users'      => 'user',
			'taxonomies' => 'term',
			'widgets'    => 'widget',
			'menus'      => 'menu',
			'plugins'    => 'plugin',
			'themes'     => 'theme',
			'settings'   => 'setting',
		];

		return $type_map[ $connector ] ?? $connector;
	}

	/**
	 * Get object data including the edit link
	 *
	 * @param string   $object_type The type of the object.
	 * @param int|null $object_id   The ID of the object.
	 * @param string   $connector   The connector name.
	 * @param string   $context     The context name.
	 *
	 * @return array<string, mixed>|null Object data or null.
	 */
	private function get_object_data( string $object_type, int|null $object_id, string $connector, string $context ): ?array { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		if ( ! $object_id ) {
			return null;
		}

		$data = [
			'id'             => $object_id,
			'edit_link'      => null,
			'edit_link_text' => null,
			'title'          => null,
			'status'         => null,
		];

		switch ( $object_type ) {
			case 'post':
				$post = get_post( $object_id );
				if ( $post ) {
					$data['title']          = $post->post_title;
					$data['status']         = $post->post_status;
					$data['edit_link']      = get_edit_post_link( $object_id, 'raw' );
					$data['edit_link_text'] = 'Edit Post';

					// Fallback for edit link.
					if ( empty( $data['edit_link'] ) ) {
						$data['edit_link'] = admin_url( 'post.php?post=' . $object_id . '&action=edit' );
					}
				}
				break;

			case 'page':
				$post = get_post( $object_id );
				if ( $post ) {
					$data['title']          = $post->post_title;
					$data['status']         = $post->post_status;
					$data['edit_link']      = get_edit_post_link( $object_id, 'raw' );
					$data['edit_link_text'] = 'Edit Page';

					// Fallback for edit link.
					if ( empty( $data['edit_link'] ) ) {
						$data['edit_link'] = admin_url( 'post.php?post=' . $object_id . '&action=edit' );
					}
				}
				break;

			case 'media':
				$post = get_post( $object_id );
				if ( $post && 'attachment' === $post->post_type ) {
					$data['title']          = $post->post_title;
					$data['edit_link']      = get_edit_post_link( $object_id, 'raw' );
					$data['edit_link_text'] = 'Edit Media';

					// Fallback for edit link.
					if ( empty( $data['edit_link'] ) ) {
						$data['edit_link'] = admin_url( 'post.php?post=' . $object_id . '&action=edit' );
					}
				}
				break;

			case 'comment':
				$comment = get_comment( $object_id );
				if ( $comment ) {
					$data['title']          = wp_trim_words( $comment->comment_content, 10 );
					$data['status']         = $comment->comment_approved;
					$data['edit_link']      = get_edit_comment_link( $object_id );
					$data['edit_link_text'] = 'Edit Comment';

					// Fallback for edit link.
					if ( empty( $data['edit_link'] ) ) {
						$data['edit_link'] = admin_url( 'comment.php?action=editcomment&c=' . $object_id );
					}
				}
				break;

			case 'user':
				$user = get_userdata( $object_id );
				if ( $user ) {
					$data['title']          = $user->display_name;
					$data['edit_link']      = get_edit_user_link( $object_id );
					$data['edit_link_text'] = 'Edit User';

					// Fallback for edit link.
					if ( empty( $data['edit_link'] ) ) {
						$data['edit_link'] = admin_url( 'user-edit.php?user_id=' . $object_id );
					}
				}
				break;

			case 'term':
				$term = get_term( $object_id );
				if ( $term && ! is_wp_error( $term ) ) {
					$data['title']          = $term->name;
					$data['edit_link']      = get_edit_term_link( $object_id, $term->taxonomy );
					$data['edit_link_text'] = 'Edit Term';

					// Fallback for edit link.
					if ( empty( $data['edit_link'] ) || is_wp_error( $data['edit_link'] ) ) {
						$data['edit_link'] = admin_url( 'term.php?taxonomy=' . $term->taxonomy . '&tag_ID=' . $object_id );
					}
				}
				break;

			case 'menu':
				$menu = wp_get_nav_menu_object( $object_id );
				if ( $menu ) {
					$data['title']          = $menu->name;
					$data['edit_link']      = admin_url( 'nav-menus.php?action=edit&menu=' . $object_id );
					$data['edit_link_text'] = 'Edit Menu';
				}
				break;

			case 'plugin':
				$data['title']          = $context;
				$data['edit_link']      = admin_url( 'plugins.php' );
				$data['edit_link_text'] = 'View Plugins';
				break;

			case 'theme':
				$data['title']          = $context;
				$data['edit_link']      = admin_url( 'themes.php' );
				$data['edit_link_text'] = 'View Themes';
				break;

			case 'widget':
				$data['edit_link']      = admin_url( 'widgets.php' );
				$data['edit_link_text'] = 'Edit Widgets';
				break;

			case 'setting':
				$data['title']          = $context;
				$data['edit_link']      = admin_url( 'options-general.php' );
				$data['edit_link_text'] = 'Edit Settings';
				break;
		}

		return $data;
	}

	/**
	 * Get the logs of this site or of a brand site, with filtering and pagination.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return \WP_REST_Response|\WP_Error Response object or error.
	 */
	public function get_logs( WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		if ( null !== $request['site'] ) {
			$brand_site = self::get_site( (string) $request['site'] );
			if ( is_wp_error( $brand_site ) ) {
				return $brand_site;
			}

			$list = $this->get_list_from_brand_site( $brand_site, '', $request, 'is_array' );

			if ( is_wp_error( $list ) ) {
				return $list;
			}

			$list['data'] = array_map( fn ( array $log ): array => $this->prepare_brand_site_log( $log, $brand_site ), $list['data'] );

			return rest_ensure_response( $list );
		}

		$params   = $request->get_params();
		$page     = filter_var(
			$params['page'] ?? 1,
			FILTER_VALIDATE_INT,
			[
				'options' => [
					'default'   => 1,
					'min_range' => 1,
				],
			]
		);
		$per_page = filter_var(
			$params['per_page'] ?? self::DEFAULT_PER_PAGE,
			FILTER_VALIDATE_INT,
			[
				'options' => [
					'default'   => self::DEFAULT_PER_PAGE,
					'min_range' => 1,
					'max_range' => self::MAX_PER_PAGE,
				],
			]
		);

		$result = $this->get_local_logs( $params, $page, $per_page );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			[
				'status'  => 'success',
				'data'    => $result['logs'],
				'meta'    => [
					'total'       => $result['total'],
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => max( 1, (int) ceil( $result['total'] / $per_page ) ),
				],
				'message' => __( 'Logs fetched successfully.', 'onelogs' ),
			]
		);
	}

	/**
	 * Get local logs from current site.
	 *
	 * @param array<string,mixed> $params   The filters and the order.
	 * @param int                 $page     The page.
	 * @param int                 $per_page The number of logs on a page.
	 *
	 * @return array{logs: array<string,mixed>[], total: int}|\WP_Error The page's logs and the number of logs on all pages, or an error.
	 */
	private function get_local_logs( array $params, int $page, int $per_page ): array|\WP_Error {
		global $wpdb;

		$orderby = sanitize_text_field( $params['orderby'] ?? 'created' );
		$order   = strtoupper( sanitize_text_field( $params['order'] ?? 'DESC' ) );

		$allowed_fields  = [
			'ID',
			'site_id',
			'blog_id',
			'user_id',
			'object_id',
			'connector',
			'context',
			'action',
			'summary',
			'created',
			'ip',
		];
		$orderby_field   = in_array( $orderby, $allowed_fields, true ) ? $orderby : 'created';
		$order_direction = 'ASC' === $order ? 'ASC' : 'DESC';

		$sql_args      = [ $wpdb->prefix . 'stream' ];
		$where_clauses = $this->build_where_clauses( $params, $sql_args );
		$from          = 'FROM %i WHERE ' . implode( ' AND ', [ '1=1', ...$where_clauses ] );
		$count_sql     = "SELECT COUNT(*) {$from}";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $sql_args ) );

		// Logs with the same value are ordered by ID, so that each one is on one page only.
		$sql = "SELECT * {$from} ORDER BY {$orderby_field} {$order_direction}, ID {$order_direction} LIMIT %d OFFSET %d";

		$sql_args[] = $per_page;
		$sql_args[] = ( $page - 1 ) * $per_page;

		/**
		 * We require to perform the direct query here to get distinct logs. Stream does not have a dedicated method for this.
		 * We have not added caching here as logs can change frequently.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$results = $wpdb->get_results( $wpdb->prepare( $sql, $sql_args ) );

		if ( ! is_array( $results ) || '' !== $wpdb->last_error ) {
			return new \WP_Error(
				'database_error',
				__( 'Failed to retrieve logs from database.', 'onelogs' ),
				[ 'status' => 500 ]
			);
		}

		return [
			'logs'  => array_map( [ $this, 'format_log_data' ], $results ),
			'total' => $total,
		];
	}

	/**
	 * Gets the values that a column of the current site's logs has.
	 *
	 * @param string $column The column.
	 * @phpstan-param 'action'|'context' $column
	 *
	 * @return string[]
	 */
	private function get_column_values( string $column ): array {
		global $wpdb;

		/**
		 * We require to perform the direct query here. Stream does not have a dedicated method for this.
		 * We have not added caching here as the values can change frequently with user activity.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT %i FROM %i WHERE %i != '' ORDER BY %i ASC", $column, $wpdb->prefix . 'stream', $column, $column ) );
	}

	/**
	 * Get all available contexts from the database.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function get_contexts( WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		return $this->get_values_response( $request, 'context' );
	}

	/**
	 * Get all available actions from the database.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function get_actions( WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		return $this->get_values_response( $request, 'action' );
	}

	/**
	 * Gets the response with the values that a column of the logs has, on this site or on a brand site.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @param string           $column  The column. Its route has the same name, in the plural.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 * @phpstan-param 'action'|'context' $column
	 */
	private function get_values_response( WP_REST_Request $request, string $column ): WP_REST_Response|\WP_Error {
		if ( null !== $request['site'] ) {
			$brand_site = self::get_site( (string) $request['site'] );

			return is_wp_error( $brand_site ) ? $brand_site : rest_ensure_response( $this->get_list_from_brand_site( $brand_site, "/{$column}s", $request, 'is_string' ) );
		}

		return rest_ensure_response(
			[
				'status'  => 'success',
				'data'    => $this->get_column_values( $column ),
				'meta'    => [],
				'message' => __( 'Local data fetched successfully.', 'onelogs' ),
			]
		);
	}

	/**
	 * Get all users who have logs.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return \WP_REST_Response|\WP_Error Response object with users list or error.
	 */
	public function get_users( WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		global $wpdb;

		if ( null !== $request['site'] ) {
			$brand_site = self::get_site( (string) $request['site'] );

			return is_wp_error( $brand_site ) ? $brand_site : rest_ensure_response( $this->get_list_from_brand_site( $brand_site, '/users', $request, 'is_array' ) );
		}

		// Fetch distinct user IDs from the stream table.

		/**
		 * We require to perform the direct query here to get distinct user IDs. Stream does not have a dedicated method for this.
		 * We have not added caching here as user IDs can change frequently with user deletions/additions.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT user_id FROM %i WHERE user_id > 0', $wpdb->prefix . 'stream' ) );

		if ( '' !== $wpdb->last_error ) {
			return new \WP_Error(
				'database_error',
				__( 'Failed to retrieve users from the database.', 'onelogs' ),
				[ 'status' => 500 ]
			);
		}

		if ( empty( $results ) ) {
			return rest_ensure_response(
				[
					'status'  => 'success',
					'data'    => [],
					'meta'    => [],
					'message' => __( 'No users found in stream.', 'onelogs' ),
				]
			);
		}

		// Prepare query for get_users().
		$args = [
			'include' => $results,
			'orderby' => 'display_name',
			'order'   => 'ASC',
			'fields'  => [ 'ID', 'display_name', 'user_login', 'user_email' ],
		];

		$users_query = get_users( $args );

		$users = [];
		foreach ( $users_query as $user ) {
			$users[] = [
				'id'           => (int) $user->ID,
				'display_name' => $user->display_name ?: __( 'Unknown User', 'onelogs' ),
				'user_login'   => $user->user_login,
				'user_email'   => $user->user_email,
				'avatar_url'   => get_avatar_url( $user->ID ),
			];
		}

		$response = [
			'status'  => 'success',
			'data'    => $users,
			'meta'    => [ 'total' => count( $users ) ],
			'message' => __( 'Local data fetched successfully.', 'onelogs' ),
		];

		return rest_ensure_response( $response );
	}
}
