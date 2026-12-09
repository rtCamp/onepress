import { Card, CardBody, CardHeader } from '@wordpress/components';
import type { CSSProperties, ReactNode } from 'react';

/**
 * External dependencies
 */

/**
 * WordPress dependencies
 */

export interface SettingsCardProps {
	title: ReactNode;
	actions?: ReactNode;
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
