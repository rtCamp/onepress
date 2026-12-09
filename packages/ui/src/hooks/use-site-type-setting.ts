/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import type { SiteType } from '../types';

/**
 * Saves the `<slug>_site_type` option. `saveSiteType()` rejects with the request's error.
 *
 * @param slug The plugin's slug.
 */
const useSiteTypeSetting = ( slug: string ) => {
	const [ isSaving, setIsSaving ] = useState( false );

	const saveSiteType = async ( siteType: SiteType ) => {
		setIsSaving( true );

		try {
			await apiFetch( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { [ `${ slug }_site_type` ]: siteType },
			} );

			// Reload so the settings screen and menu match the new site type.
			window.location.reload();
		} finally {
			setIsSaving( false );
		}
	};

	return { saveSiteType, isSaving };
};

export default useSiteTypeSetting;
