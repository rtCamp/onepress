import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import ConfirmModal from '../../src/components/confirm-modal';

const renderConfirmModal = ( isDestructive = false ) => {
	const onConfirm = vi.fn();
	const onCancel = vi.fn();
	render(
		<ConfirmModal
			title="Disconnect Governing Site"
			confirmLabel="Disconnect"
			cancelLabel="Cancel"
			onConfirm={ onConfirm }
			onCancel={ onCancel }
			isDestructive={ isDestructive }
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

		// The modal's close button reports after its closing animation.
		await waitFor( () => expect( onCancel ).toHaveBeenCalledTimes( 2 ) );
		expect( onConfirm ).not.toHaveBeenCalled();
	} );

	it( 'marks the confirm button destructive only when asked', () => {
		renderConfirmModal( true );

		expect(
			screen.getByRole( 'button', { name: 'Disconnect' } )
		).toHaveClass( 'is-destructive' );
		expect(
			screen.getByRole( 'button', { name: 'Cancel' } )
		).not.toHaveClass( 'is-destructive' );
	} );
} );
