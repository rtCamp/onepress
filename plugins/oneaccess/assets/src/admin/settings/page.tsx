import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Notice, Snackbar } from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import {
	useNoticeState,
	type NoticeType,
	type SiteType,
} from '@onepress/admin';
import SiteTable from '@/components/SiteTable';
import SiteModal from '@/components/SiteModal';
import SiteSettings from '@/components/SiteSettings';
import SiteTypeSettings from '@/components/SiteTypeSettings';

export interface BrandSite {
	id?: string;
	name: string;
	url: string;
	// Only set while the admin types a key.
	api_key?: string;
}

export const defaultBrandSite: BrandSite = {
	name: '',
	url: '',
	api_key: '',
};

export type EditingIndex = number | null;

const SITE_TYPE = ( window.OneAccessSettings.siteType as SiteType ) || '';
const SHARED_SITES_ENDPOINT = '/oneaccess/v1/shared-sites';

interface DeleteSiteResponse {
	governing_site_notified?: boolean;
	message?: string;
}

const SettingsPage = () => {
	const [ showModal, setShowModal ] = useState( false );
	const [ editingIndex, setEditingIndex ] = useState< EditingIndex >( null );
	const [ sites, setSites ] = useState< BrandSite[] >(
		window.OneAccessSettings.sharedSites ?? []
	);
	const [ formData, setFormData ] = useState< BrandSite >( defaultBrandSite );
	const [ notice, setNotice ] = useNoticeState();

	// Kept until dismissed, since each one asks the admin to finish disconnecting a brand site.
	const [ disconnectNotices, setDisconnectNotices ] = useState<
		NoticeType[]
	>( [] );

	const handleFormSubmit = async (): Promise< boolean | string > => {
		const updated: BrandSite[] =
			editingIndex !== null
				? sites.map( ( item, i ) =>
						i === editingIndex ? formData : item
					)
				: [ ...sites, formData ];

		try {
			const data = await apiFetch< { shared_sites?: BrandSite[] } >( {
				path: SHARED_SITES_ENDPOINT,
				method: 'POST',
				data: { sites_data: updated },
			} );

			if ( ! data?.shared_sites ) {
				return false;
			}

			setSites( data.shared_sites );
			setFormData( defaultBrandSite );
			setShowModal( false );
			setEditingIndex( null );

			if ( sites.length === 0 ) {
				// Reloading shows the Manage Users menu, which needs a brand site.
				window.location.reload();
			}

			setNotice( {
				type: 'success',
				message: __( 'Brand Site saved successfully.', 'oneaccess' ),
			} );
			return true;
		} catch ( error ) {
			// The modal stays open with the server's message, so the admin can fix the input and retry.
			return ( error as { message?: string } )?.message || false;
		}
	};

	const handleDelete = async ( index: number | null ): Promise< void > => {
		const removedSite = index !== null ? sites[ index ] : undefined;

		if ( ! removedSite ) {
			return;
		}

		let response: DeleteSiteResponse;

		try {
			response = await apiFetch< DeleteSiteResponse >( {
				path: `${ SHARED_SITES_ENDPOINT }/${ encodeURIComponent(
					removedSite.id ?? ''
				) }`,
				method: 'DELETE',
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message:
					( error as { message?: string } )?.message ||
					__( 'Failed to update shared sites', 'oneaccess' ),
			} );
			return;
		}

		setSites( ( current ) =>
			current.filter( ( site ) => site.id !== removedSite.id )
		);

		if ( response?.governing_site_notified === false && response.message ) {
			const disconnectNotice: NoticeType = {
				type: 'warning',
				message: response.message,
			};

			setDisconnectNotices( ( notices ) => [
				...notices.filter(
					( item ) => item.message !== disconnectNotice.message
				),
				disconnectNotice,
			] );
		}

		if ( response?.governing_site_notified && response.message ) {
			setNotice( { type: 'success', message: response.message } );

			if ( sites.length === 1 ) {
				// Reloading hides the Manage Users menu, which needs a brand site.
				window.location.reload();
			}
		}
	};

	return (
		<>
			{ /* Choosing the site type grants the role, so the picker doesn't need it. */ }
			{ SITE_TYPE && (
				<Notice status="info" isDismissible={ false }>
					{ __(
						'Note: To use OneAccess plugin, your role must be Network Admin on Governing site and Brand Admin on Brand site.',
						'oneaccess'
					) }
				</Notice>
			) }

			{ !! notice && notice?.message?.length > 0 && (
				<Snackbar
					key={ notice.id }
					explicitDismiss={ false }
					onRemove={ () => setNotice( null ) }
					className={
						notice?.type === 'error'
							? 'onepress-error-notice'
							: 'onepress-success-notice'
					}
				>
					{ notice?.message }
				</Snackbar>
			) }

			{ disconnectNotices.map( ( disconnectNotice ) => (
				<Notice
					key={ disconnectNotice.message }
					status={ disconnectNotice.type }
					isDismissible
					onRemove={ () =>
						setDisconnectNotices( ( notices ) =>
							notices.filter(
								( item ) => item !== disconnectNotice
							)
						)
					}
				>
					{ disconnectNotice.message }
				</Notice>
			) ) }

			{ ! SITE_TYPE && <SiteTypeSettings /> }

			{ SITE_TYPE === 'brand-site' && <SiteSettings /> }

			{ SITE_TYPE === 'governing-site' && (
				<SiteTable
					sites={ sites }
					onEdit={ setEditingIndex }
					onDelete={ handleDelete }
					setFormData={ setFormData }
					setShowModal={ setShowModal }
				/>
			) }

			{ showModal && (
				<SiteModal
					formData={ formData }
					setFormData={ setFormData }
					onSubmit={ handleFormSubmit }
					onClose={ () => {
						setShowModal( false );
						setEditingIndex( null );
						setFormData( defaultBrandSite );
					} }
					editing={ editingIndex !== null }
					sites={ sites }
					originalData={
						editingIndex !== null
							? sites[ editingIndex ]
							: undefined
					}
				/>
			) }
		</>
	);
};

export default SettingsPage;
