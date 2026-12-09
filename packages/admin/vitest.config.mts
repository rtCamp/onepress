/**
 * External dependencies
 */
import { mergeConfig } from 'vitest/config';
import { createConfig } from '@onepress/config/vitest';

// The shared config covers the plugins' `assets/src`; this package's source is in `src`.
export default mergeConfig( createConfig( import.meta.url ), {
	test: {
		coverage: {
			include: [ 'src/**/*.{js,jsx,ts,tsx}' ],
			exclude: [ 'src/**/*.d.ts', 'src/**/index.{js,ts,tsx,jsx}' ],
		},
	},
} );
