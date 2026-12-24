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
					process.env[ 'WP_BASE_URL' ] || 'http://localhost:8896'
				).port
			),
			timeout: 120_000,
			reuseExistingServer: true,
		},
	],
} );
