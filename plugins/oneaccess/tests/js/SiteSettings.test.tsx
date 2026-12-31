import { beforeEach, describe, expect, it, type MockedFunction } from 'vitest';
import { fireEvent, render, screen } from '@testing-library/react';
import apiFetch from '@wordpress/api-fetch';
import SiteSettings from '@/components/SiteSettings';

const mockedApiFetch = apiFetch as MockedFunction< typeof apiFetch >;

const disconnect = () => {
	render( <SiteSettings /> );
	fireEvent.click(
		screen.getByRole( 'button', { name: 'Disconnect Governing Site' } )
	);
	fireEvent.click( screen.getByRole( 'button', { name: 'Disconnect' } ) );
};

describe( 'SiteSettings', () => {
	beforeEach( () => {
		mockedApiFetch.mockReset();
		window.OneAccessSettings.parentSiteUrl =
			'https://governing.example.com/';
	} );

	it( 'disconnects from the governing site after confirmation', async () => {
		mockedApiFetch.mockResolvedValue( {
			governing_site_notified: true,
			message: 'Governing site removed successfully.',
		} );

		disconnect();

		expect(
			await screen.findByText(
				'Governing site disconnected successfully.',
				{ selector: '.components-notice__content' }
			)
		).toBeInTheDocument();
		expect( screen.getByLabelText( 'Governing Site URL' ) ).toHaveValue(
			''
		);
		expect( mockedApiFetch ).toHaveBeenCalledExactlyOnceWith( {
			path: '/oneaccess/v1/governing-site',
			method: 'DELETE',
		} );
	} );

	it( 'warns when the governing site could not be notified of the disconnection', async () => {
		const message = 'The governing site could not be notified.';
		mockedApiFetch.mockResolvedValue( {
			governing_site_notified: false,
			message,
		} );

		disconnect();

		expect(
			await screen.findByText( message, {
				selector: '.components-notice__content',
			} )
		).toBeInTheDocument();
		expect(
			screen.queryByText( 'Governing site disconnected successfully.' )
		).not.toBeInTheDocument();
		expect( screen.getByLabelText( 'Governing Site URL' ) ).toHaveValue(
			''
		);
	} );
} );
