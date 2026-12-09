import { act, renderHook } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import useNoticeState from '../../src/hooks/use-notice-state';

describe( 'useNoticeState', () => {
	it( 'starts without a notice', () => {
		const { result } = renderHook( () => useNoticeState() );

		expect( result.current[ 0 ] ).toBeNull();
	} );

	it( 'gives each notice a new id, even with the same message', () => {
		const { result } = renderHook( () => useNoticeState() );
		const notice = { type: 'success', message: 'Saved.' } as const;

		act( () => result.current[ 1 ]( notice ) );
		const first = result.current[ 0 ];
		act( () => result.current[ 1 ]( notice ) );
		const second = result.current[ 0 ];

		expect( first ).toEqual( { ...notice, id: expect.any( Number ) } );
		expect( second ).toEqual( { ...notice, id: expect.any( Number ) } );
		expect( second?.id ).not.toBe( first?.id );
	} );

	it( "replaces the caller's id, and leaves the notice passed unchanged", () => {
		const { result } = renderHook( () => useNoticeState() );
		const notice = { id: 0, type: 'error', message: 'Failed.' } as const;

		act( () => result.current[ 1 ]( notice ) );

		expect( result.current[ 0 ]?.id ).not.toBe( 0 );
		expect( notice.id ).toBe( 0 );
	} );

	it( 'clears the notice with null', () => {
		const { result } = renderHook( () => useNoticeState() );

		act( () => result.current[ 1 ]( { type: 'info', message: 'Hi.' } ) );
		act( () => result.current[ 1 ]( null ) );

		expect( result.current[ 0 ] ).toBeNull();
	} );

	it( 'keeps the same setter across renders', () => {
		const { result, rerender } = renderHook( () => useNoticeState() );
		const setNotice = result.current[ 1 ];

		act( () => setNotice( { type: 'warning', message: 'Careful.' } ) );
		rerender();

		expect( result.current[ 1 ] ).toBe( setNotice );
	} );
} );
