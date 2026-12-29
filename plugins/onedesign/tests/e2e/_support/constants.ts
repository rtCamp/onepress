/**
 * The governing site URL.
 *
 * `wp-scripts test-playwright` sets `WP_BASE_URL` from `.wp-env.test.json`.
 */
export const GOVERNING_SITE_URL = process.env[ 'WP_BASE_URL' ] as string;

/**
 * The brand site's URL.
 *
 * Set by Playwright from wp-env's output. See `webServer` in playwright.config.ts.
 */
export const BRAND_SITE_URL = process.env[ 'CHILD_SITE_URL' ] as string;
