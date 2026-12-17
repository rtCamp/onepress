import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Notice, Button, SelectControl } from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { SettingsCard, getErrorMessage, type SiteType } from '@onepress/admin';

const BRAND_SITE = 'brand-site' as const;
const GOVERNING_SITE = 'governing-site' as const;

const SiteTypeSelector = ( {
	value,
	setSiteType,
}: {
	value: SiteType;
	setSiteType: ( v: SiteType ) => void;
} ) => (
	<SelectControl
		label={ __( 'Site Type', 'oneaccess' ) }
		value={ value }
		help={ __(
			"Choose your site's primary purpose. This setting cannot be changed later and affects available features and configurations.",
			'oneaccess'
		) }
		onChange={ ( v: SiteType ) => {
			setSiteType( v );
		} }
		__nextHasNoMarginBottom
		__next40pxDefaultSize
		options={ [
			{ label: __( 'Select…', 'oneaccess' ), value: '' },
			{ label: __( 'Brand Site', 'oneaccess' ), value: BRAND_SITE },
			{
				label: __( 'Governing site', 'oneaccess' ),
				value: GOVERNING_SITE,
			},
		] }
	/>
);

const SiteTypeSettings = () => {
	const [ siteType, setSiteType ] = useState< SiteType >( '' );
	const [ error, setError ] = useState( '' );
	const [ isSaving, setIsSaving ] = useState( false );

	const handleSiteTypeChange = async ( value: SiteType ) => {
		setIsSaving( true );

		try {
			// Not /wp/v2/settings: this endpoint also gives the current user the OneAccess role for the site type, in the same request.
			await apiFetch( {
				path: '/oneaccess/v1/site-type',
				method: 'POST',
				data: { site_type: value },
			} );

			// Reloading shows the settings for the chosen site type.
			window.location.reload();
		} catch ( err ) {
			setError(
				getErrorMessage(
					err,
					__( 'Error setting site type.', 'oneaccess' )
				)
			);
			setIsSaving( false );
		}
	};

	return (
		<SettingsCard
			title={ __( 'OneAccess', 'oneaccess' ) }
			notice={
				!! error && (
					<Notice
						status="error"
						isDismissible
						onRemove={ () => setError( '' ) }
					>
						{ error }
					</Notice>
				)
			}
		>
			<SiteTypeSelector value={ siteType } setSiteType={ setSiteType } />
			<p>
				<strong>{ __( 'Governing site', 'oneaccess' ) }</strong>:{ ' ' }
				{ __(
					'manages the users of the brand sites it connects.',
					'oneaccess'
				) }
				<br />
				<strong>{ __( 'Brand site', 'oneaccess' ) }</strong>:{ ' ' }
				{ __(
					'connects to a governing site, which manages its users.',
					'oneaccess'
				) }
			</p>
			<Button
				variant="primary"
				onClick={ () => handleSiteTypeChange( siteType ) }
				disabled={ isSaving || ! siteType }
				isBusy={ isSaving }
				style={ { marginTop: '1.5rem' } }
			>
				{ __( 'Select Current Site Type', 'oneaccess' ) }
			</Button>
		</SettingsCard>
	);
};

export default SiteTypeSettings;
