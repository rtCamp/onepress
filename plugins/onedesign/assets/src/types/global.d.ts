/**
 * Global type declarations for OneDesign.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SharedSite, SiteType } from '@onepress/admin';

export interface OneDesignMultisite {
	id: string;
	name: string;
	url: string;
	siteType: SiteType;
	canAddAsBrandSite: boolean;
	manageUrl: string;
}

export interface OneDesignSettings {
	api_key: string;
	parentSiteUrl?: string;
	setupUrl: string;
	siteType: SiteType | null;
	sharedSites?: SharedSite[];
	// Only the network screen and a governing site's settings screen for network admins list the network's sites.
	multisites?: OneDesignMultisite[];
	currentSiteId?: string;
	deleteDataOnDeactivation?: boolean;
}

declare global {
	interface Window {
		OneDesignSettings: OneDesignSettings;
	}
}
