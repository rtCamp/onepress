/**
 * External dependencies
 */
import { describe, expect, it } from 'vitest';
import { API_KEY, formatDate } from '@/js/utils';

describe( 'utils', () => {
	it( 'formats date strings into readable format', () => {
		const formatted = formatDate( '2024-01-15T10:30:00Z' );
		expect( formatted ).toBeTruthy();
		expect( typeof formatted ).toBe( 'string' );
	} );

	it( 'reads wordpress settings constants from the global config', () => {
		expect( API_KEY ).toBe( 'api-key' );
	} );
} );
