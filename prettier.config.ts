/**
 * Prettier formats the whole repository from its root: the plugins, packages/config and the root files.
 *
 * @see https://prettier.io/docs/configuration
 */

/**
 * External dependencies
 */
import type { Config } from 'prettier';

/**
 * WordPress dependencies
 */
import wpConfig from '@wordpress/prettier-config';

const config: Config = {
	...wpConfig,
	overrides: [
		...wpConfig.overrides,
		// Only override where WordPress config conflicts with .editorconfig
		{
			files: '*.md',
			options: {
				tabWidth: 2,
				useTabs: false,
			},
		},
		{
			files: [ '*.yml', '*.yaml' ],
			options: {
				tabWidth: 2,
				useTabs: false,
				singleQuote: true,
			},
		},
	],
};

export default config;
