<?php
/**
 * Registers plugin assets.
 *
 * @package OneLogs\Modules\Core
 */

declare( strict_types = 1 );

namespace OneLogs\Modules\Core;

use OneLogs\Modules\Settings\Settings;
use OneLogs\Vendor\rtCamp\OnePress\Framework\AssetLoaderTrait;
use OneLogs\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;
use OneLogs\Vendor\rtCamp\OnePress\Framework\Utils;

/**
 * Class Assets
 */
final class Assets implements Registrable {
	use AssetLoaderTrait;

	/**
	 * Prefix for all asset handles.
	 */
	private const PREFIX = 'onelogs-';

	/**
	 * Asset handles
	 */
	public const ADMIN_STYLES_HANDLE          = self::PREFIX . 'admin';
	public const SETTINGS_SCRIPT_HANDLE       = self::PREFIX . 'settings';
	public const ONBOARDING_SCRIPT_HANDLE     = self::PREFIX . 'setup';
	public const LOGS_DASHBOARD_SCRIPT_HANDLE = self::PREFIX . 'logs-dashboard';
	public const SHARED_STYLES_HANDLE         = self::PREFIX . 'onepress-admin';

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
				'currentSiteUrl' => Utils::get_current_site_url(),
				// Only brand sites use a key of their own, so governing sites don't generate one.
				'api_key'        => Settings::is_consumer_site() ? Settings::get_api_key() : '',
				'parentSiteUrl'  => Settings::get_parent_site_url() ?? '',
				'setupUrl'       => admin_url( 'admin.php?page=onelogs-settings' ),
				'sharedSites'    => Settings::get_shared_sites_without_keys(),
				'siteType'       => Settings::get_site_type(),
			];
		}

		return self::$localized_data;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->plugin_dir         = (string) ONELOGS_DIR;
		$this->plugin_url         = (string) ONELOGS_URL;
		$this->assets_dir         = 'build';
		$this->translation_domain = 'onelogs';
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
	 *
	 * Assets are registered once centrally, and enqueued in the modules that need them.
	 */
	public function register_assets(): void {

		$this->register_script( self::SETTINGS_SCRIPT_HANDLE, 'settings' );

		$this->register_script( self::ONBOARDING_SCRIPT_HANDLE, 'onboarding' );
		$this->register_style( self::ONBOARDING_SCRIPT_HANDLE, 'onboarding', [ 'wp-components' ] );

		$this->register_script(
			self::LOGS_DASHBOARD_SCRIPT_HANDLE,
			'logs-dashboard',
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
			self::LOGS_DASHBOARD_SCRIPT_HANDLE,
			'logs-dashboard',
			[ self::SHARED_STYLES_HANDLE ],
		);
	}

	/**
	 * Add defer attribute to certain plugin bundle scripts to improve loading performance.
	 *
	 * @param string $tag    The script tag.
	 * @param string $handle The script handle.
	 *
	 * @return string Modified script tag.
	 */
	public function defer_scripts( string $tag, string $handle ): string {
		$defer_handles = [
			self::LOGS_DASHBOARD_SCRIPT_HANDLE,
			self::SETTINGS_SCRIPT_HANDLE,
		];

		// Bail if we don't need to defer.
		if ( ! in_array( $handle, $defer_handles, true ) || false !== strpos( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src', ' defer src', $tag );
	}
}
