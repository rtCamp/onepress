/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useState } from '@wordpress/element';

/**
 * The site's API key, and regenerating it through `<slug>/v1/secret-key`.
 *
 * `regenerateApiKey()` resolves whether the server sent a new key, and rejects with the request's error.
 *
 * @param slug          The plugin's slug.
 * @param initialApiKey The key the server localized.
 */
const useApiKey = ( slug: string, initialApiKey: string ) => {
	const [ apiKey, setApiKey ] = useState( initialApiKey );

	const regenerateApiKey = useCallback( async () => {
		const data = await apiFetch< { secret_key?: string } >( {
			path: `/${ slug }/v1/secret-key`,
			method: 'POST',
		} );
		if ( ! data?.secret_key ) {
			return false;
		}

		setApiKey( data.secret_key );
		return true;
	}, [ slug ] );

	return { apiKey, regenerateApiKey };
};

export default useApiKey;
