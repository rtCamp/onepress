/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/eslint';

const config = createConfig();

// A later `no-restricted-imports` replaces the shared paths instead of adding to them, so keep them.
const [ , { paths } ] = config.findLast(
	( entry ) => entry.rules?.[ 'no-restricted-imports' ]
).rules[ 'no-restricted-imports' ];

export default [
	...config,
	{
		files: [ 'src/**' ],
		rules: {
			'no-restricted-imports': [
				'error',
				{
					paths: [
						...paths,
						{
							name: '@wordpress/i18n',
							message:
								"Take copy as props or children: a plugin's POT file only gets strings it passes to `__()` with its own text domain.",
						},
					],
				},
			],
		},
	},
];
