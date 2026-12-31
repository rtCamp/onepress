import SettingsPage from '@/admin/settings/page';
import { fireEvent, render, screen, within } from '@testing-library/react';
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

const SITES = [
	{ name: 'Brand A', url: 'https://brand-a.test/', api_key: 'brand-a-key' },
	{ name: 'Brand B', url: 'https://brand-b.test/', api_key: 'brand-b-key' },
];
const NEW_SITE = {
	name: 'Brand C',
	url: 'https://brand-c.test/',
	api_key: 'brand-c-key',
};
const FORBIDDEN = {
	code: 'rest_forbidden',
	message: 'Sorry, you are not allowed to do that.',
};

const renderPage = async () => {
	render( <SettingsPage /> );
	await screen.findByText( 'https://brand-a.test/' );
};

const addSite = async () => {
	await renderPage();
	fireEvent.click( screen.getByRole( 'button', { name: 'Add Brand Site' } ) );
	const dialog = screen.getByRole( 'dialog' );
	const form = within( dialog );
	fireEvent.change( form.getByLabelText( 'Site Name*' ), {
		target: { value: NEW_SITE.name },
	} );
	fireEvent.change( form.getByLabelText( 'Site URL*' ), {
		target: { value: NEW_SITE.url },
	} );
	fireEvent.change( form.getByLabelText( /^API Key/ ), {
		target: { value: NEW_SITE.api_key },
	} );
	fireEvent.click( form.getByRole( 'button', { name: 'Add Site' } ) );
	return dialog;
};

const deleteBrandA = async () => {
	await renderPage();
	const row = screen.getByText( 'https://brand-a.test/' ).closest( 'tr' );
	fireEvent.click(
		within( row as HTMLElement ).getByRole( 'button', { name: 'Delete' } )
	);
	fireEvent.click(
		within( screen.getByRole( 'dialog' ) ).getByRole( 'button', {
			name: 'Delete',
		} )
	);
};

describe( 'SettingsPage', () => {
	let consoleWarnSpy: MockInstance;

	beforeEach( () => {
		mockedApiFetch.mockReset();
		// The first request loads the brand sites.
		mockedApiFetch.mockResolvedValueOnce( {
			oneaccess_shared_sites: SITES,
		} );
		// The modal checks the brand site's health before saving.
		vi.mocked( fetch ).mockResolvedValue( {
			json: () => Promise.resolve( { success: true } ),
		} as Response );
		// Suppress WordPress component deprecation warnings (outside our control)
		consoleWarnSpy = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		consoleWarnSpy.mockRestore();
	} );

	it( "shows the server's reason when the brand sites fail to load", async () => {
		mockedApiFetch.mockReset();
		mockedApiFetch.mockRejectedValueOnce( FORBIDDEN );

		render( <SettingsPage /> );

		expect(
			await screen.findAllByText( FORBIDDEN.message )
		).not.toHaveLength( 0 );
	} );

	it( 'closes the modal once the site is saved', async () => {
		mockedApiFetch.mockResolvedValueOnce( {
			oneaccess_shared_sites: [ ...SITES, NEW_SITE ],
		} );

		await addSite();

		expect(
			await screen.findAllByText( 'Brand Site saved successfully.' )
		).not.toHaveLength( 0 );
		expect( screen.queryByRole( 'dialog' ) ).not.toBeInTheDocument();
		expect( screen.getByText( NEW_SITE.url ) ).toBeInTheDocument();
	} );

	it( "keeps the modal open with the server's reason when saving fails", async () => {
		mockedApiFetch.mockRejectedValueOnce( FORBIDDEN );

		const dialog = await addSite();

		expect(
			await within( dialog ).findByText( FORBIDDEN.message )
		).toBeInTheDocument();
		expect( dialog ).toBeInTheDocument();
	} );

	it( 'keeps the modal open when the response lacks the brand sites', async () => {
		mockedApiFetch.mockResolvedValueOnce( {} );

		const dialog = await addSite();

		expect(
			await within( dialog ).findByText(
				'An error occurred while saving the site. Please try again.'
			)
		).toBeInTheDocument();
		expect( dialog ).toBeInTheDocument();
	} );

	it( "shows the server's reason and keeps the site when deleting fails", async () => {
		mockedApiFetch.mockRejectedValueOnce( FORBIDDEN );

		await deleteBrandA();

		expect(
			await screen.findAllByText( FORBIDDEN.message )
		).not.toHaveLength( 0 );
		expect(
			screen.getByText( 'https://brand-a.test/' )
		).toBeInTheDocument();
	} );

	it( 'shows an error when the delete response lacks the brand sites', async () => {
		mockedApiFetch.mockResolvedValueOnce( {} );

		await deleteBrandA();

		expect(
			await screen.findAllByText(
				'Error deleting Brand site. Please try again later.'
			)
		).not.toHaveLength( 0 );
		expect(
			screen.getByText( 'https://brand-a.test/' )
		).toBeInTheDocument();
	} );
} );
