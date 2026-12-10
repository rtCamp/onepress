/**
 * Validates if a given string is a valid http or https URL.
 *
 * @param {string} url - The URL string to validate.
 *
 * @return {boolean} True if the URL is valid, false otherwise.
 */
export const isValidUrl = ( url: string ): boolean => {
	try {
		return [ 'http:', 'https:' ].includes( new URL( url ).protocol );
	} catch {
		return false;
	}
};

/**
 * Ensures that a URL string ends with a trailing slash.
 *
 * @param {string} url - The URL string to normalize.
 * @return {string} The normalized URL with a trailing slash.
 */
export const withTrailingSlash = ( url: string ): string => {
	if ( ! url ) {
		return '';
	}
	return url.endsWith( '/' ) ? url : `${ url }/`;
};

/**
 * Normalizes a site URL so that two URLs for the same site compare equal, like when catching a duplicate brand site.
 *
 * Trims whitespace, adds a trailing slash and drops an `http://` or `https://` scheme, so http and https duplicates match.
 *
 * @param url The site URL.
 * @return The URL to compare, not to request.
 */
export const normalizeSiteUrlForComparison = ( url: string ): string =>
	withTrailingSlash( url.trim() ).replace( /^https?:\/\//i, '' );

/**
 * Gets the error message of a failed `apiFetch()` request, or the fallback when it has none.
 *
 * @param error    What `apiFetch()` rejected with: a REST error response or an `Error`.
 * @param fallback The message to show when the error has none.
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
