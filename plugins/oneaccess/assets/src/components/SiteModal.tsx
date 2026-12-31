/**
 * WordPress dependencies
 */
import { useState, useMemo } from '@wordpress/element';
import {
	Modal,
	TextControl,
	TextareaControl,
	Button,
	Notice,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	getErrorMessage,
	isValidUrl,
	normalizeSiteUrlForComparison,
} from '@onepress/admin';
import type { defaultBrandSite } from '@/admin/settings/page';
import { requestBrandSiteConnection } from '@/js/utils';
interface ErrorsType {
	name: string;
	url: string;
	api_key: string;
	message: string;
}

const SiteModal = ( {
	formData,
	setFormData,
	onSubmit,
	onClose,
	editing,
	sites,
	originalData,
}: {
	formData: typeof defaultBrandSite;
	setFormData: ( data: typeof defaultBrandSite ) => void;
	/**
	 * Saves the site. Resolves true on success, or false or the server's error message on failure.
	 *
	 * @param warning Something the admin must still fix once it's saved.
	 */
	onSubmit: ( warning?: string ) => Promise< boolean | string >;
	onClose: () => void;
	editing: boolean;
	sites: ( typeof defaultBrandSite )[];
	originalData: typeof defaultBrandSite | undefined;
} ) => {
	const [ errors, setErrors ] = useState< ErrorsType >( {
		name: '',
		url: '',
		api_key: '',
		message: '',
	} );
	const [ showNotice, setShowNotice ] = useState( false );
	const [ isProcessing, setIsProcessing ] = useState( false );

	// Check if form data has changed from original data (only for editing mode)
	const hasChanges = useMemo( () => {
		if ( ! editing ) {
			return true;
		} // Always allow submission for new sites

		return (
			formData.name !== originalData?.name ||
			formData.url !== originalData?.url ||
			formData.api_key !== originalData?.api_key
		);
	}, [ editing, formData, originalData ] );

	const handleSubmit = async (): Promise< void > => {
		// Validate inputs
		let siteUrlError = '';
		if ( ! formData.url.trim() ) {
			siteUrlError = __( 'Site URL is required.', 'oneaccess' );
		} else if ( ! isValidUrl( formData.url ) ) {
			siteUrlError = __(
				'Enter a valid URL (must start with http or https).',
				'oneaccess'
			);
		}

		const newErrors = {
			name: ! formData.name.trim()
				? __( 'Site Name is required.', 'oneaccess' )
				: '',
			url: siteUrlError,
			api_key: ! formData.api_key.trim()
				? __( 'API Key is required.', 'oneaccess' )
				: '',
			message: '',
		};

		// make sure site name is under 20 characters
		if ( formData.name.length > 20 ) {
			newErrors.name = __(
				'Site Name must be under 20 characters.',
				'oneaccess'
			);
		}

		setErrors( newErrors );
		const hasErrors = Object.values( newErrors ).some( ( err ) => err );

		if ( hasErrors ) {
			setShowNotice( true );
			return;
		}

		// Start processing
		setIsProcessing( true );
		setShowNotice( false );

		try {
			// check if same url is already added or not.
			const formKey = normalizeSiteUrlForComparison( formData.url );
			const isAlreadyExists = sites.some(
				( site ) =>
					normalizeSiteUrlForComparison( site.url ) === formKey &&
					// allow if url is same as original url in editing mode
					! (
						editing &&
						normalizeSiteUrlForComparison(
							originalData?.url ?? ''
						) === formKey
					)
			);

			// Only an edit that keeps the URL saves a site that's already listed.
			const isListed = sites.some(
				( site ) =>
					normalizeSiteUrlForComparison( site.url ) === formKey
			);

			if ( isAlreadyExists ) {
				setErrors( {
					...newErrors,
					message: __(
						'Site URL already exists. Please use a different URL.',
						'oneaccess'
					),
				} );
				setShowNotice( true );
				setIsProcessing( false );
				return;
			}

			// An edit that moves the site to another URL disconnects the old one first, since both may reach the same site.
			const previousSite =
				editing &&
				originalData &&
				normalizeSiteUrlForComparison( originalData.url ) !== formKey
					? originalData
					: null;
			let previousSiteMayBeConnected = false;

			if ( previousSite ) {
				try {
					await requestBrandSiteConnection(
						'disconnect',
						previousSite
					);
				} catch {
					// Its site may be gone. The admin is told once the new URL is saved.
					previousSiteMayBeConnected = true;
				}
			}

			/**
			 * Connects the old URL again when the new one isn't saved.
			 *
			 * @return Why it couldn't be connected, if it couldn't.
			 */
			const restorePreviousSite = async (): Promise< string > => {
				if ( ! previousSite || previousSiteMayBeConnected ) {
					return '';
				}

				try {
					await requestBrandSiteConnection( 'connect', previousSite );
					return '';
				} catch {
					return sprintf(
						/* translators: %s: the brand site's previous URL. */
						__(
							'Its previous URL (%s) could not be connected again. Edit the site and save it again to reconnect it.',
							'oneaccess'
						),
						previousSite.url
					);
				}
			};

			const showError = ( messages: string[] ) => {
				setErrors( {
					...newErrors,
					message: messages.filter( Boolean ).join( ' ' ),
				} );
				setShowNotice( true );
			};

			// This site connects the brand site, which checks the API key and that it has no other governing site.
			try {
				await requestBrandSiteConnection( 'connect', formData );
			} catch ( err ) {
				showError( [
					getErrorMessage(
						err,
						__(
							'Could not connect the brand site. Check the URL and API key, then try again.',
							'oneaccess'
						)
					),
					await restorePreviousSite(),
				] );
				return;
			}

			const submitResponse = await onSubmit(
				previousSite && previousSiteMayBeConnected
					? sprintf(
							/* translators: %s: the brand site's previous URL. */
							__(
								'Brand Site saved, but its previous URL (%s) could not be disconnected. If that site still lists this site as its governing site, disconnect it in its OneAccess settings.',
								'oneaccess'
							),
							previousSite.url
						)
					: undefined
			);

			if ( submitResponse !== true ) {
				const messages = [
					typeof submitResponse === 'string' && submitResponse
						? submitResponse
						: __(
								'An error occurred while saving the site. Please try again.',
								'oneaccess'
							),
				];

				// Don't leave a brand site connected to this site without listing it. A listed one was already connected.
				if ( ! isListed ) {
					try {
						await requestBrandSiteConnection(
							'disconnect',
							formData
						);
					} catch ( disconnectErr ) {
						messages.push( getErrorMessage( disconnectErr, '' ) );
					}
				}

				messages.push( await restorePreviousSite() );
				showError( messages );
			}
		} catch {
			setErrors( {
				...newErrors,
				message: __(
					'An unexpected error occurred. Please try again.',
					'oneaccess'
				),
			} );
			setShowNotice( true );
			setIsProcessing( false );
			return;
		} finally {
			setIsProcessing( false );
		}
	};

	// Button should be disabled if:
	// 1. Currently processing, OR
	// 2. Required fields are empty, OR
	// 3. In editing mode and no changes have been made
	const isButtonDisabled =
		isProcessing ||
		! formData.name ||
		! formData.url ||
		! formData.api_key ||
		( editing && ! hasChanges );

	return (
		<Modal
			title={
				editing
					? __( 'Edit Brand Site', 'oneaccess' )
					: __( 'Add Brand Site', 'oneaccess' )
			}
			onRequestClose={ onClose }
			size="medium"
			shouldCloseOnClickOutside
		>
			{ showNotice && (
				<Notice
					status="error"
					isDismissible
					onRemove={ () => setShowNotice( false ) }
				>
					{ errors.message ||
						errors.name ||
						errors.url ||
						errors.api_key }
				</Notice>
			) }

			<TextControl
				label={ __( 'Site Name*', 'oneaccess' ) }
				value={ formData.name }
				onChange={ ( value ) =>
					setFormData( { ...formData, name: value } )
				}
				help={ __(
					'This is the name of the site that will be registered.',
					'oneaccess'
				) }
				__next40pxDefaultSize
				__nextHasNoMarginBottom
			/>
			<TextControl
				label={ __( 'Site URL*', 'oneaccess' ) }
				value={ formData.url }
				onChange={ ( value ) =>
					setFormData( { ...formData, url: value } )
				}
				help={ __(
					'It must start with http or https and end with /, like: https://rtcamp.com/',
					'oneaccess'
				) }
				__next40pxDefaultSize
				__nextHasNoMarginBottom
			/>
			<TextareaControl
				label={ __( 'API Key*', 'oneaccess' ) }
				value={ formData.api_key }
				onChange={ ( value ) =>
					setFormData( { ...formData, api_key: value } )
				}
				help={ __(
					'This is the API key that will be used to authenticate the site for OneAccess.',
					'oneaccess'
				) }
				__nextHasNoMarginBottom
			/>

			<Button
				variant="primary"
				onClick={ handleSubmit }
				className={ isProcessing ? 'is-busy' : '' }
				disabled={ isButtonDisabled }
				style={ { marginTop: '12px' } }
			>
				{ editing
					? __( 'Update Site', 'oneaccess' )
					: __( 'Add Site', 'oneaccess' ) }
			</Button>
		</Modal>
	);
};

export default SiteModal;
