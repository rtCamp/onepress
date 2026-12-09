import { __ } from '@wordpress/i18n';
import {
	DeactivationSettings as SharedDeactivationSettings,
	type SetNotice,
	type SiteType,
} from '@onepress/ui';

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

const DeactivationSettings = ( { setNotice }: { setNotice: SetNotice } ) => (
	<SharedDeactivationSettings
		option="onesearch_delete_data_on_deactivation"
		initialValue={ !! window.OneSearchSettings.deleteDataOnDeactivation }
		help={ HELP[ ( window.OneSearchSettings.siteType as SiteType ) || '' ] }
		title={ __( 'Deactivation', 'onesearch' ) }
		label={ __( 'Delete plugin data on deactivation', 'onesearch' ) }
		saveSuccessMessage={ __( 'Settings saved.', 'onesearch' ) }
		saveErrorMessage={ __(
			'Failed to save the setting. Please try again.',
			'onesearch'
		) }
		setNotice={ setNotice }
	/>
);

export default DeactivationSettings;
