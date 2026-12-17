import { screen } from '@testing-library/react';
import apiFetch, { type APIFetchOptions } from '@wordpress/api-fetch';
import {
	afterEach,
	beforeEach,
	describe,
	expect,
	it,
	type MockedFunction,
	type MockInstance,
	vi,
} from 'vitest';

const mockedApiFetch = apiFetch as MockedFunction< typeof apiFetch >;

/**
 * Mounts the screen as the admin page does: the script renders into its container on load.
 */
const mountScreen = async () => {
	document.body.innerHTML = '<div id="oneaccess-manage-user"></div>';
	await import( '@/admin/manage-users' );
};

/**
 * Answers the users list with no users, and the profile requests count with the given promise.
 *
 * @param count Makes the answer to the count request.
 */
const mockApi = ( count: () => Promise< unknown > ) =>
	mockedApiFetch.mockImplementation( ( options: APIFetchOptions ) =>
		options.path?.startsWith( '/oneaccess/v1/get-profile-requests' )
			? count()
			: Promise.resolve( {
					success: true,
					users: [],
					pagination: { total_pages: 1 },
				} )
	);

describe( 'Manage Users screen', () => {
	let consoleWarnSpy: MockInstance;

	beforeEach( () => {
		mockedApiFetch.mockReset();
		// The module renders when it's imported, so each test needs a fresh copy.
		vi.resetModules();
		// Suppress WordPress component deprecation warnings (outside our control)
		consoleWarnSpy = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		consoleWarnSpy.mockRestore();
		document.body.innerHTML = '';
	} );

	it( 'shows the number of pending profile requests on its tab', async () => {
		mockApi( () => Promise.resolve( { total_pending_count: 2 } ) );

		await mountScreen();

		expect(
			await screen.findByLabelText( '2 new profile requests' )
		).toHaveTextContent( '2' );
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: expect.stringMatching(
				/^\/oneaccess\/v1\/get-profile-requests\?\d+$/
			),
			headers: { 'Cache-Control': 'no-cache' },
		} );
		expect( fetch ).not.toHaveBeenCalled();
	} );

	it( 'shows an error when the count fails to load', async () => {
		mockApi( () =>
			Promise.reject( {
				code: 'rest_forbidden',
				message: 'Sorry, you are not allowed to do that.',
			} )
		);

		await mountScreen();

		expect(
			await screen.findAllByText(
				'Failed to fetch profile requests count.'
			)
		).not.toHaveLength( 0 );
		expect(
			screen.queryByLabelText( /new profile requests/ )
		).not.toBeInTheDocument();
	} );
} );
