<?php
/**
 * Shared utilities functions for internal plugin use.
 *
 * Utilities are a domain antipattern - where ever possible, colocate methods with their related classes.
 *
 * @package OneSearch
 */

declare(strict_types = 1);

namespace OneSearch;

/**
 * Class - Utils
 *
 * Shared utilities, such as `normalize_url()`, live in the framework's `Utils`.
 */
final class Utils {
	/**
	 * Logs a message to the PHP error log when debugging is enabled.
	 *
	 * @param string $message The message to log. Will be prefixed with the plugin name.
	 */
	public static function log( string $message ): void {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging.
		error_log( 'OneSearch: ' . $message );
	}
}
