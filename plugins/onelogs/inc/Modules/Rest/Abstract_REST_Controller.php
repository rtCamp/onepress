<?php
/**
 * Base REST controller class.
 *
 * @package OneLogs\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneLogs\Modules\Rest;

use OneLogs\Modules\Settings\Settings;
use OneLogs\Vendor\rtCamp\OnePress\Framework\Rest\Abstract_REST_Controller as Framework_Abstract_REST_Controller;

/**
 * Class - Abstract_REST_Controller
 */
abstract class Abstract_REST_Controller extends Framework_Abstract_REST_Controller {
	/**
	 * The namespace for the REST API.
	 */
	public const NAMESPACE = 'onelogs/v1';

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
	protected string $token_header = 'X-OneLogs-Token';

	/**
	 * {@inheritDoc}
	 */
	protected string $site_url_header = 'X-OneLogs-Site-URL';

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
