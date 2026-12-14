/**
 * External dependencies
 */
import { mergeConfig } from 'vitest/config';
import { createConfig } from '@onepress/config/vitest';

export default mergeConfig( createConfig( import.meta.url ), {
	test: {
		setupFiles: [ './tests/js/setup.ts' ],
	},
} );
