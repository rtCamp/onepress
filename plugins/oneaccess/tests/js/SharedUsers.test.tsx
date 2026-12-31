import SharedUsers from '@/components/SharedUsers';
import { fireEvent, render, screen, within } from '@testing-library/react';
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
const SITES = window.OneAccess.availableSites;
const BRAND_B = {
	name: 'Brand B',
	url: 'https://brand-b.test/',
	api_key: 'brand-b-key',
};
const PASSWORD = 'Str0ng!Passw0rd#1';

const USERS = {
	success: true,
	users: [
		{
			id: 1,
			email: 'jane@example.com',
			full_name: 'Jane Doe',
			first_name: 'Jane',
			last_name: 'Doe',
			sites_info: [
				{
					site_url: 'https://brand-a.test/',
					site_name: 'Brand A',
					roles: [ 'subscriber' ],
					user_id: 5,
				},
			],
			created_at: '2026-12-01 10:00:00',
			updated_at: '2026-12-01 10:00:00',
		},
	],
	pagination: { total_pages: 1 },
};

/**
 * Answers the users list with USERS, and any other request with the given promise.
 *
 * @param action Makes the answer to any other request.
 */
const mockApi = ( action: () => Promise< unknown > ) =>
	mockedApiFetch.mockImplementation( ( options: APIFetchOptions ) =>
		options.path?.startsWith( '/oneaccess/v1/new-users' )
			? Promise.resolve( USERS )
			: action()
	);

describe( 'SharedUsers', () => {
	let consoleWarnSpy: MockInstance;

	beforeEach( () => {
		mockedApiFetch.mockReset();
		// Suppress WordPress component deprecation warnings (outside our control)
		consoleWarnSpy = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		consoleWarnSpy.mockRestore();
	} );

	it( 'lists the shared users', async () => {
		mockApi( () => Promise.reject( new Error( 'unexpected request' ) ) );

		render( <SharedUsers availableSites={ SITES } /> );

		expect(
			await screen.findByText( 'jane@example.com' )
		).toBeInTheDocument();
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: expect.stringMatching(
				/^\/oneaccess\/v1\/new-users\?paged=1&per_page=\d+$/
			),
		} );
		expect( fetch ).not.toHaveBeenCalled();
	} );

	it( 'shows an error when the users fail to load', async () => {
		mockedApiFetch.mockRejectedValue( {
			code: 'rest_forbidden',
			message: 'Sorry, you are not allowed to do that.',
		} );

		render( <SharedUsers availableSites={ SITES } /> );

		expect(
			await screen.findAllByText(
				'Sorry, you are not allowed to do that.'
			)
		).not.toHaveLength( 0 );
	} );

	describe.each( [
		{
			action: 'Cleanup Disconnected Sites Users',
			confirm: 'Confirm Cleanup',
			path: '/oneaccess/v1/cleanup-deduplicated-users',
			scheduled:
				'Async action is scheduled to do cleanup of disconnected sites users.',
			failed: 'Failed to cleanup disconnected sites users.',
		},
		{
			action: 'Rebuild Deduplicated Users Index',
			confirm: 'Rebuild Index',
			path: '/oneaccess/v1/rebuild-deduplicated-users-index',
			scheduled:
				'Async action is scheduled to rebuild deduplicated users index.',
			failed: 'Failed to rebuild deduplicated users index.',
		},
	] )( '$action', ( { action, confirm, path, scheduled, failed } ) => {
		const run = async () => {
			render( <SharedUsers availableSites={ SITES } /> );
			await screen.findByText( 'jane@example.com' );
			fireEvent.click( screen.getByRole( 'button', { name: action } ) );
			fireEvent.click( screen.getByRole( 'button', { name: confirm } ) );
		};

		it( 'schedules the action', async () => {
			mockApi( () => Promise.resolve( { success: true } ) );

			await run();

			expect( await screen.findAllByText( scheduled ) ).not.toHaveLength(
				0
			);
			expect( mockedApiFetch ).toHaveBeenCalledWith( {
				path,
				method: 'POST',
			} );
		} );

		it( "shows the server's reason when the request fails", async () => {
			mockApi( () =>
				Promise.reject( {
					code: 'rest_forbidden',
					message: 'Sorry, you are not allowed to do that.',
				} )
			);

			await run();

			expect(
				await screen.findAllByText(
					'Sorry, you are not allowed to do that.'
				)
			).not.toHaveLength( 0 );
		} );

		it( 'falls back to its own message when the failure has none', async () => {
			mockApi( () => Promise.reject( {} ) );

			await run();

			expect( await screen.findAllByText( failed ) ).not.toHaveLength(
				0
			);
		} );

		it( 'shows the message of an unsuccessful response', async () => {
			mockApi( () =>
				Promise.resolve( {
					success: false,
					message: 'Already running.',
				} )
			);

			await run();

			expect(
				await screen.findAllByText( 'Already running.' )
			).not.toHaveLength( 0 );
		} );
	} );

	describe.each( [
		{
			action: 'Delete User',
			submit: 'Delete user',
			fill: ( modal: HTMLElement ) =>
				fireEvent.click(
					within( modal ).getByRole( 'checkbox', { name: 'Brand A' } )
				),
			request: {
				path: '/oneaccess/v1/delete-user-from-sites',
				method: 'DELETE',
				data: {
					username: 'jane',
					email: 'jane@example.com',
					sites: [
						{
							site_url: 'https://brand-a.test/',
							site_name: 'Brand A',
						},
					],
				},
			},
			done: 'User deleted successfully.',
			failed: 'Failed to delete user.',
		},
		{
			action: 'Manage Roles',
			submit: 'Update Roles',
			fill: ( modal: HTMLElement ) =>
				fireEvent.change( within( modal ).getByRole( 'combobox' ), {
					target: { value: 'editor' },
				} ),
			request: {
				path: '/oneaccess/v1/update-user-roles',
				method: 'POST',
				data: {
					username: 'jane',
					email: 'jane@example.com',
					roles: { 'https://brand-a.test/': 'editor' },
				},
			},
			done: 'User roles updated successfully.',
			failed: 'Failed to update user roles. Please try again.',
		},
		{
			action: 'Add to Sites',
			submit: 'Add to Sites',
			fill: ( modal: HTMLElement ) => {
				fireEvent.click(
					within( modal ).getByRole( 'checkbox', { name: 'Brand B' } )
				);
				fireEvent.change(
					within( modal ).getByLabelText( /^Password/ ),
					{ target: { value: PASSWORD } }
				);
			},
			request: {
				path: '/oneaccess/v1/add-user-to-sites',
				method: 'POST',
				data: {
					username: 'jane',
					fullName: 'Jane Doe',
					email: 'jane@example.com',
					sites: [ { ...BRAND_B, role: 'subscriber' } ],
					password: PASSWORD,
				},
			},
			done: 'User added to sites successfully:Brand B',
			failed: 'Failed to add user to sites. Please try again.',
		},
	] )( '$action', ( { action, submit, fill, request, done, failed } ) => {
		const run = async () => {
			render( <SharedUsers availableSites={ [ ...SITES, BRAND_B ] } /> );
			fireEvent.click(
				await screen.findByRole( 'button', { name: 'User actions' } )
			);
			fireEvent.click(
				await screen.findByRole( 'menuitem', { name: action } )
			);
			const modal = await screen.findByRole( 'dialog' );
			fill( modal );
			fireEvent.click(
				within( modal ).getByRole( 'button', { name: submit } )
			);
		};

		it( 'sends the request for the chosen user and sites', async () => {
			mockApi( () => Promise.resolve( { success: true } ) );

			await run();

			expect( await screen.findAllByText( done ) ).not.toHaveLength( 0 );
			expect( mockedApiFetch ).toHaveBeenCalledWith( request );
		} );

		it( "shows the server's reason when the request fails", async () => {
			mockApi( () =>
				Promise.reject( {
					code: 'rest_forbidden',
					message: 'Sorry, you are not allowed to do that.',
				} )
			);

			await run();

			expect(
				await screen.findAllByText(
					'Sorry, you are not allowed to do that.'
				)
			).not.toHaveLength( 0 );
		} );

		it( 'shows the message of an unsuccessful response', async () => {
			mockApi( () =>
				Promise.resolve( {
					success: false,
					message: 'Brand A did not respond.',
				} )
			);

			await run();

			expect(
				await screen.findAllByText( 'Brand A did not respond.' )
			).not.toHaveLength( 0 );
		} );

		it( 'falls back to its own message when an unsuccessful response has none', async () => {
			mockApi( () => Promise.resolve( { success: false } ) );

			await run();

			expect( await screen.findAllByText( failed ) ).not.toHaveLength(
				0
			);
		} );
	} );
} );
