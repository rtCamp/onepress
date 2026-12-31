/**
 * WordPress dependencies
 */
import { useState } from '@wordpress/element';
import {
	TextareaControl,
	Button,
	Notice,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import {
	ConfirmModal,
	SettingsCard,
	copyText,
	getErrorMessage,
	useApiKey,
	useGoverningSiteConnection,
	type NoticeType,
} from '@onepress/admin';

const API_KEY = window.OneAccessSettings.api_key;

const SiteSettings = () => {
	const [ notice, setNotice ] = useState< NoticeType | null >( null );
	const [ showDisconnectionModal, setShowDisconnectionModal ] =
		useState( false );
	const { apiKey, isRegenerating, regenerateApiKey } = useApiKey(
		'oneaccess',
		API_KEY
	);
	const { governingSite, isDisconnecting, disconnect } =
		useGoverningSiteConnection(
			'oneaccess',
			window.OneAccessSettings.parentSiteUrl ?? ''
		);

	const handleRegenerateApiKey = async () => {
		try {
			if ( await regenerateApiKey() ) {
				setNotice( {
					type: 'warning',
					message: __(
						'API key regenerated successfully. Please update your old key with this newly generated key to make sure plugin works properly.',
						'oneaccess'
					),
				} );
			} else {
				setNotice( {
					type: 'error',
					message: __(
						'Failed to regenerate API key. Please try again later.',
						'oneaccess'
					),
				} );
			}
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Error regenerating API key. Please try again later.',
						'oneaccess'
					)
				),
			} );
		}
	};

	const handleCopyApiKey = () => {
		copyText( apiKey )
			.then( () => {
				setNotice( {
					type: 'success',
					message: __( 'API key copied to clipboard.', 'oneaccess' ),
				} );
			} )
			.catch( () => {
				setNotice( {
					type: 'error',
					message: __(
						'Failed to copy api key. Please try again.',
						'oneaccess'
					),
				} );
			} );
	};

	const deleteGoverningSiteConnection = async () => {
		try {
			const data = await disconnect();

			// Disconnected locally, but the governing site may still list this site.
			if ( data?.governing_site_notified === false ) {
				setNotice( { type: 'warning', message: data.message } );
				return;
			}

			setNotice( {
				type: 'success',
				message: __(
					'Governing site disconnected successfully.',
					'oneaccess'
				),
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to disconnect governing site. Please try again later.',
						'oneaccess'
					)
				),
			} );
		} finally {
			setShowDisconnectionModal( false );
		}
	};

	return (
		<>
			{ notice && (
				<Notice
					status={ notice.type }
					isDismissible
					onRemove={ () => setNotice( null ) }
				>
					{ notice.message }
				</Notice>
			) }

			<SettingsCard
				title={ __( 'API Key', 'oneaccess' ) }
				className="brand-site-settings"
				style={ { marginTop: '30px' } }
				actions={
					<div>
						{ /* Copy to clipboard button */ }
						<Button variant="primary" onClick={ handleCopyApiKey }>
							{ __( 'Copy API Key', 'oneaccess' ) }
						</Button>
						{ /* Regenerate key button */ }
						<Button
							variant="secondary"
							onClick={ handleRegenerateApiKey }
							disabled={ isRegenerating }
							isBusy={ isRegenerating }
							style={ { marginLeft: '10px' } }
						>
							{ __( 'Regenerate API Key', 'oneaccess' ) }
						</Button>
					</div>
				}
			>
				<div>
					<TextareaControl
						value={ apiKey }
						disabled
						help={ __(
							'This key is used for secure communication with the Governing site.',
							'oneaccess'
						) }
						__nextHasNoMarginBottom
						onChange={ () => {} } // to avoid ts warning
					/>
				</div>
			</SettingsCard>
			<SettingsCard
				title={ __( 'Governing Site Connection', 'oneaccess' ) }
				className="governing-site-connection"
				style={ { marginTop: '30px' } }
				actions={
					<Button
						variant="secondary"
						isDestructive
						onClick={ () => setShowDisconnectionModal( true ) }
						disabled={ governingSite.trim().length === 0 }
					>
						{ __( 'Disconnect Governing Site', 'oneaccess' ) }
					</Button>
				}
			>
				<TextControl
					label={ __( 'Governing Site URL', 'oneaccess' ) }
					value={ governingSite }
					disabled
					help={ __(
						'This is the URL of the Governing site this Brand site is connected to.',
						'oneaccess'
					) }
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					onChange={ () => {} } // to avoid ts warning
				/>
			</SettingsCard>

			{ showDisconnectionModal && (
				<ConfirmModal
					title={ __( 'Disconnect Governing Site', 'oneaccess' ) }
					confirmLabel={ __( 'Disconnect', 'oneaccess' ) }
					cancelLabel={ __( 'Cancel', 'oneaccess' ) }
					onConfirm={ deleteGoverningSiteConnection }
					onCancel={ () => setShowDisconnectionModal( false ) }
					isDestructive
					isBusy={ isDisconnecting }
				>
					<p>
						{ __(
							'Are you sure you want to disconnect from the governing site? This action cannot be undone.',
							'oneaccess'
						) }
					</p>
				</ConfirmModal>
			) }
		</>
	);
};

export default SiteSettings;
