<?php
/**
 * Autoloader for PHP classes inside plugin.
 *
 * Wraps the Composer autoloader to provide graceful failure if it is missing.
 *
 * @package OneLogs
 */

declare(strict_types = 1);

namespace OneLogs;

use OneLogs\Vendor\rtCamp\OnePress\Framework\AutoloaderTrait;

if ( ! trait_exists( AutoloaderTrait::class ) ) {
	require_once ONELOGS_DIR . 'vendor-prefixed/rtcamp/onepress-framework/src/AutoloaderTrait.php';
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
		if ( defined( 'ONELOGS_AUTOLOAD' ) && false === ONELOGS_AUTOLOAD ) {
			return true;
		}

		// Load prefixed dependencies first (Strauss-generated).
		if ( ! self::require_autoloader( ONELOGS_DIR . 'vendor-prefixed/autoload.php' ) ) {
			return false;
		}

		return self::require_autoloader( ONELOGS_DIR . 'vendor/autoload.php' );
	}

	/**
	 * The error message to display when the Composer autoloader is missing.
	 */
	private static function get_autoloader_error_message(): string {
		return __( 'OneLogs: The Composer autoloader was not found. If you installed the plugin from the GitHub source code, make sure to run `composer install`.', 'onelogs' );
	}
}
