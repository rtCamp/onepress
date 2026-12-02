/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/webpack';

export default createConfig( {
	entries: {
		search: 'admin/search/index.tsx',
		settings: 'admin/settings/index.tsx',
	},
} );
