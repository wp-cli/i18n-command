<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\FileDataExtractor;
use WP_CLI\Tests\TestCase;

class FileDataExtractorTest extends TestCase {
	public function test_extracts_headers_with_line_numbers(): void {
		$text = <<<'TEXT'
<?php
/**
 * Plugin Name: My Plugin
 * Description: A test plugin
 * Version: 1.0.0
 */
TEXT;

		$headers = FileDataExtractor::get_file_data_from_string(
			$text,
			[
				'Plugin Name' => 'Plugin Name',
				'Description' => 'Description',
				'Version'     => 'Version',
			]
		);

		$this->assertIsArray( $headers['Plugin Name'] );
		$this->assertEquals( 'My Plugin', $headers['Plugin Name']['value'] );
		$this->assertEquals( 3, $headers['Plugin Name']['line'] );

		$this->assertIsArray( $headers['Description'] );
		$this->assertEquals( 'A test plugin', $headers['Description']['value'] );
		$this->assertEquals( 4, $headers['Description']['line'] );

		$this->assertIsArray( $headers['Version'] );
		$this->assertEquals( '1.0.0', $headers['Version']['value'] );
		$this->assertEquals( 5, $headers['Version']['line'] );
	}

	public function test_line_numbers_with_different_line_endings(): void {
		// Test with different line positions
		$text = "<?php\n\n\n/**\n * Plugin Name: Test Plugin\n * Description: Description here\n */";

		$headers = FileDataExtractor::get_file_data_from_string(
			$text,
			[
				'Plugin Name' => 'Plugin Name',
				'Description' => 'Description',
			]
		);

		$this->assertEquals( 'Test Plugin', $headers['Plugin Name']['value'] );
		$this->assertEquals( 5, $headers['Plugin Name']['line'] );

		$this->assertEquals( 'Description here', $headers['Description']['value'] );
		$this->assertEquals( 6, $headers['Description']['line'] );
	}

	public function test_empty_headers_with_line_numbers(): void {
		$text = '<?php // No headers here';

		$headers = FileDataExtractor::get_file_data_from_string(
			$text,
			[
				'Plugin Name' => 'Plugin Name',
			]
		);

		$this->assertIsArray( $headers['Plugin Name'] );
		$this->assertEquals( '', $headers['Plugin Name']['value'] );
		$this->assertEquals( 0, $headers['Plugin Name']['line'] );
	}

	public function test_theme_headers_with_line_numbers(): void {
		$text = <<<'TEXT'
/*
Theme Name: My Theme
Description: A beautiful theme
Author: John Doe
Version: 2.0.0
*/
TEXT;

		$headers = FileDataExtractor::get_file_data_from_string(
			$text,
			[
				'Theme Name'  => 'Theme Name',
				'Description' => 'Description',
				'Author'      => 'Author',
				'Version'     => 'Version',
			]
		);

		$this->assertEquals( 'My Theme', $headers['Theme Name']['value'] );
		$this->assertEquals( 2, $headers['Theme Name']['line'] );

		$this->assertEquals( 'A beautiful theme', $headers['Description']['value'] );
		$this->assertEquals( 3, $headers['Description']['line'] );

		$this->assertEquals( 'John Doe', $headers['Author']['value'] );
		$this->assertEquals( 4, $headers['Author']['line'] );

		$this->assertEquals( '2.0.0', $headers['Version']['value'] );
		$this->assertEquals( 5, $headers['Version']['line'] );
	}

	public function test_header_with_trailing_comment(): void {
		$text = <<<'TEXT'
<?php
/**
 * Plugin Name: My Plugin */
 */
TEXT;

		$headers = FileDataExtractor::get_file_data_from_string(
			$text,
			[
				'Plugin Name' => 'Plugin Name',
			]
		);

		$this->assertEquals( 'My Plugin', $headers['Plugin Name']['value'] );
		$this->assertEquals( 3, $headers['Plugin Name']['line'] );
	}

	public function test_crlf_line_endings_preserve_exact_line_numbers(): void {
		$tmp_file = tempnam( sys_get_temp_dir(), 'wp-cli-i18n-crlf-' );
		$this->assertIsString( $tmp_file );

		try {
			file_put_contents(
				$tmp_file,
				"<?php\r\n/**\r\n * Plugin Name: CRLF Plugin\r\n * Description: Windows endings\r\n * Version: 1.2.3\r\n */\r\n"
			);

			$headers = FileDataExtractor::get_file_data(
				$tmp_file,
				[
					'Plugin Name' => 'Plugin Name',
					'Description' => 'Description',
					'Version'     => 'Version',
				]
			);

			$this->assertSame( 'CRLF Plugin', $headers['Plugin Name']['value'] );
			$this->assertSame( 3, $headers['Plugin Name']['line'] );
			$this->assertSame( 'Windows endings', $headers['Description']['value'] );
			$this->assertSame( 4, $headers['Description']['line'] );
			$this->assertSame( '1.2.3', $headers['Version']['value'] );
			$this->assertSame( 5, $headers['Version']['line'] );
		} finally {
			unlink( $tmp_file );
		}
	}

	public function test_cr_only_line_endings_in_get_file_data_from_string(): void {
		$text = "<?php\r/*\rTemplate Name: Custom CR Template\r*/\r";

		$headers = FileDataExtractor::get_file_data_from_string(
			$text,
			[
				'Template Name' => 'Template Name',
			]
		);

		$this->assertSame( 'Custom CR Template', $headers['Template Name']['value'] );
		$this->assertSame( 3, $headers['Template Name']['line'] );
	}
}
