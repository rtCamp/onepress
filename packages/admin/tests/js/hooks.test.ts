import { act, renderHook } from '@testing-library/react';
import apiFetch from '@wordpress/api-fetch';
import { describe, expect, it, type MockedFunction, vi } from 'vitest';
import useApiKey from '../../src/hooks/use-api-key';
import useGoverningSiteConnection from '../../src/hooks/use-governing-site-connection';
import useSiteTypeSetting from '../../src/hooks/use-site-type-setting';

const mockedApiFetch = apiFetch as MockedFunction< typeof apiFetch >;

describe( 'useSiteTypeSetting', () => {
	it( "saves the plugin's site type option, then reloads, still saving", async () => {
		const consoleErrorSpy = vi
			.spyOn( console, 'error' )
			.mockImplementation( () => {} );
		mockedApiFetch.mockResolvedValueOnce( {} );
		const { result } = renderHook( () => useSiteTypeSetting( 'example' ) );

		await act( () => result.current.saveSiteType( 'brand-site' ) );

		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/wp/v2/settings',
			method: 'POST',
			data: { example_site_type: 'brand-site' },
		} );
		// jsdom reports the reload as an unimplemented navigation.
		expect( consoleErrorSpy ).toHaveBeenCalledWith(
			expect.objectContaining( {
				message: expect.stringContaining( 'navigation' ),
			} )
		);
		expect( result.current.isSaving ).toBe( true );
		consoleErrorSpy.mockRestore();
	} );

	it( 'rejects with the error, and stops saving', async () => {
		const error = { message: 'Forbidden' };
		mockedApiFetch.mockRejectedValueOnce( error );
		const { result } = renderHook( () => useSiteTypeSetting( 'example' ) );

		await act( () =>
			expect(
				result.current.saveSiteType( 'governing-site' )
			).rejects.toBe( error )
		);

		expect( result.current.isSaving ).toBe( false );
	} );

	it( 'is saving from the request until the page unloads', async () => {
		let resolve: ( value: unknown ) => void = () => {};
		mockedApiFetch.mockReturnValueOnce(
			new Promise( ( r ) => ( resolve = r ) )
		);
		vi.spyOn( console, 'error' ).mockImplementationOnce( () => {} );
		const { result } = renderHook( () => useSiteTypeSetting( 'example' ) );

		let saving: Promise< void > = Promise.resolve();
		act( () => {
			saving = result.current.saveSiteType( 'brand-site' );
		} );
		expect( result.current.isSaving ).toBe( true );

		await act( async () => {
			resolve( {} );
			await saving;
		} );
		expect( result.current.isSaving ).toBe( true );
	} );
} );

describe( 'useApiKey', () => {
	it( 'starts from the localized key', () => {
		const { result } = renderHook( () => useApiKey( 'example', 'old' ) );

		expect( result.current.apiKey ).toBe( 'old' );
	} );

	it( "regenerates the key through the plugin's route", async () => {
		mockedApiFetch.mockResolvedValueOnce( { secret_key: 'new' } );
		const { result } = renderHook( () => useApiKey( 'example', 'old' ) );

		let regenerated: boolean | undefined;
		await act( async () => {
			regenerated = await result.current.regenerateApiKey();
		} );

		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/example/v1/secret-key',
			method: 'POST',
		} );
		expect( regenerated ).toBe( true );
		expect( result.current.apiKey ).toBe( 'new' );
	} );

	it( 'keeps the key when the server sends none', async () => {
		mockedApiFetch.mockResolvedValueOnce( {} );
		const { result } = renderHook( () => useApiKey( 'example', 'old' ) );

		let regenerated: boolean | undefined;
		await act( async () => {
			regenerated = await result.current.regenerateApiKey();
		} );

		expect( regenerated ).toBe( false );
		expect( result.current.apiKey ).toBe( 'old' );
	} );

	it( 'rejects with the error', async () => {
		const error = { message: 'Forbidden' };
		mockedApiFetch.mockRejectedValueOnce( error );
		const { result } = renderHook( () => useApiKey( 'example', 'old' ) );

		await act( () =>
			expect( result.current.regenerateApiKey() ).rejects.toBe( error )
		);
		expect( result.current.apiKey ).toBe( 'old' );
		expect( result.current.isRegenerating ).toBe( false );
	} );

	it( 'is regenerating while the request runs', async () => {
		let resolve: ( value: unknown ) => void = () => {};
		mockedApiFetch.mockReturnValueOnce(
			new Promise( ( r ) => ( resolve = r ) )
		);
		const { result } = renderHook( () => useApiKey( 'example', 'old' ) );
		expect( result.current.isRegenerating ).toBe( false );

		let regenerating: Promise< boolean > = Promise.resolve( false );
		act( () => {
			regenerating = result.current.regenerateApiKey();
		} );
		expect( result.current.isRegenerating ).toBe( true );

		await act( async () => {
			resolve( { secret_key: 'new' } );
			await regenerating;
		} );
		expect( result.current.isRegenerating ).toBe( false );
		expect( result.current.apiKey ).toBe( 'new' );
	} );
} );

describe( 'useGoverningSiteConnection', () => {
	it( 'starts from the localized governing site, without a request', () => {
		const { result } = renderHook( () =>
			useGoverningSiteConnection(
				'example',
				'https://governing.example.com/'
			)
		);

		expect( result.current.governingSite ).toBe(
			'https://governing.example.com/'
		);
		expect( mockedApiFetch ).not.toHaveBeenCalled();
	} );

	it( "disconnects through the plugin's route", async () => {
		mockedApiFetch.mockResolvedValueOnce( {
			governing_site_notified: false,
			message: 'Not notified',
		} );
		const { result } = renderHook( () =>
			useGoverningSiteConnection(
				'example',
				'https://governing.example.com/'
			)
		);

		let response: unknown;
		await act( async () => {
			response = await result.current.disconnect();
		} );

		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/example/v1/governing-site',
			method: 'DELETE',
		} );
		expect( response ).toEqual( {
			governing_site_notified: false,
			message: 'Not notified',
		} );
		expect( result.current.governingSite ).toBe( '' );
	} );

	it( 'is disconnecting while the request runs', async () => {
		let resolve: ( value: unknown ) => void = () => {};
		mockedApiFetch.mockReturnValueOnce(
			new Promise( ( r ) => ( resolve = r ) )
		);
		const { result } = renderHook( () =>
			useGoverningSiteConnection(
				'example',
				'https://governing.example.com/'
			)
		);
		expect( result.current.isDisconnecting ).toBe( false );

		let disconnecting: Promise< unknown > = Promise.resolve();
		act( () => {
			disconnecting = result.current.disconnect();
		} );
		expect( result.current.isDisconnecting ).toBe( true );

		await act( async () => {
			resolve( { message: 'Disconnected.' } );
			await disconnecting;
		} );
		expect( result.current.isDisconnecting ).toBe( false );
	} );

	it( 'keeps the governing site when disconnecting fails', async () => {
		const error = new Error( 'Broke' );
		mockedApiFetch.mockRejectedValueOnce( error );
		const { result } = renderHook( () =>
			useGoverningSiteConnection(
				'example',
				'https://governing.example.com/'
			)
		);

		await act( () =>
			expect( result.current.disconnect() ).rejects.toBe( error )
		);
		expect( result.current.isDisconnecting ).toBe( false );
		expect( result.current.governingSite ).toBe(
			'https://governing.example.com/'
		);
	} );
} );
