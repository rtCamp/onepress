import SettingsPage, { type BrandSite } from '@/admin/settings/page';
import { normalizeSiteUrlForComparison } from '@onepress/admin';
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

const listedSite: BrandSite = {
	name: 'Brand A',
	url: 'https://brand-a.test/',
	api_key: 'brand-a-key',
};

const otherListedSite: BrandSite = {
	name: 'Brand C',
	url: 'https://brand-c.test/',
	api_key: 'brand-c-key',
};

const newSite: BrandSite = {
	name: 'Brand B',
	url: 'https://brand-b.test/',
	api_key: 'brand-b-key',
};

/**
 * Brand A, moved to another URL.
 */
const movedSite: BrandSite = {
	...listedSite,
	url: 'https://brand-a-moved.test/',
};

type SiteData = { url: string; api_key: string };

type Responses = {
	connect?: ( site: SiteData ) => Promise< unknown > | undefined;
	disconnect?: ( site: SiteData ) => Promise< unknown > | undefined;
	save?: () => Promise< unknown >;
	sites?: BrandSite[];
};

const forbidden = () =>
	Promise.reject( {
		code: 'rest_forbidden',
		message: 'Sorry, you are not allowed to do that.',
	} );

const disconnectFailed = () =>
	Promise.reject( {
		code: 'oneaccess_disconnect_failed',
		message: 'The brand site could not be disconnected.',
	} );

/**
 * Answers the settings page's requests: the shared sites list, then whatever each test sets.
 *
 * A connect or disconnect response left undefined succeeds.
 *
 * @param responses The responses to the requests, and the sites listed at first.
 */
const mockRequests = ( responses: Responses = {} ) => {
	mockedApiFetch.mockImplementation( ( ( {
		path,
		method,
		data,
	}: {
		path: string;
		method?: string;
		data?: SiteData & { oneaccess_shared_sites?: BrandSite[] };
	} ) => {
		if ( path === '/wp/v2/settings' && ! method ) {
			return Promise.resolve( {
				oneaccess_shared_sites: responses.sites ?? [
					listedSite,
					otherListedSite,
				],
			} );
		}

		if ( path === '/wp/v2/settings' ) {
			return (
				responses.save?.() ??
				Promise.resolve( {
					oneaccess_shared_sites: data?.oneaccess_shared_sites,
				} )
			);
		}

		if ( path === '/oneaccess/v1/connect-brand-site' && data ) {
			return responses.connect?.( data ) ?? Promise.resolve( true );
		}

		if ( path === '/oneaccess/v1/disconnect-brand-site' && data ) {
			return responses.disconnect?.( data ) ?? Promise.resolve( true );
		}

		return Promise.reject( new Error( `Unexpected request: ${ path }` ) );
	} ) as typeof apiFetch );
};

const requestsTo = ( path: string ) =>
	mockedApiFetch.mock.calls.filter(
		( [ options ] ) => options.path === path
	);

const saveRequests = () =>
	requestsTo( '/wp/v2/settings' ).filter(
		( [ options ] ) => options.method === 'POST'
	);

/**
 * Lists the connect and disconnect requests in order, as "connect <url>" or "disconnect <url>".
 */
const connectionRequests = () =>
	mockedApiFetch.mock.calls
		.map( ( [ options ] ) => options )
		.filter( ( options ) => options.path?.endsWith( '-brand-site' ) )
		.map( ( options ) => {
			const site = options.data as SiteData;
			const action = options.path
				?.replace( '/oneaccess/v1/', '' )
				.replace( '-brand-site', '' );
			const key = [
				listedSite,
				otherListedSite,
				newSite,
				movedSite,
			].find(
				( known ) =>
					normalizeSiteUrlForComparison( known.url ) ===
					normalizeSiteUrlForComparison( site.url )
			)?.api_key;

			// Each site is posted with its own key.
			if ( options.method !== 'POST' || site.api_key !== key ) {
				throw new Error(
					`Unexpected request: ${ JSON.stringify( options ) }`
				);
			}

			return `${ action } ${ site.url }`;
		} );

const deleteRequestOrder = () =>
	mockedApiFetch.mock.calls
		.map( ( [ options ] ) => options )
		.filter(
			( options ) =>
				( options.path === '/wp/v2/settings' &&
					options.method === 'POST' ) ||
				options.path === '/oneaccess/v1/disconnect-brand-site'
		)
		.map( ( options ) =>
			options.path === '/wp/v2/settings' ? 'save' : 'disconnect'
		);

const fillIn = ( dialog: HTMLElement, site: BrandSite ) => {
	const fields = within( dialog );
	fireEvent.change( fields.getByLabelText( 'Site Name*' ), {
		target: { value: site.name },
	} );
	fireEvent.change( fields.getByLabelText( 'Site URL*' ), {
		target: { value: site.url },
	} );
	fireEvent.change( fields.getByLabelText( 'API Key*' ), {
		target: { value: site.api_key },
	} );
};

const showPage = async () => {
	render( <SettingsPage /> );
	await screen.findByText( listedSite.url );
};

const addSite = async ( site: BrandSite ) => {
	await showPage();

	fireEvent.click( screen.getByRole( 'button', { name: 'Add Brand Site' } ) );
	const dialog = screen.getByRole( 'dialog' );
	fillIn( dialog, site );
	fireEvent.click(
		within( dialog ).getByRole( 'button', { name: 'Add Site' } )
	);

	return dialog;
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

/**
 * Edits Brand A.
 *
 * @param site What it becomes.
 */
const editSite = async ( site: BrandSite ) => {
	await showPage();

	clickInListedSiteRow( 'Edit' );
	const dialog = screen.getByRole( 'dialog' );
	fillIn( dialog, site );
	fireEvent.click(
		within( dialog ).getByRole( 'button', { name: 'Update Site' } )
	);

	return dialog;
};

/**
 * Removes Brand A.
 */
const removeSite = async () => {
	await showPage();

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
		// Suppress WordPress component deprecation warnings (outside our control)
		consoleWarnSpy = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => {} );
	} );

	afterEach( () => {
		consoleWarnSpy.mockRestore();
	} );

	it( "shows the server's reason when the brand sites fail to load", async () => {
		mockedApiFetch.mockImplementation( forbidden );

		render( <SettingsPage /> );

		expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
			'Sorry, you are not allowed to do that.'
		);
	} );

	describe( 'adding a site', () => {
		it( 'connects the brand site, saves it and shows it was saved', async () => {
			mockRequests();

			await addSite( newSite );

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand Site saved successfully.'
			);
			expect( screen.queryByRole( 'dialog' ) ).not.toBeInTheDocument();
			expect( screen.getByText( newSite.url ) ).toBeInTheDocument();
			expect( connectionRequests() ).toEqual( [
				`connect ${ newSite.url }`,
			] );
			expect( saveRequests() ).toEqual( [
				[
					{
						path: '/wp/v2/settings',
						method: 'POST',
						data: {
							oneaccess_shared_sites: [
								listedSite,
								otherListedSite,
								newSite,
							],
						},
					},
				],
			] );
		} );

		it( "doesn't save a brand site that couldn't be connected", async () => {
			mockRequests( {
				connect: () =>
					Promise.reject( {
						code: 'oneaccess_bad_key',
						message:
							'The API key is not valid for that brand site.',
					} ),
			} );

			const dialog = await addSite( newSite );

			expect(
				await within( dialog ).findByText(
					'The API key is not valid for that brand site.'
				)
			).toBeInTheDocument();
			expect( dialog ).toBeInTheDocument();
			expect( saveRequests() ).toHaveLength( 0 );
			expect( connectionRequests() ).toEqual( [
				`connect ${ newSite.url }`,
			] );
			expect(
				screen.queryByTestId( 'snackbar' )
			).not.toBeInTheDocument();
		} );

		it( 'disconnects a brand site that could not be saved', async () => {
			mockRequests( { save: forbidden } );

			const dialog = await addSite( newSite );

			expect(
				await within( dialog ).findByText(
					'Sorry, you are not allowed to do that.'
				)
			).toBeInTheDocument();
			expect( connectionRequests() ).toEqual( [
				`connect ${ newSite.url }`,
				`disconnect ${ newSite.url }`,
			] );
			expect( screen.queryByText( newSite.url ) ).not.toBeInTheDocument();
			expect(
				screen.queryByTestId( 'snackbar' )
			).not.toBeInTheDocument();
		} );

		it( 'shows a failed save when the response has no brand sites', async () => {
			mockRequests( { save: () => Promise.resolve( {} ) } );

			const dialog = await addSite( newSite );

			expect(
				await within( dialog ).findByText(
					'An error occurred while saving the site. Please try again.'
				)
			).toBeInTheDocument();
			expect( connectionRequests() ).toEqual( [
				`connect ${ newSite.url }`,
				`disconnect ${ newSite.url }`,
			] );
		} );

		it( "says so when the brand site can't be disconnected either", async () => {
			mockRequests( { save: forbidden, disconnect: disconnectFailed } );

			const dialog = await addSite( newSite );

			expect(
				await within( dialog ).findByText(
					'Sorry, you are not allowed to do that. The brand site could not be disconnected.'
				)
			).toBeInTheDocument();
		} );
	} );

	describe( 'editing a site', () => {
		it( 'keeps a brand site connected when its save fails', async () => {
			mockRequests( { save: forbidden } );

			const dialog = await editSite( {
				...listedSite,
				name: 'Brand A renamed',
			} );

			expect(
				await within( dialog ).findByText(
					'Sorry, you are not allowed to do that.'
				)
			).toBeInTheDocument();
			await waitFor( () => expect( saveRequests() ).toHaveLength( 1 ) );
			expect( connectionRequests() ).toEqual( [
				`connect ${ listedSite.url }`,
			] );
		} );

		it( 'disconnects the old URL before connecting the new one', async () => {
			mockRequests();

			await editSite( movedSite );

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand Site saved successfully.'
			);
			// The old URL goes first, in case both reach the same site.
			expect( connectionRequests() ).toEqual( [
				`disconnect ${ listedSite.url }`,
				`connect ${ movedSite.url }`,
			] );
			expect( saveRequests()[ 0 ]?.[ 0 ].data ).toEqual( {
				oneaccess_shared_sites: [ movedSite, otherListedSite ],
			} );
		} );

		it( "doesn't disconnect a URL that only changes its scheme or trailing slash", async () => {
			mockRequests();

			await editSite( { ...listedSite, url: 'http://brand-a.test' } );

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand Site saved successfully.'
			);
			expect( connectionRequests() ).toEqual( [
				'connect http://brand-a.test',
			] );
		} );

		it( "saves the new URL and warns when the old one can't be disconnected", async () => {
			mockRequests( {
				disconnect: ( site ) =>
					site.url === listedSite.url
						? disconnectFailed()
						: undefined,
			} );

			await editSite( movedSite );

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				`Brand Site saved, but its previous URL (${ listedSite.url }) could not be disconnected.`
			);
			expect( screen.queryByRole( 'dialog' ) ).not.toBeInTheDocument();
			expect( screen.getByText( movedSite.url ) ).toBeInTheDocument();
			// The old URL may still be connected, so it isn't connected again.
			expect( connectionRequests() ).toEqual( [
				`disconnect ${ listedSite.url }`,
				`connect ${ movedSite.url }`,
			] );
		} );

		it( "reconnects the old URL when the new one can't be connected", async () => {
			mockRequests( {
				connect: ( site ) =>
					site.url === movedSite.url
						? Promise.reject( {
								message:
									'The API key is not valid for that brand site.',
							} )
						: undefined,
			} );

			const dialog = await editSite( movedSite );

			expect(
				await within( dialog ).findByText(
					'The API key is not valid for that brand site.'
				)
			).toBeInTheDocument();
			expect( saveRequests() ).toHaveLength( 0 );
			expect( connectionRequests() ).toEqual( [
				`disconnect ${ listedSite.url }`,
				`connect ${ movedSite.url }`,
				`connect ${ listedSite.url }`,
			] );
		} );

		it( 'disconnects the new URL and reconnects the old one when the save fails', async () => {
			mockRequests( { save: forbidden } );

			const dialog = await editSite( movedSite );

			expect(
				await within( dialog ).findByText(
					'Sorry, you are not allowed to do that.'
				)
			).toBeInTheDocument();
			// The new URL goes first, in case both reach the same site.
			expect( connectionRequests() ).toEqual( [
				`disconnect ${ listedSite.url }`,
				`connect ${ movedSite.url }`,
				`disconnect ${ movedSite.url }`,
				`connect ${ listedSite.url }`,
			] );
		} );

		it( "says so when the old URL can't be reconnected", async () => {
			mockRequests( {
				save: forbidden,
				connect: ( site ) =>
					site.url === listedSite.url
						? Promise.reject( { message: 'Unreachable.' } )
						: undefined,
			} );

			const dialog = await editSite( movedSite );

			expect(
				await within( dialog ).findByText(
					`Sorry, you are not allowed to do that. Its previous URL (${ listedSite.url }) could not be connected again. Edit the site and save it again to reconnect it.`
				)
			).toBeInTheDocument();
		} );
	} );

	describe( 'removing a site', () => {
		it( 'removes the brand site before asking it to disconnect', async () => {
			mockRequests();

			await removeSite();

			await waitFor( () =>
				expect( connectionRequests() ).toEqual( [
					`disconnect ${ listedSite.url }`,
				] )
			);
			expect( deleteRequestOrder() ).toEqual( [ 'save', 'disconnect' ] );
			expect( saveRequests()[ 0 ]?.[ 0 ].data ).toEqual( {
				oneaccess_shared_sites: [ otherListedSite ],
			} );
			expect(
				screen.queryByText( listedSite.url )
			).not.toBeInTheDocument();
			expect(
				screen.queryByTestId( 'snackbar' )
			).not.toBeInTheDocument();
		} );

		it( "doesn't disconnect a brand site that couldn't be removed", async () => {
			mockRequests( { save: forbidden } );

			await removeSite();

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Sorry, you are not allowed to do that.'
			);
			expect( connectionRequests() ).toEqual( [] );
			expect( screen.getByText( listedSite.url ) ).toBeInTheDocument();
		} );

		it( 'shows an error and keeps the brand site when the response has no brand sites', async () => {
			mockRequests( { save: () => Promise.resolve( {} ) } );

			await removeSite();

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Error deleting Brand site. Please try again later.'
			);
			expect( connectionRequests() ).toEqual( [] );
			expect( screen.getByText( listedSite.url ) ).toBeInTheDocument();
		} );

		it( "removes an unreachable brand site and warns that disconnection wasn't confirmed", async () => {
			mockRequests( {
				sites: [ listedSite ],
				disconnect: disconnectFailed,
			} );

			await removeSite();

			expect( await screen.findByTestId( 'snackbar' ) ).toHaveTextContent(
				'Brand A was removed, but did not confirm disconnection.'
			);
			expect(
				screen.queryByText( listedSite.url )
			).not.toBeInTheDocument();
			expect( saveRequests() ).toHaveLength( 1 );
			expect( deleteRequestOrder() ).toEqual( [ 'save', 'disconnect' ] );
			expect( connectionRequests() ).toEqual( [
				`disconnect ${ listedSite.url }`,
			] );
		} );
	} );
} );
