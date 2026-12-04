<?php
/**
 * Stores the governing and brand site connection settings for a plugin.
 *
 * @package rtCamp\OnePress\Framework\Connection
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Connection;

use rtCamp\OnePress\Framework\Encryptor;
use rtCamp\OnePress\Framework\Utils;

/**
 * Class - Site_Connection
 *
 * Each plugin supplies its own option names and site type values, so its connection state stays separate.
 * The plugin keeps registering the options, so their sanitization, defaults and REST exposure stay its own.
 */
final class Site_Connection {
	/**
	 * Option that stores the site type.
	 */
	private string $site_type_option;

	/**
	 * Option that stores the brand site's API key.
	 */
	private string $api_key_option;

	/**
	 * Option that stores the governing site's URL.
	 */
	private string $parent_site_url_option;

	/**
	 * Option that stores the governing site's brand sites.
	 */
	private string $shared_sites_option;

	/**
	 * Value that identifies a brand site.
	 */
	private string $consumer_site_type;

	/**
	 * Value that identifies a governing site.
	 */
	private string $governing_site_type;

	/**
	 * Constructor.
	 *
	 * @param string $site_type_option       Option that stores the site type.
	 * @param string $api_key_option         Option that stores the brand site's API key.
	 * @param string $parent_site_url_option Option that stores the governing site's URL.
	 * @param string $shared_sites_option    Option that stores the governing site's brand sites.
	 * @param string $consumer_site_type     Value that identifies a brand site.
	 * @param string $governing_site_type    Value that identifies a governing site.
	 */
	public function __construct(
		string $site_type_option,
		string $api_key_option,
		string $parent_site_url_option,
		string $shared_sites_option,
		string $consumer_site_type,
		string $governing_site_type
	) {
		$this->site_type_option       = $site_type_option;
		$this->api_key_option         = $api_key_option;
		$this->parent_site_url_option = $parent_site_url_option;
		$this->shared_sites_option    = $shared_sites_option;
		$this->consumer_site_type     = $consumer_site_type;
		$this->governing_site_type    = $governing_site_type;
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
	public function sanitize_shared_sites( $input ): array {
		if ( ! is_array( $input ) || empty( $input ) ) {
			return [];
		}

		$sanitized = [];

		foreach ( $input as $site_data ) {
			if ( ! is_array( $site_data ) ) {
				continue;
			}

			$site_id      = isset( $site_data['id'] ) ? sanitize_text_field( $site_data['id'] ) : '';
			$site_name    = isset( $site_data['name'] ) ? sanitize_text_field( $site_data['name'] ) : '';
			$site_url     = isset( $site_data['url'] ) ? esc_url_raw( $site_data['url'] ) : '';
			$site_logo    = isset( $site_data['logo'] ) ? esc_url_raw( $site_data['logo'] ) : '';
			$site_logo_id = isset( $site_data['logo_id'] ) ? absint( $site_data['logo_id'] ) : 0;
			$site_api_key = isset( $site_data['api_key'] ) ? sanitize_text_field( $site_data['api_key'] ) : '';

			// Only save if required fields are filled.
			if ( empty( $site_name ) || empty( $site_url ) ) {
				continue;
			}

			$sanitized[] = [
				'id'      => $site_id ?: wp_generate_uuid4(),
				'name'    => $site_name,
				'url'     => untrailingslashit( $site_url ),
				'logo'    => $site_logo,
				'logo_id' => $site_logo_id,
				'api_key' => $site_api_key,
			];
		}

		return $sanitized;
	}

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
	public function get_shared_sites(): array {
		$brands = get_option( $this->shared_sites_option, null ) ?: [];

		$brands_to_return = [];
		foreach ( $brands as $brand ) {
			if ( empty( $brand['url'] ) ) {
				continue;
			}

			$decrypted_api_key = ! empty( $brand['api_key'] ) ? Encryptor::decrypt( $brand['api_key'] ) : '';

			// Always use a trailing-slash URL.
			$url = trailingslashit( $brand['url'] );

			$brands_to_return[ $url ] = [
				'api_key' => $decrypted_api_key ?: '',
				'id'      => $brand['id'] ?? '',
				'logo'    => $brand['logo'] ?? '',
				'logo_id' => $brand['logo_id'] ?? 0,
				'name'    => $brand['name'] ?? '',
				'url'     => $url,
			];
		}

		return $brands_to_return;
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
	public function get_shared_sites_without_keys(): array {
		return array_map(
			static fn ( array $site ): array => [
				'id'      => $site['id'],
				'name'    => $site['name'],
				'url'     => $site['url'],
				'logo'    => $site['logo'],
				'logo_id' => $site['logo_id'],
			],
			array_values( $this->get_shared_sites() )
		);
	}

	/**
	 * Set the shared sites.
	 *
	 * Keys are discarded, so both a list and a URL-keyed map (as returned by get_shared_sites()) are accepted.
	 *
	 * @param array<array-key,array<string,mixed>> $sites The sites to set.
	 *
	 * @phpstan-param array<array-key,array{
	 *   api_key?: string,
	 *   id?: string,
	 *   logo?: string,
	 *   logo_id?: int,
	 *   name?: string,
	 *   url?: string,
	 * }> $sites The sites to set.
	 */
	public function set_shared_sites( array $sites ): bool {
		foreach ( $sites as &$site ) {
			if ( empty( $site['api_key'] ) || empty( $site['url'] ) ) {
				continue;
			}
			// Ensure URLs are trailing-slashed.
			$site['url'] = trailingslashit( $site['url'] );

			$encrypted_key = Encryptor::encrypt( $site['api_key'] );

			if ( false === $encrypted_key ) {
				return false;
			}

			$site['api_key'] = $encrypted_key;
		}

		return update_option( $this->shared_sites_option, array_values( $sites ), false );
	}

	/**
	 * Remove a single brand site by URL.
	 *
	 * @param string $site_url The site URL.
	 *
	 * @return bool Whether the site was removed.
	 */
	public function remove_shared_site( string $site_url ): bool {
		$sites = get_option( $this->shared_sites_option, [] );
		$sites = is_array( $sites ) ? $sites : [];

		$normalized_url = Utils::normalize_url( $site_url );

		$remaining_sites = array_filter(
			$sites,
			static fn ( $site ): bool => empty( $site['url'] ) || Utils::normalize_url( $site['url'] ) !== $normalized_url
		);

		if ( count( $remaining_sites ) === count( $sites ) ) {
			return false;
		}

		return update_option( $this->shared_sites_option, array_values( $remaining_sites ), false );
	}

	/**
	 * Get the current site type.
	 */
	public function get_site_type(): ?string {
		$value = get_option( $this->site_type_option, null );

		return is_string( $value ) ? $value : null;
	}

	/**
	 * Check if the current site is a governing site.
	 */
	public function is_governing_site(): bool {
		return $this->governing_site_type === $this->get_site_type();
	}

	/**
	 * Check if the current site is a consumer site.
	 */
	public function is_consumer_site(): bool {
		return $this->consumer_site_type === $this->get_site_type();
	}

	/**
	 * Gets the API key, generating a new one if it doesn't exist.
	 *
	 * Returns an empty string on failure.
	 */
	public function get_api_key(): string {
		$api_key = get_option( $this->api_key_option, '' );

		$api_key = ! empty( $api_key ) ? Encryptor::decrypt( $api_key ) : $this->regenerate_api_key();

		return $api_key ?: '';
	}

	/**
	 * Regenerates the API key.
	 *
	 * @return string The new (unencrypted) API key.
	 */
	public function regenerate_api_key(): string {
		$api_key = self::generate_api_key();

		$encrypted_key = Encryptor::encrypt( $api_key );

		if ( ! $encrypted_key ) {
			return '';
		}

		update_option( $this->api_key_option, $encrypted_key, false );

		return $api_key;
	}

	/**
	 * Get the parent URL for consumer sites.
	 */
	public function get_parent_site_url(): ?string {
		$value = get_option( $this->parent_site_url_option, null );
		return is_string( $value ) ? $value : null;
	}

	/**
	 * Set the parent URL for consumer sites.
	 *
	 * @param string $url The parent site URL.
	 */
	public function set_parent_site_url( string $url ): bool {
		return update_option( $this->parent_site_url_option, untrailingslashit( esc_url_raw( $url ) ), false );
	}

	/**
	 * Generate a random API key.
	 */
	private static function generate_api_key(): string {
		return wp_generate_password( 128, false, false );
	}
}
