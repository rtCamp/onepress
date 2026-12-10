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
 * Saves the site type, then reloads the page.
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

			// The admin menu and screens are rendered server-side for the site type.
			window.location.reload();
		} finally {
			setIsSaving( false );
		}
	};

	return { saveSiteType, isSaving };
};

export default useSiteTypeSetting;
