/**
 * External dependencies
 */
import { useState } from 'react';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi, type Mock } from 'vitest';

import { defaultBrandSite } from '@/admin/settings/page';
import SiteModal from '@/components/SiteModal';

const baseFormData = {
	...defaultBrandSite,
	name: 'Brand Site',
	url: 'https://brand.example.com',
	api_key: 'secret-key',
};

function SiteModalHarness( {
	initialData = baseFormData,
	editing = false,
	originalData,
	onSubmit = vi.fn().mockResolvedValue( true ),
}: {
	initialData?: typeof defaultBrandSite;
	editing?: boolean;
	originalData?: typeof defaultBrandSite;
	onSubmit?: Mock< () => Promise< boolean | string > >;
} ) {
	const [ formData, setFormData ] = useState( initialData );

	return (
		<SiteModal
			formData={ formData }
			setFormData={ setFormData }
			onSubmit={ onSubmit }
			onClose={ vi.fn() }
			editing={ editing }
			sites={ originalData ? [ originalData ] : [] }
			originalData={ originalData }
		/>
	);
}

describe( 'SiteModal', () => {
	it( 'disables submit when editing without changes', () => {
		render(
			<SiteModalHarness
				editing
				initialData={ { ...baseFormData, api_key: '' } }
				originalData={ baseFormData }
			/>
		);

		expect(
			screen.getByRole( 'button', { name: 'Update Site' } )
		).toBeDisabled();
	} );

	it( 'shows validation feedback for invalid input', async () => {
		render(
			<SiteModalHarness
				initialData={ {
					name: 'A very long site name beyond',
					url: 'invalid-url',
					api_key: 'secret-key',
				} }
			/>
		);

		fireEvent.click( screen.getByRole( 'button', { name: 'Add Site' } ) );

		expect(
			await screen.findByText( 'Site Name must be under 20 characters.', {
				selector: '.components-notice__content',
			} )
		).toBeInTheDocument();
	} );

	it( 'shows a health check error when the remote site rejects the credentials', async () => {
		const onSubmit = vi
			.fn()
			.mockResolvedValue( 'The brand site rejected this API key.' );

		render( <SiteModalHarness onSubmit={ onSubmit } /> );

		fireEvent.click( screen.getByRole( 'button', { name: 'Add Site' } ) );

		expect(
			await screen.findByText( 'The brand site rejected this API key.', {
				selector: '.components-notice__content',
			} )
		).toBeInTheDocument();
	} );

	it( 'shows an error when saving the site fails', async () => {
		const onSubmit = vi.fn().mockResolvedValue( false );

		render( <SiteModalHarness onSubmit={ onSubmit } /> );

		fireEvent.click( screen.getByRole( 'button', { name: 'Add Site' } ) );

		expect(
			await screen.findByText(
				'An error occurred while saving the site. Please try again.',
				{
					selector: '.components-notice__content',
				}
			)
		).toBeInTheDocument();
		expect( onSubmit ).toHaveBeenCalled();
	} );

	it( 'handles unexpected fetch failures gracefully', async () => {
		const onSubmit = vi
			.fn()
			.mockRejectedValue( new Error( 'network failed' ) );

		render( <SiteModalHarness onSubmit={ onSubmit } /> );

		fireEvent.click( screen.getByRole( 'button', { name: 'Add Site' } ) );

		expect(
			await screen.findByText(
				'An unexpected error occurred. Please try again.',
				{
					selector: '.components-notice__content',
				}
			)
		).toBeInTheDocument();
	} );

	it( 'submits a valid site', async () => {
		const onSubmit = vi.fn().mockResolvedValue( true );

		render( <SiteModalHarness onSubmit={ onSubmit } /> );

		fireEvent.click( screen.getByRole( 'button', { name: 'Add Site' } ) );

		await waitFor( () => {
			expect( onSubmit ).toHaveBeenCalled();
		} );
		expect( screen.queryByRole( 'alert' ) ).not.toBeInTheDocument();
	} );
} );
