import SettingsPage from '@/admin/settings/page';
import {
	fireEvent,
	render,
	screen,
	waitFor,
	within,
} from '@testing-library/react';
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

const listedSite = {
	id: 'brand-a-id',
	name: 'Brand A',
	url: 'https://brand-a.test/',
};

const otherListedSite = {
	id: 'brand-c-id',
	name: 'Brand C',
	url: 'https://brand-c.test/',
};

const newSite = {
	name: 'Brand B',
	url: 'https://brand-b.test/',
	api_key: 'brand-b-key',
};

const forbidden = {
	code: 'rest_forbidden',
	message: 'Sorry, you are not allowed to do that.',
};

/**
 * Answers the next request.
 *
 * @param response What the server answers, or rejects with when `fails` is set.
 * @param fails    Whether the request fails.
 */
const answer = ( response: unknown, fails = false ) =>
	mockedApiFetch.mockImplementationOnce( () =>
		fails
			? Promise.reject( response )
			: Promise.resolve( response as never )
	);

const fillIn = (
	dialog: HTMLElement,
	fields: { name?: string; url?: string; api_key?: string }
) => {
	const form = within( dialog );
	if ( fields.name !== undefined ) {
		fireEvent.change( form.getByLabelText( 'Site Name*' ), {
			target: { value: fields.name },
		} );
	}
	if ( fields.url !== undefined ) {
		fireEvent.change( form.getByLabelText( 'Site URL*' ), {
			target: { value: fields.url },
		} );
	}
	if ( fields.api_key !== undefined ) {
		fireEvent.change( form.getByLabelText( /^API Key/ ), {
			target: { value: fields.api_key },
		} );
	}
};

/**
 * Clicks a button in Brand A's row of the table.
 *
 * @param name The button's name.
 */
const clickInListedSiteRow = ( name: string ) => {
	const row = screen.getByText( listedSite.url ).closest( 'tr' );
	fireEvent.click(
		within( row as HTMLElement ).getByRole( 'button', { name } )
	);
};

const addSite = () => {
	render( <SettingsPage /> );
	fireEvent.click( screen.getByRole( 'button', { name: 'Add Brand Site' } ) );
	const dialog = screen.getByRole( 'dialog' );
	fillIn( dialog, newSite );
	fireEvent.click(
		within( dialog ).getByRole( 'button', { name: 'Add Site' } )
	);
	return dialog;
};

const openEdit = () => {
	render( <SettingsPage /> );
	clickInListedSiteRow( 'Edit' );
	return screen.getByRole( 'dialog' );
};

const removeSite = () => {
	render( <SettingsPage /> );
	clickInListedSiteRow( 'Delete' );
	fireEvent.click(
		within( screen.getByRole( 'dialog' ) ).getByRole( 'button', {
			name: 'Delete',
		} )
	);
};

describe( 'SettingsPage brand sites', () => {
	let consoleWarnSpy: MockInstance;

	beforeEach( () => {
		mockedApiFetch.mockReset();
		window.OneAccessSettings.sharedSites = [ listedSite, otherListedSite ];
		// Suppress WordPress component deprecation warnings (outside our control)
		consoleWarnSpy = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		consoleWarnSpy.mockRestore();
	} );

	it( 'lists the brand sites without their keys, and fetches nothing', () => {
		render( <SettingsPage /> );

		expect( screen.getByText( listedSite.url ) ).toBeInTheDocument();
		expect( screen.getByText( otherListedSite.url ) ).toBeInTheDocument();
		expect( screen.getAllByText( '••••••••' ) ).toHaveLength( 2 );
		expect( mockedApiFetch ).not.toHaveBeenCalled();
	} );

	describe( 'adding a site', () => {
		it( 'saves it through OneAccess with the typed key, and lists what was saved', async () => {
			answer( {
				shared_sites: [
					listedSite,
					otherListedSite,
					{ id: 'brand-b-id', name: newSite.name, url: newSite.url },
				],
			} );

			addSite();

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand Site saved successfully.'
			);
			expect( screen.queryByRole( 'dialog' ) ).not.toBeInTheDocument();
			expect( screen.getByText( newSite.url ) ).toBeInTheDocument();
			// The listed sites are sent without keys, which keeps their stored ones.
			expect( mockedApiFetch ).toHaveBeenCalledExactlyOnceWith( {
				path: '/oneaccess/v1/shared-sites',
				method: 'POST',
				data: {
					sites_data: [
						{ ...listedSite, api_key: '' },
						{ ...otherListedSite, api_key: '' },
						newSite,
					],
				},
			} );
		} );

		it( "keeps the modal open with the server's reason when it isn't saved", async () => {
			answer(
				{
					code: 'oneaccess_bad_key',
					message: 'The brand site rejected this API key.',
				},
				true
			);

			const dialog = addSite();

			expect(
				await within( dialog ).findByText(
					'The brand site rejected this API key.'
				)
			).toBeInTheDocument();
			expect( dialog ).toBeInTheDocument();
			expect( screen.queryByText( newSite.url ) ).not.toBeInTheDocument();
			expect(
				screen.queryByTestId( 'snackbar' )
			).not.toBeInTheDocument();
		} );

		it( 'requires an API key', () => {
			render( <SettingsPage /> );
			fireEvent.click(
				screen.getByRole( 'button', { name: 'Add Brand Site' } )
			);
			const dialog = screen.getByRole( 'dialog' );
			fillIn( dialog, { ...newSite, api_key: '' } );

			expect(
				within( dialog ).getByRole( 'button', { name: 'Add Site' } )
			).toBeDisabled();
		} );
	} );

	describe( 'editing a site', () => {
		it( 'starts with an empty key field, and saves a rename without a key', async () => {
			answer( {
				shared_sites: [
					{ ...listedSite, name: 'Brand A renamed' },
					otherListedSite,
				],
			} );

			const dialog = openEdit();
			expect( within( dialog ).getByLabelText( 'API Key' ) ).toHaveValue(
				''
			);
			fillIn( dialog, { name: 'Brand A renamed' } );
			fireEvent.click(
				within( dialog ).getByRole( 'button', { name: 'Update Site' } )
			);

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand Site saved successfully.'
			);
			expect( screen.getByText( 'Brand A renamed' ) ).toBeInTheDocument();
			expect( mockedApiFetch.mock.calls[ 0 ]?.[ 0 ].data ).toEqual( {
				sites_data: [
					{ ...listedSite, name: 'Brand A renamed', api_key: '' },
					{ ...otherListedSite, api_key: '' },
				],
			} );
		} );

		it( 'requires a key when the URL changes, but not for its scheme or trailing slash', () => {
			const dialog = openEdit();
			const update = within( dialog ).getByRole( 'button', {
				name: 'Update Site',
			} );

			fillIn( dialog, { url: 'http://brand-a.test' } );
			expect( update ).toBeEnabled();

			fillIn( dialog, { url: 'https://brand-a-moved.test/' } );
			expect( update ).toBeDisabled();
			expect(
				within( dialog ).getByLabelText( 'API Key*' )
			).toBeInTheDocument();

			fillIn( dialog, { api_key: 'brand-a-key' } );
			expect( update ).toBeEnabled();
		} );

		it( 'shows what the server says the admin must still fix, until dismissed', async () => {
			const message =
				'Brand Site saved. Its previous URL (https://brand-a.test/) could not be disconnected.';
			answer( {
				shared_sites: [
					{ ...listedSite, url: 'https://brand-a-moved.test/' },
					otherListedSite,
				],
				message,
			} );

			const dialog = openEdit();
			fillIn( dialog, {
				url: 'https://brand-a-moved.test/',
				api_key: 'brand-a-key',
			} );
			fireEvent.click(
				within( dialog ).getByRole( 'button', { name: 'Update Site' } )
			);

			const snackbar = await screen.findByTestId( 'snackbar' );
			expect( snackbar ).toHaveTextContent( message );
			expect(
				within( snackbar ).getByRole( 'button', { name: /dismiss/i } )
			).toBeInTheDocument();
			expect( screen.queryByRole( 'dialog' ) ).not.toBeInTheDocument();
		} );
	} );

	describe( 'removing a site', () => {
		it( 'removes it through OneAccess by its ID', async () => {
			answer( {
				shared_sites: [ otherListedSite ],
				governing_site_notified: true,
				message: 'Brand site removed successfully.',
			} );

			removeSite();

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand site removed successfully.'
			);
			expect(
				screen.queryByText( listedSite.url )
			).not.toBeInTheDocument();
			expect( mockedApiFetch ).toHaveBeenCalledExactlyOnceWith( {
				path: '/oneaccess/v1/shared-sites/brand-a-id',
				method: 'DELETE',
			} );
		} );

		it( "keeps a site that couldn't be removed", async () => {
			answer( forbidden, true );

			removeSite();

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				forbidden.message
			);
			expect( screen.getByText( listedSite.url ) ).toBeInTheDocument();
		} );

		it( "warns until dismissed when the brand site didn't confirm disconnection", async () => {
			window.OneAccessSettings.sharedSites = [ listedSite ];
			const message =
				'Brand A was removed, but did not confirm disconnection.';
			answer( {
				shared_sites: [],
				governing_site_notified: false,
				message,
			} );

			removeSite();

			const snackbar = await screen.findByTestId( 'snackbar' );
			expect( snackbar ).toHaveTextContent( message );
			expect(
				within( snackbar ).getByRole( 'button', { name: /dismiss/i } )
			).toBeInTheDocument();
			await waitFor( () =>
				expect(
					screen.queryByText( listedSite.url )
				).not.toBeInTheDocument()
			);
			expect(
				document.body.classList.contains(
					'oneaccess-missing-brand-sites'
				)
			).toBe( true );
		} );
	} );
} );
