/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/webpack';

export default createConfig( {
	entries: {
		'manage-users': 'admin/manage-users/index.tsx',
		onboarding: 'admin/onboarding/index.tsx',
		settings: 'admin/settings/index.tsx',
		'user-profile': 'user-profile/index.ts',
	},
} );
