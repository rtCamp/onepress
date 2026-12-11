/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { ToggleControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SettingsCard from './settings-card';
import type { SetNotice } from '../types';
import { getErrorMessage } from '../utils';

const DeactivationSettings = ( {
	option,
	initialValue,
	help,
	setNotice,
}: {
	option: string;
	initialValue: boolean;
	help: string;
	setNotice: SetNotice;
} ) => {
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

			setIsEnabled( !! settings?.[ option ] );
			setNotice( {
				type: 'success',
				message: __( 'Settings saved.', 'onepress-admin' ),
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to save the setting. Please try again.',
						'onepress-admin'
					)
				),
			} );
		} finally {
			setIsSaving( false );
		}
	};

	return (
		<SettingsCard
			title={ __( 'Deactivation', 'onepress-admin' ) }
			style={ { marginTop: '30px' } }
		>
			<ToggleControl
				label={ __(
					'Delete plugin data on deactivation',
					'onepress-admin'
				) }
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
