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
 * Returns a function that saves the site type, then reloads the page.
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

			// The admin menus and screens depend on the site type.
			window.location.reload();
		} catch ( error ) {
			setIsSaving( false );
			throw error;
		}
	};

	return { saveSiteType, isSaving };
};

export default useSiteTypeSetting;
