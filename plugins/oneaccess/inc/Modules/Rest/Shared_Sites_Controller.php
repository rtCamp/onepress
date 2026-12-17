<?php
/**
 * The /shared-sites routes, which store a governing site's brand sites, connecting and disconnecting them.
 *
 * @package OneAccess\Modules\Rest
 */

declare( strict_types = 1 );

namespace OneAccess\Modules\Rest;

use OneAccess\Modules\Settings\Settings;
use OneAccess\Vendor\rtCamp\OnePress\Framework\Utils;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class - Shared_Sites_Controller
 *
 * @phpstan-type Site array{id: string, name: string, url: string, api_key: string}
 */
final class Shared_Sites_Controller extends Abstract_REST_Controller {
	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/shared-sites',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'set_shared_sites' ],
				'permission_callback' => [ $this, 'can_manage_shared_sites' ],
				'args'                => [
					'sites_data' => [
						'required' => true,
						'type'     => 'array',
						'items'    => [
							'type'       => 'object',
							'properties' => [
								'id'      => [ 'type' => 'string' ],
								'name'    => [ 'type' => 'string' ],
								'url'     => [
									'type'   => 'string',
									'format' => 'uri',
								],
								'api_key' => [ 'type' => 'string' ],
							],
						],
					],
				],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/shared-sites/(?P<id>[A-Za-z0-9-]+)',
			[
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => [ $this, 'delete_shared_site' ],
				'permission_callback' => [ $this, 'can_manage_shared_sites' ],
			]
		);
	}

	/**
	 * Only a governing site's OneAccess admins manage its brand sites.
	 */
	public function can_manage_shared_sites(): bool {
		return Settings::is_governing_site() && self::permission_callback();
	}

	/**
	 * Saves the brand sites, connecting the new ones first.
	 *
	 * A site without an API key keeps its stored key, unless its URL changed. A site whose URL changed is disconnected
	 * from its old URL first, and reconnected there if the change isn't saved. A site left out is disconnected once saved.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function set_shared_sites( WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		$stored_sites = array_column( Settings::get_shared_sites(), null, 'id' );

		$sites      = [];
		$site_keys  = [];
		$to_connect = [];
		$moved_from = [];

		foreach ( (array) $request['sites_data'] as $site_data ) {
			$site = [
				'id'      => (string) ( $site_data['id'] ?? '' ),
				'name'    => sanitize_text_field( (string) ( $site_data['name'] ?? '' ) ),
				'url'     => Utils::normalize_url( (string) ( $site_data['url'] ?? '' ) ),
				'api_key' => trim( (string) ( $site_data['api_key'] ?? '' ) ),
			];

			if ( '' === $site['name'] || '' === $site['url'] ) {
				return new \WP_Error( 'oneaccess_invalid_site', __( 'Each brand site needs a name and a URL.', 'oneaccess' ), [ 'status' => 400 ] );
			}

			$site_key = self::get_site_key( $site['url'] );
			if ( in_array( $site_key, $site_keys, true ) ) {
				return new \WP_Error( 'oneaccess_duplicate_site_url', __( 'Brand Site already exists.', 'oneaccess' ), [ 'status' => 400 ] );
			}
			$site_keys[] = $site_key;

			$stored    = '' !== $site['id'] ? ( $stored_sites[ $site['id'] ] ?? null ) : null;
			$same_site = null !== $stored && self::get_site_key( $stored['url'] ) === $site_key;

			// The browser never gets the keys, so a site saved without one keeps its stored key.
			if ( $same_site && '' === $site['api_key'] ) {
				$site['api_key'] = $stored['api_key'];
			}

			if ( '' === $site['api_key'] ) {
				return new \WP_Error(
					'oneaccess_missing_api_key',
					/* translators: %s: brand site name. */
					sprintf( __( 'Enter the API key for %s.', 'oneaccess' ), $site['name'] ),
					[ 'status' => 400 ]
				);
			}

			$site['id'] = '' !== $site['id'] ? $site['id'] : wp_generate_uuid4();

			// New sites, changed URLs and new keys are connected, which checks the URL and key.
			if ( ! $same_site || $site['url'] !== $stored['url'] || $site['api_key'] !== $stored['api_key'] ) {
				$to_connect[] = [
					'site'          => $site,
					'was_connected' => $same_site,
				];
			}

			if ( null !== $stored && ! $same_site ) {
				$moved_from[] = $stored;
			}

			$sites[] = $site;
		}

		$saved_ids = array_column( $sites, 'id' );
		$removed   = array_filter( $stored_sites, static fn ( array $site ): bool => ! in_array( $site['id'], $saved_ids, true ) );

		$warnings     = [];
		$disconnected = [];

		// Both URLs may reach the same site, so the old one is disconnected before the new one is connected.
		foreach ( $moved_from as $previous ) {
			if ( is_wp_error( Remote_Client::disconnect_brand_site( $previous['url'], $previous['api_key'] ) ) ) {
				$warnings[] = sprintf(
					/* translators: %s: the brand site's previous URL. */
					__( 'Its previous URL (%s) could not be disconnected. If that site still lists this site as its governing site, disconnect it in its OneAccess settings.', 'oneaccess' ),
					$previous['url']
				);
				continue;
			}

			$disconnected[] = $previous;
		}

		$connected = [];
		foreach ( $to_connect as $item ) {
			$result = Remote_Client::connect_brand_site( $item['site']['url'], $item['site']['api_key'] );

			if ( is_wp_error( $result ) ) {
				return self::with_rollback_messages( $result, self::roll_back( $connected, $disconnected ) );
			}

			$connected[] = $item;
		}

		if ( ! Settings::set_shared_sites( $sites ) ) {
			return self::with_rollback_messages(
				new \WP_Error( 'oneaccess_save_failed', __( 'The brand sites could not be saved. Please try again.', 'oneaccess' ), [ 'status' => 500 ] ),
				self::roll_back( $connected, $disconnected )
			);
		}

		foreach ( $removed as $site ) {
			if ( is_wp_error( Remote_Client::disconnect_brand_site( $site['url'], $site['api_key'] ) ) ) {
				$warnings[] = self::get_not_disconnected_message( $site['name'] );
			}
		}

		$response = [ 'shared_sites' => Settings::get_shared_sites_without_keys() ];

		if ( ! empty( $warnings ) ) {
			$response['message'] = implode( ' ', array_merge( [ __( 'Brand Site saved.', 'oneaccess' ) ], $warnings ) );
		}

		return rest_ensure_response( $response );
	}

	/**
	 * Removes a brand site, and then tells it to disconnect from this governing site.
	 *
	 * @param \WP_REST_Request $request The request object.
	 * @phpstan-param \WP_REST_Request<array<string,mixed>> $request
	 */
	public function delete_shared_site( WP_REST_Request $request ): WP_REST_Response|\WP_Error {
		$site_id = (string) $request['id'];
		$site    = array_column( Settings::get_shared_sites(), null, 'id' )[ $site_id ] ?? null;

		if ( null === $site ) {
			return new \WP_Error( 'oneaccess_site_not_found', __( 'The brand site was not found.', 'oneaccess' ), [ 'status' => 404 ] );
		}

		if ( ! Settings::remove_shared_site( $site_id ) ) {
			return new \WP_Error( 'oneaccess_remove_site_failed', __( 'The brand site could not be removed.', 'oneaccess' ), [ 'status' => 500 ] );
		}

		$notified = ! is_wp_error( Remote_Client::disconnect_brand_site( $site['url'], $site['api_key'] ) );

		return rest_ensure_response(
			[
				'shared_sites'            => Settings::get_shared_sites_without_keys(),
				'governing_site_notified' => $notified,
				'message'                 => $notified
					? __( 'Brand site removed successfully.', 'oneaccess' )
					: self::get_not_disconnected_message( $site['name'] ),
			]
		);
	}

	/**
	 * Identifies a site by its normalized URL without the scheme, so http and https duplicates match.
	 *
	 * @param string $url A site URL.
	 */
	private static function get_site_key( string $url ): string {
		return (string) preg_replace( '#^https?://#i', '', Utils::normalize_url( $url ) );
	}

	/**
	 * Undoes the connections made for a change that wasn't saved.
	 *
	 * Disconnects the sites it connected that weren't connected before, and reconnects the old URLs it disconnected.
	 *
	 * @param array<array{site: Site, was_connected: bool}> $connected    The sites it connected.
	 * @param array<Site>                                   $disconnected The old URLs it disconnected.
	 *
	 * @return string[] What couldn't be undone.
	 */
	private static function roll_back( array $connected, array $disconnected ): array {
		$messages = [];

		foreach ( $connected as $item ) {
			if ( $item['was_connected'] ) {
				continue;
			}

			$result = Remote_Client::disconnect_brand_site( $item['site']['url'], $item['site']['api_key'] );
			if ( is_wp_error( $result ) ) {
				$messages[] = $result->get_error_message();
			}
		}

		foreach ( $disconnected as $previous ) {
			if ( is_wp_error( Remote_Client::connect_brand_site( $previous['url'], $previous['api_key'] ) ) ) {
				$messages[] = sprintf(
					/* translators: %s: the brand site's previous URL. */
					__( 'Its previous URL (%s) could not be connected again. Edit the site and save it again to reconnect it.', 'oneaccess' ),
					$previous['url']
				);
			}
		}

		return $messages;
	}

	/**
	 * Adds what couldn't be undone to an error's message.
	 *
	 * @param \WP_Error $error    The error.
	 * @param string[]  $messages What couldn't be undone.
	 */
	private static function with_rollback_messages( \WP_Error $error, array $messages ): \WP_Error {
		if ( empty( $messages ) ) {
			return $error;
		}

		return new \WP_Error(
			(string) $error->get_error_code(),
			implode( ' ', array_merge( [ $error->get_error_message() ], $messages ) ),
			$error->get_error_data()
		);
	}

	/**
	 * Tells the admin a removed brand site may still be connected.
	 *
	 * @param string $site_name The brand site's name.
	 */
	private static function get_not_disconnected_message( string $site_name ): string {
		return sprintf(
			/* translators: %s: brand site name. */
			__( '%s was removed, but did not confirm disconnection. If it still lists this site as its governing site, disconnect it in its OneAccess settings.', 'oneaccess' ),
			$site_name
		);
	}
}
