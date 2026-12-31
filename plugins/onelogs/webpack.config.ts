/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/webpack';

export default createConfig( {
	entries: {
		'logs-dashboard': 'admin/logs/index.ts',
		onboarding: 'admin/onboarding/index.tsx',
		settings: 'admin/settings/index.tsx',
	},
} );
