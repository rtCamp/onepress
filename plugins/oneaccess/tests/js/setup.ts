Object.defineProperty( window, 'OneAccessSettings', {
	value: {
		restUrl: 'https://example.com/wp-json/',
		api_key: 'api-key',
		siteType: 'governing-site',
		setupUrl: '/wp-admin/admin.php?page=oneaccess-settings',
	},
	writable: true,
} );
