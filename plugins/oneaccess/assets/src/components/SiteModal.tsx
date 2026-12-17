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
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	getErrorMessage,
	isValidUrl,
	normalizeSiteUrlForComparison,
} from '@onepress/admin';
import type { defaultBrandSite } from '@/admin/settings/page';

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
	// Saves the site, and rejects with the reason if it isn't saved.
	onSubmit: () => Promise< void >;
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

	// A blank key keeps the stored one, which only works while the site keeps its URL.
	const typedApiKey = formData.api_key.trim();
	const needsApiKey =
		! editing ||
		normalizeSiteUrlForComparison( formData.url ) !==
			normalizeSiteUrlForComparison( originalData?.url ?? '' );

	// Check if form data has changed from original data (only for editing mode)
	const hasChanges = useMemo( () => {
		if ( ! editing ) {
			return true;
		} // Always allow submission for new sites

		return (
			formData.name !== originalData?.name ||
			formData.url !== originalData?.url ||
			typedApiKey !== ''
		);
	}, [ editing, formData, originalData, typedApiKey ] );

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
			api_key:
				needsApiKey && ! typedApiKey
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

		// check if same url is already added or not.
		const formKey = normalizeSiteUrlForComparison( formData.url );
		const isAlreadyExists = sites.some(
			( site ) =>
				normalizeSiteUrlForComparison( site.url ) === formKey &&
				// allow if url is same as original url in editing mode
				! (
					editing &&
					normalizeSiteUrlForComparison( originalData?.url ?? '' ) ===
						formKey
				)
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
			return;
		}

		// Start processing
		setIsProcessing( true );
		setShowNotice( false );

		try {
			// The server connects the brand site before saving it, and undoes that if it can't save.
			await onSubmit();
		} catch ( err ) {
			setErrors( {
				...newErrors,
				message: getErrorMessage(
					err,
					__(
						'An error occurred while saving the site. Please try again.',
						'oneaccess'
					)
				),
			} );
			setShowNotice( true );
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
		( needsApiKey && ! typedApiKey ) ||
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
				label={
					needsApiKey
						? __( 'API Key*', 'oneaccess' )
						: __( 'API Key', 'oneaccess' )
				}
				value={ formData.api_key }
				onChange={ ( value ) =>
					setFormData( { ...formData, api_key: value } )
				}
				help={
					needsApiKey
						? __(
								'This is the API key that will be used to authenticate the site for OneAccess.',
								'oneaccess'
							)
						: __(
								'Leave blank to keep the current key.',
								'oneaccess'
							)
				}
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
