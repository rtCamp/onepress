Object.defineProperty( window, 'OneAccessSettings', {
	value: {
		restUrl: 'https://example.com/wp-json/',
		api_key: 'api-key',
		siteType: 'governing-site',
		setupUrl: '/wp-admin/admin.php?page=oneaccess-settings',
	},
	writable: true,
} );

Object.defineProperty( window, 'OneAccess', {
	value: {
		restUrl: 'https://example.com/wp-json/',
		api_key: 'api-key',
		siteType: 'governing-site',
		setupUrl: '/wp-admin/admin.php?page=oneaccess-settings',
		availableRoles: { subscriber: 'Subscriber', editor: 'Editor' },
		availableSites: [
			{
				name: 'Brand A',
				url: 'https://brand-a.test/',
				api_key: 'brand-key',
			},
		],
	},
	writable: true,
} );
