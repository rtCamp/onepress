<?php
/**
 * This is routes for Settings options.
 *
 * @package OneAccess
 */

declare(strict_types = 1);

namespace OneAccess\Modules\Rest;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;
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
		 * Register a route for health-check.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/health-check',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'health_check' ],
				'permission_callback' => [ $this, 'is_governing_request' ],
			]
		);

		/**
		 * Register a route to get api key option.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/secret-key',
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_secret_key' ],
					'permission_callback' => [ self::class, 'permission_callback' ],
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'regenerate_secret_key' ],
					'permission_callback' => [ self::class, 'permission_callback' ],
				],
			]
		);

		/**
		 * Register a route to connect a brand site to this governing site.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/connect-brand-site',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'connect_brand_site' ],
				'permission_callback' => static fn (): bool => Settings::is_governing_site() && self::permission_callback(),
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
				'permission_callback' => static fn (): bool => Settings::is_governing_site() && self::permission_callback(),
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
		 * Register a route to manage governing site.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/governing-site',
			[
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'connect_governing_site' ],
					'permission_callback' => [ $this, 'can_connect_governing_site' ],
				],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_governing_site' ],
					'permission_callback' => [ self::class, 'permission_callback' ],
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'remove_governing_site' ],
					'permission_callback' => [ $this, 'can_remove_governing_site' ],
				],
			],
		);
	}

	/**
	 * Health check endpoint.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function health_check(): WP_REST_Response|\WP_Error {

		return rest_ensure_response(
			[
				'success' => true,
				'message' => __( 'Health check passed successfully.', 'oneaccess' ),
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

	/**
	 * Allows a governing site holding this brand site's API key to connect it.
	 *
	 * Fails if the site is already connected to a different governing site.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function can_connect_governing_site( $request ): bool|\WP_Error {
		if ( ! Settings::is_consumer_site() ) {
			return false;
		}

		$site_url = $this->get_requesting_site_url( $request );

		// Bail if the site URL is empty or the API key doesn't match.
		if ( '' === $site_url || ! $this->has_api_key( $request, Settings::get_api_key() ) ) {
			return false;
		}

		// Never repoint a connected brand.
		$governing_site_url = Settings::get_parent_site_url();
		if ( ! empty( $governing_site_url ) && Utils::normalize_url( $governing_site_url ) !== $site_url ) {
			return new \WP_Error(
				'oneaccess_already_connected',
				__( 'This site is already connected to a different governing site. Disconnect it there first.', 'oneaccess' ),
				[ 'status' => 409 ]
			);
		}

		return true;
	}

	/**
	 * Allows the brand site's admins or its authenticated governing site to disconnect it.
	 *
	 * The governing site may repeat a disconnect after the brand has already been disconnected.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function can_remove_governing_site( $request ): bool {
		if ( self::permission_callback() ) {
			return true;
		}

		if ( ! Settings::is_consumer_site() ) {
			return false;
		}

		$site_url = $this->get_requesting_site_url( $request );
		if ( '' === $site_url || ! $this->has_api_key( $request, Settings::get_api_key() ) ) {
			return false;
		}

		$parent_site_url = Settings::get_parent_site_url();

		return empty( $parent_site_url ) || Utils::normalize_url( $parent_site_url ) === $site_url;
	}

	/**
	 * Connects this brand site to the governing site that sent the request, or confirms it's already connected to it.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function connect_governing_site( $request ): WP_REST_Response|\WP_Error {
		if ( empty( Settings::get_parent_site_url() ) ) {
			Settings::set_parent_site_url( $this->get_requesting_site_url( $request ) );
		}

		return rest_ensure_response(
			[
				'success' => true,
				'message' => __( 'Connected to the governing site.', 'oneaccess' ),
			]
		);
	}

	/**
	 * Get governing site url.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_governing_site(): WP_REST_Response|\WP_Error {
		$governing_site_url = Settings::get_parent_site_url();

		return rest_ensure_response(
			[
				'success'            => true,
				'governing_site_url' => $governing_site_url,
			]
		);
	}

	/**
	 * Remove governing site url.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function remove_governing_site(): WP_REST_Response|\WP_Error {
		delete_option( Settings::OPTION_CONSUMER_PARENT_SITE_URL );

		return rest_ensure_response(
			[
				'success' => true,
				'message' => __( 'Governing site removed successfully.', 'oneaccess' ),
			]
		);
	}

	/**
	 * Get the secret key.
	 */
	public function get_secret_key(): \WP_REST_Response|\WP_Error {
		$secret_key = Settings::get_api_key();

		return new \WP_REST_Response(
			[
				'success'    => true,
				'secret_key' => $secret_key,
			]
		);
	}

	/**
	 * Regenerate the secret key.
	 */
	public function regenerate_secret_key(): \WP_REST_Response|\WP_Error {

		$regenerated_key = Settings::regenerate_api_key();

		return new \WP_REST_Response(
			[
				'success'    => true,
				'message'    => __( 'Secret key regenerated successfully.', 'oneaccess' ),
				'secret_key' => $regenerated_key,
			]
		);
	}
}
