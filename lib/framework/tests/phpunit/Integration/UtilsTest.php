<?php
/**
 * Utils unit tests.
 *
 * @package rtCamp\OnePress\Framework\Tests\Integration
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use rtCamp\OnePress\Framework\Tests\TestCase;
use rtCamp\OnePress\Framework\Utils;

/**
 * Class UtilsTest
 */
#[CoversClass( \rtCamp\OnePress\Framework\Utils::class )]
final class UtilsTest extends TestCase {
	/**
	 * The `error_log` ini value to restore after a test redirected it.
	 */
	private ?string $previous_error_log = null;

	/**
	 * The temporary file a test redirected the PHP error log to.
	 */
	private ?string $log_file = null;

	/**
	 * {@inheritDoc}
	 */
	public function tear_down(): void {
		if ( null !== $this->previous_error_log ) {
			// phpcs:ignore WordPress.PHP.IniSet.Risky -- Restores the value the test replaced.
			ini_set( 'error_log', $this->previous_error_log );
			$this->previous_error_log = null;
		}

		if ( null !== $this->log_file ) {
			if ( file_exists( $this->log_file ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_unlink -- Temporary test file.
				unlink( $this->log_file );
			}
			$this->log_file = null;
		}

		parent::tear_down();
	}

	/**
	 * Ensures provider cases normalize as expected.
	 *
	 * @param string $input    Raw input URL.
	 * @param string $expected Expected normalized URL.
	 */
	#[DataProvider( 'normalize_url_provider' )]
	public function test_normalize_url_with_data_provider( string $input, string $expected ): void {
		$this->assertSame( $expected, Utils::normalize_url( $input ) );
	}

	/**
	 * Provides URL normalization cases.
	 *
	 * @return array<string, array{0:string, 1:string}>
	 */
	public static function normalize_url_provider(): array {
		return [
			'adds trailing slash'  => [
				'https://example.com',
				'https://example.com/',
			],
			'trims whitespace'     => [
				"\thttps://example.com/path \n",
				'https://example.com/path/',
			],
			'keeps trailing slash' => [
				'https://example.com/path/',
				'https://example.com/path/',
			],
			'query string'         => [
				'https://example.com?foo=bar',
				'https://example.com?foo=bar/',
			],
			'empty string'         => [
				'',
				'/',
			],
		];
	}

	/**
	 * The current site is identified by the normalized home URL.
	 */
	public function test_get_current_site_url_returns_the_normalized_home_url(): void {
		add_filter( 'pre_option_home', static fn (): string => 'http://example.org/blog' );

		$this->assertSame( 'http://example.org/blog/', Utils::get_current_site_url() );
	}

	/**
	 * Log lines carry the framework's default prefix.
	 */
	public function test_log_writes_the_message_with_the_default_prefix(): void {
		$this->redirect_error_log();

		Utils::log( 'default prefix message' );

		$this->assertStringContainsString( 'OnePress: default prefix message', $this->read_error_log() );
	}

	/**
	 * A subclass only has to override the constant to change the prefix.
	 */
	public function test_log_writes_the_message_with_the_prefix_of_the_subclass(): void {
		$this->redirect_error_log();

		Fixture_Utils::log( 'subclass prefix message' );

		$contents = $this->read_error_log();

		$this->assertStringContainsString( 'Fixture: subclass prefix message', $contents );
		$this->assertStringNotContainsString( 'OnePress: ', $contents );
	}

	/**
	 * Points the PHP error log at a temporary file until the test is torn down.
	 */
	private function redirect_error_log(): void {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			$this->markTestSkipped( 'Utils::log() only writes when WP_DEBUG is enabled.' );
		}

		$log_file = tempnam( sys_get_temp_dir(), 'onepress-framework-log-' );
		$this->assertIsString( $log_file );

		$this->log_file           = $log_file;
		$this->previous_error_log = (string) ini_get( 'error_log' );

		// phpcs:ignore WordPress.PHP.IniSet.Risky -- Captures the log output; restored in tear_down().
		ini_set( 'error_log', $log_file );
	}

	/**
	 * Reads what was written to the redirected PHP error log.
	 */
	private function read_error_log(): string {
		$this->assertIsString( $this->log_file );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local temporary file.
		return (string) file_get_contents( $this->log_file );
	}
}

/**
 * Class - Fixture_Utils
 *
 * What a plugin's `Utils` looks like: it only sets the log prefix.
 */
final class Fixture_Utils extends Utils {
	/**
	 * {@inheritDoc}
	 */
	protected const LOG_PREFIX = 'Fixture';
}
