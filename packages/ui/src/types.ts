/**
 * The role of a site: a governing site manages the brand sites it connects. Empty until the admin chooses one.
 */
export type SiteType = 'governing-site' | 'brand-site' | '';

export interface NoticeType {
	// Set by the settings page, so each notice gets its own Snackbar.
	id?: number;
	type: 'success' | 'error' | 'warning' | 'info';
	message: string;
}

export type SetNotice = ( notice: NoticeType ) => void;

/**
 * A brand site that a governing site shares with, as the plugins localize it: without its API key.
 */
export interface SharedSite {
	id: string;
	name: string;
	url: string;
	logo: string;
	logo_id: number;
}
