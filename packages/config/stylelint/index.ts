/**
 * Shared Stylelint configuration for the OnePress plugins.
 *
 * Usage, in a plugin's stylelint.config.ts:
 *
 *   export { default } from '@onepress/config/stylelint';
 */

/**
 * External dependencies
 */
import type { Config } from 'stylelint';

const config: Config = {
	extends: '@wordpress/stylelint-config/scss',
	ignoreFiles: [ 'build/**', 'tests/**', 'vendor/**', 'vendor-prefixed/**' ],
	rules: {
		// Prettier removes the blank line before a block's first nested rule.
		'rule-empty-line-before': [
			'always-multi-line',
			{ except: [ 'first-nested' ], ignore: [ 'after-comment' ] },
		],
	},
};

export default config;
