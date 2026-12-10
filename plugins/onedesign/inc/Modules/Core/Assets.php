<?php
/**
 * Registers plugin assets.
 *
 * @package OneDesign\Modules\Core
 */

declare( strict_types = 1 );

namespace OneDesign\Modules\Core;

use OneDesign\Modules\Settings\Settings;
use OneDesign\Vendor\rtCamp\OnePress\Framework\AssetLoaderTrait;
use OneDesign\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;

/**
 * Class Assets
 */
final class Assets implements Registrable {
	use AssetLoaderTrait;

	/**
	 * Prefix for all asset handles.
	 */
	private const PREFIX = 'onedesign-';

	/**
	 * The `@onepress/admin` styles from this plugin's build, under a handle of its own
	 * so another OnePress plugin's copy doesn't replace them.
	 */
	public const SHARED_STYLES_HANDLE = self::PREFIX . 'onepress-admin';

	/**
	 * Asset handles
	 */
	public const ADMIN_STYLES_HANDLE            = self::PREFIX . 'admin';
	public const LIBRARY_STYLES_HANDLE          = self::PREFIX . 'library';
	public const NETWORK_SETTINGS_SCRIPT_HANDLE = self::PREFIX . 'network-settings';
	public const PATTERN_LIBRARY_SCRIPT_HANDLE  = self::PREFIX . 'patterns-library';
	public const SETTINGS_SCRIPT_HANDLE         = self::PREFIX . 'settings';
	public const TEMPLATE_LIBRARY_SCRIPT_HANDLE = self::PREFIX . 'templates-library';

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
		if ( empty( self::$localized_data ) ) {
			self::$localized_data = [
				'deleteDataOnDeactivation' => Settings::should_delete_data_on_deactivation(),
				// Only brand sites use a key of their own, so governing sites don't generate one.
				'api_key'                  => Settings::is_consumer_site() ? Settings::get_api_key() : '',
				'parentSiteUrl'            => Settings::get_parent_site_url() ?? '',
				'setupUrl'                 => admin_url( 'admin.php?page=onedesign-settings' ),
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
		$this->plugin_dir         = (string) ONEDESIGN_DIR;
		$this->plugin_url         = (string) ONEDESIGN_URL;
		$this->assets_dir         = 'build';
		$this->translation_domain = 'onedesign';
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

		$this->register_script( self::SETTINGS_SCRIPT_HANDLE, 'settings' );

		$this->register_script( self::NETWORK_SETTINGS_SCRIPT_HANDLE, 'network-settings' );

		$this->register_script(
			self::PATTERN_LIBRARY_SCRIPT_HANDLE,
			'patterns-library',
		);

		$this->register_script(
			self::TEMPLATE_LIBRARY_SCRIPT_HANDLE,
			'templates-library',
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

		$this->register_style(
			self::LIBRARY_STYLES_HANDLE,
			'library',
			[ 'wp-components', 'wp-block-editor' ],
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
			self::SETTINGS_SCRIPT_HANDLE,
		];

		// Bail if we don't need to defer.
		if ( ! in_array( $handle, $defer_handles, true ) || false !== strpos( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src', ' defer src', $tag );
	}
}
