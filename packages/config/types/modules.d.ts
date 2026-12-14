/**
 * Types for the packages that the shared configs import and that ship no types of their own.
 */

declare module '@wordpress/babel-preset-default' {
	type Config = { plugins: unknown[]; [ key: string ]: unknown };
	const preset: ( api: unknown ) => Config;
	export default preset;
}

declare module '@wordpress/eslint-plugin' {
	const plugin: { configs: { recommended: object[]; 'test-unit': object[] } };
	export default plugin;
}

declare module '@automattic/babel-plugin-replace-textdomain' {
	const plugin: ( babel: unknown, options: unknown ) => object;
	export default plugin;
}
