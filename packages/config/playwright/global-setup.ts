/**
 * Runs before the wp-scripts global setup, from the plugin's directory.
 */

/**
 * External dependencies
 */
import { execFileSync } from 'node:child_process';

/**
 * Restore the test site's theme and permalinks, which `pnpm run test:php` resets since it shares the database.
 */
export default function globalSetup() {
	for ( const command of [
		[ 'theme', 'activate', 'twentytwentyfive' ],
		[ 'rewrite', 'structure', '/%postname%/' ],
	] ) {
		execFileSync(
			'pnpm',
			[ 'run', 'wp-env:test', 'run', 'cli', 'wp', ...command ],
			{ stdio: 'inherit' }
		);
	}
}
