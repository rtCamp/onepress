<?php
/**
 * Autoloader trait for the OnePress plugins.
 *
 * Wraps the Composer autoloader to provide graceful failure if it is missing.
 *
 * A plugin's autoloader runs before Composer's, so it must load this file by path from the plugin's vendor-prefixed
 * directory, and handle that file being missing itself.
 *
 * @package rtCamp\OnePress\Framework
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework;

/**
 * Trait - AutoloaderTrait
 */
trait AutoloaderTrait {
	/**
	 * The error message to display when the autoloader is missing.
	 *
	 * Implemented by each plugin, so the message names the plugin and is translated in the plugin's text domain.
	 */
	abstract private static function get_autoloader_error_message(): string;

	/**
	 * Attempts to load the autoloader file, if it exists.
	 *
	 * @param string $autoloader_file The path to the autoloader file.
	 *
	 * @return bool Whether the autoloader was successfully loaded.
	 */
	private static function require_autoloader( string $autoloader_file ): bool {
		// Track the files already loaded, so later calls return the first result.
		static $loaded = [];
		if ( isset( $loaded[ $autoloader_file ] ) ) {
			return $loaded[ $autoloader_file ];
		}

		if ( ! is_readable( $autoloader_file ) ) {
			self::missing_autoloader_notice();
			return false;
		}

		$loaded[ $autoloader_file ] = (bool) require_once $autoloader_file; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- Autoloader is a Composer file.

		return $loaded[ $autoloader_file ];
	}

	/**
	 * Displays a notice if the autoloader is missing.
	 */
	private static function missing_autoloader_notice(): void {
		$hooks = [
			'admin_notices',
			'network_admin_notices',
		];

		foreach ( $hooks as $hook ) {
			add_action(
				$hook,
				static function (): void {
					$error_message = self::get_autoloader_error_message();
					_doing_it_wrong( self::class, esc_html( $error_message ), '0.1.0' );

					wp_admin_notice(
						esc_html( $error_message ),
						[
							'type'    => 'error',
							'dismiss' => false,
						]
					);
				}
			);
		}
	}
}
