Object.defineProperty( window, 'OneAccessSettings', {
	value: {
		restUrl: 'https://example.com/wp-json/',
		nonce: 'nonce',
		api_key: 'api-key',
		siteType: 'governing-site',
		setupUrl: '/wp-admin/admin.php?page=oneaccess-settings',
	},
	writable: true,
} );

Object.defineProperty( window, 'OneAccessOnboarding', {
	value: {
		nonce: 'onboarding-nonce',
		site_type: '',
		setup_url: '',
	},
	writable: true,
} );
