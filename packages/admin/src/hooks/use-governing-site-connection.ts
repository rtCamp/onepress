/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useState } from '@wordpress/element';

/**
 * Returns a brand site's governing site URL, and a function to disconnect from it.
 *
 * @param slug                 The plugin's slug.
 * @param initialGoverningSite The localized governing site URL.
 */
const useGoverningSiteConnection = (
	slug: string,
	initialGoverningSite: string
) => {
	const [ governingSite, setGoverningSite ] =
		useState( initialGoverningSite );
	const [ isDisconnecting, setIsDisconnecting ] = useState( false );

	const disconnect = useCallback( async () => {
		setIsDisconnecting( true );

		try {
			const data = await apiFetch< {
				governing_site_notified?: boolean;
				message: string;
			} >( {
				path: `/${ slug }/v1/governing-site`,
				method: 'DELETE',
			} );
			setGoverningSite( '' );

			return data;
		} finally {
			setIsDisconnecting( false );
		}
	}, [ slug ] );

	return { governingSite, isDisconnecting, disconnect };
};

export default useGoverningSiteConnection;
