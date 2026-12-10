/**
 * External dependencies
 */
import type { ReactNode } from 'react';

/**
 * WordPress dependencies
 */
import { Button, Modal } from '@wordpress/components';

export interface ConfirmModalProps {
	title: string;
	confirmLabel: string;
	cancelLabel: string;
	onConfirm: () => void;
	onCancel: () => void;
	isDestructive?: boolean;
	isBusy?: boolean;
	children: ReactNode;
}

const ConfirmModal = ( {
	title,
	confirmLabel,
	cancelLabel,
	onConfirm,
	onCancel,
	isDestructive = false,
	isBusy = false,
	children,
}: ConfirmModalProps ) => (
	<Modal
		title={ title }
		onRequestClose={ onCancel }
		shouldCloseOnClickOutside
	>
		{ children }
		<div
			style={ {
				display: 'flex',
				justifyContent: 'flex-end',
				marginTop: '20px',
				gap: '16px',
			} }
		>
			<Button variant="secondary" onClick={ onCancel }>
				{ cancelLabel }
			</Button>
			<Button
				variant="primary"
				isDestructive={ isDestructive }
				isBusy={ isBusy }
				disabled={ isBusy }
				onClick={ onConfirm }
			>
				{ confirmLabel }
			</Button>
		</div>
	</Modal>
);

export default ConfirmModal;
