<?php
/**
 * Dependency check tests.
 *
 * @package OneLogs\Tests\Integration\Modules\Core
 */

declare( strict_types = 1 );

namespace OneLogs\Tests\Integration\Modules\Core;

use OneLogs\Modules\Core\Dependencies;
use OneLogs\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the check that Stream is active.
 */
#[CoversClass( \OneLogs\Modules\Core\Dependencies::class )]
final class DependenciesTest extends TestCase {
	/**
	 * With Stream active, OneLogs is ready and adds no notice.
	 */
	public function test_is_ready_with_stream(): void {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'network_admin_notices' );

		$this->assertTrue( Dependencies::is_ready() );
		$this->assertFalse( has_action( 'admin_notices' ) );
		$this->assertFalse( has_action( 'network_admin_notices' ) );
	}
}
