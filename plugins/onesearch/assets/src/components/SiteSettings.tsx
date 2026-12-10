import { useState } from '@wordpress/element';
import {
	TextareaControl,
	Button,
	Notice,
	Spinner,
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
import { API_KEY } from '@/js/utils';

const SiteSettings = () => {
	const [ notice, setNotice ] = useState< NoticeType | null >( null );
	const [ showDisconnectionModal, setShowDisconnectionModal ] =
		useState( false );
	const [ isDisconnecting, setIsDisconnecting ] = useState( false );
	const { apiKey, regenerateApiKey } = useApiKey( 'onesearch', API_KEY );
	const { governingSite, isLoading, disconnect } = useGoverningSiteConnection(
		'onesearch',
		( error ) =>
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to fetch governing site. Please try again later.',
						'onesearch'
					)
				),
			} )
	);

	const handleRegenerateApiKey = async () => {
		try {
			if ( await regenerateApiKey() ) {
				setNotice( {
					type: 'warning',
					message: __(
						'API key regenerated successfully. Please update your old key with this newly generated key to make sure plugin works properly.',
						'onesearch'
					),
				} );
			} else {
				setNotice( {
					type: 'error',
					message: __(
						'Failed to regenerate API key. Please try again later.',
						'onesearch'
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
						'onesearch'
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
					message: __( 'API key copied to clipboard.', 'onesearch' ),
				} );
			} )
			.catch( ( error ) => {
				setNotice( {
					type: 'error',
					message:
						__(
							'Failed to copy api key. Please try again.',
							'onesearch'
						) +
						' ' +
						error,
				} );
			} );
	};

	const deleteGoverningSiteConnection = async () => {
		setIsDisconnecting( true );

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
					'onesearch'
				),
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Failed to disconnect governing site. Please try again later.',
						'onesearch'
					)
				),
			} );
		} finally {
			setIsDisconnecting( false );
			setShowDisconnectionModal( false );
		}
	};

	if ( isLoading ) {
		return <Spinner />;
	}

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
				title={ __( 'API Key', 'onesearch' ) }
				style={ { marginTop: '30px' } }
				actions={
					<div>
						{ /* Copy to clipboard button */ }
						<Button variant="primary" onClick={ handleCopyApiKey }>
							{ __( 'Copy API Key', 'onesearch' ) }
						</Button>
						{ /* Regenerate key button */ }
						<Button
							variant="secondary"
							onClick={ handleRegenerateApiKey }
							style={ { marginLeft: '10px' } }
						>
							{ __( 'Regenerate API Key', 'onesearch' ) }
						</Button>
					</div>
				}
			>
				<div>
					<TextareaControl
						label={ __( 'API Key', 'onesearch' ) }
						hideLabelFromVision
						value={ apiKey }
						// Not disabled, so the key can still be selected and copied by hand.
						readOnly
						help={ __(
							'This key is used for secure communication with the Governing site.',
							'onesearch'
						) }
						__nextHasNoMarginBottom
						onChange={ () => {} } // to avoid ts warning
					/>
				</div>
			</SettingsCard>
			<SettingsCard
				title={ __( 'Governing Site Connection', 'onesearch' ) }
				className="governing-site-connection"
				style={ { marginTop: '30px' } }
				actions={
					<Button
						variant="secondary"
						isDestructive
						onClick={ () => setShowDisconnectionModal( true ) }
						disabled={
							governingSite.trim().length === 0 || isLoading
						}
					>
						{ __( 'Disconnect Governing Site', 'onesearch' ) }
					</Button>
				}
			>
				<TextControl
					label={ __( 'Governing Site URL', 'onesearch' ) }
					value={ governingSite }
					disabled
					help={ __(
						'This is the URL of the Governing site this Brand site is connected to.',
						'onesearch'
					) }
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					onChange={ () => {} } // to avoid ts warning
				/>
			</SettingsCard>

			{ showDisconnectionModal && (
				<ConfirmModal
					title={ __( 'Disconnect Governing Site', 'onesearch' ) }
					confirmLabel={ __( 'Disconnect', 'onesearch' ) }
					cancelLabel={ __( 'Cancel', 'onesearch' ) }
					onConfirm={ deleteGoverningSiteConnection }
					onCancel={ () => setShowDisconnectionModal( false ) }
					isDestructive
					isBusy={ isDisconnecting }
				>
					<p>
						{ __(
							'Are you sure you want to disconnect from the governing site? This action cannot be undone.',
							'onesearch'
						) }
					</p>
				</ConfirmModal>
			) }
		</>
	);
};

export default SiteSettings;
