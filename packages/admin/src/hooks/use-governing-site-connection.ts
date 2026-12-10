/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useState } from '@wordpress/element';

/**
 * A brand site's governing site URL, and disconnecting from it.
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

	const disconnect = useCallback( async () => {
		const data = await apiFetch< {
			governing_site_notified?: boolean;
			message: string;
		} >( {
			path: `/${ slug }/v1/governing-site`,
			method: 'DELETE',
		} );
		setGoverningSite( '' );

		return data;
	}, [ slug ] );

	return { governingSite, disconnect };
};

export default useGoverningSiteConnection;
