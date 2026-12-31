import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Notice, Button, SelectControl } from '@wordpress/components';
import {
	SettingsCard,
	getErrorMessage,
	useSiteTypeSetting,
	type SiteType,
} from '@onepress/admin';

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
		label={ __( 'Site Type', 'onelogs' ) }
		value={ value }
		help={ __(
			"Choose your site's primary purpose. This determines which settings are available on this site.",
			'onelogs'
		) }
		onChange={ ( v: SiteType ) => {
			setSiteType( v );
		} }
		__nextHasNoMarginBottom
		__next40pxDefaultSize
		options={ [
			{ label: __( 'Select…', 'onelogs' ), value: '' },
			{ label: __( 'Brand Site', 'onelogs' ), value: BRAND_SITE },
			{
				label: __( 'Governing site', 'onelogs' ),
				value: GOVERNING_SITE,
			},
		] }
	/>
);

const SiteTypeSettings = () => {
	const [ siteType, setSiteType ] = useState< SiteType >( '' );
	const [ error, setError ] = useState( '' );
	const { saveSiteType, isSaving } = useSiteTypeSetting( 'onelogs' );

	const handleSiteTypeChange = async ( value: SiteType ) => {
		try {
			await saveSiteType( value );
		} catch ( err ) {
			setError(
				getErrorMessage(
					err,
					__( 'Error setting site type.', 'onelogs' )
				)
			);
		}
	};

	return (
		<SettingsCard
			title={ __( 'OneLogs', 'onelogs' ) }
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
				<strong>{ __( 'Governing site', 'onelogs' ) }</strong>:{ ' ' }
				{ __(
					'views the activity logs of the brand sites it connects.',
					'onelogs'
				) }
				<br />
				<strong>{ __( 'Brand site', 'onelogs' ) }</strong>:{ ' ' }
				{ __(
					"connects to a governing site, which can read this site's activity logs.",
					'onelogs'
				) }
			</p>
			<Button
				variant="primary"
				onClick={ () => handleSiteTypeChange( siteType ) }
				disabled={ isSaving || ! siteType }
				isBusy={ isSaving }
				style={ { marginTop: '1.5rem' } }
			>
				{ __( 'Select Current Site Type', 'onelogs' ) }
			</Button>
		</SettingsCard>
	);
};

export default SiteTypeSettings;
