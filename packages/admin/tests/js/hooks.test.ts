import { act, renderHook, waitFor } from '@testing-library/react';
import apiFetch from '@wordpress/api-fetch';
import { describe, expect, it, type MockedFunction, vi } from 'vitest';
import useApiKey from '../../src/hooks/use-api-key';
import useBooleanSetting from '../../src/hooks/use-boolean-setting';
import useGoverningSiteConnection from '../../src/hooks/use-governing-site-connection';
import useSiteTypeSetting from '../../src/hooks/use-site-type-setting';

const mockedApiFetch = apiFetch as MockedFunction< typeof apiFetch >;

describe( 'useSiteTypeSetting', () => {
	it( "saves the plugin's site type option, then reloads", async () => {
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
		expect( consoleErrorSpy ).toHaveBeenCalled();
		expect( result.current.isSaving ).toBe( false );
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

	it( 'is saving while the request runs', async () => {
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
		expect( result.current.isSaving ).toBe( false );
	} );
} );

describe( 'useBooleanSetting', () => {
	it( 'saves the option and shows the value the server saved', async () => {
		mockedApiFetch.mockResolvedValueOnce( { example_option: true } );
		const { result } = renderHook( () =>
			useBooleanSetting( 'example_option', false )
		);
		expect( result.current.value ).toBe( false );

		await act( () => result.current.save( true ) );

		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/wp/v2/settings',
			method: 'POST',
			data: { example_option: true },
		} );
		expect( result.current.value ).toBe( true );
		expect( result.current.isSaving ).toBe( false );
	} );

	it( 'keeps the value when saving fails', async () => {
		const error = new Error( 'Broke' );
		mockedApiFetch.mockRejectedValueOnce( error );
		const { result } = renderHook( () =>
			useBooleanSetting( 'example_option', true )
		);

		await act( () =>
			expect( result.current.save( false ) ).rejects.toBe( error )
		);

		expect( result.current.value ).toBe( true );
		expect( result.current.isSaving ).toBe( false );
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
	} );
} );

describe( 'useGoverningSiteConnection', () => {
	it( "loads the plugin's governing site", async () => {
		mockedApiFetch.mockResolvedValueOnce( {
			example_parent_site_url: 'https://governing.example.com/',
			other_parent_site_url: 'https://other.example.com/',
		} );
		const { result } = renderHook( () =>
			useGoverningSiteConnection( 'example', vi.fn() )
		);
		expect( result.current.isLoading ).toBe( true );

		await waitFor( () => expect( result.current.isLoading ).toBe( false ) );

		expect( mockedApiFetch ).toHaveBeenCalledWith( {
			path: '/wp/v2/settings',
		} );
		expect( result.current.governingSite ).toBe(
			'https://governing.example.com/'
		);
	} );

	it( 'has no governing site when the option is missing or not a string', async () => {
		mockedApiFetch.mockResolvedValueOnce( {
			example_parent_site_url: 42,
		} );
		const { result } = renderHook( () =>
			useGoverningSiteConnection( 'example', vi.fn() )
		);

		await waitFor( () => expect( result.current.isLoading ).toBe( false ) );
		expect( result.current.governingSite ).toBe( '' );
	} );

	it( 'reports a failed load to the latest callback', async () => {
		const error = { message: 'Forbidden' };
		let reject: ( reason: unknown ) => void = () => {};
		mockedApiFetch.mockReturnValueOnce(
			new Promise( ( _, r ) => ( reject = r ) )
		);
		const first = vi.fn();
		const latest = vi.fn();
		const { result, rerender } = renderHook(
			( { onLoadError } ) =>
				useGoverningSiteConnection( 'example', onLoadError ),
			{ initialProps: { onLoadError: first } }
		);
		rerender( { onLoadError: latest } );

		reject( error );
		await waitFor( () => expect( result.current.isLoading ).toBe( false ) );

		expect( latest ).toHaveBeenCalledWith( error );
		expect( first ).not.toHaveBeenCalled();
		// A new callback doesn't load the site again.
		expect( mockedApiFetch ).toHaveBeenCalledTimes( 1 );
	} );

	it( "disconnects through the plugin's route", async () => {
		mockedApiFetch
			.mockResolvedValueOnce( {
				example_parent_site_url: 'https://governing.example.com/',
			} )
			.mockResolvedValueOnce( {
				governing_site_notified: false,
				message: 'Not notified',
			} );
		const { result } = renderHook( () =>
			useGoverningSiteConnection( 'example', vi.fn() )
		);
		await waitFor( () => expect( result.current.isLoading ).toBe( false ) );

		let response: unknown;
		await act( async () => {
			response = await result.current.disconnect();
		} );

		expect( mockedApiFetch ).toHaveBeenLastCalledWith( {
			path: '/example/v1/governing-site',
			method: 'DELETE',
		} );
		expect( response ).toEqual( {
			governing_site_notified: false,
			message: 'Not notified',
		} );
		expect( result.current.governingSite ).toBe( '' );
	} );

	it( 'keeps the governing site when disconnecting fails', async () => {
		const error = new Error( 'Broke' );
		mockedApiFetch
			.mockResolvedValueOnce( {
				example_parent_site_url: 'https://governing.example.com/',
			} )
			.mockRejectedValueOnce( error );
		const { result } = renderHook( () =>
			useGoverningSiteConnection( 'example', vi.fn() )
		);
		await waitFor( () => expect( result.current.isLoading ).toBe( false ) );

		await act( () =>
			expect( result.current.disconnect() ).rejects.toBe( error )
		);
		expect( result.current.governingSite ).toBe(
			'https://governing.example.com/'
		);
	} );
} );
