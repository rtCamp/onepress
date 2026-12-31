<?php
/**
 * Sends the requests between a governing site and its brand sites.
 *
 * @package OneAccess\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Modules\Rest;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Utils;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils as Framework_Utils;

/**
 * Class - Remote_Client
 */
class Remote_Client {
	/**
	 * Asks the governing site to remove this brand site from its shared sites.
	 *
	 * @return true|\WP_Error True if the governing site removed this site.
	 */
	public static function deregister_from_governing_site(): true|\WP_Error {
		// Only call on brand sites.
		if ( ! Settings::is_consumer_site() ) {
			return new \WP_Error(
				'oneaccess_unauthorized_site',
				__( 'The requesting site is not a shared brand site.', 'oneaccess' ),
			);
		}

		$parent_url = Settings::get_parent_site_url();
		if ( empty( $parent_url ) ) {
			return new \WP_Error(
				'oneaccess_no_parent',
				__( 'No governing site is configured.', 'oneaccess' ),
			);
		}

		// Child authenticating to the governing site.
		$our_public_key = Settings::get_api_key();
		if ( empty( $our_public_key ) ) {
			return new \WP_Error(
				'oneaccess_no_key',
				__( 'No API key is configured.', 'oneaccess' ),
			);
		}

		$response = self::request(
			$parent_url,
			'brand-site',
			$our_public_key,
			[
				'method' => \WP_REST_Server::DELETABLE,
			]
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		// The governing site only authenticates brand sites it lists with a matching key.
		if ( 401 === $code || 403 === $code ) {
			return new \WP_Error(
				'oneaccess_unrecognized_site',
				__( 'The governing site does not recognize this site.', 'oneaccess' ),
				[ 'status' => $code ]
			);
		}

		if ( 200 !== $code ) {
			return new \WP_Error(
				'oneaccess_rest_failed_to_connect',
				__( 'Failed to connect to the governing site.', 'oneaccess' ),
				[
					'status' => $code,
					'body'   => wp_remote_retrieve_body( $response ),
				]
			);
		}

		return true;
	}

	/**
	 * Tells a brand site to forget this governing site, so it drops the connection.
	 *
	 * Failures are logged, since a brand site that can't be reached can still be disconnected from its own settings.
	 *
	 * @param array{url: string, api_key: string} $site_data The brand site, with its stored key.
	 *
	 * @return bool True if the brand site confirmed it.
	 */
	public static function disconnect_brand_site( array $site_data ): bool {
		if ( empty( $site_data['url'] ) || empty( $site_data['api_key'] ) ) {
			return false;
		}

		$response = self::request(
			$site_data['url'],
			'governing-site',
			$site_data['api_key'],
			[
				'method'  => \WP_REST_Server::DELETABLE,
				'timeout' => 5, // phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout.timeout_timeout -- Only runs when an admin removes a brand site.
			]
		);

		$code = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			Utils::log( sprintf( 'Could not disconnect the brand site %s: %s', $site_data['url'], is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . $code ) );
			return false;
		}

		return true;
	}

	/**
	 * Runs a brand site's health check, which also connects it to this governing site.
	 *
	 * @param string $url     The brand site's URL.
	 * @param string $api_key The brand site's API key.
	 *
	 * @return true|\WP_Error True if the brand site accepted the key.
	 */
	public static function check_brand_site( string $url, string $api_key ): true|\WP_Error {
		$response = self::request(
			$url,
			'governing-site',
			$api_key,
			[
				'method'  => \WP_REST_Server::CREATABLE,
				'timeout' => 5, // phpcs:ignore WordPressVIPMinimum.Performance.RemoteRequestTimeout.timeout_timeout -- An admin is waiting for the answer.
			]
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			return true;
		}

		if ( 401 === $code || 403 === $code ) {
			return new \WP_Error( 'oneaccess_bad_key', __( 'The brand site rejected this API key. Copy the key from the brand site\'s OneAccess settings and try again.', 'oneaccess' ), [ 'status' => 400 ] );
		}

		if ( 409 === $code ) {
			return new \WP_Error( 'oneaccess_already_connected', __( 'This brand site is already connected to a different governing site. Disconnect it there first, then try again.', 'oneaccess' ), [ 'status' => 409 ] );
		}

		return new \WP_Error( 'oneaccess_health_check_failed', __( 'Could not reach the brand site. Check the URL, and that OneAccess is active there, then try again.', 'oneaccess' ), [ 'status' => 502 ] );
	}

	/**
	 * Sends a request to a OneAccess route on another site, signed with the API key that site checks and this site's URL.
	 *
	 * @param string              $site_url The other site's URL.
	 * @param string              $route    The route, relative to the OneAccess namespace, with any query string.
	 * @param string              $api_key  The API key the other site checks.
	 * @param array<string,mixed> $args     Extra request arguments, like the method, body and timeout.
	 * @param bool                $no_cache Whether to ask caches in front of the other site for a fresh response.
	 *
	 * @return array<string,mixed>|\WP_Error The response.
	 */
	public static function request( string $site_url, string $route, string $api_key, array $args = [], bool $no_cache = false ): array|\WP_Error {
		if ( '' === $site_url || '' === $api_key ) {
			return new \WP_Error( 'oneaccess_missing_site_data', __( 'The site\'s URL or API key is missing.', 'oneaccess' ) );
		}

		$args['headers'] = array_merge(
			(array) ( $args['headers'] ?? [] ),
			[
				'X-OneAccess-Token'    => $api_key,
				'X-OneAccess-Site-URL' => Framework_Utils::get_current_site_url(),
			]
		);

		if ( $no_cache ) {
			$args['headers']['Cache-Control'] = 'no-cache';
		}

		return wp_safe_remote_request(
			sprintf( '%s/wp-json/%s/%s', untrailingslashit( $site_url ), Abstract_REST_Controller::NAMESPACE, ltrim( $route, '/' ) ),
			$args
		);
	}
}
