/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';

export interface GoverningSiteDisconnection {
	// False when the governing site couldn't be told, so it may still list this site.
	governing_site_notified?: boolean;
	message: string;
}

/**
 * A brand site's connection to its governing site: the `<slug>_parent_site_url` option, and disconnecting through
 * `<slug>/v1/governing-site`.
 *
 * `disconnect()` resolves with the server's response, and rejects with the request's error.
 *
 * @param slug        The plugin's slug.
 * @param onLoadError Called with the error when loading the governing site fails.
 */
const useGoverningSiteConnection = (
	slug: string,
	onLoadError: ( error: unknown ) => void
) => {
	const [ governingSite, setGoverningSite ] = useState( '' );
	const [ isLoading, setIsLoading ] = useState( true );

	// The site loads once, so call the latest callback rather than reload when it changes.
	const onLoadErrorRef = useRef( onLoadError );
	useEffect( () => {
		onLoadErrorRef.current = onLoadError;
	} );

	// Load once on mount.
	useEffect( () => {
		apiFetch< Record< string, unknown > >( { path: '/wp/v2/settings' } )
			.then( ( data ) => {
				const url = data?.[ `${ slug }_parent_site_url` ];
				setGoverningSite( typeof url === 'string' ? url : '' );
			} )
			.catch( ( error ) => onLoadErrorRef.current( error ) )
			.finally( () => setIsLoading( false ) );
	}, [ slug ] );

	const disconnect = useCallback( async () => {
		const data = await apiFetch< GoverningSiteDisconnection >( {
			path: `/${ slug }/v1/governing-site`,
			method: 'DELETE',
		} );
		setGoverningSite( '' );

		return data;
	}, [ slug ] );

	return { governingSite, isLoading, disconnect };
};

export default useGoverningSiteConnection;
