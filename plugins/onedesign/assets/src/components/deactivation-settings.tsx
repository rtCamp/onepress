import { __ } from '@wordpress/i18n';

import {
	DeactivationSettings as DeactivationSettingsCard,
	type SetNotice,
	type SiteType,
} from '@onepress/admin';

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

const DeactivationSettings = ( { setNotice }: { setNotice: SetNotice } ) => (
	<DeactivationSettingsCard
		option="onedesign_delete_data_on_deactivation"
		initialValue={ !! window.OneDesignSettings.deleteDataOnDeactivation }
		help={ HELP[ ( window.OneDesignSettings.siteType as SiteType ) || '' ] }
		title={ __( 'Deactivation', 'onedesign' ) }
		label={ __( 'Delete plugin data on deactivation', 'onedesign' ) }
		saveSuccessMessage={ __( 'Settings saved.', 'onedesign' ) }
		saveErrorMessage={ __(
			'Failed to save the setting. Please try again.',
			'onedesign'
		) }
		setNotice={ setNotice }
	/>
);

export default DeactivationSettings;
