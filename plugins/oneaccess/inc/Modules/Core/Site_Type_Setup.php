<?php
/**
 * Gives the admin who chooses the site type the OneAccess role for it.
 *
 * @package OneAccess\Modules\Core
 */

declare( strict_types = 1 );

namespace OneAccess\Modules\Core;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;

/**
 * Class - Site_Type_Setup
 *
 * The OneAccess screens need oneaccess_manage_settings, which only the OneAccess roles hold, so the admin who sets the site up gets the role.
 *
 * The role is granted in the request that saves the site type from the settings screen (`POST /wp/v2/settings`), to the admin who sent it.
 * Saving the option any other way, such as with `update_option()` or WP-CLI, doesn't grant it, and neither does changing a site type already set.
 */
final class Site_Type_Setup implements Registrable {
	/**
	 * Whether a settings request that saves the site type is being handled.
	 */
	private bool $is_saving_from_settings = false;

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_filter( 'rest_request_before_callbacks', [ $this, 'start_settings_request' ], 10, 3 );
		add_filter( 'rest_request_after_callbacks', [ $this, 'end_settings_request' ] );

		// The first save of a missing option only fires add_option_{$option}.
		add_action( 'add_option_' . Settings::OPTION_SITE_TYPE, [ $this, 'on_site_type_added' ], 10, 2 );
		add_action( 'update_option_' . Settings::OPTION_SITE_TYPE, [ $this, 'on_site_type_updated' ], 10, 2 );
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
			User_Roles::create_network_admin_role();
			$user->add_role( User_Roles::NETWORK_ADMIN );
			return;
		}

		if ( Settings::SITE_TYPE_CONSUMER !== $site_type ) {
			return;
		}

		User_Roles::create_brand_admin_role();
		$user->add_role( User_Roles::BRAND_ADMIN );
	}
}
