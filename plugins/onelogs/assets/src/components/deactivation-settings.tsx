import { __ } from '@wordpress/i18n';

import {
	DeactivationSettings as DeactivationSettingsCard,
	type SetNotice,
	type SiteType,
} from '@onepress/admin';

const HELP: Record< SiteType, string > = {
	'governing-site': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneLogs then deletes its settings and disconnects the brand sites. Stream keeps its logs. This can't be undone, so turn it off before deactivating OneLogs to troubleshoot.",
		'onelogs'
	),
	'brand-site': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneLogs then deletes its settings and this site's API key, and disconnects it from the governing site. Stream keeps its logs. This can't be undone, so turn it off before deactivating OneLogs to troubleshoot.",
		'onelogs'
	),
	'': __(
		"Use this on hosts that never uninstall plugins. Deactivating OneLogs then deletes its settings. Stream keeps its logs. This can't be undone.",
		'onelogs'
	),
};

const DeactivationSettings = ( { setNotice }: { setNotice: SetNotice } ) => (
	<DeactivationSettingsCard
		option="onelogs_delete_data_on_deactivation"
		initialValue={ !! window.OneLogsSettings.deleteDataOnDeactivation }
		help={ HELP[ ( window.OneLogsSettings.siteType as SiteType ) || '' ] }
		setNotice={ setNotice }
	/>
);

export default DeactivationSettings;
