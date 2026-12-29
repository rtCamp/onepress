<?php
/**
 * The main plugin file.
 *
 * @package OneLogs
 */

declare( strict_types = 1 );

namespace OneLogs;

use OneLogs\Modules\Core\Dependencies;
use OneLogs\Vendor\rtCamp\OnePress\Framework\Contracts\Traits\Singleton;

/**
 * Class - Main
 */
final class Main {
	use Singleton;

	/**
	 * Registrable classes are entrypoints that "hook" into WordPress.
	 * They should implement the Registrable interface.
	 *
	 * @var class-string<\OneLogs\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable>[]
	 */
	private const REGISTRABLE_CLASSES = [
		Modules\Core\Assets::class,
		Modules\Core\Rest::class,
		Modules\Settings\Admin::class,
		Modules\Settings\Settings::class,
		Modules\Logs\Admin::class,
		Modules\Rest\Basic_Options_Controller::class,
		Modules\Rest\Logs_Controller::class,
	];

	/**
	 * {@inheritDoc}
	 */
	public static function instance(): self {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
			self::$instance->setup();
		}

		return self::$instance;
	}

	/**
	 * Setup the plugin.
	 */
	private function setup(): void {
		// Ensure pretty permalinks are enabled, and Stream is active.
		if ( $this->has_pretty_permalinks() ) {
			// @todo - remove when submitting to .org, as this is handled by WordPress core.
			$this->load_textdomain();

			/**
			 * Load the plugin classes.
			 *
			 * Deferred to give Dependencies time to load.
			 */
			add_action( 'plugins_loaded', [ $this, 'load' ] );
		}

		// Do other stuff here like dep-checking, telemetry, etc.
	}

	/**
	 * Returns whether pretty permalinks are enabled.
	 *
	 * Will also render an admin notice if not enabled.
	 */
	private function has_pretty_permalinks(): bool {
		if ( ! empty( get_option( 'permalink_structure' ) ) ) {
			return true;
		}

		foreach ( [
			'admin_notices',
			'network_admin_notices',
		] as $hook ) {
			add_action(
				$hook,
				static function () {
					wp_admin_notice(
						sprintf(
						/* translators: %s: URL of the Permalink Settings screen. */
							__( 'OneLogs: The plugin requires pretty permalinks to be enabled. Please go to <a href="%s">Permalink Settings</a> and enable an option other than <code>Plain</code>.', 'onelogs' ),
							admin_url( 'options-permalink.php' ),
						),
						[
							'type'        => 'error',
							'dismissible' => false,
						]
					);
				}
			);
		}

		return false;
	}

	/**
	 * Load the plugin textdomain.
	 *
	 * @todo this should be removed before submitting to .org
	 */
	private function load_textdomain(): void {
		add_action(
			'init',
			static function (): void {
				load_plugin_textdomain(
					'onelogs',
					false,
					dirname( (string) ONELOGS_PLUGIN_BASENAME ) . '/languages/'
				);
			}
		);
	}

	/**
	 * Load the plugin classes.
	 */
	public function load(): void {
		if ( ! Dependencies::is_ready() ) {
			return;
		}

		// Loop through all the classes, instantiate them, and register any hooks.
		$instances = [];

		foreach ( self::REGISTRABLE_CLASSES as $class_name ) {
			$instances[ $class_name ] = new $class_name();
			$instances[ $class_name ]->register_hooks();
		}

		// Do other generalizable stuff here.
	}
}
