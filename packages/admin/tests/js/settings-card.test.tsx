import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import SettingsCard from '../../src/components/settings-card';

describe( 'SettingsCard', () => {
	it( 'puts the title and actions in the header, and the children in the body', () => {
		render(
			<SettingsCard
				title="API Key"
				actions={ <button type="button">Copy</button> }
			>
				<p>Body</p>
			</SettingsCard>
		);

		const heading = screen.getByRole( 'heading', { name: 'API Key' } );
		expect( heading.tagName ).toBe( 'H2' );
		expect( heading.parentElement ).toContainElement(
			screen.getByRole( 'button', { name: 'Copy' } )
		);
		expect( heading.parentElement ).not.toContainElement(
			screen.getByText( 'Body' )
		);
	} );

	it( 'shows the notice above the header', () => {
		render(
			<SettingsCard title="Site type" notice={ <p>Broke</p> }>
				<p>Body</p>
			</SettingsCard>
		);

		const notice = screen.getByText( 'Broke' );
		const heading = screen.getByRole( 'heading', { name: 'Site type' } );
		expect( notice.compareDocumentPosition( heading ) ).toBe(
			Node.DOCUMENT_POSITION_FOLLOWING
		);
	} );

	it( 'passes the class name and style to the card', () => {
		const { container } = render(
			<SettingsCard
				title="Connection"
				className="governing-site-connection"
				style={ { marginTop: '30px' } }
			>
				<p>Body</p>
			</SettingsCard>
		);

		const card = container.querySelector( '.governing-site-connection' );
		expect( card ).toHaveStyle( { marginTop: '30px' } );
	} );
} );
