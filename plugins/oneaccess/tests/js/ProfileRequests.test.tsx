import ProfileRequests from '@/components/ProfileRequests';
import { fireEvent, render, screen } from '@testing-library/react';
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
const FORBIDDEN = {
	code: 'rest_forbidden',
	message: 'Sorry, you are not allowed to do that.',
};

const REQUESTS = {
	profile_requests: [
		{
			id: 7,
			user_id: 3,
			status: 'pending',
			site_name: 'Brand A',
			created_at: '2026-12-01 10:00:00',
			updated_at: '2026-12-01 10:00:00',
			request_data: {
				user_name: 'Jane Doe',
				user_email: 'jane@example.com',
				user_login: 'jane',
				requested_by: 'admin',
				data: { first_name: { old: 'Jane', new: 'Janet' } },
			},
		},
	],
	total_pending_count: 1,
	pagination: { has_more: false, total_pages: 1 },
};

/**
 * Answers the list request with REQUESTS, and any other request with the given outcome.
 *
 * @param action The outcome of the approve or reject request.
 */
const mockApi = ( action: 'resolve' | 'reject' = 'resolve' ) =>
	mockedApiFetch.mockImplementation( ( options: APIFetchOptions ) => {
		if (
			options.path?.startsWith( '/oneaccess/v1/get-profile-requests' )
		) {
			return Promise.resolve( REQUESTS );
		}
		return 'resolve' === action
			? Promise.resolve( { success: true } )
			: Promise.reject( FORBIDDEN );
	} );

const openRequest = async () => {
	fireEvent.click(
		await screen.findByRole( 'button', { name: 'View Details' } )
	);
};

describe( 'ProfileRequests', () => {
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

	it( 'lists the requests and reports the pending count', async () => {
		mockApi();
		const setProfileRequestsCount = vi.fn();

		render(
			<ProfileRequests
				setProfileRequestsCount={ setProfileRequestsCount }
				availableSites={ SITES }
			/>
		);

		expect( await screen.findByText( 'Jane Doe' ) ).toBeInTheDocument();
		expect( setProfileRequestsCount ).toHaveBeenCalledWith( 1 );
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: expect.stringMatching(
				/^\/oneaccess\/v1\/get-profile-requests\?.*t=\d+$/
			),
			headers: { 'Cache-Control': 'no-cache' },
		} );
		expect( fetch ).not.toHaveBeenCalled();
	} );

	it( 'shows an error when the requests fail to load', async () => {
		mockedApiFetch.mockRejectedValue( FORBIDDEN );

		render(
			<ProfileRequests
				setProfileRequestsCount={ vi.fn() }
				availableSites={ SITES }
			/>
		);

		expect(
			await screen.findAllByText( 'Failed to fetch profile requests.' )
		).not.toHaveLength( 0 );
	} );

	it.each( [
		[ 'succeeds', 'resolve', 'Profile request approved successfully.' ],
		[ 'fails', 'reject', 'Failed to approve profile request.' ],
	] as const )(
		'says so when accepting a request %s',
		async ( _result, outcome, message ) => {
			mockApi( outcome );

			render(
				<ProfileRequests
					setProfileRequestsCount={ vi.fn() }
					availableSites={ SITES }
				/>
			);
			await openRequest();
			fireEvent.click( screen.getByRole( 'button', { name: 'Accept' } ) );

			expect( await screen.findAllByText( message ) ).not.toHaveLength(
				0
			);
			expect( mockedApiFetch ).toHaveBeenCalledWith( {
				path: '/oneaccess/v1/approve-profile-request',
				method: 'POST',
				headers: { 'X-OneAccess-Token': 'api-key' },
				data: expect.objectContaining( {
					request_id: 7,
					user_id: 3,
					data: { first_name: { old: 'Jane', new: 'Janet' } },
				} ),
			} );
		}
	);

	it.each( [
		[ 'succeeds', 'resolve', 'Profile request rejected successfully.' ],
		[ 'fails', 'reject', 'Failed to reject profile request.' ],
	] as const )(
		'says so when rejecting a request %s',
		async ( _result, outcome, message ) => {
			mockApi( outcome );

			render(
				<ProfileRequests
					setProfileRequestsCount={ vi.fn() }
					availableSites={ SITES }
				/>
			);
			await openRequest();
			fireEvent.click( screen.getByRole( 'button', { name: 'Reject' } ) );
			fireEvent.change(
				screen.getByPlaceholderText( 'Enter rejection reason…' ),
				{ target: { value: 'Not allowed.' } }
			);
			fireEvent.click(
				screen.getByRole( 'button', { name: 'Reject Request' } )
			);

			expect( await screen.findAllByText( message ) ).not.toHaveLength(
				0
			);
			expect( mockedApiFetch ).toHaveBeenCalledWith( {
				path: '/oneaccess/v1/reject-profile-request',
				method: 'POST',
				headers: { 'X-OneAccess-Token': 'api-key' },
				data: expect.objectContaining( {
					request_id: 7,
					rejection_comment: 'Not allowed.',
				} ),
			} );
		}
	);
} );
