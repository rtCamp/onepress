/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/webpack';

export default createConfig( {
	entries: {
		'network-settings': 'admin/network-settings/index.tsx',
		'patterns-library': 'admin/patterns/index.tsx',
		settings: 'admin/settings/index.tsx',
		'templates-library': 'admin/templates/index.tsx',
	},
} );
