/**
 * Shared Babel configuration for the OnePress plugins.
 *
 * `@wordpress/scripts` only uses a project Babel config named `babel.config.js` (or `.babelrc.js`, or JSON), so each
 * plugin keeps a `babel.config.js` that re-exports this one:
 *
 *   module.exports = require( '@onepress/config/babel' ).default;
 */

/// <reference path="../types/modules.d.ts" />

/**
 * WordPress dependencies
 */
import defaultConfig from '@wordpress/babel-preset-default';

const config = ( api: unknown ) => {
	const preset = defaultConfig( api );

	return {
		...preset,
		plugins: [
			...preset.plugins,
			// Add your own plugins here
		],
		sourceMaps: true,
		env: {
			production: {
				plugins: [
					...preset.plugins,
					// Add your own plugins here
				],
			},
		},
	};
};

export default config;
