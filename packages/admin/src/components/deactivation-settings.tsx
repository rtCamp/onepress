import SettingsCard from './settings-card';
import useBooleanSetting from '../hooks/use-boolean-setting';
import { ToggleControl } from '@wordpress/components';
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
	const {
		value: isEnabled,
		isSaving,
		save,
	} = useBooleanSetting( option, initialValue );

	const onChange = async ( value: boolean ) => {
		try {
			await save( value );
			setNotice( {
				type: 'success',
				message: saveSuccessMessage,
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage( error, saveErrorMessage ),
			} );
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
