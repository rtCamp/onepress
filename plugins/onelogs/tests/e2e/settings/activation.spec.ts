/**
 * WordPress dependencies
 */
import { expect, test } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'plugin activation', () => {
	test( 'should activate and deactivate the plugin', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( '/plugins.php' );

		// Helper to dismiss the onboarding modal if present.
		const dismissOnboardingModal = async () => {
			const modal = page.locator( '#onelogs-site-selection-modal' );
			const backdrop = page.locator(
				'body.onelogs-site-selection-modal'
			);

			if ( await modal.isVisible() ) {
				await modal.evaluate( ( el ) => {
					el.remove();
				} );
			}

			if ( await backdrop.isVisible() ) {
				await backdrop.evaluate( ( el ) => {
					el.classList.remove( 'onelogs-site-selection-modal' );
				} );
			}
		};

		const pluginRow = page.locator(
			'tr[data-plugin="onelogs/onelogs.php"]'
		);
		await expect( pluginRow ).toBeVisible();

		// Dismiss modal before interacting with plugin row.
		await dismissOnboardingModal();

		const activateLink = pluginRow.locator( 'a[href*="action=activate"]' );
		const deactivateLink = pluginRow.locator(
			'a[href*="action=deactivate"]'
		);

		// wp-env activates mapped plugins on start, but an interrupted run can leave it inactive.
		if ( await activateLink.isVisible() ) {
			await Promise.all( [
				page.waitForURL( /plugins.php/ ),
				activateLink.click(),
			] );
			await expect( deactivateLink ).toBeVisible( { timeout: 10000 } );
			await dismissOnboardingModal();
		}

		await Promise.all( [
			page.waitForURL( /plugins.php/ ),
			deactivateLink.click(),
		] );
		await expect( activateLink ).toBeVisible( { timeout: 10000 } );

		// Activate last, so the specs that run after this one find the plugin active.
		await Promise.all( [
			page.waitForURL( /plugins.php/ ),
			activateLink.click(),
		] );
		await expect( deactivateLink ).toBeVisible( { timeout: 10000 } );
	} );
} );
