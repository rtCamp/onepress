<?php
/**
 * Autoloader unit tests.
 *
 * The shared loading and notice logic is tested in the framework's AutoloaderTraitTest. These tests cover the plugin's
 * use of it.
 *
 * @package OneDesign\Tests\Integration
 */

declare( strict_types = 1 );

namespace OneDesign\Tests\Integration;

use OneDesign\Autoloader;
use OneDesign\Tests\TestCase;
use OneDesign\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass( \OneDesign\Autoloader::class )]
/**
 * Class AutoloaderTest
 */
final class AutoloaderTest extends TestCase {
	/**
	 * Remove the notices the tests register.
	 */
	protected function tearDown(): void {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'network_admin_notices' );

		parent::tearDown();
	}

	/**
	 * Ensures autoload succeeds when both Composer autoloaders exist.
	 */
	public function test_autoload_returns_true_when_autoloader_exists(): void {
		$this->assertTrue( Autoloader::autoload() );
		$this->assertTrue( Autoloader::autoload(), 'Autoload should return true on subsequent calls' );
	}

	/**
	 * Ensures autoload makes the prefixed framework available.
	 */
	public function test_autoload_loads_prefixed_framework(): void {
		$this->assertTrue( Autoloader::autoload() );
		$this->assertTrue( class_exists( Utils::class ) );
	}

	/**
	 * Ensures the error message names the plugin.
	 */
	public function test_get_autoloader_error_message_contains_plugin_name(): void {
		$method = new \ReflectionMethod( Autoloader::class, 'get_autoloader_error_message' );
		$result = $method->invoke( null );

		$this->assertIsString( $result );
		$this->assertStringContainsString( 'OneDesign: The Composer autoloader was not found.', $result );
	}

	/**
	 * Ensures the missing autoloader notice shows the plugin's message on both admin hooks.
	 */
	public function test_missing_autoloader_notice_adds_admin_notices(): void {
		$this->setExpectedIncorrectUsage( Autoloader::class );

		$method = new \ReflectionMethod( Autoloader::class, 'missing_autoloader_notice' );
		$method->invoke( null );

		$this->expectOutputRegex( '/OneDesign: The Composer autoloader was not found\..*OneDesign: The Composer autoloader was not found\./s' );
		do_action( 'admin_notices' );
		do_action( 'network_admin_notices' );
	}
}
