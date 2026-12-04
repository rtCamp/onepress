<?php
/**
 * Site_Connection tests.
 *
 * @package rtCamp\OnePress\Framework\Tests\Integration\Connection
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Tests\Integration\Connection;

use PHPUnit\Framework\Attributes\CoversClass;
use rtCamp\OnePress\Framework\Connection\Site_Connection;
use rtCamp\OnePress\Framework\Tests\TestCase;

/**
 * Class Site_ConnectionTest
 */
#[CoversClass( Site_Connection::class )]
final class Site_ConnectionTest extends TestCase {
	/**
	 * The connection under test, on test-only option names.
	 */
	private Site_Connection $connection;

	/**
	 * {@inheritDoc}
	 */
	public function set_up(): void {
		parent::set_up();

		$this->connection = self::make_connection( 'onepress_test_' );
	}

	/**
	 * Creates a connection whose options all start with the given prefix.
	 *
	 * @param string $prefix The option prefix.
	 */
	private static function make_connection( string $prefix ): Site_Connection {
		return new Site_Connection(
			site_type_option: $prefix . 'site_type',
			api_key_option: $prefix . 'api_key',
			parent_site_url_option: $prefix . 'parent_site_url',
			shared_sites_option: $prefix . 'shared_sites',
			consumer_site_type: 'brand-site',
			governing_site_type: 'governing-site'
		);
	}

	/**
	 * The site type comes from the plugin's option, and only the configured values count as a role.
	 */
	public function test_site_type_roles(): void {
		$this->assertNull( $this->connection->get_site_type() );
		$this->assertFalse( $this->connection->is_governing_site() );
		$this->assertFalse( $this->connection->is_consumer_site() );

		update_option( 'onepress_test_site_type', 'governing-site' );
		$this->assertSame( 'governing-site', $this->connection->get_site_type() );
		$this->assertTrue( $this->connection->is_governing_site() );
		$this->assertFalse( $this->connection->is_consumer_site() );

		update_option( 'onepress_test_site_type', 'brand-site' );
		$this->assertFalse( $this->connection->is_governing_site() );
		$this->assertTrue( $this->connection->is_consumer_site() );

		update_option( 'onepress_test_site_type', 'something-else' );
		$this->assertFalse( $this->connection->is_governing_site() );
		$this->assertFalse( $this->connection->is_consumer_site() );
	}

	/**
	 * The API key is generated on first use, stored encrypted, and stays the same until it is regenerated.
	 */
	public function test_api_key_is_generated_encrypted_and_regenerated(): void {
		$api_key = $this->connection->get_api_key();

		$this->assertSame( 128, strlen( $api_key ) );
		$this->assertNotSame( $api_key, get_option( 'onepress_test_api_key' ) );
		$this->assertSame( $api_key, $this->connection->get_api_key() );

		$new_key = $this->connection->regenerate_api_key();

		$this->assertNotSame( $api_key, $new_key );
		$this->assertSame( $new_key, $this->connection->get_api_key() );
	}

	/**
	 * Saved brand sites have encrypted keys and are read back keyed by their trailing-slash URL, with decrypted keys.
	 */
	public function test_shared_sites_round_trip(): void {
		$this->assertTrue(
			$this->connection->set_shared_sites(
				[
					[
						'id'      => 'brand-1',
						'name'    => 'Brand One',
						'url'     => 'https://brand-one.example',
						'logo'    => 'https://brand-one.example/logo.png',
						'logo_id' => 7,
						'api_key' => 'secret-one',
					],
				]
			)
		);

		$stored = get_option( 'onepress_test_shared_sites' );
		$this->assertSame( 'https://brand-one.example/', $stored[0]['url'] );
		$this->assertNotSame( 'secret-one', $stored[0]['api_key'] );

		$this->assertSame(
			[
				'https://brand-one.example/' => [
					'api_key' => 'secret-one',
					'id'      => 'brand-1',
					'logo'    => 'https://brand-one.example/logo.png',
					'logo_id' => 7,
					'name'    => 'Brand One',
					'url'     => 'https://brand-one.example/',
				],
			],
			$this->connection->get_shared_sites()
		);

		$this->assertSame(
			[
				[
					'id'      => 'brand-1',
					'name'    => 'Brand One',
					'url'     => 'https://brand-one.example/',
					'logo'    => 'https://brand-one.example/logo.png',
					'logo_id' => 7,
				],
			],
			$this->connection->get_shared_sites_without_keys()
		);
	}

	/**
	 * Stored brand sites without a URL are skipped when reading.
	 */
	public function test_get_shared_sites_skips_sites_without_url(): void {
		update_option(
			'onepress_test_shared_sites',
			[
				[ 'name' => 'No URL' ],
				[
					'name' => 'Keyless',
					'url'  => 'https://keyless.example',
				],
			]
		);

		$sites = $this->connection->get_shared_sites();

		$this->assertSame( [ 'https://keyless.example/' ], array_keys( $sites ) );
		$this->assertSame( '', $sites['https://keyless.example/']['api_key'] );
	}

	/**
	 * A brand site is removed by URL, whether or not the URLs end with a slash.
	 */
	public function test_remove_shared_site(): void {
		update_option(
			'onepress_test_shared_sites',
			[
				[ 'url' => 'https://brand-one.example/' ],
				[ 'url' => 'https://brand-two.example' ],
			]
		);

		$this->assertFalse( $this->connection->remove_shared_site( 'https://unknown.example' ) );
		$this->assertTrue( $this->connection->remove_shared_site( 'https://brand-one.example' ) );
		$this->assertSame( [ [ 'url' => 'https://brand-two.example' ] ], get_option( 'onepress_test_shared_sites' ) );
	}

	/**
	 * Sanitizing drops incomplete entries, removes the trailing slash and fills in missing IDs.
	 */
	public function test_sanitize_shared_sites(): void {
		$this->assertSame( [], $this->connection->sanitize_shared_sites( 'not-an-array' ) );

		$sanitized = $this->connection->sanitize_shared_sites(
			[
				'not-an-array',
				[ 'url' => 'https://nameless.example' ],
				[ 'name' => 'URL-less' ],
				[
					'name'    => ' Brand <b>One</b> ',
					'url'     => 'https://brand-one.example/',
					'logo_id' => '5',
					'api_key' => 'key',
				],
			]
		);

		$this->assertCount( 1, $sanitized );
		$this->assertTrue( wp_is_uuid( $sanitized[0]['id'], 4 ) );
		$this->assertSame( 'Brand One', $sanitized[0]['name'] );
		$this->assertSame( 'https://brand-one.example', $sanitized[0]['url'] );
		$this->assertSame( 5, $sanitized[0]['logo_id'] );
		$this->assertSame( 'key', $sanitized[0]['api_key'] );
	}

	/**
	 * The governing site's URL is stored without a trailing slash.
	 */
	public function test_parent_site_url(): void {
		$this->assertNull( $this->connection->get_parent_site_url() );

		$this->assertTrue( $this->connection->set_parent_site_url( 'https://governing.example/' ) );
		$this->assertSame( 'https://governing.example', $this->connection->get_parent_site_url() );
	}

	/**
	 * Two plugins' connections never share state.
	 */
	public function test_connections_with_other_options_are_independent(): void {
		$other = self::make_connection( 'onepress_other_' );

		update_option( 'onepress_test_site_type', 'governing-site' );
		$this->connection->set_parent_site_url( 'https://governing.example' );

		$this->assertNull( $other->get_site_type() );
		$this->assertNull( $other->get_parent_site_url() );
		$this->assertNotSame( $this->connection->get_api_key(), $other->get_api_key() );
	}
}
