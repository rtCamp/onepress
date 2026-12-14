/**
 * External dependencies
 */
import { createConfig } from '@onepress/config/eslint';

// Each plugin's build rewrites this text domain to its own (see `@onepress/config/babel`).
export default createConfig( { textDomain: 'onepress-admin' } );
