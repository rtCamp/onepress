<?php
/**
 * This is routes for Settings options.
 *
 * @package OneAccess
 */

declare(strict_types = 1);

namespace OneAccess\Modules\Rest;

use OneAccess\Modules\Settings\Settings;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class Basic_Options_Controller
 */
class Basic_Options_Controller extends Abstract_REST_Controller {
	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		/**
		 * Register a route to connect a brand site to this governing site.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/connect-brand-site',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'connect_brand_site' ],
				'permission_callback' => static fn (): bool => Settings::is_governing_site() && current_user_can( 'oneaccess_manage_settings' ),
				'args'                => [
					'url'     => [
						'required' => true,
						'type'     => 'string',
						'format'   => 'uri',
					],
					'api_key' => [
						'required' => true,
						'type'     => 'string',
					],
				],
			]
		);

		/**
		 * Register a route to disconnect a brand site from this governing site.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/disconnect-brand-site',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'disconnect_brand_site' ],
				'permission_callback' => static fn (): bool => Settings::is_governing_site() && current_user_can( 'oneaccess_manage_settings' ),
				'args'                => [
					'url'     => [
						'required' => true,
						'type'     => 'string',
						'format'   => 'uri',
					],
					'api_key' => [
						'required' => true,
						'type'     => 'string',
					],
				],
			]
		);
	}

	/**
	 * Connects a brand site to this governing site.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function connect_brand_site( \WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		// The schema requires both as strings.
		$connected = Remote_Client::connect_brand_site( (string) $request['url'], trim( (string) $request['api_key'] ) );

		if ( is_wp_error( $connected ) ) {
			return $connected;
		}

		return rest_ensure_response(
			[
				'success' => true,
				'message' => __( 'Brand site connected.', 'oneaccess' ),
			]
		);
	}

	/**
	 * Disconnects a brand site from this governing site.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function disconnect_brand_site( \WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		// The schema requires both as strings.
		$disconnected = Remote_Client::disconnect_brand_site( (string) $request['url'], trim( (string) $request['api_key'] ) );

		if ( is_wp_error( $disconnected ) ) {
			return $disconnected;
		}

		return rest_ensure_response(
			[
				'success' => true,
				'message' => __( 'Brand site disconnected.', 'oneaccess' ),
			]
		);
	}
}
