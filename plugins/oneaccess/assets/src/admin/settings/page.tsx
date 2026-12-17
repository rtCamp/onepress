import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Notice, Snackbar } from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import {
	getErrorMessage,
	useNoticeState,
	type SiteType,
} from '@onepress/admin';
import SiteTable from '@/components/SiteTable';
import SiteModal from '@/components/SiteModal';
import SiteSettings from '@/components/SiteSettings';
import SiteTypeSettings from '@/components/SiteTypeSettings';

const SITE_TYPE = ( window.OneAccessSettings.siteType as SiteType ) || '';
const SHARED_SITES_ENDPOINT = '/oneaccess/v1/shared-sites';

export interface BrandSite {
	id?: string;
	name: string;
	url: string;
	// Only set while the admin types a key.
	api_key: string;
}

export const defaultBrandSite: BrandSite = {
	name: '',
	url: '',
	api_key: '',
};

export type EditingIndex = number | null;

interface SharedSitesResponse {
	shared_sites: Omit< BrandSite, 'api_key' >[];
	// Set when something is left for the admin to fix.
	message?: string;
}

interface DeleteSiteResponse extends SharedSitesResponse {
	governing_site_notified: boolean;
	message: string;
}

/**
 * Adds the empty key field the form uses to sites from the server.
 *
 * @param sites The sites, without their keys.
 */
const toBrandSites = ( sites: Omit< BrandSite, 'api_key' >[] ): BrandSite[] =>
	sites.map( ( site ) => ( { ...site, api_key: '' } ) );

const SettingsPage = () => {
	const [ showModal, setShowModal ] = useState( false );
	const [ editingIndex, setEditingIndex ] = useState< EditingIndex >( null );
	const [ sites, setSites ] = useState< BrandSite[] >( () =>
		toBrandSites( window.OneAccessSettings.sharedSites ?? [] )
	);
	const [ formData, setFormData ] = useState< BrandSite >( defaultBrandSite );
	const [ notice, setNotice ] = useNoticeState();

	useEffect( () => {
		if ( SITE_TYPE === 'governing-site' && sites.length > 0 ) {
			document.body.classList.remove( 'oneaccess-missing-brand-sites' );
		}
	}, [ sites ] );

	/**
	 * Reloads when the first site is added or the last one removed, so the menus show the change.
	 *
	 * @param previousLength How many sites there were.
	 * @param nextLength     How many there are now.
	 */
	const reloadIfMenusChange = (
		previousLength: number,
		nextLength: number
	): void => {
		if (
			( previousLength === 0 && nextLength === 1 ) ||
			( previousLength === 1 && nextLength === 0 )
		) {
			window.location.reload();
		}
	};

	/**
	 * Saves the brand site being added or edited. The server connects it first.
	 *
	 * Rejects if it isn't saved, so the modal can show why and stay open.
	 */
	const handleFormSubmit = async (): Promise< void > => {
		const updated: BrandSite[] =
			editingIndex !== null
				? sites.map( ( item, i ) =>
						i === editingIndex ? formData : item
					)
				: [ ...sites, formData ];

		const data = await apiFetch< SharedSitesResponse >( {
			path: SHARED_SITES_ENDPOINT,
			method: 'POST',
			data: { sites_data: updated },
		} );

		const previousLength = sites.length;
		setSites( toBrandSites( data.shared_sites ) );
		setNotice(
			data.message
				? { type: 'warning', message: data.message }
				: {
						type: 'success',
						message: __(
							'Brand Site saved successfully.',
							'oneaccess'
						),
					}
		);
		setFormData( defaultBrandSite );
		setShowModal( false );
		setEditingIndex( null );

		// A warning stays on screen until it's dismissed.
		if ( ! data.message ) {
			reloadIfMenusChange( previousLength, data.shared_sites.length );
		}
	};

	/**
	 * Removes a brand site. The server then asks it to disconnect.
	 *
	 * @param index The site's position in the list.
	 */
	const handleDelete = async ( index: number | null ): Promise< void > => {
		const removed = index !== null ? sites[ index ] : undefined;
		if ( ! removed?.id ) {
			return;
		}

		let data: DeleteSiteResponse;
		try {
			data = await apiFetch< DeleteSiteResponse >( {
				path: `${ SHARED_SITES_ENDPOINT }/${ encodeURIComponent(
					removed.id
				) }`,
				method: 'DELETE',
			} );
		} catch ( error ) {
			setNotice( {
				type: 'error',
				message: getErrorMessage(
					error,
					__(
						'Error deleting Brand site. Please try again later.',
						'oneaccess'
					)
				),
			} );
			return;
		}

		const previousLength = sites.length;
		setSites( toBrandSites( data.shared_sites ) );

		if ( ! data.governing_site_notified ) {
			// A warning stays on screen until it's dismissed, so the page isn't reloaded.
			setNotice( { type: 'warning', message: data.message } );
			document.body.classList.toggle(
				'oneaccess-missing-brand-sites',
				data.shared_sites.length === 0
			);
			return;
		}

		setNotice( { type: 'success', message: data.message } );
		reloadIfMenusChange( previousLength, data.shared_sites.length );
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
					explicitDismiss={ notice.type === 'warning' }
					onRemove={ () => setNotice( null ) }
					className={
						notice?.type === 'success'
							? 'onepress-success-notice'
							: 'onepress-error-notice'
					}
				>
					{ notice?.message }
				</Snackbar>
			) }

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
