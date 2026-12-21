import { execFileSync } from 'node:child_process';

/**
 * Runs before the wp-scripts global setup, from the plugin's directory.
 */

/**
 * External dependencies
 */

/**
 * Restore the test site's theme and permalinks, which `pnpm run test:php` resets since it shares the database, and activate the localhost helper that lets the test sites reach each other.
 */
export default function globalSetup() {
	for ( const command of [
		[ 'theme', 'activate', 'twentytwentyfive' ],
		[ 'rewrite', 'structure', '/%postname%/' ],
		[ 'plugin', 'activate', 'localhost-helper' ],
	] ) {
		execFileSync(
			'pnpm',
			[ 'run', 'wp-env:test', 'run', 'cli', 'wp', ...command ],
			{ stdio: 'inherit' }
		);
	}
}
