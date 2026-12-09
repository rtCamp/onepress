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
 * The site's type, which decides what the plugin's screens show. Errors are rethrown rather than shown, so each plugin
 * words its own notice.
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

			// The server builds the settings screen and admin menu for one site type, so only a reload shows the new one.
			window.location.reload();
		} finally {
			setIsSaving( false );
		}
	};

	return { saveSiteType, isSaving };
};

export default useSiteTypeSetting;
