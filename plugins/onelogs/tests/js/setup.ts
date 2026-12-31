Object.defineProperty( window, 'OneLogsSettings', {
	value: {
		restUrl: 'https://example.com/wp-json',
		nonce: 'nonce',
		apiKey: 'api-key',
		siteType: 'governing-site',
		siteName: 'Example Site',
		setupUrl: '/wp-admin/admin.php?page=onelogs-settings',
	},
	writable: true,
} );

Object.defineProperty( window, 'OneLogsOnboarding', {
	value: {
		nonce: 'onboarding-nonce',
		siteType: '',
		setupUrl: '',
	},
	writable: true,
} );
