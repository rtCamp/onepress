/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useState } from '@wordpress/element';

/**
 * The site's API key, and regenerating it. `regenerateApiKey()` resolves `false` if the response has no key.
 *
 * @param slug          The plugin's slug.
 * @param initialApiKey The localized API key.
 */
const useApiKey = ( slug: string, initialApiKey: string ) => {
	const [ apiKey, setApiKey ] = useState( initialApiKey );
	const [ isRegenerating, setIsRegenerating ] = useState( false );

	const regenerateApiKey = useCallback( async () => {
		setIsRegenerating( true );

		try {
			const data = await apiFetch< { secret_key?: string } >( {
				path: `/${ slug }/v1/secret-key`,
				method: 'POST',
			} );
			if ( ! data?.secret_key ) {
				return false;
			}

			setApiKey( data.secret_key );
			return true;
		} finally {
			setIsRegenerating( false );
		}
	}, [ slug ] );

	return { apiKey, isRegenerating, regenerateApiKey };
};

export default useApiKey;
