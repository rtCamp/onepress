/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';

/**
 * A boolean option, saved through `/wp/v2/settings`.
 *
 * @param option       The option name.
 * @param initialValue The localized value.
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

			// The stored value, in case sanitizing changed it.
			setValue( !! settings?.[ option ] );
		} finally {
			setIsSaving( false );
		}
	};

	return { value, isSaving, save };
};

export default useBooleanSetting;
