Object.defineProperty( window, 'OneAccessSettings', {
	value: {
		api_key: 'api-key',
		siteType: 'governing-site',
		setupUrl: '/wp-admin/admin.php?page=oneaccess-settings',
	},
	writable: true,
} );

Object.defineProperty( window, 'OneAccess', {
	value: {
		api_key: 'api-key',
		siteType: 'governing-site',
		setupUrl: '/wp-admin/admin.php?page=oneaccess-settings',
		availableRoles: { subscriber: 'Subscriber', editor: 'Editor' },
		availableSites: [
			{
				id: 'brand-a-id',
				name: 'Brand A',
				url: 'https://brand-a.test/',
			},
		],
	},
	writable: true,
} );
