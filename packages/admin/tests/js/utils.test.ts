import { describe, expect, it, vi } from 'vitest';
import {
	copyText,
	getErrorMessage,
	isValidUrl,
	normalizeSiteUrlForComparison,
	withTrailingSlash,
} from '../../src/utils';

describe( 'utils', () => {
	it( 'validates well-formed urls', () => {
		expect( isValidUrl( 'https://example.com/path' ) ).toBe( true );
		expect( isValidUrl( 'not-a-url' ) ).toBe( false );
	} );

	it( 'only accepts http and https urls', () => {
		expect( isValidUrl( 'http://localhost:8890' ) ).toBe( true );
		expect( isValidUrl( 'ftp://example.com' ) ).toBe( false );
		expect( isValidUrl( 'javascript:alert(1)' ) ).toBe( false );
		expect( isValidUrl( 'mailto:a@b.c' ) ).toBe( false );
	} );

	it( 'adds a trailing slash only when needed', () => {
		expect( withTrailingSlash( '' ) ).toBe( '' );
		expect( withTrailingSlash( 'https://example.com' ) ).toBe(
			'https://example.com/'
		);
		expect( withTrailingSlash( 'https://example.com/' ) ).toBe(
			'https://example.com/'
		);
	} );
} );

describe( 'getErrorMessage', () => {
	it( "uses the error's message", () => {
		expect( getErrorMessage( new Error( 'Broke' ), 'Fallback' ) ).toBe(
			'Broke'
		);
		expect(
			getErrorMessage(
				{ code: 'rest_forbidden', message: 'Not allowed' },
				'Fallback'
			)
		).toBe( 'Not allowed' );
	} );

	it( 'falls back when the error has no message', () => {
		expect( getErrorMessage( {}, 'Fallback' ) ).toBe( 'Fallback' );
		expect( getErrorMessage( { message: '' }, 'Fallback' ) ).toBe(
			'Fallback'
		);
		expect( getErrorMessage( null, 'Fallback' ) ).toBe( 'Fallback' );
		expect( getErrorMessage( undefined, 'Fallback' ) ).toBe( 'Fallback' );
	} );
} );

describe( 'copyText', () => {
	it( 'writes the text to the clipboard', async () => {
		await copyText( 'api-key' );

		expect( navigator.clipboard.writeText ).toHaveBeenCalledWith(
			'api-key'
		);
	} );

	it( 'rejects without the Clipboard API', async () => {
		const { clipboard } = navigator;
		Object.defineProperty( navigator, 'clipboard', {
			value: undefined,
			configurable: true,
		} );

		await expect( copyText( 'api-key' ) ).rejects.toEqual(
			new Error( 'The Clipboard API is unavailable.' )
		);

		Object.defineProperty( navigator, 'clipboard', {
			value: clipboard,
			configurable: true,
		} );
	} );

	it( "rejects with the clipboard's error", async () => {
		vi.mocked( navigator.clipboard.writeText ).mockRejectedValueOnce(
			'Denied'
		);

		await expect( copyText( 'api-key' ) ).rejects.toBe( 'Denied' );
	} );
} );

describe( 'normalizeSiteUrlForComparison', () => {
	it( 'trims whitespace and adds a trailing slash', () => {
		expect(
			normalizeSiteUrlForComparison( '  https://example.com ' )
		).toBe( 'example.com/' );
		expect( normalizeSiteUrlForComparison( 'https://example.com/' ) ).toBe(
			'example.com/'
		);
	} );

	it( 'ignores an http or https scheme, in any case', () => {
		const key = normalizeSiteUrlForComparison( 'https://example.com/blog' );

		expect(
			normalizeSiteUrlForComparison( 'http://example.com/blog' )
		).toBe( key );
		expect(
			normalizeSiteUrlForComparison( 'HTTPS://example.com/blog/' )
		).toBe( key );
	} );

	it( 'keeps other schemes, the path and the port', () => {
		expect( normalizeSiteUrlForComparison( 'ftp://example.com' ) ).toBe(
			'ftp://example.com/'
		);
		expect(
			normalizeSiteUrlForComparison( 'http://localhost:8890/site' )
		).toBe( 'localhost:8890/site/' );
	} );

	it( 'returns an empty string for a blank url', () => {
		expect( normalizeSiteUrlForComparison( '   ' ) ).toBe( '' );
	} );
} );
