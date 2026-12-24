<?php
/**
 * Autoloader unit tests.
 *
 * @package OneLogs\Tests\Integration
 */

declare( strict_types = 1 );

namespace OneLogs\Tests\Integration;

use OneLogs\Autoloader;
use OneLogs\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Class AutoloaderTest
 */
#[CoversClass( \OneLogs\Autoloader::class )]
final class AutoloaderTest extends TestCase {
	/**
	 * Ensures autoload succeeds when both Composer autoloaders exist.
	 */
	public function test_autoload_returns_true_when_autoloader_exists(): void {
		$this->assertTrue( Autoloader::autoload() );
		$this->assertTrue( Autoloader::autoload(), 'Autoload should return true on subsequent calls' );
	}

	/**
	 * Ensures missing autoloader notice registers both admin hooks.
	 */
	public function test_missing_autoloader_notice_adds_admin_notices(): void {
		$this->setExpectedIncorrectUsage( Autoloader::class );

		$method = new \ReflectionMethod( Autoloader::class, 'missing_autoloader_notice' );
		$method->invoke( null );

		$this->expectOutputRegex( '/OneLogs: The Composer autoloader was not found./' );
		do_action( 'admin_notices' );

		$this->expectOutputRegex( '/OneLogs: The Composer autoloader was not found./' );
		do_action( 'network_admin_notices' );
	}
}
