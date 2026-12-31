/**
 * External dependencies
 */
import type { MockedFunction } from 'vitest';
import { describe, expect, it } from 'vitest';

/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';

/**
 * Internal dependencies
 */
import { fetchLogs, fetchUsers } from '@/admin/logs/apiService';

const mockedApiFetch = apiFetch as unknown as MockedFunction<
	( options: { path: string; headers?: unknown } ) => Promise< unknown >
>;

const BRAND_ID = 'brand-1';

/**
 * Gets the route and the query of the last request.
 */
const lastRequest = () => {
	const { path } = mockedApiFetch.mock.lastCall![ 0 ];
	const [ route, query ] = path.split( '?' );

	return { route, query: Object.fromEntries( new URLSearchParams( query ) ) };
};

describe( 'apiService', () => {
	it( 'asks its own site for the logs of a brand site, without a key', async () => {
		mockedApiFetch.mockResolvedValue( {
			data: [ { ID: 1 } ],
			meta: { total: 1, total_pages: 1 },
		} );

		await expect(
			fetchLogs( {
				page: 2,
				per_page: 20,
				date_from: '2026-01-05',
				site: BRAND_ID,
			} )
		).resolves.toEqual( { logs: [ { ID: 1 } ], total: 1, pages: 1 } );

		expect( lastRequest() ).toEqual( {
			route: '/onelogs/v1/logs',
			query: {
				page: '2',
				per_page: '20',
				date_from: '2026-01-05 00:00:00',
				site: BRAND_ID,
			},
		} );
		expect( mockedApiFetch.mock.lastCall![ 0 ].headers ).toBeUndefined();
	} );

	it( 'asks for the users of the chosen site', async () => {
		mockedApiFetch.mockResolvedValue( { data: [] } );

		await fetchUsers( { page: 1, per_page: 20, site: BRAND_ID } );
		expect( lastRequest() ).toEqual( {
			route: '/onelogs/v1/logs/users',
			query: { site: BRAND_ID },
		} );

		await fetchUsers( {
			page: 1,
			per_page: 20,
		} );
		expect( lastRequest() ).toEqual( {
			route: '/onelogs/v1/logs/users',
			query: {},
		} );
	} );
} );
