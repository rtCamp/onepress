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

	useEffect( () => {
		if ( SITE_TYPE === 'governing-site' && sites.length > 0 ) {
			document.body.classList.remove( 'oneaccess-missing-brand-sites' );
		}
	}, [ sites ] );

	const handleFormSubmit = async (): Promise< boolean | string > => {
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
		const updated: BrandSite[] = sites.filter( ( _, i ) => i !== index );

		try {
			const settings = await apiFetch< {
				oneaccess_shared_sites?: BrandSite[];
			} >( {
				path: '/wp/v2/settings',
				method: 'POST',
				data: { oneaccess_shared_sites: updated },
			} );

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

			const previousLength = sites.length;
			setSites( settings.oneaccess_shared_sites );
			if (
				( settings.oneaccess_shared_sites.length === 1 &&
					previousLength === 0 ) ||
				( previousLength === 1 &&
					settings.oneaccess_shared_sites.length === 0 )
			) {
				window.location.reload();
			} else {
				document.body.classList.remove(
					'oneaccess-missing-brand-sites'
				);
			}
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
