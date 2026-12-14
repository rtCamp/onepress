/**
 * Global type declarations for OneSearch.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SharedSite, SiteType } from '@onepress/admin';

export interface OneSearchSettings {
	api_key: string;
	parentSiteUrl?: string;
	setupUrl: string;
	siteType: SiteType | null;
	sharedSites?: SharedSite[];
	currentSiteUrl: string;
	algoliaAppId?: string;
	hasAlgoliaCredentials?: '1' | '';
	deleteDataOnDeactivation?: '1' | '';
}

declare global {
	interface Window {
		OneSearchSettings: OneSearchSettings;
	}
}
