<?php
/**
 * A controller for the Abstract_REST_Controller tests, with settings the tests can change.
 *
 * @package rtCamp\OnePress\Framework\Tests\Fixtures
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Tests\Fixtures;

use rtCamp\OnePress\Framework\Rest\Abstract_REST_Controller;

/**
 * Class Test_REST_Controller
 */
final class Test_REST_Controller extends Abstract_REST_Controller {
	/**
	 * The site type: 'governing-site', 'brand-site' or null.
	 */
	public ?string $site_type = null;

	/**
	 * This site's API key.
	 */
	public string $api_key = 'own-key';

	/**
	 * The governing site's URL.
	 */
	public ?string $parent_site_url = null;

	/**
	 * The brand sites, keyed by normalized URL.
	 *
	 * @var array<string,array{api_key: string}>
	 */
	public array $shared_sites = [];

	/**
	 * {@inheritDoc}
	 *
	 * @var string
	 */
	protected $namespace = 'test-plugin/v1';

	/**
	 * {@inheritDoc}
	 */
	protected string $token_header = 'X-Test-Token';

	/**
	 * {@inheritDoc}
	 */
	protected string $site_url_header = 'X-Test-Site-URL';

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		// The tests call the authentication methods directly.
	}

	/**
	 * {@inheritDoc}
	 */
	protected function is_governing_site(): bool {
		return 'governing-site' === $this->site_type;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function is_consumer_site(): bool {
		return 'brand-site' === $this->site_type;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_shared_sites(): array {
		return $this->shared_sites;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_parent_site_url(): ?string {
		return $this->parent_site_url;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_api_key(): string {
		return $this->api_key;
	}
}
