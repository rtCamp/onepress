import CreateUser from '@/components/CreateUser';
import { fireEvent, render, screen } from '@testing-library/react';
import apiFetch from '@wordpress/api-fetch';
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
const PASSWORD = 'Str0ng!Passw0rd#1';

const fillForm = () => {
	fireEvent.change( screen.getByLabelText( 'Username*' ), {
		target: { value: 'jdoe' },
	} );
	fireEvent.change( screen.getByLabelText( 'Full Name*' ), {
		target: { value: 'Jane Doe' },
	} );
	fireEvent.change( screen.getByLabelText( 'Email Address*' ), {
		target: { value: 'jdoe@example.com' },
	} );
	fireEvent.change( screen.getByLabelText( 'Password*' ), {
		target: { value: PASSWORD },
	} );
};

const createOnBrandA = () => {
	fireEvent.click(
		screen.getByRole( 'button', { name: 'Assign to Sites' } )
	);
	fireEvent.click( screen.getByRole( 'checkbox', { name: 'Brand A' } ) );
	fireEvent.click(
		screen.getByRole( 'button', { name: 'Create User on Sites' } )
	);
};

describe( 'CreateUser', () => {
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

	it( 'fills in a generated password', async () => {
		mockedApiFetch.mockResolvedValueOnce( { password: PASSWORD } );

		render( <CreateUser availableSites={ SITES } /> );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Generate strong password' } )
		);

		expect(
			await screen.findAllByText( 'Password generated successfully.' )
		).not.toHaveLength( 0 );
		expect( screen.getByLabelText( 'Password*' ) ).toHaveValue( PASSWORD );
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: expect.stringMatching(
				/^\/oneaccess\/v1\/generate-strong-password\?\d+$/
			),
			headers: { 'X-OneAccess-Token': 'api-key' },
		} );
		expect( fetch ).not.toHaveBeenCalled();
	} );

	it( 'shows an error when generating a password fails', async () => {
		mockedApiFetch.mockRejectedValueOnce( {
			code: 'rest_forbidden',
			message: 'Sorry, you are not allowed to do that.',
		} );

		render( <CreateUser availableSites={ SITES } /> );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Generate strong password' } )
		);

		expect(
			await screen.findAllByText(
				'Failed to generate a password. Please try again later.'
			)
		).not.toHaveLength( 0 );
		expect( screen.getByLabelText( 'Password*' ) ).toHaveValue( '' );
	} );

	it( 'creates the user on the chosen sites', async () => {
		mockedApiFetch.mockResolvedValueOnce( {
			success: true,
			data: {
				response_data: [
					{
						site: 'Brand A',
						message: 'User created.',
						status: 'success',
					},
				],
			},
		} );

		render( <CreateUser availableSites={ SITES } /> );
		fillForm();
		createOnBrandA();

		expect(
			await screen.findAllByText( 'Brand A: User created.' )
		).not.toHaveLength( 0 );
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/oneaccess/v1/create-user-for-sites',
			method: 'POST',
			headers: { 'X-OneAccess-Token': 'api-key' },
			data: {
				userdata: {
					username: 'jdoe',
					fullName: 'Jane Doe',
					email: 'jdoe@example.com',
					password: PASSWORD,
					role: 'subscriber',
				},
				sites: [
					expect.objectContaining( { url: 'https://brand-a.test/' } ),
				],
			},
		} );
		expect( fetch ).not.toHaveBeenCalled();
	} );

	it( 'shows an error when creating the user fails', async () => {
		mockedApiFetch.mockRejectedValueOnce( {
			code: 'rest_forbidden',
			message: 'Sorry, you are not allowed to do that.',
		} );

		render( <CreateUser availableSites={ SITES } /> );
		fillForm();
		createOnBrandA();

		expect(
			await screen.findAllByText(
				'Failed to create user. Please try again later.'
			)
		).not.toHaveLength( 0 );
		// The form keeps what was typed, so the admin can retry.
		expect( screen.getByLabelText( 'Username*' ) ).toHaveValue( 'jdoe' );
	} );
} );
