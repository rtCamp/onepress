<?php
/**
 * Utils unit tests.
 *
 * @package OneSearch\Tests\Integration
 */

declare( strict_types = 1 );

namespace OneSearch\Tests\Integration;

use OneSearch\Tests\TestCase;
use OneSearch\Utils;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Class UtilsTest
 */
#[CoversClass( \OneSearch\Utils::class )]
final class UtilsTest extends TestCase {
	/**
	 * Log lines are prefixed with the plugin's name.
	 */
	public function test_log_writes_the_message_with_the_plugin_prefix(): void {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			$this->markTestSkipped( 'Utils::log() only writes when WP_DEBUG is enabled.' );
		}

		$log_file           = (string) tempnam( sys_get_temp_dir(), 'onesearch-log-' );
		$previous_error_log = (string) ini_get( 'error_log' );

		// phpcs:disable WordPress.PHP.IniSet.Risky, WordPress.WP.AlternativeFunctions, WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink, WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Captures the log in a temporary file.
		ini_set( 'error_log', $log_file );
		try {
			Utils::log( 'test message' );
			$contents = (string) file_get_contents( $log_file );
		} finally {
			ini_set( 'error_log', $previous_error_log );
			unlink( $log_file );
		}
		// phpcs:enable

		$this->assertStringContainsString( 'OneSearch: test message', $contents );
	}
}
