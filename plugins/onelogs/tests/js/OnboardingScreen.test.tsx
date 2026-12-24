/**
 * External dependencies
 */
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import {
	afterEach,
	beforeEach,
	describe,
	expect,
	it,
	vi,
	type MockedFunction,
	type MockInstance,
} from 'vitest';
/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';

import OnboardingScreen from '@/admin/onboarding/page';

const mockedApiFetch = apiFetch as MockedFunction< typeof apiFetch >;

describe( 'OnboardingScreen', () => {
	let consoleWarnSpy: MockInstance;
	let consoleErrorSpy: MockInstance;

	beforeEach( () => {
		mockedApiFetch.mockReset();
		window.OneLogsSettings = {
			...window.OneLogsSettings,
			nonce: 'onboarding-nonce',
			siteType: '',
		};

		// Suppress WordPress component deprecation warnings (outside our control)
		consoleWarnSpy = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => {} );
		consoleErrorSpy = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		consoleWarnSpy.mockRestore();
		consoleErrorSpy.mockRestore();
	} );

	it( 'loads the current site type from settings', async () => {
		mockedApiFetch.mockResolvedValueOnce( {
			onelogs_site_type: 'brand-site',
		} );

		render( <OnboardingScreen /> );

		await waitFor( () => {
			expect( screen.getByLabelText( 'Site Type' ) ).toHaveValue(
				'brand-site'
			);
		} );
	} );

	it( 'shows an error notice when loading fails', async () => {
		mockedApiFetch.mockRejectedValueOnce( new Error( 'load failed' ) );

		render( <OnboardingScreen /> );

		expect(
			await screen.findByText( 'Error fetching site type.', {
				selector: '.components-notice__content',
			} )
		).toBeInTheDocument();
	} );

	it( 'saves the chosen site type', async () => {
		mockedApiFetch.mockResolvedValueOnce( {} ).mockResolvedValueOnce( {
			onelogs_site_type: 'governing-site',
		} );

		render( <OnboardingScreen /> );

		fireEvent.change( await screen.findByLabelText( 'Site Type' ), {
			target: { value: 'governing-site' },
		} );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Select Current Site Type' } )
		);

		await waitFor( () => {
			expect( mockedApiFetch ).toHaveBeenLastCalledWith( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { onelogs_site_type: 'governing-site' },
			} );
		} );
	} );

	it( 'shows an error notice when saving fails', async () => {
		mockedApiFetch
			.mockResolvedValueOnce( {} )
			.mockRejectedValueOnce( new Error( 'save failed' ) );

		render( <OnboardingScreen /> );

		fireEvent.change( await screen.findByLabelText( 'Site Type' ), {
			target: { value: 'brand-site' },
		} );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Select Current Site Type' } )
		);

		expect(
			await screen.findByText( 'Error setting site type.', {
				selector: '.components-notice__content',
			} )
		).toBeInTheDocument();
	} );
} );
