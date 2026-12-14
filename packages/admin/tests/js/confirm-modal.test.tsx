import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import ConfirmModal from '../../src/components/confirm-modal';

const renderConfirmModal = ( props: { isDestructive?: boolean } = {} ) => {
	const onConfirm = vi.fn();
	const onCancel = vi.fn();
	render(
		<ConfirmModal
			title="Disconnect Governing Site"
			confirmLabel="Disconnect"
			cancelLabel="Cancel"
			onConfirm={ onConfirm }
			onCancel={ onCancel }
			{ ...props }
		>
			<p>Are you sure?</p>
		</ConfirmModal>
	);

	return { onConfirm, onCancel };
};

describe( 'ConfirmModal', () => {
	it( 'shows the title and the content', () => {
		renderConfirmModal();

		expect(
			screen.getByRole( 'dialog', { name: 'Disconnect Governing Site' } )
		).toBeInTheDocument();
		expect( screen.getByText( 'Are you sure?' ) ).toBeInTheDocument();
	} );

	it( 'confirms', () => {
		const { onConfirm, onCancel } = renderConfirmModal();

		fireEvent.click( screen.getByRole( 'button', { name: 'Disconnect' } ) );

		expect( onConfirm ).toHaveBeenCalledTimes( 1 );
		expect( onCancel ).not.toHaveBeenCalled();
	} );

	it( 'cancels from the cancel button and the close button', async () => {
		const { onConfirm, onCancel } = renderConfirmModal();

		fireEvent.click( screen.getByRole( 'button', { name: 'Cancel' } ) );
		fireEvent.click( screen.getByRole( 'button', { name: 'Close' } ) );

		// The close button calls `onCancel` after the closing animation.
		await waitFor( () => expect( onCancel ).toHaveBeenCalledTimes( 2 ) );
		expect( onConfirm ).not.toHaveBeenCalled();
	} );

	it( "doesn't mark the confirm button destructive by default", () => {
		renderConfirmModal();

		expect(
			screen.getByRole( 'button', { name: 'Disconnect' } )
		).not.toHaveClass( 'is-destructive' );
	} );

	it( 'marks the confirm button destructive when asked', () => {
		renderConfirmModal( { isDestructive: true } );

		expect(
			screen.getByRole( 'button', { name: 'Disconnect' } )
		).toHaveClass( 'is-destructive' );
	} );

	it( 'disables the confirm button while busy', () => {
		const onConfirm = vi.fn();
		render(
			<ConfirmModal
				title="Disconnect Governing Site"
				confirmLabel="Disconnect"
				cancelLabel="Cancel"
				onConfirm={ onConfirm }
				onCancel={ vi.fn() }
				isBusy
			>
				<p>Are you sure?</p>
			</ConfirmModal>
		);

		const confirm = screen.getByRole( 'button', { name: 'Disconnect' } );
		fireEvent.click( confirm );

		expect( confirm ).toBeDisabled();
		expect( confirm ).toHaveClass( 'is-busy' );
		expect( onConfirm ).not.toHaveBeenCalled();
		expect(
			screen.getByRole( 'button', { name: 'Cancel' } )
		).toBeEnabled();
	} );
} );
