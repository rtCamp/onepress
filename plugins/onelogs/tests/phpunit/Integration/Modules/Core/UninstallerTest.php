<?php
/**
 * Uninstaller tests.
 *
 * @package OneLogs\Tests\Integration\Modules\Core
 */

declare( strict_types = 1 );

namespace OneLogs\Tests\Integration\Modules\Core;

use OneLogs\Modules\Core\Uninstaller;
use OneLogs\Modules\Settings\Settings;
use OneLogs\Tests\TestCase;
use OneLogs\Vendor\rtCamp\OnePress\Framework\Utils;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Runs uninstall.php and the deactivation hook, which share the Uninstaller.
 */
#[CoversClass( Uninstaller::class )]
final class UninstallerTest extends TestCase {
	/**
	 * The brand site of the governing sites in these tests.
	 */
	private const BRAND = [
		'id'      => 'brand-1',
		'name'    => 'Brand One',
		'url'     => 'https://brand.example.org',
		'api_key' => 'brand-key',
	];

	/**
	 * The request that tells it that its governing site is gone.
	 */
	private const BRAND_REQUEST = [ 'DELETE', 'https://brand.example.org/wp-json/onelogs/v1/governing-site', 'brand-key' ];

	/**
	 * The option of 1.0.x and earlier.
	 */
	private const LEGACY_OPTION = 'onelogs_show_onboarding';

	/**
	 * The requests the plugin sent, as [method, URL, token].
	 *
	 * @var array<int,array{string,string,?string}>
	 */
	private array $sent = [];

	/**
	 * Uninstalling a governing site disconnects its brand sites and leaves none of the plugin's options, but all of Stream's data.
	 */
	public function test_uninstall_on_a_governing_site_disconnects_the_brands_and_deletes_every_option(): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$this->create_every_option();
		$record_id = $this->insert_stream_record(
			[
				'summary' => 'Kept',
				'meta'    => [ 'post_title' => 'Kept too' ],
			]
		);
		update_option( 'wp_stream', [ 'general_records_ttl' => 42 ] );

		$this->record_requests();
		$this->run_uninstall();

		$this->assertSame( [ self::BRAND_REQUEST ], $this->sent );
		$this->assertSame( [], $this->get_plugin_options() );
		$this->assert_stream_data_is_kept( $record_id );
	}

	/**
	 * Uninstalling a brand site deregisters it from the governing site, with the key that the governing site knows.
	 */
	public function test_uninstall_on_a_brand_site_deregisters_it_and_deletes_every_option(): void {
		$this->set_up_brand_site( 'https://governing.example.com' );
		$api_key = Settings::get_api_key();
		$this->create_every_option();

		$this->record_requests();
		$this->run_uninstall();

		$this->assertSame(
			[
				[ 'DELETE', 'https://governing.example.com/wp-json/onelogs/v1/brand-site', $api_key ],
			],
			$this->sent
		);
		$this->assertSame( [], $this->get_plugin_options() );
	}

	/**
	 * A connected site that can't be reached doesn't keep the data from being deleted.
	 *
	 * @param string $site_type The site type.
	 * @param bool   $uninstall Whether to uninstall the plugin, or to deactivate it.
	 */
	#[DataProvider( 'data_unreachable_site' )]
	public function test_an_unreachable_site_does_not_stop_the_deletion( string $site_type, bool $uninstall ): void {
		if ( Settings::SITE_TYPE_GOVERNING === $site_type ) {
			$this->set_up_governing_site( [ self::BRAND, [ 'url' => 'https://brand-2.example.org' ] + self::BRAND ] );
		} else {
			$this->set_up_brand_site( 'https://governing.example.com' );
			Settings::get_api_key();
		}
		$this->create_every_option();

		$attempts = 0;
		add_filter(
			'pre_http_request',
			static function () use ( &$attempts ): \WP_Error {
				++$attempts;
				return new \WP_Error( 'http_request_failed', 'cURL error 7' );
			}
		);

		$log = (string) wp_tempnam();
		// phpcs:ignore WordPress.PHP.IniSet.Risky -- Keeps the logged failures out of the test's output.
		$previous_log = (string) ini_set( 'error_log', $log );

		if ( $uninstall ) {
			$this->run_uninstall();
		} else {
			$this->deactivate( false );
		}

		// phpcs:ignore WordPress.PHP.IniSet.Risky -- Restores the log.
		ini_set( 'error_log', $previous_log );

		$this->assertSame( Settings::SITE_TYPE_GOVERNING === $site_type ? 2 : 1, $attempts, 'Every connected site is told.' );
		$this->assertStringContainsString( 'cURL error 7', (string) file_get_contents( $log ) ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown
		$this->assertSame( [], $this->get_plugin_options() );
	}

	/**
	 * Data provider for test_an_unreachable_site_does_not_stop_the_deletion().
	 *
	 * @return array<string,array{string, bool}>
	 */
	public static function data_unreachable_site(): array {
		return [
			'uninstall, governing site'    => [ Settings::SITE_TYPE_GOVERNING, true ],
			'uninstall, brand site'        => [ Settings::SITE_TYPE_CONSUMER, true ],
			'deactivation, governing site' => [ Settings::SITE_TYPE_GOVERNING, false ],
			'deactivation, brand site'     => [ Settings::SITE_TYPE_CONSUMER, false ],
		];
	}

	/**
	 * A network uninstall deletes the data of every site. It sends nothing to the network's own sites, which are uninstalled in the same run, but still tells the sites off the network.
	 */
	public function test_network_uninstall_deletes_every_option_and_only_contacts_sites_off_the_network(): void {
		$this->skipWithoutMultisite();

		$network_brand_id = self::factory()->blog->create();
		$brand_id         = self::factory()->blog->create();
		$governing_url    = Utils::get_current_site_url();

		// This site governs a brand site on the network and one off it.
		switch_to_blog( $network_brand_id );
		$this->set_up_brand_site( $governing_url );
		$network_brand = [
			'id'      => 'network-brand',
			'name'    => 'Network brand',
			'url'     => Utils::get_current_site_url(),
			'api_key' => Settings::get_api_key(),
		];
		$this->create_every_option();
		restore_current_blog();

		$this->set_up_governing_site( [ $network_brand, self::BRAND ] );
		$this->create_every_option();

		// A brand site on the network with a governing site off it.
		switch_to_blog( $brand_id );
		$this->set_up_brand_site( 'https://governing.example.com' );
		$brand_key = Settings::get_api_key();
		$this->create_every_option();
		restore_current_blog();

		$record_id = $this->insert_stream_record( [ 'blog_id' => $brand_id ] );

		$this->record_requests();
		$this->run_uninstall();

		$this->assertSame(
			[
				self::BRAND_REQUEST,
				[ 'DELETE', 'https://governing.example.com/wp-json/onelogs/v1/brand-site', $brand_key ],
			],
			$this->sent
		);

		foreach ( [ get_current_blog_id(), $network_brand_id, $brand_id ] as $site_id ) {
			switch_to_blog( $site_id );
			$this->assertSame( [], $this->get_plugin_options(), "Site $site_id" );
			restore_current_blog();
		}
		$this->assertNotEmpty( wp_stream_get_instance()->db->get_records( [ 'record' => $record_id ] ) );
	}

	/**
	 * Deactivating keeps the plugin's data unless the site chose to delete it.
	 */
	public function test_deactivation_keeps_the_data_by_default(): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$this->create_every_option();
		update_option( Settings::OPTION_DELETE_DATA_ON_DEACTIVATION, false );

		$this->record_requests();
		$this->deactivate( false );

		$this->assertSame( [], $this->sent );
		$this->assertSame( $this->get_option_names(), $this->get_plugin_options() );
		$this->assertSame( Settings::SITE_TYPE_GOVERNING, Settings::get_site_type() );
		$this->assertSame( 'brand-key', Settings::get_shared_site_by_id( self::BRAND['id'] )['api_key'] ?? null );
	}

	/**
	 * Deactivating deletes the plugin's data and disconnects the brand sites, like uninstalling, when the site chose to. Stream's data stays.
	 */
	public function test_deactivation_deletes_the_data_when_the_site_chose_to(): void {
		$this->set_up_governing_site( [ self::BRAND ] );
		$this->create_every_option();
		$record_id = $this->insert_stream_record(
			[
				'summary' => 'Kept',
				'meta'    => [ 'post_title' => 'Kept too' ],
			]
		);
		update_option( 'wp_stream', [ 'general_records_ttl' => 42 ] );

		$this->record_requests();
		$this->deactivate( false );

		$this->assertSame( [ self::BRAND_REQUEST ], $this->sent );
		$this->assertSame( [], $this->get_plugin_options() );
		$this->assert_stream_data_is_kept( $record_id );
	}

	/**
	 * Deactivating for the network leaves out a site that also activated the plugin itself, where it stays active.
	 */
	public function test_network_deactivation_keeps_the_data_of_the_sites_where_the_plugin_stays_active(): void {
		$this->skipWithoutMultisite();

		$active_site_id  = self::factory()->blog->create();
		$deleted_site_id = self::factory()->blog->create();

		foreach ( [ $active_site_id, $deleted_site_id ] as $site_id ) {
			switch_to_blog( $site_id );
			$this->set_up_governing_site( [ self::BRAND ] );
			$this->create_every_option();
			restore_current_blog();
		}

		update_blog_option( $active_site_id, 'active_plugins', [ plugin_basename( ONELOGS_FILE ) ] );

		$this->record_requests();
		$this->deactivate( true );

		$this->assertSame( [ self::BRAND_REQUEST ], $this->sent, 'Only the site whose data is deleted disconnects.' );

		switch_to_blog( $active_site_id );
		$this->assertSame( $this->get_option_names(), $this->get_plugin_options() );
		restore_current_blog();

		switch_to_blog( $deleted_site_id );
		$this->assertSame( [], $this->get_plugin_options() );
		restore_current_blog();
	}

	/**
	 * Returns the names of all options the plugin has or had, from its settings, so a new one can't be forgotten here.
	 *
	 * @return string[]
	 */
	private function get_option_names(): array {
		$names = array_values(
			array_filter(
				( new \ReflectionClass( Settings::class ) )->getConstants(),
				static fn ( string $name ): bool => str_starts_with( $name, 'OPTION_' ),
				ARRAY_FILTER_USE_KEY
			)
		);

		$names[] = self::LEGACY_OPTION;
		sort( $names );

		return $names;
	}

	/**
	 * Creates the plugin's options that the current site doesn't have yet. The site then deletes its data on deactivation.
	 */
	private function create_every_option(): void {
		foreach ( $this->get_option_names() as $name ) {
			add_option( $name, '1' );
		}

		$this->assertSame( $this->get_option_names(), $this->get_plugin_options() );
	}

	/**
	 * Returns the names of the plugin's options that the current site has.
	 *
	 * @return string[]
	 */
	private function get_plugin_options(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks every option the plugin may have left.
		return $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name", $wpdb->esc_like( 'onelogs_' ) . '%' ) );
	}

	/**
	 * Asserts that Stream still has its settings, and a record with its meta.
	 *
	 * @param int $record_id The record ID.
	 */
	private function assert_stream_data_is_kept( int $record_id ): void {
		$records = wp_stream_get_instance()->db->get_records( [ 'record' => $record_id ] );

		$this->assertCount( 1, $records );
		$this->assertSame( 'Kept', $records[0]->summary );
		$this->assertSame( 'Kept too', get_metadata( 'record', $record_id, 'post_title', true ) );
		$this->assertSame( [ 'general_records_ttl' => 42 ], get_option( 'wp_stream' ) );
	}

	/**
	 * Answers every request with a 200, and records it.
	 */
	private function record_requests(): void {
		add_filter(
			'pre_http_request',
			function ( $preempt, array $args, string $url ): array { // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
				$this->sent[] = [ $args['method'] ?? 'GET', $url, $args['headers']['X-OneLogs-Token'] ?? null ];

				return [
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
					'body'     => '{"message":"Removed successfully."}',
					'headers'  => [],
					'cookies'  => [],
				];
			},
			10,
			3
		);
	}

	/**
	 * Fires the plugin's deactivation hook, the way WordPress does.
	 *
	 * @param bool $network_wide Whether the plugin is deactivated for the whole network.
	 */
	private function deactivate( bool $network_wide ): void {
		do_action( 'deactivate_' . plugin_basename( ONELOGS_FILE ), $network_wide );
	}

	/**
	 * Runs uninstall.php the way WordPress does.
	 */
	private function run_uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'onelogs/onelogs.php' );
		}

		// phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant, WordPressVIPMinimum.Files.IncludingFile.NotAbsolutePath -- Runs the script under test.
		include TESTS_REPO_ROOT_DIR . '/uninstall.php';
	}
}
