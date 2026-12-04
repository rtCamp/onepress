<?php
/**
 * Base REST controller class.
 *
 * Includes the hook registration and the authentication of requests between a governing site and its brand sites.
 * The plugin's controllers set the REST namespace and the headers that carry the API key and the sender's URL.
 *
 * @package rtCamp\OnePress\Framework\Rest
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Rest;

use WP_REST_Controller;
use rtCamp\OnePress\Framework\Connection\Site_Connection;
use rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;
use rtCamp\OnePress\Framework\Utils;

/**
 * Class - Abstract_REST_Controller
 */
abstract class Abstract_REST_Controller extends WP_REST_Controller implements Registrable {
	/**
	 * The request header that carries the API key.
	 */
	protected string $token_header = '';

	/**
	 * The request header that carries the URL of the site that sent the request.
	 */
	protected string $site_url_header = '';

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		add_filter( 'rest_post_dispatch', [ $this, 'handle_vip_reached_origin' ], 10, 3 );
	}

	/**
	 * {@inheritDoc}
	 *
	 * We throw an exception here to force the child class to implement this method.
	 *
	 * @throws \Exception If method not implemented.
	 *
	 * @codeCoverageIgnore
	 */
	public function register_routes(): void {
		throw new \Exception( __FUNCTION__ . ' Method not implemented.' );
	}

	/**
	 * Marks the 502 and 503 errors of the plugin's routes as coming from the site, on VIP.
	 *
	 * VIP's edge swaps a 502 or 503 body for its error page unless the response says it came from the site.
	 *
	 * @see https://docs.wpvip.com/infrastructure/edge-servers/custom-error-pages/.
	 *
	 * @param \WP_HTTP_Response $response The response.
	 * @param \WP_REST_Server   $server   The REST server.
	 * @param \WP_REST_Request  $request  The request.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function handle_vip_reached_origin( \WP_HTTP_Response $response, \WP_REST_Server $server, \WP_REST_Request $request ): \WP_HTTP_Response { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		if (
			in_array( $response->get_status(), [ 502, 503 ], true ) &&
			str_starts_with( $request->get_route(), '/' . $this->namespace . '/' ) &&
			defined( 'VIP_GO_APP_ENVIRONMENT' )
		) {
			$response->header( 'x-vip-reached-origin', 'true' );
		}

		return $response;
	}

	/**
	 * Whether the request is from a brand site of this governing site, signed with that brand's API key.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function is_brand_request( $request ): bool {
		$connection = $this->get_site_connection();

		if ( ! $connection->is_governing_site() ) {
			return false;
		}

		$shared_sites = $connection->get_shared_sites();
		$site_url     = $this->get_requesting_site_url( $request );

		return $this->has_api_key( $request, $shared_sites[ $site_url ]['api_key'] ?? '' );
	}

	/**
	 * Whether the request is from the governing site this brand site is connected to, signed with this site's API key.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function is_governing_request( $request ): bool {
		$connection = $this->get_site_connection();

		if ( ! $connection->is_consumer_site() ) {
			return false;
		}

		$governing_site_url = $connection->get_parent_site_url();
		$governing_site_url = ! empty( $governing_site_url ) ? Utils::normalize_url( $governing_site_url ) : null;

		return $governing_site_url === $this->get_requesting_site_url( $request )
			&& $this->has_api_key( $request, $connection->get_api_key() );
	}

	/**
	 * Gets the plugin's site connection, whose settings authenticate the requests.
	 */
	abstract protected function get_site_connection(): Site_Connection;

	/**
	 * Gets the normalized URL of the site that sent the request, from its site URL header.
	 *
	 * @param \WP_REST_Request<array<string,mixed>>|\WP_REST_Request<array{}> $request Request.
	 *
	 * @return string The normalized URL, or an empty string if the header is missing or invalid.
	 */
	protected function get_requesting_site_url( $request ): string {
		$header   = $request->get_header( $this->site_url_header );
		$site_url = ! empty( $header ) ? esc_url_raw( wp_unslash( $header ) ) : '';
		$parsed   = wp_parse_url( $site_url );

		return ! empty( $parsed['scheme'] ) && ! empty( $parsed['host'] ) ? Utils::normalize_url( $site_url ) : '';
	}

	/**
	 * Whether the request's token header is the given API key.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 * @param string                                $api_key The API key the sender should hold.
	 */
	protected function has_api_key( $request, string $api_key ): bool {
		$token = (string) $request->get_header( $this->token_header );

		return '' !== $api_key && '' !== $token && hash_equals( $api_key, $token );
	}
}
