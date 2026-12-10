<?php
/**
 * Registers plugin assets.
 *
 * @package OneSearch\Modules\Core
 */

declare( strict_types = 1 );

namespace OneSearch\Modules\Core;

use OneSearch\Modules\Search\Settings as Search_Settings;
use OneSearch\Modules\Settings\Settings;
use OneSearch\Vendor\rtCamp\OnePress\Framework\AssetLoaderTrait;
use OneSearch\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;
use OneSearch\Vendor\rtCamp\OnePress\Framework\Utils;

/**
 * Class Assets
 */
final class Assets implements Registrable {
	use AssetLoaderTrait;

	/**
	 * Prefix for all asset handles.
	 */
	private const PREFIX = 'onesearch-';

	/**
	 * The `@onepress/admin` styles from this plugin's build, under a handle of its own
	 * so another OnePress plugin's copy doesn't replace them.
	 */
	public const SHARED_STYLES_HANDLE = self::PREFIX . 'onepress-admin';

	/**
	 * Asset handles
	 */
	public const ADMIN_STYLES_HANDLE    = self::PREFIX . 'admin';
	public const SEARCH_SCRIPT_HANDLE   = self::PREFIX . 'search';
	public const SETTINGS_SCRIPT_HANDLE = self::PREFIX . 'settings';

	/**
	 * Localized data for scripts.
	 *
	 * @var array<string,mixed>
	 */
	private static array $localized_data;

	/**
	 * Get localized data for scripts.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_localized_data(): array {
		$algolia_creds = Search_Settings::get_algolia_credentials();

		if ( empty( self::$localized_data ) ) {
			self::$localized_data = [
				'currentSiteUrl'           => Utils::get_current_site_url(),
				'deleteDataOnDeactivation' => Settings::should_delete_data_on_deactivation(),
				'algoliaAppId'             => $algolia_creds['app_id'] ?? '',
				'hasAlgoliaCredentials'    => ! empty( $algolia_creds['app_id'] ) && ! empty( $algolia_creds['write_key'] ),
				// Only brand sites use a key of their own, so governing sites don't generate one.
				'api_key'                  => Settings::is_consumer_site() ? Settings::get_api_key() : '',
				'parentSiteUrl'            => Settings::get_parent_site_url() ?? '',
				'setupUrl'                 => admin_url( 'admin.php?page=onesearch-settings' ),
				'sharedSites'              => Settings::get_shared_sites_without_keys(),
				'siteType'                 => Settings::get_site_type(),
			];
		}

		return self::$localized_data;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->plugin_dir         = (string) ONESEARCH_DIR;
		$this->plugin_url         = (string) ONESEARCH_URL;
		$this->assets_dir         = 'build';
		$this->translation_domain = 'onesearch';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', [ $this, 'register_assets' ] );

		// Add defer attribute to certain plugin bundles to improve admin load performance.
		add_filter( 'script_loader_tag', [ $this, 'defer_scripts' ], 10, 2 );
	}

	/**
	 * Register all scripts and styles.
	 */
	public function register_assets(): void {
		$this->register_script(
			self::SETTINGS_SCRIPT_HANDLE,
			'settings',
		);

		$this->register_script(
			self::SEARCH_SCRIPT_HANDLE,
			'search',
		);

		$this->register_style(
			self::SHARED_STYLES_HANDLE,
			'onepress-admin',
			[ 'wp-components' ],
		);

		$this->register_style(
			self::ADMIN_STYLES_HANDLE,
			'admin',
			[ self::SHARED_STYLES_HANDLE ],
		);
	}

	/**
	 * Add defer attribute to certain plugin bundle scripts to improve loading performance.
	 *
	 * @param string $tag    The script tag.
	 * @param string $handle The script handle.
	 * @return string Modified script tag.
	 */
	public function defer_scripts( string $tag, string $handle ): string {
		$defer_handles = [
			self::SEARCH_SCRIPT_HANDLE,
			self::SETTINGS_SCRIPT_HANDLE,
		];

		// Bail if we don't need to defer.
		if ( ! in_array( $handle, $defer_handles, true ) || false !== strpos( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src', ' defer src', $tag );
	}
}
