/**
 * The API key used for authenticating requests to the OneLogs REST API.
 */
export const API_KEY = window.OneLogsSettings.api_key;

/**
 * Formats a date string into a more readable format.
 *
 * @param {string} dateString The date string to format.
 *
 * @return {string} The formatted date string.
 */
export const formatDate = ( dateString: string ) => {
	return new Date( dateString ).toLocaleString( 'en-US', {
		month: 'short',
		day: 'numeric',
		year: 'numeric',
		hour: 'numeric',
		minute: '2-digit',
		hour12: true,
	} );
};
