<?php

namespace WP_CLI\I18n\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use WP_CLI\Tests\TestCase;
use WP_CLI\Path;

require_once __DIR__ . '/includes/TestIterableCodeExtractor.php';

class IterableCodeExtractorTest extends TestCase {

	/** @var string A path files are located */
	private static $base;

	public function set_up() {
		parent::set_up();

		/**
		 * PHP5.4 cannot set property with __DIR__ constant.
		 */
		self::$base = Path::normalize( __DIR__ ) . '/data/';

		$property = new \ReflectionProperty( TestIterableCodeExtractor::class, 'dir' );
		if ( PHP_VERSION_ID < 80100 ) {
			// @phpstan-ignore method.deprecated
			$property->setAccessible( true );
		}
		$property->setValue( null, self::$base );
		if ( PHP_VERSION_ID < 80100 ) {
			// @phpstan-ignore method.deprecated
			$property->setAccessible( false );
		}
	}

	public function tear_down() {
		if ( file_exists( self::$base . '/symlinked' ) ) {
			unlink( self::$base . '/symlinked' );
		}

		parent::tear_down();
	}

	public function test_can_include_files(): void {
		$includes = [ 'foo-plugin', 'bar', 'baz/inc*.js' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, [], [ 'php', 'js' ] );
		$expected = self::$base . 'foo-plugin/foo-plugin.php';
		$this->assertContains( $expected, $result );
		$expected = self::$base . 'baz/includes/should_be_included.js';
		$this->assertContains( $expected, $result );
		$expected = 'hoge/should_NOT_be_included.js';
		$this->assertNotContains( $expected, $result );
	}

	public function test_can_include_empty_array(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [], [], [ 'php', 'js' ] );
		$expected_1 = self::$base . 'foo-plugin/foo-plugin.php';
		$expected_2 = self::$base . 'baz/includes/should_be_included.js';
		$this->assertContains( $expected_1, $result );
		$this->assertContains( $expected_2, $result );
	}

	public function test_can_include_wildcard(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ '*' ], [], [ 'php', 'js' ] );
		$expected_1 = self::$base . 'foo-plugin/foo-plugin.php';
		$expected_2 = self::$base . 'baz/includes/should_be_included.js';
		$this->assertContains( $expected_1, $result );
		$this->assertContains( $expected_2, $result );
	}

	public function test_can_include_subdirectories(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ 'foo/bar/*' ], [], [ 'php', 'js' ] );
		$expected_1 = self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php';
		$expected_2 = self::$base . 'foo/bar/foofoo/included.js';
		$this->assertContains( $expected_1, $result );
		$this->assertContains( $expected_2, $result );
	}

	public function test_can_include_only_php(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ 'foo/bar/*' ], [], [ 'php' ] );
		$expected_1 = self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php';
		$expected_2 = self::$base . 'foo/bar/foofoo/ignored.js';
		$this->assertContains( $expected_1, $result );
		$this->assertNotContains( $expected_2, $result );
	}

	public function test_can_exclude_override_wildcard(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ 'foo/bar/*' ], [ 'foo/bar/excluded/*' ], [ 'php' ] );
		$expected_1 = self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php';
		$expected_2 = self::$base . 'foo/bar/excluded/excluded.js';
		$this->assertContains( $expected_1, $result );
		$this->assertNotContains( $expected_2, $result );
	}

	public function test_can_exclude_override_matching_directory(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ 'foo/bar/*' ], [ 'foo/bar/excluded/*' ], [ 'php' ] );
		$expected_1 = self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php';
		$expected_2 = self::$base . 'foo/bar/excluded/excluded.js';
		$this->assertContains( $expected_1, $result );
		$this->assertNotContains( $expected_2, $result );
	}

	public function test_can_not_exclude_partially_directory(): void {
		$result     = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ 'foo/bar/*' ], [ 'exc' ], [ 'js' ] );
		$expected_1 = self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php';
		$expected_2 = self::$base . 'foo/bar/excluded/ignored.js';
		$this->assertNotContains( $expected_1, $result );
		$this->assertContains( $expected_2, $result );
	}

	public function test_can_exclude_by_wildcard(): void {
		$result = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [], [ '*' ], [ 'php', 'js' ] );
		$this->assertEmpty( $result );
	}

	public function test_can_exclude_files(): void {
		$excludes = [ 'hoge' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [], $excludes, [ 'php', 'js' ] );
		$expected = self::$base . 'hoge/should_NOT_be_included.js';
		$this->assertNotContains( $expected, $result );
	}

	public function test_can_override_exclude_by_include(): void {
		// Overrides include option
		$includes = [ 'excluded/ignored.js' ];
		$excludes = [ 'excluded/*.js' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = self::$base . 'foo/bar/excluded/ignored.js';
		$this->assertContains( $expected, $result );
	}

	public function test_can_return_all_directory_files_sorted(): void {
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, [ '*' ], [], [ 'php', 'blade.php', 'js' ] );
		$expected = array(
			self::$base . 'baz/includes/should_be_included.js',
			self::$base . 'foo-plugin/foo-plugin.php',
			self::$base . 'foo-theme/foo-theme-file.blade.php',
			self::$base . 'foo/bar/excluded/ignored.js',
			self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php',
			self::$base . 'foo/bar/foofoo/included.js',
			self::$base . 'foo/bar/foofoo/minified.min.js',
			self::$base . 'hoge/should_NOT_be_included.js',
			self::$base . 'vendor/vendor-file.php',
			self::$base . 'vendor/vendor1/vendor1-file.php',
		);
		$this->assertEquals( $expected, $result );
	}

	public function test_can_include_file_in_excluded_folder(): void {
		$includes = [ 'vendor/vendor-file.php' ];
		$excludes = [ 'vendor' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = self::$base . 'vendor/vendor-file.php';
		$this->assertContains( $expected, $result );
	}

	public function test_can_include_folder_in_excluded_folder(): void {
		$includes = [ 'vendor/vendor1' ];
		$excludes = [ 'vendor' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = self::$base . 'vendor/vendor1/vendor1-file.php';
		$this->assertContains( $expected, $result );
	}

	public function test_can_include_file_in_excluded_folder_with_leading_slash(): void {
		$includes = [ '/vendor/vendor-file.php' ];
		$excludes = [ 'vendor' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = self::$base . 'vendor/vendor-file.php';
		$this->assertContains( $expected, $result );
	}

	public function test_can_include_file_in_excluded_folder_by_wildcard(): void {
		$includes = [ 'vendor/**' ];
		$excludes = [ 'vendor' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = self::$base . 'vendor/vendor-file.php';
		$this->assertContains( $expected, $result );
	}

	public function test_exclude_not_included_files(): void {
		$includes = [ 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, [], [ 'php', 'js' ] );
		$expected = array(
			self::$base . 'foo/bar/foo/bar/foo/bar/deep_directory_also_included.php',
		);
		$this->assertEquals( $expected, $result );
	}

	public function test_wildcard_exclude(): void {
		$includes = [ 'foofoo/*' ];
		$excludes = [ '*.min.js' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = array(
			self::$base . 'foo/bar/foofoo/included.js',
		);
		$this->assertEquals( $expected, $result );
	}

	public function test_identical_include_exclude(): void {
		$includes = [ '*.min.js' ];
		$excludes = [ '*.min.js' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'php', 'js' ] );
		$expected = array();
		$this->assertEquals( $expected, $result );
	}

	public function test_can_include_file_in_symlinked_folder(): void {
		symlink( self::$base . '/baz', self::$base . '/symlinked' );
		$includes = [ 'symlinked/includes/should_be_included.js' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, [], [ 'php', 'js' ] );
		$expected = self::$base . 'symlinked/includes/should_be_included.js';
		$this->assertContains( $expected, $result );
	}

	public function test_picks_highest_specificity_matcher_regardless_of_order(): void {
		// Broader include listed before a more specific include should still beat an intermediate exclude.
		$includes = [ 'foo/*', 'foo/bar/excluded/ignored.js' ];
		$excludes = [ 'foo/bar/excluded/*' ];
		$result   = TestIterableCodeExtractor::getFilesFromDirectory( self::$base, $includes, $excludes, [ 'js' ] );
		$expected = self::$base . 'foo/bar/excluded/ignored.js';
		$this->assertContains( $expected, $result );
	}

	public function test_strip_base_dir_only_strips_leading_prefix(): void {
		$tmp_dir = Path::normalize( sys_get_temp_dir() ) . '/' . uniqid( 'wp-cli-prefix-', true );
		$nested  = $tmp_dir . '/patterns';
		mkdir( $nested, 0777, true );
		file_put_contents( $nested . '/hero.php', "<?php\n/**\n * Title: Hero\n * Description: Hero desc\n */\n" );

		try {
			$translations = \WP_CLI\I18n\Translations::create();
			TestIterableCodeExtractor::fromDirectory(
				$tmp_dir,
				$translations,
				[
					'wpExtractPatterns' => true,
					'extensions'        => [ 'php' ],
					'addReferences'     => false,
				]
			);

			$title = $translations->find( 'Pattern title', 'Hero' );
			$desc  = $translations->find( 'Pattern description', 'Hero desc' );
			$this->assertNotNull( $title );
			$this->assertNotNull( $desc );
			$this->assertSame( [], \WP_CLI\I18n\Translations::getReferenceList( $title ) );
			$this->assertSame( [], \WP_CLI\I18n\Translations::getReferenceList( $desc ) );

			// Also verify strip_base_dir does not strip repeated path segments inside subdirectories.
			$extractor = new class() {
				use \WP_CLI\I18n\IterableCodeExtractor;

				/**
				 * Exposes strip_base_dir() with a custom base directory.
				 *
				 * @param string $dir  Base directory.
				 * @param string $path File path.
				 * @return string
				 */
				public static function test_strip( $dir, $path ) {
					self::$dir = $dir;
					try {
						return self::strip_base_dir( $path );
					} finally {
						self::$dir = '';
					}
				}
			};
			$this->assertSame( '/web/app/plugins/foo.php', $extractor::test_strip( '/app', '/app/web/app/plugins/foo.php' ) );
			$this->assertSame( '/app-other/plugins/foo.php', $extractor::test_strip( '/app', '/app-other/plugins/foo.php' ) );
		} finally {
			unlink( $nested . '/hero.php' );
			rmdir( $nested );
			rmdir( $tmp_dir );
		}
	}

	/**
	 * IterableCodeExtractor::file_get_extension_multi is a private method.
	 *
	 * @param class-string $class_name  Class name.
	 * @param string       $method_name Method name.
	 * @return \ReflectionMethod
	 */
	protected static function get_method_as_public( $class_name, $method_name ) {
		$class  = new \ReflectionClass( $class_name );
		$method = $class->getMethod( $method_name );
		if ( PHP_VERSION_ID < 80100 ) {
			// @phpstan-ignore method.deprecated
			$method->setAccessible( true );
		}
		return $method;
	}

	/**
	 * @param \SplFileInfo $file File.
	 * @return mixed
	 */
	protected static function file_get_extension_multi_invoke( $file ) {
		$file_get_extension_multi_method = static::get_method_as_public( TestIterableCodeExtractor::class, 'file_get_extension_multi' );
		return $file_get_extension_multi_method->invokeArgs( null, [ $file ] );
	}

	/**
	 * @param \SplFileInfo   $file       File.
	 * @param array<string> $extensions File extensions to match.
	 * @return mixed
	 */
	protected static function file_has_file_extension_invoke( $file, $extensions ) {
		$file_get_extension_multi_method = static::get_method_as_public( TestIterableCodeExtractor::class, 'file_has_file_extension' );
		return $file_get_extension_multi_method->invokeArgs( null, [ $file, $extensions ] );
	}

	/**
	 * @dataProvider file_extension_extract_provider
	 *
	 * @param string $rel_input_file     Input file, relative to the data directory.
	 * @param string $expected_extension Expected file extension.
	 */
	#[DataProvider( 'file_extension_extract_provider' )] // phpcs:ignore PHPCompatibility.Attributes.NewAttributes.PHPUnitAttributeFound
	public function test_gets_file_extension_correctly( $rel_input_file, $expected_extension ): void {
		$this->assertEquals( static::file_get_extension_multi_invoke( new \SplFileObject( self::$base . $rel_input_file ) ), $expected_extension );
	}

	/**
	 * @return array<array{string, string}>
	 */
	public static function file_extension_extract_provider() {
		return [
			[ 'foo/bar/foofoo/included.js', 'js' ],
			[ 'foo-plugin/foo-plugin.php', 'php' ],
			[ 'foo-theme/foo-theme-file.blade.php', 'blade.php' ],
		];
	}

	/**
	 * @dataProvider file_extensions_matches_provider
	 *
	 * @param string        $rel_input_file      Input file, relative to the data directory.
	 * @param array<string> $matching_extensions File extensions to match.
	 * @param bool          $expected_result     Expected result.
	 */
	#[DataProvider( 'file_extensions_matches_provider' )] // phpcs:ignore PHPCompatibility.Attributes.NewAttributes.PHPUnitAttributeFound
	public function test_matches_file_extensions_correctly( $rel_input_file, $matching_extensions, $expected_result ): void {
		$this->assertEquals( static::file_has_file_extension_invoke( new \SplFileObject( self::$base . $rel_input_file ), $matching_extensions ), $expected_result );
	}

	/**
	 * @return array<array{string, array<string>, bool}>
	 */
	public static function file_extensions_matches_provider() {
		return [
			[ 'foo/bar/foofoo/included.js', [ 'js' ], true ],
			[ 'foo/bar/foofoo/included.js', [ 'js', 'php', 'blade.php' ], true ],
			[ 'foo/bar/foofoo/included.js', [ 'php' ], false ],
			[ 'foo/bar/foofoo/included.js', [ 'php', 'blade.php' ], false ],

			[ 'foo-plugin/foo-plugin.php', [ 'php', 'js' ], true ],
			[ 'foo-plugin/foo-plugin.php', [ 'php', 'blade.php' ], true ],
			[ 'foo-plugin/foo-plugin.php', [ 'blade.php', 'js' ], false ],
			[ 'foo-plugin/foo-plugin.php', [ 'js', 'blade.php' ], false ],

			[ 'foo-theme/foo-theme-file.blade.php', [ 'php', 'blade.php' ], true ],
			[ 'foo-theme/foo-theme-file.blade.php', [ 'blade.php' ], true ],
			// the last part of a multi file-extension must also match single file-extensions (e.g. `min.js` matches `js`)
			[ 'foo-theme/foo-theme-file.blade.php', [ 'js', 'php' ], true ],
			[ 'foo-theme/foo-theme-file.blade.php', [ 'js' ], false ],
			[ 'foo/bar/foofoo/minified.min.js', [ 'js', 'json', 'php' ], true ],
			[ 'foo/bar/foofoo/minified.min.js', [ 'json', 'php' ], false ],
		];
	}
}
