/**
 * External dependencies
 */
import type { CSSProperties, ReactNode } from 'react';

/**
 * WordPress dependencies
 */
import { Card, CardBody, CardHeader } from '@wordpress/components';

const SettingsCard = ( {
	title,
	actions,
	notice,
	className,
	style,
	children,
}: {
	title: ReactNode;
	actions?: ReactNode;
	notice?: ReactNode;
	className?: string;
	style?: CSSProperties;
	children: ReactNode;
} ) => (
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
