/**
 * External dependencies
 */
import type { CSSProperties, ReactNode } from 'react';

/**
 * WordPress dependencies
 */
import { Card, CardBody, CardHeader } from '@wordpress/components';

export interface SettingsCardProps {
	title: ReactNode;
	// Beside the title, such as the card's buttons.
	actions?: ReactNode;
	// Above the header, such as an error about the card.
	notice?: ReactNode;
	className?: string;
	style?: CSSProperties;
	children: ReactNode;
}

const SettingsCard = ( {
	title,
	actions,
	notice,
	className,
	style,
	children,
}: SettingsCardProps ) => (
	<Card className={ className } style={ style }>
		{ notice }
		<CardHeader>
			<h2>{ title }</h2>
			{ actions }
		</CardHeader>
		<CardBody>{ children }</CardBody>
	</Card>
);

export default SettingsCard;
