/**
 * Global type declarations for OneDesign.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SharedSite, SiteType } from '@onepress/admin';

// The shared sites' contract is the same in every plugin.
export type OneDesignSharedSite = SharedSite;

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
	setupUrl: string;
	siteType: SiteType | null;
	sharedSites?: OneDesignSharedSite[];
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
