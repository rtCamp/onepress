/**
 * A site's role, or empty if it isn't set yet.
 */
export type SiteType = 'governing-site' | 'brand-site' | '';

export interface NoticeType {
	id?: number;
	type: 'success' | 'error' | 'warning' | 'info';
	message: string;
}

export type SetNotice = ( notice: NoticeType ) => void;

/**
 * A brand site, as localized for the governing site: without its API key.
 */
export interface SharedSite {
	id: string;
	name: string;
	url: string;
	logo: string;
	logo_id: number;
}
