<?php
/**
 * AutoloaderTrait unit tests.
 *
 * @package rtCamp\OnePress\Framework\Tests\Integration
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use rtCamp\OnePress\Framework\AutoloaderTrait;
use rtCamp\OnePress\Framework\Tests\TestCase;

/**
 * Test double for the autoloader trait.
 */
final class AutoloaderTraitTestDouble {
	use AutoloaderTrait;

	/**
	 * {@inheritDoc}
	 */
	private static function get_autoloader_error_message(): string {
		return 'Trait test autoloader message';
	}

	/**
	 * Exposes `require_autoloader()`.
	 *
	 * @param string $autoloader_file The path to the autoloader file.
	 */
	public static function call_require_autoloader( string $autoloader_file ): bool {
		return self::require_autoloader( $autoloader_file );
	}

	/**
	 * Exposes `missing_autoloader_notice()`.
	 */
	public static function call_missing_autoloader_notice(): void {
		self::missing_autoloader_notice();
	}
}

/**
 * Class AutoloaderTraitTest
 */
#[CoversClass( \rtCamp\OnePress\Framework\AutoloaderTrait::class )]
final class AutoloaderTraitTest extends TestCase {
	/**
	 * Start each test with no admin notices, so `has_action()` only sees the trait's. WordPress core adds its own, and
	 * the parent class restores them after each test.
	 */
	protected function setUp(): void {
		parent::setUp();

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'network_admin_notices' );
	}

	/**
	 * Tests that `require_autoloader()` loads a readable file, and returns the first result on later calls.
	 */
	public function test_require_autoloader_returns_true_for_readable_autoloader_file(): void {
		// A temporary file, so the test does not depend on this package's own vendor/autoload.php.
		$autoloader_file = (string) tempnam( sys_get_temp_dir(), 'autoloader-trait-' );
		file_put_contents( $autoloader_file, '<?php return true;' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.

		$this->assertTrue( AutoloaderTraitTestDouble::call_require_autoloader( $autoloader_file ) );

		unlink( $autoloader_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Test fixture.

		// The file is gone, so a true result here comes from the trait's cache.
		$this->assertTrue( AutoloaderTraitTestDouble::call_require_autoloader( $autoloader_file ) );
		$this->assertFalse( has_action( 'admin_notices' ), 'No notice should be registered' );
	}

	/**
	 * Tests that `require_autoloader()` returns false and registers the notices when the file is missing.
	 */
	public function test_require_autoloader_returns_false_and_registers_notices_when_file_is_missing(): void {
		$this->assertFalse( AutoloaderTraitTestDouble::call_require_autoloader( '/tmp/does-not-exist/autoload.php' ) );
		$this->assertTrue( has_action( 'admin_notices' ) );
		$this->assertTrue( has_action( 'network_admin_notices' ) );
	}

	/**
	 * Tests that the notice prints the plugin's message and reports the incorrect usage.
	 */
	public function test_missing_autoloader_notice_emits_notice_and_doing_it_wrong(): void {
		$this->setExpectedIncorrectUsage( AutoloaderTraitTestDouble::class );

		$calls = [];
		add_action(
			'doing_it_wrong_run',
			static function ( string $function_name ) use ( &$calls ): void {
				$calls[] = $function_name;
			}
		);

		AutoloaderTraitTestDouble::call_missing_autoloader_notice();

		$this->expectOutputRegex( '/Trait test autoloader message/' );
		do_action( 'admin_notices' );
		do_action( 'network_admin_notices' );

		$this->assertSame( [ AutoloaderTraitTestDouble::class, AutoloaderTraitTestDouble::class ], $calls );
	}
}
