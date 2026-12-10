/**
 * Shared Babel configuration for the OnePress plugins.
 *
 * `@wordpress/scripts` only uses a project Babel config named `babel.config.js` (or `.babelrc.js`, or JSON), so each
 * plugin keeps a `babel.config.js` that builds its config from this one:
 *
 *   module.exports = require( '@onepress/config/babel' ).createConfig( { textDomain: 'my-plugin' } );
 */

/// <reference path="../types/modules.d.ts" />

/**
 * External dependencies
 */
import replaceTextdomain from '@automattic/babel-plugin-replace-textdomain';

/**
 * WordPress dependencies
 */
import defaultConfig from '@wordpress/babel-preset-default';

/** The text domain of the strings in `@onepress/admin`. */
const SHARED_TEXT_DOMAIN = 'onepress-admin';

type Options = {
	/** The plugin's text domain, which replaces the shared packages' text domain in its build. */
	textDomain: string;
};

/**
 * Creates a plugin's Babel config.
 *
 * @param options
 * @param options.textDomain The plugin's text domain, which replaces the shared packages' text domain in its build.
 */
export const createConfig =
	( { textDomain }: Options ) =>
	( api: unknown ) => {
		const preset = defaultConfig( api );
		const plugins = [
			...preset.plugins,
			// Shared packages translate with their own text domain; give their strings to the plugin's POT file.
			[
				replaceTextdomain,
				{ textdomain: { [ SHARED_TEXT_DOMAIN ]: textDomain } },
			],
		];

		return {
			...preset,
			plugins,
			sourceMaps: true,
			env: {
				production: {
					plugins,
				},
			},
		};
	};
