/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useState } from '@wordpress/element';

/**
 * The site's API key, kept in state so a regenerated key shows without a reload. A response without a key resolves
 * false rather than rejecting, so the plugin decides what to tell the user.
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
