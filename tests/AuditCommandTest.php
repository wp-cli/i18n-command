<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\AuditCommand;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class AuditCommandTest extends TestCase {

	/**
	 * @var string
	 */
	private $dir;

	public function set_up() {
		parent::set_up();

		$this->dir = sys_get_temp_dir() . '/' . uniqid( 'wp-cli-i18n-audit-test-', true );
		mkdir( $this->dir );
	}

	public function tear_down() {
		$this->remove_directory( $this->dir );

		parent::tear_down();
	}

	/**
	 * Recursively removes a directory.
	 *
	 * @param string $dir Directory path.
	 */
	private function remove_directory( $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$items = scandir( $dir );
		if ( false === $items ) {
			return;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$path = $dir . '/' . $item;
			if ( is_dir( $path ) ) {
				$this->remove_directory( $path );
			} else {
				unlink( $path );
			}
		}

		rmdir( $dir );
	}

	/**
	 * Runs AuditCommand and returns its captured output.
	 *
	 * @param array<string>        $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return string
	 */
	private function run_audit( array $args, array $assoc_args ): string {
		$command = new AuditCommand();
		ob_start();
		try {
			$command( $args, $assoc_args );
		} finally {
			$output = (string) ob_get_clean();
		}

		return $output;
	}

	public function test_exclude_preserves_default_exclusions_and_unslashes_paths(): void {
		mkdir( $this->dir . '/vendor' );
		mkdir( $this->dir . '/ignored' );

		file_put_contents(
			$this->dir . '/foo-plugin.php',
			"<?php\n/**\n * Plugin Name: Foo Plugin\n * Text Domain: foo-plugin\n */\n__( 'Valid string', 'foo-plugin' );\n"
		);
		file_put_contents(
			$this->dir . '/vendor/lib.php',
			"<?php\n__( 'Vendor %s', 'foo-plugin' );\n"
		);
		file_put_contents(
			$this->dir . '/ignored/skipped.php',
			"<?php\n__( 'Ignored %s', 'foo-plugin' );\n"
		);

		$output  = $this->run_audit(
			[ $this->dir ],
			[
				'exclude' => '/ignored/',
				'format'  => 'json',
			]
		);
		$decoded = json_decode( trim( $output ), true );
		$this->assertSame( [], $decoded );
	}

	public function test_include_unslashes_paths_and_limits_scanned_files(): void {
		mkdir( $this->dir . '/included' );
		mkdir( $this->dir . '/other' );

		file_put_contents(
			$this->dir . '/foo-plugin.php',
			"<?php\n/**\n * Plugin Name: Foo Plugin\n * Text Domain: foo-plugin\n */\n"
		);
		file_put_contents(
			$this->dir . '/included/file.php',
			"<?php\n__( 'Included %s', 'foo-plugin' );\n"
		);
		file_put_contents(
			$this->dir . '/other/file.php',
			"<?php\n__( 'Other %s', 'foo-plugin' );\n"
		);

		$output  = $this->run_audit(
			[ $this->dir ],
			[
				'include' => '/included/',
				'format'  => 'json',
			]
		);
		$decoded = json_decode( trim( $output ), true );
		$this->assertIsArray( $decoded );
		$this->assertCount( 1, $decoded );
		$this->assertIsArray( $decoded[0] );
		$this->assertSame( 'included/file.php', $decoded[0]['file'] );
	}

	public function test_nested_theme_detection_sets_stylesheet_path(): void {
		mkdir( $this->dir . '/theme-a' );
		file_put_contents(
			$this->dir . '/theme-a/style.css',
			"/*\nTheme Name: Theme A\nText Domain: theme-a\n*/\n"
		);
		file_put_contents(
			$this->dir . '/theme-a/index.php',
			"<?php\n__( 'Hello %s', 'theme-a' );\n"
		);

		$output  = $this->run_audit(
			[ $this->dir ],
			[ 'format' => 'json' ]
		);
		$decoded = json_decode( trim( $output ), true );
		$this->assertIsArray( $decoded );
		$this->assertCount( 1, $decoded );
		$this->assertIsArray( $decoded[0] );
		$this->assertSame( 'theme-a/index.php', $decoded[0]['file'] );
	}

	public function test_json_format_outputs_empty_array_when_no_issues(): void {
		file_put_contents(
			$this->dir . '/foo-plugin.php',
			"<?php\n/**\n * Plugin Name: Foo Plugin\n * Text Domain: foo-plugin\n */\n__( 'Hello World', 'foo-plugin' );\n"
		);

		$output = $this->run_audit(
			[ $this->dir ],
			[ 'format' => 'json' ]
		);

		$this->assertSame( '[]', trim( $output ) );
	}

	public function test_github_actions_format_escapes_multiline_messages(): void {
		file_put_contents(
			$this->dir . '/foo-plugin.php',
			"<?php\n/**\n * Plugin Name: Foo Plugin\n * Text Domain: foo-plugin\n */\n/* translators: First comment */\n__( 'Hello World', 'foo-plugin' );\n/* translators: Second comment */\n__( 'Hello World', 'foo-plugin' );\n"
		);

		$output = $this->run_audit(
			[ $this->dir ],
			[ 'format' => 'github-actions' ]
		);

		$lines = array_values( array_filter( explode( "\n", $output ) ) );
		$this->assertCount( 1, $lines );
		$this->assertStringStartsWith( '::warning file=foo-plugin.php,line=7::', $lines[0] );
		$this->assertStringContainsString( '%0Atranslators: First comment%0Atranslators: Second comment', $lines[0] );
	}

	public function test_collect_audit_issues_does_not_drop_zero_comment(): void {
		$translations = Translations::create( 'foo-plugin' );
		$translation  = $translations->insert( null, 'Hello' );
		$translation->getReferences()->add( 'foo-plugin.php', 10 );
		$translation->getExtractedComments()->add( '0' );
		$translation->getExtractedComments()->add( 'translators: Second' );

		$command = new class() extends AuditCommand {
			/**
			 * Exposes collect_audit_issues() for unit testing.
			 *
			 * @param Translations $translations Translations object.
			 * @return array<int, array<string, mixed>>
			 */
			public function collect( Translations $translations ) {
				return $this->collect_audit_issues( $translations );
			}
		};

		$issues = $command->collect( $translations );
		$this->assertCount( 1, $issues );
		$this->assertSame( 'multiple-translator-comments', $issues[0]['code'] );
	}

	public function test_include_and_exclude_preserve_zero_path(): void {
		mkdir( $this->dir . '/0' );
		mkdir( $this->dir . '/other' );

		file_put_contents(
			$this->dir . '/foo-plugin.php',
			"<?php\n/**\n * Plugin Name: Foo Plugin\n * Text Domain: foo-plugin\n */\n"
		);
		file_put_contents(
			$this->dir . '/0/zero.php',
			"<?php\n__( 'Zero %s', 'foo-plugin' );\n"
		);
		file_put_contents(
			$this->dir . '/other/other.php',
			"<?php\n__( 'Other %s', 'foo-plugin' );\n"
		);

		$included_output = $this->run_audit(
			[ $this->dir ],
			[
				'include' => '0',
				'format'  => 'json',
			]
		);
		$included        = json_decode( trim( $included_output ), true );
		$this->assertIsArray( $included );
		$this->assertCount( 1, $included );
		$this->assertIsArray( $included[0] );
		$this->assertSame( '0/zero.php', $included[0]['file'] );

		$excluded_output = $this->run_audit(
			[ $this->dir ],
			[
				'exclude' => '0',
				'format'  => 'json',
			]
		);
		$excluded        = json_decode( trim( $excluded_output ), true );
		$this->assertIsArray( $excluded );
		$this->assertCount( 1, $excluded );
		$this->assertIsArray( $excluded[0] );
		$this->assertSame( 'other/other.php', $excluded[0]['file'] );
	}

	public function test_explicit_exclude_not_shadowed_by_default_exclude(): void {
		mkdir( $this->dir . '/vendor' );

		file_put_contents(
			$this->dir . '/foo-plugin.php',
			"<?php\n/**\n * Plugin Name: Foo Plugin\n * Text Domain: foo-plugin\n */\n"
		);
		file_put_contents(
			$this->dir . '/vendor/lib.php',
			"<?php\n__( 'Vendor %s', 'foo-plugin' );\n"
		);

		$output  = $this->run_audit(
			[ $this->dir ],
			[
				'include' => 'vendor/lib.php',
				'exclude' => 'vendor/lib.php',
				'format'  => 'json',
			]
		);
		$decoded = json_decode( trim( $output ), true );
		$this->assertSame( [], $decoded );
	}
}
