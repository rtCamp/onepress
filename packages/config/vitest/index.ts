/**
 * Shared Vitest configuration for the OnePress plugins.
 *
 * Usage, in a plugin's vitest.config.mts (`.mts`, so Vite loads it as an ES module without a warning):
 *
 *   import { mergeConfig } from 'vitest/config';
 *   import { createConfig } from '@onepress/config/vitest';
 *
 *   export default mergeConfig( createConfig( import.meta.url ), {
 *     test: { setupFiles: [ './tests/js/setup.ts' ] }, // The plugin's own globals, if any.
 *   } );
 *
 * @see https://vitest.dev/config/
 */

/**
 * External dependencies
 */
import { fileURLToPath } from 'node:url';
import { configDefaults, defineConfig } from 'vitest/config';

/**
 * Builds the Vitest config of a plugin.
 *
 * @param configUrl The `import.meta.url` of the plugin's vitest.config.mts, to resolve the plugin's paths.
 */
export const createConfig = ( configUrl: string ) =>
	defineConfig( {
		resolve: {
			alias: {
				// Path alias for assets/src directory
				'@': fileURLToPath( new URL( './assets/src', configUrl ) ),
			},
		},
		test: {
			environment: 'jsdom',
			setupFiles: [
				fileURLToPath( new URL( './setup.ts', import.meta.url ) ),
			],
			exclude: [ ...configDefaults.exclude, 'tests/e2e/**' ],
			// Testing Library advances Jest's fake timers while it waits but not Vitest's, so let them follow the real clock.
			fakeTimers: { shouldAdvanceTime: true },
			// Pre-bundle @wordpress/components, which is slow to load file by file.
			deps: {
				optimizer: {
					client: {
						enabled: true,
						include: [ '@wordpress/components' ],
						exclude: [ 'uuid', 'react/jsx-runtime' ],
					},
				},
			},
			coverage: {
				include: [ 'assets/src/**/*.{js,jsx,ts,tsx}' ],
				exclude: [
					// Type definition files
					'assets/src/**/*.d.ts',
					// Barrel exports
					'assets/src/**/index.{js,tsx,jsx}',
				],
				reportsDirectory: 'tests/_output/js-coverage',
				reporter: [ 'text', 'text-summary', 'lcov', 'html' ],
			},
		},
	} );
