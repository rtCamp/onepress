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
				new URL( process.env[ 'WP_BASE_URL' ] as string ).port
			),
			timeout: 120_000,
			reuseExistingServer: true,
		},
		{
			// The brand site, for the cross-site requests. Docker opens its port before WordPress is installed, so wait for wp-env to finish.
			command: 'pnpm run wp-env:test-child start',
			// Playwright saves the URL as `process.env.CHILD_SITE_URL`.
			wait: {
				stderr: /WordPress development site started at (?<child_site_url>\S+)\s/,
			},
			timeout: 120_000,
		},
	],
} );
