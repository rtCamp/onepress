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

	/**
	 * Localized data for scripts.
	 *
	 * @var array{
	 *   apiKey: string,
	 *   nonce: string,
	 *   restUrl: string,
	 *   setupUrl: string,
	 *   siteName: string,
	 *   siteType: ?string,
	 * }
	 */
	private static array $localized_data;

	/**
	 * Get localized data for scripts.
	 *
	 * @return array{
	 *   apiKey: string,
	 *   nonce: string,
	 *   restUrl: string,
	 *   setupUrl: string,
	 *   siteName: string,
	 *   siteType: ?string,
	 * }
	 */
	public static function get_localized_data(): array {
		if ( empty( self::$localized_data ) ) {
			self::$localized_data = [
				'apiKey'   => Settings::get_api_key(),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'restUrl'  => esc_url( home_url( '/wp-json' ) ),
				'setupUrl' => esc_url( admin_url( 'admin.php?page=onelogs-settings' ) ),
				'siteName' => get_bloginfo( 'name' ),
				'siteType' => Settings::get_site_type(),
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
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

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
		$this->register_style( self::SETTINGS_SCRIPT_HANDLE, 'settings', [ 'wp-components' ] );

		$this->register_script( self::ONBOARDING_SCRIPT_HANDLE, 'onboarding' );
		$this->register_style( self::ONBOARDING_SCRIPT_HANDLE, 'onboarding', [ 'wp-components' ] );

		$this->register_script(
			self::LOGS_DASHBOARD_SCRIPT_HANDLE,
			'logs-dashboard',
		);

		$this->register_style( self::LOGS_DASHBOARD_SCRIPT_HANDLE, 'logs-dashboard', [ 'wp-components' ], );

		$this->register_style(
			self::ADMIN_STYLES_HANDLE,
			'admin',
			[ 'wp-components' ],
		);
	}

	/**
	 * Add scripts and styles to the page.
	 *
	 * @todo Only enqueue on OneLogs admin pages.
	 */
	public function enqueue_scripts(): void {
		wp_enqueue_style( self::ADMIN_STYLES_HANDLE );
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
			self::SETTINGS_SCRIPT_HANDLE,
		];

		// Bail if we don't need to defer.
		if ( ! in_array( $handle, $defer_handles, true ) || false !== strpos( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src', ' defer src', $tag );
	}
}
