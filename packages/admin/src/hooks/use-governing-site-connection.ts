/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';

export interface GoverningSiteDisconnection {
	// False if the governing site couldn't be notified, so it may still list this site.
	governing_site_notified?: boolean;
	message: string;
}

/**
 * A brand site's governing site URL, and disconnecting from it.
 *
 * @param slug        The plugin's slug.
 * @param onLoadError Called with the error if loading the URL fails.
 */
const useGoverningSiteConnection = (
	slug: string,
	onLoadError: ( error: unknown ) => void
) => {
	const [ governingSite, setGoverningSite ] = useState( '' );
	const [ isLoading, setIsLoading ] = useState( true );

	// A ref, so a new callback doesn't refetch.
	const onLoadErrorRef = useRef( onLoadError );
	useEffect( () => {
		onLoadErrorRef.current = onLoadError;
	} );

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
