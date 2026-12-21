/**
 * Shared Playwright configuration for the OnePress plugins.
 *
 * Usage, in a plugin's playwright.config.ts:
 *
 *   import { createConfig } from '@onepress/config/playwright';
 *
 *   export default createConfig();
 *
 * Run it with `wp-scripts test-playwright --wp-env-config=.wp-env.test.json`, which points the suite at the port of
 * the plugin's test site.
 *
 * Pass overrides for the keys a plugin needs to change, such as `webServer`:
 *
 *   export default createConfig( { webServer: [ ... ] } );
 */

/**
 * External dependencies
 */
import { defineConfig, type PlaywrightTestConfig } from '@playwright/test';
import { createRequire } from 'node:module';
import path from 'node:path';

/**
 * Builds the Playwright config of a plugin. Paths are resolved from the working directory, the plugin's directory.
 *
 * @param overrides Top-level keys that replace the shared ones.
 */
export const createConfig = ( overrides: PlaywrightTestConfig = {} ) => {
	const artifactsPath = path.join( process.cwd(), 'tests/_output/e2e' );

	// Ensure WP artifacts (and storage-state) are written into tests/_output
	process.env[ 'WP_ARTIFACTS_PATH' ] = artifactsPath;
	// Ensure STORAGE_STATE_PATH points into tests/_output as well
	process.env[ 'STORAGE_STATE_PATH' ] = path.join(
		artifactsPath,
		'storage-states',
		'admin.json'
	);

	// Loaded after the variables above are set, since it reads them. Resolved from the plugin that runs the suite.
	const baseConfig = createRequire(
		path.resolve( process.cwd(), 'package.json' )
	)(
		'@wordpress/scripts/config/playwright.config.js'
	) as PlaywrightTestConfig;

	return defineConfig( {
		...baseConfig,
		testDir: './tests/e2e',
		outputDir: './tests/_output/e2e',
		// Ours first, so the upstream setup logs in to a site with working REST URLs. Playwright resolves the package path from the plugin's directory.
		globalSetup: [
			'@onepress/config/playwright/global-setup',
			...[ baseConfig.globalSetup ?? [] ].flat(),
		],
		...overrides,
	} );
};
