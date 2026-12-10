import apiFetch from '@wordpress/api-fetch';
import { ToggleControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import SettingsCard from './settings-card';
import type { SetNotice } from '../types';
import { getErrorMessage } from '../utils';

interface DeactivationSettingsProps {
	option: string;
	initialValue: boolean;
	help: string;
	title: string;
	label: string;
	saveSuccessMessage: string;
	saveErrorMessage: string;
	setNotice: SetNotice;
}

const DeactivationSettings = ( {
	option,
	initialValue,
	help,
	title,
	label,
	saveSuccessMessage,
	saveErrorMessage,
	setNotice,
}: DeactivationSettingsProps ) => {
	const [ isEnabled, setIsEnabled ] = useState( initialValue );
	const [ isSaving, setIsSaving ] = useState( false );

	const onChange = async ( value: boolean ) => {
		setIsSaving( true );

		try {
			const settings = await apiFetch< Record< string, unknown > >( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { [ option ]: value },
			} );

			// The stored value, in case sanitizing changed it.
			setIsEnabled( !! settings?.[ option ] );
			setNotice( {
				type: 'success',
				message: saveSuccessMessage,
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage( error, saveErrorMessage ),
			} );
		} finally {
			setIsSaving( false );
		}
	};

	return (
		<SettingsCard title={ title } style={ { marginTop: '30px' } }>
			<ToggleControl
				label={ label }
				help={ help }
				checked={ isEnabled }
				disabled={ isSaving }
				onChange={ onChange }
				__nextHasNoMarginBottom
			/>
		</SettingsCard>
	);
};

export default DeactivationSettings;
