import { useState } from '@wordpress/element';
import {
	TextareaControl,
	Button,
	Notice,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
	ConfirmModal,
	SettingsCard,
	copyText,
	getErrorMessage,
	useApiKey,
	useGoverningSiteConnection,
	type NoticeType,
} from '@onepress/admin';

const API_KEY = window.OneLogsSettings.api_key;

/**
 * SiteSettings component for managing API key and governing site connection.
 *
 * @return Rendered component.
 */
const SiteSettings = (): JSX.Element => {
	const [ notice, setNotice ] = useState< NoticeType | null >( null );
	const [ showDisconnectionModal, setShowDisconnectionModal ] =
		useState( false );
	const { apiKey, isRegenerating, regenerateApiKey } = useApiKey(
		'onelogs',
		API_KEY
	);
	const { governingSite, isDisconnecting, disconnect } =
		useGoverningSiteConnection(
			'onelogs',
			window.OneLogsSettings.parentSiteUrl ?? ''
		);

	const handleRegenerateApiKey = async () => {
		try {
			if ( await regenerateApiKey() ) {
				setNotice( {
					type: 'warning',
					message: __(
						'API key regenerated successfully. Please update your old key with this newly generated key to make sure plugin works properly.',
						'onelogs'
					),
				} );
			} else {
				setNotice( {
					type: 'error',
					message: __(
						'Failed to regenerate API key. Please try again later.',
						'onelogs'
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
						'onelogs'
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
					message: __( 'API key copied to clipboard.', 'onelogs' ),
				} );
			} )
			.catch( () => {
				setNotice( {
					type: 'error',
					message: __(
						'Failed to copy api key. Please try again.',
						'onelogs'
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
					'onelogs'
				),
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to disconnect governing site. Please try again later.',
						'onelogs'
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
				title={ __( 'API Key', 'onelogs' ) }
				style={ { marginTop: '30px' } }
				actions={
					<div>
						{ /* Copy to clipboard button */ }
						<Button variant="primary" onClick={ handleCopyApiKey }>
							{ __( 'Copy API Key', 'onelogs' ) }
						</Button>
						{ /* Regenerate key button */ }
						<Button
							variant="secondary"
							onClick={ handleRegenerateApiKey }
							disabled={ isRegenerating }
							isBusy={ isRegenerating }
							style={ { marginLeft: '10px' } }
						>
							{ __( 'Regenerate API Key', 'onelogs' ) }
						</Button>
					</div>
				}
			>
				<div>
					<TextareaControl
						label={ __( 'API Key', 'onelogs' ) }
						hideLabelFromVision
						value={ apiKey }
						// Not disabled, so the key can still be selected.
						readOnly
						help={ __(
							'This key is used for secure communication with the Governing site.',
							'onelogs'
						) }
						__nextHasNoMarginBottom
						onChange={ () => {} } // to avoid ts warning
					/>
				</div>
			</SettingsCard>
			<SettingsCard
				title={ __( 'Governing Site Connection', 'onelogs' ) }
				className="governing-site-connection"
				style={ { marginTop: '30px' } }
				actions={
					<Button
						variant="secondary"
						isDestructive
						onClick={ () => setShowDisconnectionModal( true ) }
						disabled={ governingSite.trim().length === 0 }
					>
						{ __( 'Disconnect Governing Site', 'onelogs' ) }
					</Button>
				}
			>
				<TextControl
					label={ __( 'Governing Site URL', 'onelogs' ) }
					value={ governingSite }
					disabled
					help={ __(
						'This is the URL of the Governing site this Brand site is connected to.',
						'onelogs'
					) }
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					onChange={ () => {} } // to avoid ts warning
				/>
			</SettingsCard>

			{ showDisconnectionModal && (
				<ConfirmModal
					title={ __( 'Disconnect Governing Site', 'onelogs' ) }
					confirmLabel={ __( 'Disconnect', 'onelogs' ) }
					cancelLabel={ __( 'Cancel', 'onelogs' ) }
					onConfirm={ deleteGoverningSiteConnection }
					onCancel={ () => setShowDisconnectionModal( false ) }
					isDestructive
					isBusy={ isDisconnecting }
				>
					<p>
						{ __(
							'Are you sure you want to disconnect from the governing site? This action cannot be undone.',
							'onelogs'
						) }
					</p>
				</ConfirmModal>
			) }
		</>
	);
};

export default SiteSettings;
