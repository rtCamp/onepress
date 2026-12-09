import { __ } from '@wordpress/i18n';
import { ToggleControl } from '@wordpress/components';
import {
	SettingsCard,
	getErrorMessage,
	useBooleanSetting,
	type SetNotice,
	type SiteType,
} from '@onepress/ui';

const OPTION = 'onesearch_delete_data_on_deactivation';
const SITE_TYPE = ( window.OneSearchSettings.siteType as SiteType ) || '';

const HELP: Record< SiteType, string > = {
	'governing-site': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneSearch then deletes its settings and the search index, and disconnects the brand sites. This can't be undone, so turn it off before deactivating OneSearch to troubleshoot.",
		'onesearch'
	),
	'brand-site': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneSearch then deletes its settings, removes this site's content from search, and disconnects it from the governing site. This can't be undone, so turn it off before deactivating OneSearch to troubleshoot.",
		'onesearch'
	),
	'': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneSearch then deletes its settings. This can't be undone.",
		'onesearch'
	),
};

const DeactivationSettings = ( { setNotice }: { setNotice: SetNotice } ) => {
	const {
		value: isEnabled,
		isSaving,
		save,
	} = useBooleanSetting(
		OPTION,
		!! window.OneSearchSettings.deleteDataOnDeactivation
	);

	const onChange = async ( value: boolean ) => {
		try {
			await save( value );
			setNotice( {
				type: 'success',
				message: __( 'Settings saved.', 'onesearch' ),
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to save the setting. Please try again.',
						'onesearch'
					)
				),
			} );
		}
	};

	return (
		<SettingsCard
			title={ __( 'Deactivation', 'onesearch' ) }
			style={ { marginTop: '30px' } }
		>
			<ToggleControl
				label={ __(
					'Delete plugin data on deactivation',
					'onesearch'
				) }
				help={ HELP[ SITE_TYPE ] }
				checked={ isEnabled }
				disabled={ isSaving }
				onChange={ onChange }
				__nextHasNoMarginBottom
			/>
		</SettingsCard>
	);
};

export default DeactivationSettings;
