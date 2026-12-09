import { __ } from '@wordpress/i18n';
import { ToggleControl } from '@wordpress/components';
import {
	SettingsCard,
	getErrorMessage,
	useBooleanSetting,
	type SetNotice,
	type SiteType,
} from '@onepress/ui';

const OPTION = 'onedesign_delete_data_on_deactivation';
const SITE_TYPE = ( window.OneDesignSettings.siteType as SiteType ) || '';

const HELP: Record< SiteType, string > = {
	'governing-site': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneDesign then deletes its settings and disconnects the brand sites. This can't be undone, so turn it off before deactivating OneDesign to troubleshoot.",
		'onedesign'
	),
	'brand-site': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneDesign then deletes its settings and the patterns and templates this site received, and disconnects it from the governing site. The synced patterns and template parts it created are kept. This can't be undone, so turn it off before deactivating OneDesign to troubleshoot.",
		'onedesign'
	),
	'': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneDesign then deletes its settings. This can't be undone.",
		'onedesign'
	),
};

const DeactivationSettings = ( { setNotice }: { setNotice: SetNotice } ) => {
	const {
		value: isEnabled,
		isSaving,
		save,
	} = useBooleanSetting(
		OPTION,
		!! window.OneDesignSettings.deleteDataOnDeactivation
	);

	const onChange = async ( value: boolean ) => {
		try {
			await save( value );
			setNotice( {
				type: 'success',
				message: __( 'Settings saved.', 'onedesign' ),
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to save the setting. Please try again.',
						'onedesign'
					)
				),
			} );
		}
	};

	return (
		<SettingsCard
			title={ __( 'Deactivation', 'onedesign' ) }
			style={ { marginTop: '30px' } }
		>
			<ToggleControl
				label={ __(
					'Delete plugin data on deactivation',
					'onedesign'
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
