/**
 * lint-staged runs on the staged files before each commit (see lefthook.yml).
 *
 * Prettier runs on the entire repository. Other tools run per workspace.
 *
 * Each glob's commands run in order, so two tools never fix the same file at the same time.
 *
 * @see https://github.com/lint-staged/lint-staged
 */

/**
 * External dependencies
 */
import type { Configuration } from 'lint-staged';
import path from 'node:path';

const root = import.meta.dirname;

/**
 * Groups files by the workspace directory they belong to, such as `plugins/onesearch` or `lib/framework`. Root files are left out.
 *
 * @param files Absolute paths of staged files.
 */
const byWorkspace = ( files: readonly string[] ): [ string, string[] ][] => {
	const groups = new Map< string, string[] >();

	for ( const file of files ) {
		const workspace = /^((?:lib|packages|plugins)\/[^/]+)\//.exec(
			path.relative( root, file )
		)?.[ 1 ];

		if ( workspace ) {
			groups.set( workspace, [
				...( groups.get( workspace ) ?? [] ),
				file,
			] );
		}
	}

	return [ ...groups ];
};

const quote = ( files: readonly string[] ) =>
	files.map( ( file ) => JSON.stringify( file ) ).join( ' ' );

const prettier = ( files: readonly string[] ) =>
	`prettier --write ${ quote( files ) }`;

const config: Configuration = {
	'*.{js,jsx,mjs,cjs,ts,tsx,mts,cts}': ( files ) => [
		...byWorkspace( files ).map(
			( [ workspace, workspaceFiles ] ) =>
				`pnpm --dir ${ workspace } exec wp-scripts lint-js --fix --no-warn-ignored ${ quote( workspaceFiles ) }`
		),
		prettier( files ),
	],
	'*.{css,scss}': ( files ) => [
		...byWorkspace( files ).map(
			( [ workspace, workspaceFiles ] ) =>
				`pnpm --dir ${ workspace } exec wp-scripts lint-style --allow-empty-input --fix ${ quote( workspaceFiles ) }`
		),
		prettier( files ),
	],
	/**
	 * @todo Simplify when we can use PHPCS 4.x's improved exit codes.
	 * @see https://github.com/PHPCSStandards/PHP_CodeSniffer/issues/184
	 */
	'*.php': ( files ) => {
		const workspaces = byWorkspace( files );
		const rootFiles = files.filter(
			( file ) =>
				! workspaces.some( ( [ , workspaceFiles ] ) =>
					workspaceFiles.includes( file )
				)
		);

		return [
			...workspaces.map(
				( [ workspace, workspaceFiles ] ) =>
					// phpcbf 3.x exits 1 when it fixed everything.
					`sh -c 'cd ${ workspace } && ./vendor/bin/phpcbf "$@" || [ $? -eq 1 ]' -- ${ quote( workspaceFiles ) }`
			),
			// PHP outside the workspaces (the wp-env helper in tests/_data) gets the shared rules only. The root has no
			// Composer dependencies of its own, so this borrows OneSearch's PHPCS and its installed rtCamp standard.
			...( rootFiles.length
				? [
						`sh -c 'plugins/onesearch/vendor/bin/phpcbf --standard=packages/config/phpcs/ruleset.xml --basepath=. "$@" || [ $? -eq 1 ]' -- ${ quote( rootFiles ) }`,
					]
				: [] ),
		];
	},
	'*.{json,md,yml,yaml}': prettier,
};

export default config;
