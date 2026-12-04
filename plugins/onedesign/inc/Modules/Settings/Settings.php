<?php
/**
 * Registers the plugin's settings and options
 *
 * @package OneDesign\Modules\Settings
 */

declare(strict_types = 1);

namespace OneDesign\Modules\Settings;

use OneDesign\Vendor\rtCamp\OnePress\Framework\Connection\Site_Connection;
use OneDesign\Vendor\rtCamp\OnePress\Framework\Contracts\Interfaces\Registrable;

/**
 * Class - Settings
 */
final class Settings implements Registrable {
	/**
	 * The setting prefix.
	 */
	private const SETTING_PREFIX = 'onedesign_';

	/**
	 * The setting group.
	 */
	public const SETTING_GROUP = self::SETTING_PREFIX . 'settings';

	/**
	 * Setting keys
	 */
	// Shared settings.
	public const OPTION_SITE_TYPE                   = self::SETTING_PREFIX . 'site_type';
	public const OPTION_DELETE_DATA_ON_DEACTIVATION = self::SETTING_PREFIX . 'delete_data_on_deactivation';

	// Consumer settings.
	public const OPTION_CONSUMER_API_KEY         = self::SETTING_PREFIX . 'consumer_api_key';
	public const OPTION_CONSUMER_PARENT_SITE_URL = self::SETTING_PREFIX . 'parent_site_url';

	// Governing settings.
	public const OPTION_GOVERNING_SHARED_SITES = self::SETTING_PREFIX . 'shared_sites';

	/**
	 * Site type keys.
	 */
	public const SITE_TYPE_CONSUMER  = 'brand-site';
	public const SITE_TYPE_GOVERNING = 'governing-site';

	/**
	 * The site connection, created on first use.
	 */
	private static ?Site_Connection $connection = null;

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'rest_api_init', [ $this, 'register_settings' ] );

		// Listen to updates.
		add_action( 'update_option_' . self::OPTION_SITE_TYPE, [ $this, 'on_site_type_change' ], 10, 2 );
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings(): void {
		$shared_settings = [
			self::OPTION_SITE_TYPE                   => [
				'type'              => 'string',
				'label'             => __( 'Site Type', 'onedesign' ),
				'description'       => __( 'Defines whether this site is a governing or a brand site.', 'onedesign' ),
				'sanitize_callback' => static function ( $value ): string {
					$valid_values = [
						self::SITE_TYPE_CONSUMER  => true,
						self::SITE_TYPE_GOVERNING => true,
					];

					return is_string( $value ) && isset( $valid_values[ $value ] ) ? $value : '';
				},
				'show_in_rest'      => [
					'schema' => [
						'enum' => [ self::SITE_TYPE_CONSUMER, self::SITE_TYPE_GOVERNING ],
					],
				],
			],
			self::OPTION_DELETE_DATA_ON_DEACTIVATION => [
				'type'              => 'boolean',
				'label'             => __( 'Delete plugin data on deactivation', 'onedesign' ),
				'description'       => __( 'Whether to delete the plugin\'s settings when it\'s deactivated.', 'onedesign' ),
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'show_in_rest'      => true,
			],
		];

		$consumer_settings = [
			self::OPTION_CONSUMER_API_KEY         => [
				'type'              => 'string',
				'label'             => __( 'Consumer API Key', 'onedesign' ),
				'description'       => __( 'API key used by governing site to authenticate requests from this consumer site.', 'onedesign' ),
				'sanitize_callback' => 'sanitize_text_field',
				// Core would return the encrypted key and save a new one unencrypted, so it's only regenerated through the OneDesign route.
				'show_in_rest'      => false,
			],
			self::OPTION_CONSUMER_PARENT_SITE_URL => [
				'type'              => 'string',
				'label'             => __( 'Parent Site URL', 'onedesign' ),
				'description'       => __( 'The URL of the governing site that manages this consumer site.', 'onedesign' ),
				'sanitize_callback' => static function ( $value ) {
					return is_string( $value ) ? untrailingslashit( esc_url_raw( $value ) ) : null;
				},
				'show_in_rest'      => [
					'schema' => [
						'type'   => 'string',
						'format' => 'uri',
					],
				],
			],
		];

		$governing_settings = [
			self::OPTION_GOVERNING_SHARED_SITES => [
				'type'              => 'array',
				'label'             => __( 'Brand Sites', 'onedesign' ),
				'description'       => __( 'An array of brand sites connected to this governing site.', 'onedesign' ),
				'sanitize_callback' => [ self::class, 'sanitize_shared_sites' ],
				// The stored sites hold the brand keys, which never leave the server.
				'show_in_rest'      => false,
			],
		];

		$all_settings = array_merge(
			$shared_settings,
			self::is_consumer_site() ? $consumer_settings : $governing_settings
		);

		foreach ( $all_settings as $key => $args ) {
			register_setting(
				self::SETTING_GROUP,
				$key,
				$args
			);
		}
	}

	/**
	 * Ensures the API key is generated when the site type changes to 'consumer'.
	 *
	 * @internal Hook callback
	 *
	 * @param mixed $old_value The old value.
	 * @param mixed $new_value The new value.
	 */
	public function on_site_type_change( $old_value, $new_value ): void { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
		if ( self::SITE_TYPE_CONSUMER !== $new_value ) {
			return;
		}

		// By getting the API key, it will be generated if it doesn't exist.
		self::get_api_key();
	}

	/**
	 * Sanitize the `shared_sites` option.
	 *
	 * @param mixed $input The input value.
	 *
	 * @return array{
	 * id: string,
	 * name: string,
	 * url: string,
	 * logo: string,
	 * logo_id: int,
	 * api_key: string
	 * }[]
	 */
	public static function sanitize_shared_sites( $input ): array {
		return self::get_site_connection()->sanitize_shared_sites( $input );
	}

	/**
	 * Static setters and getters for the individual settings.
	 */

	/**
	 * Get brand sites configured for this governing site, keyed by the (trailing-slash) URL.
	 *
	 * @return array<string,array{
	 *  api_key: string,
	 *  id: string,
	 *  logo: string,
	 *  logo_id: int,
	 *  name: string,
	 *  url: string,
	 * }>
	 */
	public static function get_shared_sites(): array {
		return self::get_site_connection()->get_shared_sites();
	}

	/**
	 * Gets the brand sites for the browser, without their API keys.
	 *
	 * @return array{
	 *  id: string,
	 *  name: string,
	 *  url: string,
	 *  logo: string,
	 *  logo_id: int,
	 * }[]
	 */
	public static function get_shared_sites_without_keys(): array {
		return self::get_site_connection()->get_shared_sites_without_keys();
	}

	/**
	 * Gets a brand site by its ID.
	 *
	 * @param string $site_id The site ID.
	 *
	 * @return ?array{
	 *   api_key: string,
	 *   id: string,
	 *   logo: string,
	 *   logo_id: int,
	 *   name: string,
	 *   url: string,
	 * }
	 */
	public static function get_shared_site_by_id( string $site_id ): ?array {
		foreach ( self::get_shared_sites() as $site ) {
			if ( $site['id'] === $site_id ) {
				return $site;
			}
		}

		return null;
	}

	/**
	 * Set the shared sites.
	 *
	 * @param array<string,array<string,mixed>> $sites The sites to set.
	 *
	 * @phpstan-param array<string,array{
	 *   api_key?: string,
	 *   id?: string,
	 *   logo?: string,
	 *   logo_id?: int,
	 *   name?: string,
	 *   url?: string,
	 * }> $sites The sites to set.
	 */
	public static function set_shared_sites( array $sites ): bool {
		return self::get_site_connection()->set_shared_sites( $sites );
	}

	/**
	 * Remove a single brand site by URL.
	 *
	 * @param string $site_url The site URL.
	 *
	 * @return bool Whether the site was removed.
	 */
	public static function remove_shared_site( string $site_url ): bool {
		return self::get_site_connection()->remove_shared_site( $site_url );
	}

	/**
	 * Get the current site type.
	 */
	public static function get_site_type(): ?string {
		return self::get_site_connection()->get_site_type();
	}

	/**
	 * Check if the current site is a governing site.
	 */
	public static function is_governing_site(): bool {
		return self::get_site_connection()->is_governing_site();
	}

	/**
	 * Check if the current site is a consumer site.
	 */
	public static function is_consumer_site(): bool {
		return self::get_site_connection()->is_consumer_site();
	}

	/**
	 * Whether to delete the plugin's data when it's deactivated.
	 */
	public static function should_delete_data_on_deactivation(): bool {
		return (bool) get_option( self::OPTION_DELETE_DATA_ON_DEACTIVATION, false );
	}

	/**
	 * Gets the API key, generating a new one if it doesn't exist.
	 *
	 * Returns an empty string on failure.
	 */
	public static function get_api_key(): string {
		return self::get_site_connection()->get_api_key();
	}

	/**
	 * Regenerates the API key.
	 *
	 * @return string The new (unencrypted) API key.
	 */
	public static function regenerate_api_key(): string {
		return self::get_site_connection()->regenerate_api_key();
	}

	/**
	 * Get the parent URL for consumer sites.
	 */
	public static function get_parent_site_url(): ?string {
		return self::get_site_connection()->get_parent_site_url();
	}

	/**
	 * Set the parent URL for consumer sites.
	 *
	 * @param string $url The parent site URL.
	 */
	public static function set_parent_site_url( string $url ): bool {
		return self::get_site_connection()->set_parent_site_url( $url );
	}

	/**
	 * Gets OneDesign's site connection, which stores the connection settings in OneDesign's options.
	 */
	public static function get_site_connection(): Site_Connection {
		if ( null === self::$connection ) {
			self::$connection = new Site_Connection(
				site_type_option: self::OPTION_SITE_TYPE,
				api_key_option: self::OPTION_CONSUMER_API_KEY,
				parent_site_url_option: self::OPTION_CONSUMER_PARENT_SITE_URL,
				shared_sites_option: self::OPTION_GOVERNING_SHARED_SITES,
				consumer_site_type: self::SITE_TYPE_CONSUMER,
				governing_site_type: self::SITE_TYPE_GOVERNING
			);
		}

		return self::$connection;
	}
}
