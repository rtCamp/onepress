<?php
/**
 * Sends the requests between a governing site and its brand sites.
 *
 * @package OneAccess\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Modules\Rest;

use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;

/**
 * Class - Remote_Client
 */
final class Remote_Client {
	/**
	 * Connects a brand site to this governing site, after checking the brand site accepts its API key.
	 *
	 * @param string $url     The brand site's URL.
	 * @param string $api_key The brand site's API key.
	 *
	 * @return true|\WP_Error True if the brand site is connected to this site.
	 */
	public static function connect_brand_site( string $url, string $api_key ): true|\WP_Error {
		$response = self::request( $url, 'governing-site', $api_key, [ 'method' => \WP_REST_Server::CREATABLE ] );

		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'oneaccess_brand_site_unreachable', __( 'Could not reach the brand site. Check the URL, and that OneAccess is active there, then try again.', 'oneaccess' ), [ 'status' => 502 ] );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			return true;
		}

		if ( 401 === $code || 403 === $code ) {
			return new \WP_Error( 'oneaccess_bad_key', __( 'The brand site rejected this API key. Copy the key from the brand site\'s OneAccess settings and try again.', 'oneaccess' ), [ 'status' => 400 ] );
		}

		if ( 409 === $code ) {
			return new \WP_Error( 'oneaccess_already_connected', __( 'This brand site is already connected to a different governing site. Disconnect it there first, then try again.', 'oneaccess' ), [ 'status' => 409 ] );
		}

		if ( $code >= 500 ) {
			return new \WP_Error(
				'oneaccess_remote_server_error',
				sprintf(
					/* translators: %d: HTTP response code. */
					__( 'The brand site responded with an HTTP %d error. Try again later.', 'oneaccess' ),
					$code
				),
				[ 'status' => 502 ]
			);
		}

		return new \WP_Error(
			'oneaccess_unexpected_response',
			sprintf(
				/* translators: %d: HTTP response code. */
				__( 'The brand site returned an unexpected HTTP %d response. Check its URL and OneAccess configuration.', 'oneaccess' ),
				$code
			),
			[ 'status' => 502 ]
		);
	}

	/**
	 * Tells a brand site to forget this governing site, so it drops the connection.
	 *
	 * @param string $url     The brand site's URL.
	 * @param string $api_key The brand site's API key.
	 *
	 * @return true|\WP_Error True if the brand site confirmed it.
	 */
	public static function disconnect_brand_site( string $url, string $api_key ): true|\WP_Error {
		$response = self::request( $url, 'governing-site', $api_key, [ 'method' => \WP_REST_Server::DELETABLE ] );

		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			return true;
		}

		return new \WP_Error( 'oneaccess_disconnect_failed', __( 'The brand site did not confirm disconnection. It may still be connected; if so, remove this governing site from its OneAccess settings.', 'oneaccess' ), [ 'status' => 502 ] );
	}

	/**
	 * Sends a request to a OneAccess route on another site, signed with the API key that site checks and this site's URL.
	 *
	 * @param string              $site_url The other site's URL.
	 * @param string              $route    The route, relative to the OneAccess namespace, with any query string.
	 * @param string              $api_key  The API key the other site checks.
	 * @param array<string,mixed> $args     Extra request arguments, like the method, body and timeout.
	 *
	 * @return array<string,mixed>|\WP_Error The response.
	 */
	public static function request( string $site_url, string $route, string $api_key, array $args = [] ): array|\WP_Error {
		if ( '' === $site_url || '' === $api_key ) {
			return new \WP_Error( 'oneaccess_missing_site_data', __( 'The site\'s URL or API key is missing.', 'oneaccess' ) );
		}

		$args['headers'] = array_merge(
			(array) ( $args['headers'] ?? [] ),
			[
				'X-OneAccess-Token'    => $api_key,
				'X-OneAccess-Site-URL' => Utils::get_current_site_url(),
			]
		);

		return wp_safe_remote_request(
			sprintf( '%s/wp-json/%s/%s', untrailingslashit( $site_url ), Abstract_REST_Controller::NAMESPACE, ltrim( $route, '/' ) ),
			$args
		);
	}
}
