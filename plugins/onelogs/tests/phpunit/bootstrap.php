<?php
/**
 * Bootstrap the PHPUnit tests.
 *
 * @package OneLogs\Tests
 *
 * phpcs:disable WordPressVIPMinimum.Files.IncludingFile.UsingVariable
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
 */

declare( strict_types = 1 );

define( 'TESTS_REPO_ROOT_DIR', dirname( __DIR__, 2 ) );

// Load Composer dependencies if applicable.
if ( file_exists( TESTS_REPO_ROOT_DIR . '/vendor/autoload.php' ) ) {
	require_once TESTS_REPO_ROOT_DIR . '/vendor/autoload.php';
}

// Detect where to load the WordPress tests environment from.
if ( false !== getenv( 'WP_TESTS_DIR' ) ) {
	$_test_root = getenv( 'WP_TESTS_DIR' );
} elseif ( false !== getenv( 'WP_DEVELOP_DIR' ) ) {
	$_test_root = getenv( 'WP_DEVELOP_DIR' ) . '/tests/phpunit';
} elseif ( false !== getenv( 'WP_PHPUNIT__DIR' ) ) {
	$_test_root = getenv( 'WP_PHPUNIT__DIR' );
} elseif ( file_exists( TESTS_REPO_ROOT_DIR . '/../../../../../tests/phpunit/includes/functions.php' ) ) {
	$_test_root = TESTS_REPO_ROOT_DIR . '/../../../../../tests/phpunit';
} else { // Fallback.
	$_test_root = '/tmp/wordpress-tests-lib';
}

// Give access to tests_add_filter() function.
require_once $_test_root . '/includes/functions.php';

// Activate the plugins.
tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		// Require ( to bypass require_once ).
		require TESTS_REPO_ROOT_DIR . '/onelogs.php';

		// Depends on: Steam.
		require WP_PLUGIN_DIR . '/stream/stream.php';
	}
);

// Stream logs what tests do, such as creating users. Leave that out, so only the records a test inserts exist.
tests_add_filter( 'wp_stream_is_record_excluded', '__return_true' );

// The tests run the queued actions themselves, so Action Scheduler doesn't send requests to start its runner.
tests_add_filter( 'action_scheduler_allow_async_request_runner', '__return_false' );
tests_add_filter( 'pre_option_action_scheduler_migration_status', static fn (): string => 'complete' );

// Start up the WP testing environment.
require $_test_root . '/includes/bootstrap.php';

// Create Stream's tables with its own installer, which only runs in wp-admin and WP-CLI. It reads the slugs of the admin screens.
$_stream          = wp_stream_get_instance();
$_stream->admin   = new WP_Stream\Admin( $_stream );
$_stream->install = new WP_Stream\Install( $_stream );
$_stream->install->check();

// The WP test suite doesn't know Stream's tables, so they keep the records of earlier runs.
foreach ( [ $GLOBALS['wpdb']->stream, $GLOBALS['wpdb']->streammeta ] as $_table ) {
	$GLOBALS['wpdb']->query( "TRUNCATE TABLE {$_table}" );
}
