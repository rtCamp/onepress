import DeactivationSettings from '../../src/components/deactivation-settings';
import apiFetch from '@wordpress/api-fetch';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, type MockedFunction, vi } from 'vitest';

const mockedApiFetch = apiFetch as MockedFunction< typeof apiFetch >;

const renderDeactivationSettings = ( initialValue = false ) => {
	const setNotice = vi.fn();

	render(
		<DeactivationSettings
			option="example_delete_data"
			initialValue={ initialValue }
			title="Deactivation"
			label="Delete data on deactivation"
			help="Removes the plugin's data."
			saveSuccessMessage="Saved."
			saveErrorMessage="Couldn't save."
			setNotice={ setNotice }
		/>
	);

	return {
		setNotice,
		toggle: screen.getByRole( 'checkbox', {
			name: 'Delete data on deactivation',
		} ),
	};
};

describe( 'DeactivationSettings', () => {
	it( 'saves the option when toggled, and shows the success notice', async () => {
		mockedApiFetch.mockResolvedValueOnce( { example_delete_data: true } );
		const { setNotice, toggle } = renderDeactivationSettings();

		fireEvent.click( toggle );

		await waitFor( () =>
			expect( setNotice ).toHaveBeenCalledWith( {
				type: 'success',
				message: 'Saved.',
			} )
		);
		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/wp/v2/settings',
			method: 'POST',
			data: { example_delete_data: true },
		} );
		expect( toggle ).toBeChecked();
		expect( toggle ).toBeEnabled();
	} );

	it( 'is disabled while saving', async () => {
		let resolve: ( value: unknown ) => void = () => {};
		mockedApiFetch.mockReturnValueOnce(
			new Promise( ( r ) => ( resolve = r ) )
		);
		const { toggle } = renderDeactivationSettings();

		fireEvent.click( toggle );

		await waitFor( () => expect( toggle ).toBeDisabled() );
		resolve( { example_delete_data: true } );
		await waitFor( () => expect( toggle ).toBeEnabled() );
	} );

	it( "shows the request's error, and keeps the value", async () => {
		mockedApiFetch.mockRejectedValueOnce( { message: 'Forbidden' } );
		const { setNotice, toggle } = renderDeactivationSettings();

		fireEvent.click( toggle );

		await waitFor( () =>
			expect( setNotice ).toHaveBeenCalledWith( {
				type: 'error',
				message: 'Forbidden',
			} )
		);
		expect( toggle ).not.toBeChecked();
	} );

	it( 'shows the fallback when the error has no message', async () => {
		mockedApiFetch.mockRejectedValueOnce( {} );
		const { setNotice, toggle } = renderDeactivationSettings();

		fireEvent.click( toggle );

		await waitFor( () =>
			expect( setNotice ).toHaveBeenCalledWith( {
				type: 'error',
				message: "Couldn't save.",
			} )
		);
	} );
} );
