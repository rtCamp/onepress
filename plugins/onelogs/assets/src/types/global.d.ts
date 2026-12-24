/**
 * Global type declarations for OneLogs.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SharedSite, SiteType } from '@onepress/admin';

export interface OneLogsSettings {
	api_key: string;
	parentSiteUrl?: string;
	setupUrl: string;
	siteName: string;
	siteType: SiteType | null;
	sharedSites?: Omit< SharedSite, 'logo' | 'logo_id' >[];
	currentSiteUrl: string;
	deleteDataOnDeactivation?: '1' | '';
}

declare global {
	interface Window {
		OneLogsSettings: OneLogsSettings;
	}
}
