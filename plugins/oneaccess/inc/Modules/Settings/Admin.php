<?php
/**
 * Registers the Admin menu and settings screen.
 *
 * @package OneAccess\Modules\Settings
 */

declare(strict_types = 1);

namespace OneAccess\Modules\Settings;

use OneAccess\Modules\Core\Assets;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;

/**
 * Class - Admin
 */
final class Admin implements Registrable {
	/**
	 * The menu slug for the admin menu.
	 *
	 * @todo replace with a cross-plugin menu.
	 */
	public const MENU_SLUG = 'oneaccess';

	/**
	 * The screen ID for the settings page.
	 */
	public const SCREEN_ID = self::MENU_SLUG . '-settings';

	/**
	 * Path to the SVG logo for the menu.
	 *
	 * @var string
	 */
	private const SVG_LOGO_PATH = 'build/images/logo.svg';

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_menu', [ $this, 'add_submenu' ], 20 ); // 20 priority to make sure settings page respect its position.
		add_action( 'admin_menu', [ $this, 'remove_default_submenu' ], 999 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'add_menu_icon_styles' ] );
		add_action( 'admin_notices', [ $this, 'render_notices' ] );

		add_filter( 'plugin_action_links_' . ONEACCESS_PLUGIN_BASENAME, [ $this, 'add_action_links' ], 2 );
	}

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu(): void {
		add_menu_page(
			__( 'OneAccess', 'oneaccess' ),
			__( 'OneAccess', 'oneaccess' ),
			self::get_settings_capability(), // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- manage_options or oneaccess_manage_settings.
			self::MENU_SLUG,
			'__return_null',
			ONEACCESS_URL . self::SVG_LOGO_PATH,
			2
		);
	}

	/**
	 * Register the settings page.
	 */
	public function add_submenu(): void {
		// Add the settings submenu page.
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'oneaccess' ),
			__( 'Settings', 'oneaccess' ),
			self::get_settings_capability(), // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- manage_options or oneaccess_manage_settings.
			self::SCREEN_ID,
			[ $this, 'screen_callback' ],
			999
		);
	}

	/**
	 * Remove the default submenu added by WordPress.
	 *
	 * Kept on governing sites with brand sites, where Manage Users takes over the menu slug.
	 */
	public function remove_default_submenu(): void {
		if ( Settings::is_governing_site() && ! empty( Settings::get_shared_sites() ) ) {
			return;
		}
		remove_submenu_page( self::MENU_SLUG, self::MENU_SLUG );
	}

	/**
	 * Admin page content callback.
	 */
	public function screen_callback(): void {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Settings', 'oneaccess' ); ?></h1>
			<div id="oneaccess-settings-page" class="onepress-admin"></div>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_scripts( string $hook ): void {
		if ( strpos( $hook, self::SCREEN_ID ) !== false ) {
			wp_localize_script(
				Assets::SETTINGS_SCRIPT_HANDLE,
				'OneAccessSettings',
				array_merge(
					Assets::get_localized_data(),
					[ 'sharedSites' => Settings::is_governing_site() ? Settings::get_shared_sites_without_keys() : [] ]
				)
			);
			wp_enqueue_script( Assets::SETTINGS_SCRIPT_HANDLE );
			wp_enqueue_style( Assets::ADMIN_STYLES_HANDLE );
		}
	}

	/**
	 * Shows the menu icon at full opacity on every admin screen.
	 */
	public function add_menu_icon_styles(): void {
		wp_add_inline_style( 'wp-admin', '#toplevel_page_' . self::MENU_SLUG . ' .wp-menu-image img { opacity: 1; }' );
	}

	/**
	 * Renders the setup admin notice.
	 */
	public function render_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// The settings page shows the site type picker itself.
		if ( $this->needs_setup() && in_array( get_current_screen()?->base, [ 'plugins', 'dashboard' ], true ) ) {
			wp_admin_notice(
				sprintf(
					/* translators: %s: URL of the OneAccess settings page. */
					__( 'OneAccess needs to be set up. <a href="%s">Choose whether this is a governing or a brand site</a> to get started.', 'oneaccess' ),
					esc_url( admin_url( sprintf( 'admin.php?page=%s', self::SCREEN_ID ) ) )
				),
				[
					'type'        => 'info',
					'dismissible' => true,
				]
			);
		}
	}

	/**
	 * Add action links to the settings on the plugins page.
	 *
	 * @param string[] $links Existing links.
	 *
	 * @return string[]
	 */
	public function add_action_links( $links ): array {
		// Defense against other plugins.
		if ( ! is_array( $links ) ) {
			_doing_it_wrong( __METHOD__, esc_html__( 'Expected an array.', 'oneaccess' ), '1.0.0' );

			$links = [];
		}

		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( sprintf( 'admin.php?page=%s', self::SCREEN_ID ) ) ),
			__( 'Settings', 'oneaccess' )
		);

		return $links;
	}

	/**
	 * The capability that opens the settings page.
	 *
	 * Choosing the site type grants the OneAccess roles that hold oneaccess_manage_settings, so until then administrators need the page to choose it.
	 */
	public static function get_settings_capability(): string {
		return empty( Settings::get_site_type() ) ? 'manage_options' : 'oneaccess_manage_settings';
	}

	/**
	 * Whether the site still has to choose its type.
	 */
	private function needs_setup(): bool {
		return empty( Settings::get_site_type() );
	}
}
