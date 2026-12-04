<?php
/**
 * Base REST controller class.
 *
 * Includes the shared namespace, the request headers and the connection settings.
 * The hook registration and the request authentication come from the framework.
 *
 * @package OneDesign\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneDesign\Modules\Rest;

use OneDesign\Modules\Settings\Settings;
use OneDesign\Vendor\rtCamp\OnePress\Framework\Rest\Abstract_REST_Controller as Framework_Abstract_REST_Controller;

/**
 * Class - Abstract_REST_Controller
 */
abstract class Abstract_REST_Controller extends Framework_Abstract_REST_Controller {
	/**
	 * The namespace for the REST API.
	 */
	public const NAMESPACE = 'onedesign/v1';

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
	protected string $token_header = 'X-OneDesign-Token';

	/**
	 * {@inheritDoc}
	 */
	protected string $site_url_header = 'X-OneDesign-Site-URL';

	/**
	 * Gets one of this site's brand sites.
	 *
	 * @param string $site_id The brand site's ID.
	 *
	 * @return array{api_key: string, id: string, logo: string, logo_id: int, name: string, url: string}|\WP_Error The brand site, or an error if it isn't one of this site's.
	 */
	protected static function get_site( string $site_id ): array|\WP_Error {
		return Settings::get_shared_site_by_id( $site_id ) ?? new \WP_Error( 'onedesign_site_not_found', __( 'The brand site was not found.', 'onedesign' ), [ 'status' => 404 ] );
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
