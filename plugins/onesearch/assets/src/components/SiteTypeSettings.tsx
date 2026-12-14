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
		label={ __( 'Site Type', 'onesearch' ) }
		value={ value }
		help={ __(
			"Choose your site's primary purpose. This determines which settings are available on this site.",
			'onesearch'
		) }
		onChange={ ( v: SiteType ) => {
			setSiteType( v );
		} }
		__nextHasNoMarginBottom
		__next40pxDefaultSize
		options={ [
			{ label: __( 'Select…', 'onesearch' ), value: '' },
			{ label: __( 'Brand Site', 'onesearch' ), value: BRAND_SITE },
			{
				label: __( 'Governing site', 'onesearch' ),
				value: GOVERNING_SITE,
			},
		] }
	/>
);

const SiteTypeSettings = () => {
	const [ siteType, setSiteType ] = useState< SiteType >( '' );
	const [ error, setError ] = useState( '' );
	const { saveSiteType, isSaving } = useSiteTypeSetting( 'onesearch' );

	const handleSiteTypeChange = async ( value: SiteType ) => {
		try {
			await saveSiteType( value );
		} catch ( err ) {
			setError(
				getErrorMessage(
					err,
					__( 'Error setting site type.', 'onesearch' )
				)
			);
		}
	};

	return (
		<SettingsCard
			title={ __( 'OneSearch', 'onesearch' ) }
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
				<strong>{ __( 'Governing site', 'onesearch' ) }</strong>:{ ' ' }
				{ __(
					'holds the Algolia credentials and manages the connected brand sites.',
					'onesearch'
				) }
				<br />
				<strong>{ __( 'Brand site', 'onesearch' ) }</strong>:{ ' ' }
				{ __(
					'connects to a governing site, which indexes its content.',
					'onesearch'
				) }
			</p>
			<Button
				variant="primary"
				onClick={ () => handleSiteTypeChange( siteType ) }
				disabled={ isSaving || ! siteType }
				isBusy={ isSaving }
				style={ { marginTop: '1.5rem' } }
			>
				{ __( 'Select Current Site Type', 'onesearch' ) }
			</Button>
		</SettingsCard>
	);
};

export default SiteTypeSettings;
