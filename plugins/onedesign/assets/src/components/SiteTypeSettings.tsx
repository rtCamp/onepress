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
		label={ __( 'Site Type', 'onedesign' ) }
		value={ value }
		help={ __(
			"Choose your site's primary purpose. This determines which settings are available on this site.",
			'onedesign'
		) }
		onChange={ ( v: SiteType ) => {
			setSiteType( v );
		} }
		__nextHasNoMarginBottom
		__next40pxDefaultSize
		options={ [
			{ label: __( 'Select…', 'onedesign' ), value: '' },
			{ label: __( 'Brand Site', 'onedesign' ), value: BRAND_SITE },
			{
				label: __( 'Governing site', 'onedesign' ),
				value: GOVERNING_SITE,
			},
		] }
	/>
);

const SiteTypeSettings = () => {
	const [ siteType, setSiteType ] = useState< SiteType >( '' );
	const [ error, setError ] = useState( '' );
	const { saveSiteType, isSaving } = useSiteTypeSetting( 'onedesign' );

	const handleSiteTypeChange = async ( value: SiteType ) => {
		try {
			await saveSiteType( value );
		} catch ( err ) {
			setError(
				getErrorMessage(
					err,
					__( 'Error setting site type.', 'onedesign' )
				)
			);
		}
	};

	return (
		<SettingsCard
			title={ __( 'OneDesign', 'onedesign' ) }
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
				<strong>{ __( 'Governing site', 'onedesign' ) }</strong>:{ ' ' }
				{ __(
					'shares its patterns and templates with the brand sites it connects.',
					'onedesign'
				) }
				<br />
				<strong>{ __( 'Brand site', 'onedesign' ) }</strong>:{ ' ' }
				{ __(
					'connects to a governing site and uses the patterns and templates it shares.',
					'onedesign'
				) }
			</p>
			<Button
				variant="primary"
				onClick={ () => handleSiteTypeChange( siteType ) }
				disabled={ isSaving || ! siteType }
				isBusy={ isSaving }
				style={ { marginTop: '1.5rem' } }
			>
				{ __( 'Select Current Site Type', 'onedesign' ) }
			</Button>
		</SettingsCard>
	);
};

export default SiteTypeSettings;
