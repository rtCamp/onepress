<?php
/**
 * Autoloader for PHP classes inside plugin.
 *
 * Wraps the Composer autoloader to provide graceful failure if it is missing.
 *
 * @package OneSearch
 */

declare(strict_types = 1);

namespace OneSearch;

use OneSearch\Vendor\rtCamp\OnePress\Framework\AutoloaderTrait;

if ( ! trait_exists( AutoloaderTrait::class ) ) {
	if ( ! is_readable( ONESEARCH_DIR . 'vendor-prefixed/rtcamp/onepress-framework/src/AutoloaderTrait.php' ) ) {
		foreach ( [ 'admin_notices', 'network_admin_notices' ] as $onesearch_hook ) {
			add_action(
				$onesearch_hook,
				static function (): void {
					wp_admin_notice(
						esc_html( __( 'OneSearch: The Composer autoloader was not found. If you installed the plugin from the GitHub source code, make sure to run `composer install`.', 'onesearch' ) ),
						[
							'type'    => 'error',
							'dismiss' => false,
						]
					);
				}
			);
		}

		return;
	}

	require_once ONESEARCH_DIR . 'vendor-prefixed/rtcamp/onepress-framework/src/AutoloaderTrait.php';
}

/**
 * Class - Autoloader
 */
final class Autoloader {
	use AutoloaderTrait;

	/**
	 * Attempts to autoload the Composer dependencies.
	 */
	public static function autoload(): bool {
		// If we're not *supposed* to autoload anything, then return true.
		if ( defined( 'ONESEARCH_AUTOLOAD' ) && false === ONESEARCH_AUTOLOAD ) {
			return true;
		}

		// Load prefixed dependencies first (Strauss-generated).
		if ( ! self::require_autoloader( ONESEARCH_DIR . 'vendor-prefixed/autoload.php' ) ) {
			return false;
		}

		return self::require_autoloader( ONESEARCH_DIR . 'vendor/autoload.php' );
	}

	/**
	 * The error message to display when the Composer autoloader is missing.
	 *
	 * Required by AutoloaderTrait, whose `missing_autoloader_notice()` calls it. The fallback notice at the top of this
	 * file repeats the string, because it runs when this class cannot be declared.
	 */
	private static function get_autoloader_error_message(): string {
		return __( 'OneSearch: The Composer autoloader was not found. If you installed the plugin from the GitHub source code, make sure to run `composer install`.', 'onesearch' );
	}
}
