import { describe, expect, it } from 'vitest';
import { API_KEY, CURRENT_SITE_URL } from '@/js/utils';

describe( 'utils', () => {
	it( 'reads wordpress settings constants from the global config', () => {
		expect( API_KEY ).toBe( 'api-key' );
		expect( CURRENT_SITE_URL ).toBe( 'https://governing.example.com/' );
	} );
} );
