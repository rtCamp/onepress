/**
 * Global type declarations for OneLogs.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SharedSite, SiteType } from '@onepress/admin';

export interface OneLogsSettings {
	// The brand site's own key. Empty on a governing site.
	api_key: string;
	currentSiteUrl: string;
	deleteDataOnDeactivation?: '1' | '';
	parentSiteUrl?: string;
	setupUrl: string;
	sharedSites?: SharedSite[];
	siteType: SiteType | null;
}

declare global {
	interface Window {
		OneLogsSettings: OneLogsSettings;
	}
}
