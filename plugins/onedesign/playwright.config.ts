/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/playwright';

export default createConfig( {
	webServer: [
		{
			// Target the dedicated test environment, not the development one the upstream config starts.
			command: 'pnpm run wp-env:test start',
			port: Number(
				new URL(
					process.env[ 'WP_BASE_URL' ] || 'http://localhost:8891'
				).port
			),
			timeout: 120_000,
			reuseExistingServer: true,
		},
		{
			// The brand site, for the cross-site requests. Docker opens its port before WordPress is installed, so wait for wp-env to finish.
			command: 'pnpm run wp-env:test-child start',
			wait: { stderr: /WordPress development site started/ },
			timeout: 120_000,
		},
	],
} );
