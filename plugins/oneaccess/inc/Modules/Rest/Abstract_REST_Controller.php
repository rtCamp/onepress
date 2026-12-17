<?php
/**
 * Base REST controller class.
 *
 * @package OneAccess\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Modules\Rest;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Rest\Abstract_REST_Controller as Framework_Abstract_REST_Controller;

/**
 * Class - Abstract_REST_Controller
 */
abstract class Abstract_REST_Controller extends Framework_Abstract_REST_Controller {
	/**
	 * The namespace for the REST API.
	 */
	public const NAMESPACE = 'oneaccess/v1';

	/**
	 * {@inheritDoc}
	 *
	 * Reuses the namespace constant.
	 *
	 * @var string
	 */
	protected $namespace = self::NAMESPACE;

	/**
	 * {@inheritDoc}
	 */
	protected string $token_header = 'X-OneAccess-Token';

	/**
	 * {@inheritDoc}
	 */
	protected string $site_url_header = 'X-OneAccess-Site-URL';

	/**
	 * Permission callback to check if the user can manage OneAccess settings.
	 */
	public static function permission_callback(): bool {
		return current_user_can( 'oneaccess_manage_settings' );
	}

	/**
	 * Permission callback for the routes a governing site calls on its brand sites.
	 *
	 * On the governing site itself, the same routes are for its OneAccess admins.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function check_api_permissions( $request ): bool {
		if ( Settings::is_governing_site() ) {
			return self::permission_callback();
		}

		return $this->is_governing_request( $request );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function is_governing_site(): bool {
		return Settings::is_governing_site();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function is_consumer_site(): bool {
		return Settings::is_consumer_site();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_shared_sites(): array {
		return Settings::get_shared_sites();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_parent_site_url(): ?string {
		return Settings::get_parent_site_url();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_api_key(): string {
		return Settings::get_api_key();
	}
}
