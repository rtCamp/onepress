/**
 * Global type declarations for OneSearch.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SharedSite, SiteType } from '@onepress/admin';

export type OneSearchSharedSite = SharedSite;

export interface OneSearchSettings {
	api_key: string;
	setupUrl: string;
	siteType: SiteType | null;
	sharedSites?: OneSearchSharedSite[];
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
