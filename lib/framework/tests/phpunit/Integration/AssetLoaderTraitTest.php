<?php
/**
 * AssetLoaderTrait integration tests.
 *
 * @package rtCamp\OnePress\Framework\Tests\Integration
 */

declare( strict_types = 1 );

namespace rtCamp\OnePress\Framework\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use rtCamp\OnePress\Framework\AssetLoaderTrait;
use rtCamp\OnePress\Framework\Tests\TestCase;

/**
 * Test double for the asset loader trait.
 */
final class AssetLoaderTraitTestDouble {
	use AssetLoaderTrait;

	/**
	 * Sets the paths the trait reads.
	 *
	 * @param string $plugin_dir Plugin directory path, with a trailing slash.
	 * @param string $plugin_url Plugin URL, with a trailing slash.
	 */
	public function __construct( string $plugin_dir, string $plugin_url ) {
		$this->plugin_dir = $plugin_dir;
		$this->plugin_url = $plugin_url;
		$this->assets_dir = 'build';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_script_translation_domain(): string {
		return 'asset-loader-test';
	}

	/**
	 * Exposes `register_script()`.
	 *
	 * @param non-empty-string   $handle    Name of the script.
	 * @param string             $filename  Path of the script relative to the assets directory, excluding `.js`.
	 * @param non-empty-string[] $deps      Script dependencies.
	 * @param ?string            $ver       Script version.
	 * @param bool               $in_footer Whether to load the script before </body>.
	 */
	public function call_register_script( string $handle, string $filename, array $deps = [], ?string $ver = null, bool $in_footer = true ): bool {
		return $this->register_script( $handle, $filename, $deps, $ver, $in_footer );
	}

	/**
	 * Exposes `register_style()`.
	 *
	 * @param string   $handle   Name of the stylesheet.
	 * @param string   $filename Path of the stylesheet relative to the assets directory, excluding `.css`.
	 * @param string[] $deps     Stylesheet dependencies.
	 * @param ?string  $ver      Stylesheet version.
	 * @param string   $media    Media for which the stylesheet has been defined.
	 */
	public function call_register_style( string $handle, string $filename, array $deps = [], ?string $ver = null, string $media = 'all' ): bool {
		return $this->register_style( $handle, $filename, $deps, $ver, $media );
	}
}

/**
 * Class AssetLoaderTraitTest
 */
#[CoversClass( \rtCamp\OnePress\Framework\AssetLoaderTrait::class )]
final class AssetLoaderTraitTest extends TestCase {
	private const PLUGIN_URL = 'https://example.org/wp-content/plugins/asset-loader-test/';

	/**
	 * Temporary plugin directory holding the `build/` fixtures, with a trailing slash.
	 */
	private string $plugin_dir;

	/**
	 * The trait under test.
	 */
	private AssetLoaderTraitTestDouble $loader;

	/**
	 * {@inheritDoc}
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->plugin_dir = trailingslashit( get_temp_dir() ) . uniqid( 'asset-loader-trait-' ) . '/';
		wp_mkdir_p( $this->plugin_dir . 'build' );

		$this->loader = new AssetLoaderTraitTestDouble( $this->plugin_dir, self::PLUGIN_URL );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function tearDown(): void {
		// phpcs:disable WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Test fixtures.
		foreach ( glob( $this->plugin_dir . 'build/*' ) ?: [] as $file ) {
			unlink( $file );
		}
		rmdir( $this->plugin_dir . 'build' );
		rmdir( $this->plugin_dir );
		// phpcs:enable

		// The script and style registries are globals, so the next test starts with fresh ones.
		unset( $GLOBALS['wp_scripts'], $GLOBALS['wp_styles'] );

		parent::tearDown();
	}

	/**
	 * Tests that a script uses the asset file's dependencies and version, loads in the footer, and gets the plugin's
	 * translations.
	 */
	public function test_register_script_uses_asset_file(): void {
		$this->write_build_file( 'admin.asset.php', "<?php return [ 'dependencies' => [ 'wp-element' ], 'version' => 'abc123' ];" );

		$this->assertTrue( $this->loader->call_register_script( 'test-admin', 'admin' ) );

		$script = wp_scripts()->registered['test-admin'];
		$this->assertSame( self::PLUGIN_URL . 'build/admin.js', $script->src );
		$this->assertSame( [ 'wp-element', 'wp-i18n' ], $script->deps );
		$this->assertSame( 'abc123', $script->ver );
		$this->assertSame( 1, wp_scripts()->get_data( 'test-admin', 'group' ) );
		$this->assertSame( 'asset-loader-test', $script->textdomain );
		$this->assertSame( $this->plugin_dir . 'languages', $script->translations_path );
	}

	/**
	 * Tests that nothing is registered when the asset file is missing or does not return an array.
	 */
	public function test_register_script_returns_false_without_valid_asset_file(): void {
		$this->assertFalse( $this->loader->call_register_script( 'test-missing', 'missing' ) );
		$this->assertFalse( wp_script_is( 'test-missing', 'registered' ) );

		$this->write_build_file( 'invalid.asset.php', "<?php return 'not an array';" );

		$this->assertFalse( $this->loader->call_register_script( 'test-invalid', 'invalid' ) );
		$this->assertFalse( wp_script_is( 'test-invalid', 'registered' ) );
	}

	/**
	 * Tests that a stylesheet is versioned by its modified time.
	 */
	public function test_register_style_uses_file_time(): void {
		$stylesheet = $this->write_build_file( 'admin.css', 'body {}' );

		$this->assertTrue( $this->loader->call_register_style( 'test-admin', 'admin' ) );

		$style = wp_styles()->registered['test-admin'];
		$this->assertSame( self::PLUGIN_URL . 'build/admin.css', $style->src );
		$this->assertSame( [], $style->deps );
		$this->assertSame( (string) filemtime( $stylesheet ), $style->ver );
		$this->assertSame( 'all', $style->args );
	}

	/**
	 * Tests that nothing is registered when the stylesheet is missing.
	 */
	public function test_register_style_returns_false_without_stylesheet(): void {
		$this->assertFalse( $this->loader->call_register_style( 'test-missing', 'missing' ) );
		$this->assertFalse( wp_style_is( 'test-missing', 'registered' ) );
	}

	/**
	 * Writes a file into the temporary `build/` directory.
	 *
	 * @param string $name     File name.
	 * @param string $contents File contents.
	 *
	 * @return string The file's path.
	 */
	private function write_build_file( string $name, string $contents ): string {
		$path = $this->plugin_dir . 'build/' . $name;
		file_put_contents( $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.

		return $path;
	}
}
