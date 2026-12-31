<?php
/**
 * User Roles module.
 *
 * @package OneAccess
 */

declare(strict_types = 1);

namespace OneAccess\Modules\Core;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;

/**
 * Class User_Roles
 */
class User_Roles implements Registrable {
	/**
	 * Prefix for custom roles.
	 *
	 * @todo need to replace globally with single source of truth.
	 *
	 * @var string
	 */
	private const PREFIX       = 'oneaccess_';
	public const BRAND_ADMIN   = self::PREFIX . 'brand_admin';
	public const NETWORK_ADMIN = self::PREFIX . 'network_admin';

	/**
	 * Whether a settings request that saves the site type is being handled.
	 */
	private bool $is_saving_from_settings = false;

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		// modify user caps to core user roles.
		add_filter( 'user_has_cap', [ $this, 'modify_user_caps' ], 10, 1 );

		// create roles when plugin is loaded.
		self::create_brand_admin_role();
		self::create_network_admin_role();

		// Give the admin who chooses the site type on the settings screen the role for it.
		add_filter( 'rest_request_before_callbacks', [ $this, 'start_settings_request' ], 10, 3 );
		add_filter( 'rest_request_after_callbacks', [ $this, 'end_settings_request' ] );

		// The first save of a missing option only fires add_option_{$option}.
		add_action( 'add_option_' . Settings::OPTION_SITE_TYPE, [ $this, 'on_site_type_added' ], 10, 2 );
		add_action( 'update_option_' . Settings::OPTION_SITE_TYPE, [ $this, 'on_site_type_updated' ], 10, 2 );
	}

	/**
	 * Modify user capabilities based on the site type.
	 *
	 * @param array<string, bool|mixed> $allcaps All capabilities for the user.
	 *
	 * @return array<string, bool|mixed> Modified capabilities.
	 */
	public function modify_user_caps( $allcaps ): array {
		// if this is branch site.
		if ( ! Settings::is_consumer_site() ) {
			return $allcaps;
		}
		// remove user creation, deletion and promotion caps.
		$caps_to_remove = [
			'create_users',
			'delete_users',
			'promote_users',
		];

		foreach ( $caps_to_remove as $cap ) {
			if ( ! isset( $allcaps[ $cap ] ) ) {
				continue;
			}

			unset( $allcaps[ $cap ] );
		}

		$current_user = wp_get_current_user();

		if ( ! in_array( self::BRAND_ADMIN, $current_user->roles, true ) ) {
			$allcaps['edit_users'] = false;
		}

		return $allcaps;
	}

	/**
	 * Notes when a settings request that saves the site type starts.
	 *
	 * @internal Hook callback
	 *
	 * @param mixed            $response The response so far.
	 * @param array<mixed>     $handler  The route handler.
	 * @param \WP_REST_Request $request  The request.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 *
	 * @return mixed The response, unchanged.
	 */
	public function start_settings_request( $response, $handler, $request ) { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		$this->is_saving_from_settings = '/wp/v2/settings' === $request->get_route()
			&& 'POST' === $request->get_method()
			&& $request->has_param( Settings::OPTION_SITE_TYPE );

		return $response;
	}

	/**
	 * Notes when the request ends.
	 *
	 * @internal Hook callback
	 *
	 * @param mixed $response The response.
	 *
	 * @return mixed The response, unchanged.
	 */
	public function end_settings_request( $response ) {
		$this->is_saving_from_settings = false;

		return $response;
	}

	/**
	 * Grants the role when the site type is first saved.
	 *
	 * @internal Hook callback
	 *
	 * @param string $option    The option name.
	 * @param mixed  $site_type The site type.
	 */
	public function on_site_type_added( $option, $site_type ): void { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		$this->maybe_grant_role( $site_type );
	}

	/**
	 * Grants the role when the site type is saved over an empty one.
	 *
	 * @internal Hook callback
	 *
	 * @param mixed $old_site_type The previous site type.
	 * @param mixed $site_type     The site type.
	 */
	public function on_site_type_updated( $old_site_type, $site_type ): void {
		if ( ! empty( $old_site_type ) ) {
			return;
		}

		$this->maybe_grant_role( $site_type );
	}

	/**
	 * Gives the current admin the role for the site type, if it came from the settings screen.
	 *
	 * @param mixed $site_type The site type.
	 */
	private function maybe_grant_role( $site_type ): void {
		if ( ! $this->is_saving_from_settings ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return;
		}

		if ( Settings::SITE_TYPE_GOVERNING === $site_type ) {
			self::create_network_admin_role();
			$user->add_role( self::NETWORK_ADMIN );
			return;
		}

		if ( Settings::SITE_TYPE_CONSUMER !== $site_type ) {
			return;
		}

		self::create_brand_admin_role();
		$user->add_role( self::BRAND_ADMIN );
	}

	/**
	 * Create the brand admin role.
	 */
	public static function create_network_admin_role(): void {

		if ( ! Settings::is_governing_site() ) {
			return;
		}

		$admin_role = get_role( 'administrator' );
		if ( ! $admin_role ) {
			return;
		}

		// check if role already exists.
		if ( get_role( self::NETWORK_ADMIN ) ) {
			return;
		}

		$network_admin = add_role( // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.custom_role_add_role -- all sites are not VIP sites.
			self::NETWORK_ADMIN,
			__( 'Network Admin', 'oneaccess' ),
			$admin_role->capabilities
		);

		if ( ! $network_admin ) {
			return;
		}

		// Add additional capabilities to the network admin role.
		$additional_caps = [
			'oneaccess_manage_requests',
			'oneaccess_manage_settings',
			'oneaccess_manage_sites',
			'oneaccess_manage_users',
		];

		foreach ( $additional_caps as $cap ) {
			$network_admin->add_cap( $cap );
		}
	}

	/**
	 * Create the brand admin role.
	 */
	public static function create_brand_admin_role(): void {
		if ( ! Settings::is_consumer_site() ) {
			return;
		}

		$admin_role = get_role( 'administrator' );

		if ( ! $admin_role ) {
			return;
		}

		// check if role already exists.
		if ( get_role( self::BRAND_ADMIN ) ) {
			return;
		}

		$brand_admin = add_role( // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.custom_role_add_role -- all sites are not VIP sites.
			self::BRAND_ADMIN,
			__( 'Brand Admin', 'oneaccess' ),
			$admin_role->capabilities
		);

		if ( ! $brand_admin ) {
			return;
		}

		$additional_caps = [
			'oneaccess_manage_settings',
		];

		foreach ( $additional_caps as $cap ) {
			$brand_admin->add_cap( $cap );
		}
	}

	/**
	 * Remove roles and change user roles to administrator.
	 */
	public static function remove_roles_and_change_user_roles(): void {
		// remove network_admin role if it exists.
		if ( get_role( self::NETWORK_ADMIN ) ) {

			// before removing the role change all network_admin users to administrator role.
			$network_admin_users = get_users( [ 'role' => self::NETWORK_ADMIN ] );
			foreach ( $network_admin_users as $user ) {
				$user->set_role( 'administrator' );
			}

			remove_role( self::NETWORK_ADMIN );
		}

		// remove brand_admin role if it exists.
		if ( ! get_role( self::BRAND_ADMIN ) ) {
			return;
		}

		// before removing the role change all brand_admin users to administrator role.
		$brand_admin_users = get_users( [ 'role' => self::BRAND_ADMIN ] );
		foreach ( $brand_admin_users as $user ) {
			$user->set_role( 'administrator' );
		}

		remove_role( self::BRAND_ADMIN );
	}

	/**
	 * Update user role on plugin activation.
	 */
	public static function update_user_role_on_activation(): void {
		$current_user = wp_get_current_user();
		if ( Settings::is_consumer_site() && in_array( 'administrator', (array) $current_user->roles, true ) ) {
			$current_user->add_role( self::BRAND_ADMIN );
		}
		if ( ! Settings::is_governing_site() || ! in_array( 'administrator', (array) $current_user->roles, true ) ) {
			return;
		}

		$current_user->add_role( self::NETWORK_ADMIN );
	}
}
