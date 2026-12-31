<?php
/**
 * This is routes for brand sites REST API endpoints.
 *
 * @package OneAccess
 */

declare(strict_types = 1);

namespace OneAccess\Modules\Rest;

use OneAccess\Modules\Settings\Settings;

/**
 * Class Brand_Site_Controller
 */
class Brand_Site_Controller extends Abstract_REST_Controller {
	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		// Only on governing sites.
		if ( Settings::is_governing_site() ) {
			// Lets a brand site remove itself when it disconnects.
			register_rest_route(
				self::NAMESPACE,
				'/brand-site',
				[
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'remove_current_brand_site' ],
					'permission_callback' => [ $this, 'is_brand_request' ],
				]
			);
		}

		/**
		 * Register a route to approve profile request.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/approve-profile-request',
			[
				[
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'approve_profile_request' ],
					'permission_callback' => static fn () => current_user_can( 'oneaccess_manage_settings' ),
					'args'                => [
						'site_name'  => [
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'The name of the site where the profile request is made.', 'oneaccess' ),
						],
						'user_email' => [
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'The email of the user whose profile request is being approved.', 'oneaccess' ),
						],
						'user_id'    => [
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'The ID of the user whose profile request is being approved.', 'oneaccess' ),
						],
					],
				],
			]
		);

		/**
		 * Register a route to reject profile request.
		 */
		register_rest_route(
			self::NAMESPACE,
			'/reject-profile-request',
			[
				[
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'reject_profile_request' ],
					'permission_callback' => static fn () => current_user_can( 'oneaccess_manage_settings' ),
					'args'                => [
						'site_name'         => [
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'The name of the site where the profile request is made.', 'oneaccess' ),
						],
						'user_email'        => [
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'The email of the user whose profile request is being rejected.', 'oneaccess' ),
						],
						'rejection_comment' => [
							'required'    => true,
							'type'        => 'string',
							'description' => __( 'The comment explaining why the profile request is being rejected.', 'oneaccess' ),
						],
					],
				],
			]
		);
	}

	/**
	 * Removes the requesting brand site from this governing site.
	 *
	 * @param \WP_REST_Request<array<string,mixed>> $request Request.
	 */
	public function remove_current_brand_site( $request ): \WP_REST_Response|\WP_Error {
		$site_url = $this->get_requesting_site_url( $request );

		if ( empty( $site_url ) || ! Settings::remove_shared_site( $site_url ) ) {
			return new \WP_Error(
				'oneaccess_remove_site_failed',
				__( 'The brand site could not be removed.', 'oneaccess' ),
				[ 'status' => 500 ]
			);
		}

		return rest_ensure_response(
			[
				'message' => __( 'Brand site removed successfully.', 'oneaccess' ),
			]
		);
	}

	/**
	 * Reject user profile request.
	 *
	 * @param \WP_REST_Request $request The REST request object.
	 */
	public function reject_profile_request( \WP_REST_Request $request ): \WP_REST_Response {
		$site_name         = sanitize_text_field( $request->get_param( 'site_name' ) );
		$user_email        = sanitize_email( $request->get_param( 'user_email' ) );
		$rejection_comment = sanitize_text_field( $request->get_param( 'rejection_comment' ) );
		$request_id        = sanitize_text_field( $request->get_param( 'request_id' ) );

		if ( empty( $site_name ) || empty( $user_email ) || empty( $rejection_comment ) ) {
			return new \WP_REST_Response(
				[
					'success' => false,
					'message' => __( 'Site name, user email, and rejection comment are required.', 'oneaccess' ),
				],
				400
			);
		}

		// Get the site URL and API key from the global oneaccess_sites.
		$oneaccess_sites = Settings::get_shared_site_by_name( $site_name );
		$site_url        = $oneaccess_sites['url'] ?? '';
		$api_key         = $oneaccess_sites['api_key'] ?? '';

		$response = Remote_Client::request(
			$site_url,
			'reject-profile',
			$api_key,
			[
				'method' => 'POST',
				'body'   => [
					'user_email'        => $user_email,
					'rejection_comment' => $rejection_comment,
					'request_id'        => $request_id,
				],
			]
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new \WP_REST_Response(
				[
					'success' => false,
					'message' => __( 'Failed to reject profile request.', 'oneaccess' ),
				],
				500
			);
		}

		return new \WP_REST_Response(
			[
				'success'           => true,
				'message'           => __( 'Profile request rejected successfully.', 'oneaccess' ),
				'site_name'         => $site_name,
				'user_email'        => $user_email,
				'rejection_comment' => $rejection_comment,
			],
			200
		);
	}

	/**
	 * Approve user profile request.
	 *
	 * @param \WP_REST_Request $request The REST request object.
	 */
	public function approve_profile_request( \WP_REST_Request $request ): \WP_REST_Response {
		$site_name  = sanitize_text_field( $request->get_param( 'site_name' ) );
		$user_email = sanitize_email( $request->get_param( 'user_email' ) );
		$user_id    = absint( $request->get_param( 'user_id' ) );
		$request_id = sanitize_text_field( $request->get_param( 'request_id' ) );

		if ( empty( $site_name ) || empty( $user_email ) ) {
			return new \WP_REST_Response(
				[
					'success' => false,
					'message' => __( 'Site name and user email are required.', 'oneaccess' ),
				],
				400
			);
		}

		// Get the site URL and API key from the global oneaccess_sites.
		$oneaccess_sites = Settings::get_shared_site_by_name( $site_name );
		$site_url        = $oneaccess_sites['url'] ?? '';
		$api_key         = $oneaccess_sites['api_key'] ?? '';

		$reponse = Remote_Client::request(
			$site_url,
			'approve-profile',
			$api_key,
			[
				'method' => 'POST',
				'body'   => [
					'user_id'    => $user_id,
					'user_email' => $user_email,
					'request_id' => $request_id,
				],
			]
		);

		if ( is_wp_error( $reponse ) || 200 !== wp_remote_retrieve_response_code( $reponse ) ) {
			return new \WP_REST_Response(
				[
					'success' => false,
					'message' => __( 'Failed to approve profile request.', 'oneaccess' ),
				],
				500
			);
		}

		return new \WP_REST_Response(
			[
				'success' => true,
				'message' => __( 'Profile request approved successfully.', 'oneaccess' ),
				'user_id' => $user_id,
			],
			200
		);
	}
}
