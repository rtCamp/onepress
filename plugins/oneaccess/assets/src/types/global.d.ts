/**
 * Global type declarations for OneAccess.
 *
 * These types describe the window globals injected by WordPress PHP code.
 */

import type { SiteType } from '@onepress/admin';

interface OneAccessSettings {
	restUrl: string;
	api_key: string;
	parentSiteUrl?: string;
	setupUrl: string;
	siteType: SiteType;
	// The brand sites, without their keys. Empty unless this is a governing site.
	sharedSites?: {
		id: string;
		name: string;
		url: string;
	}[];
}

interface OneAccessProfileRequest {
	id: number;
	user_id: number;
	status: 'pending' | 'approved' | 'rejected';
	request_data: Record< string, unknown >;
	comment: string | null;
	created_at: string;
	updated_at: string;
}

interface OneAccessProfile {
	restUrl: string;
	api_key: string;
	setupUrl: string;
	siteType: SiteType;
	userId: number;
	request: OneAccessProfileRequest | null;
}

interface OneAccess {
	api_key: string;
	restUrl: string;
	setupUrl: string;
	siteType: SiteType;
	availableRoles: Record< string, string >;
	// The brand sites, without their keys.
	availableSites: {
		id: string;
		name: string;
		url: string;
	}[];
}

declare global {
	interface Window {
		OneAccessSettings: OneAccessSettings;
		OneAccessProfile: OneAccessProfile;
		OneAccess: OneAccess;
	}
}
