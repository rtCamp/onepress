import { useState, useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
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
import { requestBrandSiteConnection } from '@/js/utils';

const SITE_TYPE = ( window.OneAccessSettings.siteType as SiteType ) || '';

export interface BrandSite {
	id?: string;
	name: string;
	url: string;
	api_key: string;
}

export const defaultBrandSite: BrandSite = {
	name: '',
	url: '',
	api_key: '',
};

export type EditingIndex = number | null;

const SettingsPage = () => {
	const [ showModal, setShowModal ] = useState( false );
	const [ editingIndex, setEditingIndex ] = useState< EditingIndex >( null );
	const [ sites, setSites ] = useState< BrandSite[] >( [] );
	const [ formData, setFormData ] = useState< BrandSite >( defaultBrandSite );
	const [ notice, setNotice ] = useNoticeState();

	useEffect( () => {
		apiFetch< { oneaccess_shared_sites?: BrandSite[] } >( {
			path: '/wp/v2/settings',
		} )
			.then( ( settings ) => {
				if ( settings?.oneaccess_shared_sites ) {
					setSites( settings.oneaccess_shared_sites );
				}
			} )
			.catch( ( error: unknown ) => {
				setNotice( {
					type: 'error',
					message: getErrorMessage(
						error,
						__( 'Error fetching settings data.', 'oneaccess' )
					),
				} );
			} );
	}, [] );

	/**
	 * Saves the brand site being added or edited.
	 *
	 * @param warning Something the admin must still fix, shown instead of the success notice.
	 *
	 * @return True once it's saved, or false or the server's error message if it isn't.
	 */
	const handleFormSubmit = async (
		warning?: string
	): Promise< boolean | string > => {
		const updated: BrandSite[] =
			editingIndex !== null
				? sites.map( ( item, i ) =>
						i === editingIndex ? formData : item
					)
				: [ ...sites, formData ];

		try {
			const settings = await apiFetch< {
				oneaccess_shared_sites?: BrandSite[];
			} >( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { oneaccess_shared_sites: updated },
			} );

			if ( ! settings?.oneaccess_shared_sites ) {
				return false;
			}

			const previousLength = sites.length;
			setSites( settings.oneaccess_shared_sites );
			setFormData( defaultBrandSite );
			setShowModal( false );
			setEditingIndex( null );

			if (
				( settings.oneaccess_shared_sites.length === 1 &&
					previousLength === 0 ) ||
				( previousLength === 1 &&
					settings.oneaccess_shared_sites.length === 0 )
			) {
				window.location.reload();
			}

			setNotice(
				warning
					? { type: 'warning', message: warning }
					: {
							type: 'success',
							message: __(
								'Brand Site saved successfully.',
								'oneaccess'
							),
						}
			);
			return true;
		} catch ( error ) {
			// The modal stays open with the server's message, so the admin can fix the input and retry.
			return ( error as { message?: string } )?.message || false;
		}
	};

	/**
	 * Removes a brand site locally, then asks it to disconnect.
	 *
	 * @param index The site's position in the list.
	 */
	const handleDelete = async ( index: number | null ): Promise< void > => {
		const removed = index !== null ? sites[ index ] : undefined;
		if ( ! removed ) {
			return;
		}

		const updated: BrandSite[] = sites.filter( ( _, i ) => i !== index );
		const previousLength = sites.length;

		let settings: { oneaccess_shared_sites?: BrandSite[] } | undefined;
		try {
			settings = await apiFetch< {
				oneaccess_shared_sites?: BrandSite[];
			} >( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { oneaccess_shared_sites: updated },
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

		if ( ! settings?.oneaccess_shared_sites ) {
			setNotice( {
				type: 'error',
				message: __(
					'Error deleting Brand site. Please try again later.',
					'oneaccess'
				),
			} );
			return;
		}

		setSites( settings.oneaccess_shared_sites );

		try {
			await requestBrandSiteConnection( 'disconnect', removed );
		} catch {
			setNotice( {
				type: 'warning',
				message: sprintf(
					/* translators: %s: brand site name. */
					__(
						'%s was removed, but did not confirm disconnection. If it still lists this site as its governing site, disconnect it in its OneAccess settings.',
						'oneaccess'
					),
					removed.name
				),
			} );
			return;
		}

		if (
			( settings.oneaccess_shared_sites.length === 1 &&
				previousLength === 0 ) ||
			( previousLength === 1 &&
				settings.oneaccess_shared_sites.length === 0 )
		) {
			window.location.reload();
		}
	};

	return (
		<>
			<Notice status="info" isDismissible={ false }>
				{ __(
					'Note: To use OneAccess plugin, your role must be Network Admin on Governing site and Brand Admin on Brand site.',
					'oneaccess'
				) }
			</Notice>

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
