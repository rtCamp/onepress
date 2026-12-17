<?php
/**
 * Registers plugin assets.
 *
 * @package OneAccess\Modules\Core
 */

declare( strict_types = 1 );

namespace OneAccess\Modules\Core;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Vendor\rtCamp\OnePress\Framework\AssetLoaderTrait;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;

/**
 * Class Assets
 */
final class Assets implements Registrable {
	use AssetLoaderTrait;

	/**
	 * Prefix for all asset handles.
	 */
	private const PREFIX = 'oneaccess-';

	/**
	 * Asset handles
	 */
	public const ADMIN_STYLES_HANDLE        = self::PREFIX . 'admin';
	public const EDITOR_STYLES_HANDLE       = self::PREFIX . 'editor';
	public const SETTINGS_SCRIPT_HANDLE     = self::PREFIX . 'settings';
	public const MANAGE_USERS_SCRIPT_HANDLE = self::PREFIX . 'manage-users';
	public const ADMIN_USER_STYLES_HANDLE   = self::PREFIX . 'admin-user';
	public const SHARED_STYLES_HANDLE       = self::PREFIX . 'onepress-admin';
	public const USER_PROFILE_SCRIPT_HANDLE = self::PREFIX . 'user-profile';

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
				'api_key'       => Settings::get_api_key(),
				'parentSiteUrl' => Settings::get_parent_site_url() ?? '',
				'restUrl'       => esc_url( home_url( '/wp-json' ) ),
				'setupUrl'      => esc_url( admin_url( 'admin.php?page=oneaccess-settings' ) ),
				'siteType'      => Settings::get_site_type(),
			];
		}

		return self::$localized_data;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->plugin_dir         = (string) ONEACCESS_DIR;
		$this->plugin_url         = (string) ONEACCESS_URL;
		$this->assets_dir         = 'build';
		$this->translation_domain = 'oneaccess';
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
	 */
	public function register_assets(): void {
		$this->register_script(
			self::SETTINGS_SCRIPT_HANDLE,
			'settings',
		);
		$this->register_style(
			self::SETTINGS_SCRIPT_HANDLE,
			'settings',
		);

		$this->register_script(
			self::MANAGE_USERS_SCRIPT_HANDLE,
			'manage-users',
		);
		$this->register_style(
			self::MANAGE_USERS_SCRIPT_HANDLE,
			'manage-users',
			[ 'wp-components' ],
		);

		$this->register_script(
			self::USER_PROFILE_SCRIPT_HANDLE,
			'user-profile',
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
			self::ADMIN_USER_STYLES_HANDLE,
			'admin-user',
		);
	}

	/**
	 * Add scripts and styles to the page.
	 */
	public function enqueue_scripts(): void {
		// @todo Only enqueue on OneAccess admin pages.
		wp_enqueue_style( self::ADMIN_STYLES_HANDLE );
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
			self::USER_PROFILE_SCRIPT_HANDLE,
		];

		// Bail if we don't need to defer.
		if ( ! in_array( $handle, $defer_handles, true ) || false !== strpos( $tag, ' defer' ) ) {
			return $tag;
		}

		return str_replace( ' src', ' defer src', $tag );
	}
}
