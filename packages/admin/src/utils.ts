/**
 * Checks whether a string is an http or https URL.
 *
 * @param url The string to check.
 */
export const isValidUrl = ( url: string ): boolean => {
	try {
		return [ 'http:', 'https:' ].includes( new URL( url ).protocol );
	} catch {
		return false;
	}
};

/**
 * Adds a trailing slash to a URL that lacks one. An empty URL stays empty.
 *
 * @param url The URL.
 */
export const withTrailingSlash = ( url: string ): string => {
	if ( ! url ) {
		return '';
	}
	return url.endsWith( '/' ) ? url : `${ url }/`;
};

/**
 * Normalizes a site URL to compare with another: trims it, adds a trailing slash and drops an `http(s)://` scheme.
 *
 * @param url The site URL.
 * @return A key to compare, not a URL to request.
 */
export const normalizeSiteUrlForComparison = ( url: string ): string =>
	withTrailingSlash( url.trim() ).replace( /^https?:\/\//i, '' );

/**
 * Gets the message of an `apiFetch()` error, or the fallback if it has none.
 *
 * @param error    A REST error response or an `Error`.
 * @param fallback The message to use instead.
 */
export const getErrorMessage = ( error: unknown, fallback: string ): string =>
	( error as { message?: string } | null )?.message || fallback;

/**
 * Copies text to the clipboard.
 *
 * @param text The text to copy.
 */
export const copyText = ( text: string ): Promise< void > =>
	// The Clipboard API only exists in secure contexts.
	navigator.clipboard?.writeText( text ) ??
	Promise.reject( new Error( 'The Clipboard API is unavailable.' ) );
