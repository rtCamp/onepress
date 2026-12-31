/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';

export type StrengthLevel = 'very-weak' | 'weak' | 'medium' | 'strong';

/**
 * Validates if a given string is a valid email address.
 *
 * @param {string} email - The email string to validate.
 *
 * @return {boolean} True if the email is valid, false otherwise.
 */
export const isValidEmail = ( email: string ): boolean => {
	const pattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
	return pattern.test( email );
};

/**
 * Checks the strength of a given password.
 *
 * @param {string} password - The password to check.
 */

export const checkPasswordStrength = ( password: string ): StrengthLevel => {
	let strength: StrengthLevel = 'weak';
	if (
		password.length >= 12 &&
		/[A-Z]/.test( password ) &&
		/[0-9]/.test( password ) &&
		/[^A-Za-z0-9]/.test( password )
	) {
		strength = 'strong';
	} else if (
		password.length >= 8 &&
		/[A-Z]/.test( password ) &&
		/[a-z]/.test( password ) &&
		/[0-9]/.test( password )
	) {
		strength = 'medium';
	} else if ( password.length >= 8 ) {
		strength = 'weak';
	} else if ( password.length > 0 ) {
		strength = 'very-weak';
	}
	return strength;
};

/**
 * Mapping of password strength levels to their corresponding width percentages.
 */
export const strengthWidths: Record< StrengthLevel | 'default', string > = {
	'very-weak': '25%',
	weak: '50%',
	medium: '75%',
	strong: '100%',
	default: '0%',
};

/**
 * Gets the color associated with a given password strength.
 *
 * @param {StrengthLevel | 'default'} passwordStrength - The strength of the password.
 *
 * @return {string} The color code associated with the password strength.
 */
export const getStrengthColor = (
	passwordStrength: StrengthLevel | 'default'
): string => {
	switch ( passwordStrength ) {
		case 'very-weak':
			return '#dc3545';
		case 'weak':
			return '#ff6b6b';
		case 'medium':
			return '#ffc107';
		case 'strong':
			return '#28a745';
		default:
			return '#e1e5e9';
	}
};

/**
 * The brand site details its governing site needs to connect it or disconnect it.
 */
export interface BrandSiteConnectionData {
	url: string;
	api_key: string;
}

/**
 * Asks this governing site to connect a brand site to it, or to disconnect it.
 *
 * The governing site sends the request, signed with the brand site's API key.
 *
 * @param action Whether to connect or disconnect the brand site.
 * @param site   The brand site's URL and API key.
 */
export const requestBrandSiteConnection = (
	action: 'connect' | 'disconnect',
	site: BrandSiteConnectionData
): Promise< unknown > =>
	apiFetch( {
		path: `/oneaccess/v1/${ action }-brand-site`,
		method: 'POST',
		data: { url: site.url, api_key: site.api_key },
	} );
