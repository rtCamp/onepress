/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';

/**
 * Saves a boolean option through `/wp/v2/settings`. `save()` rejects with the request's error.
 *
 * @param option       The option's name.
 * @param initialValue The value the server localized.
 */
const useBooleanSetting = ( option: string, initialValue: boolean ) => {
	const [ value, setValue ] = useState( initialValue );
	const [ isSaving, setIsSaving ] = useState( false );

	const save = async ( nextValue: boolean ) => {
		setIsSaving( true );

		try {
			const settings = await apiFetch< Record< string, unknown > >( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { [ option ]: nextValue },
			} );

			setValue( !! settings?.[ option ] );
		} finally {
			setIsSaving( false );
		}
	};

	return { value, isSaving, save };
};

export default useBooleanSetting;
