<?php
/**
 * Base REST controller class.
 *
 * Includes the shared namespace and headers. The hook registration and the request authentication come from the framework.
 *
 * @package OneDesign\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneDesign\Modules\Rest;

use OneDesign\Modules\Settings\Settings;
use OneDesign\Vendor\rtCamp\OnePress\Framework\Connection\Site_Connection;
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
	 * The header that carries the API key of a request between sites.
	 */
	public const TOKEN_HEADER = 'X-OneDesign-Token';

	/**
	 * The header that carries the URL of the site that sent a request between sites.
	 */
	public const SITE_URL_HEADER = 'X-OneDesign-Site-URL';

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
	protected string $token_header = self::TOKEN_HEADER;

	/**
	 * {@inheritDoc}
	 */
	protected string $site_url_header = self::SITE_URL_HEADER;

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
	protected function get_site_connection(): Site_Connection {
		return Settings::get_site_connection();
	}
}
