<?php
/**
 * Plugin Name: OnePress - Localhost Helper
 * Description: Lets the wp-env sites reach each other. In a wp-env container, `localhost` is the container itself, so requests to another site at `http://localhost:<port>` are rerouted to the host through host.docker.internal.
 * Version: 1.0.0
 * Author: rtCamp
 * License: GPL-2.0-or-later
 *
 * @package OnePress\Dev
 */

declare( strict_types = 1 );

namespace OnePress\Localhost_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a URL points at a wp-env site: `localhost`, or `host.docker.internal` once rerouted.
 *
 * @param string $url The request URL.
 */
function is_local_url( string $url ): bool {
	$host = wp_parse_url( $url, PHP_URL_HOST );

	return in_array( $host, [ 'localhost', 'host.docker.internal' ], true );
}

// Allow requests to the local sites, which `reject_unsafe_urls` would otherwise block as private addresses.
add_filter( // phpcs:ignore WordPressVIPMinimum.Hooks.RestrictedHooks.http_request_args
	'http_request_args',
	static function ( array $args, string $url ): array {
		if ( ! is_local_url( $url ) ) {
			return $args;
		}

		$args['reject_unsafe_urls'] = false;
		return $args;
	},
	PHP_INT_MAX,
	2,
);

// Reroute every request to localhost to host.docker.internal, keeping the original Host header.
add_filter(
	'pre_http_request',
	static function ( $preempt, array $args, string $url ) {
		// Bail if another filter is already providing a response.
		if ( false !== $preempt ) {
			return $preempt;
		}

		// Only reroute `localhost`. Any other host, including the rerouted `host.docker.internal` request below,
		// goes out unchanged; re-sending it from here would run this filter again, forever.
		$parsed = wp_parse_url( $url );
		if ( ! is_array( $parsed ) || 'localhost' !== ( $parsed['host'] ?? '' ) ) {
			return $preempt;
		}

		$original_host = $parsed['host'] . ( isset( $parsed['port'] ) ? ':' . (int) $parsed['port'] : '' );

		$rewritten_url = str_replace( '://localhost', '://host.docker.internal', $url );

		if ( empty( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
			$args['headers'] = [];
		}
		$args['headers']['Host'] = $original_host;
		return wp_remote_request( $rewritten_url, $args );
	},
	PHP_INT_MAX,
	3,
);
