<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\JsCodeExtractor;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class JsFunctionsScannerTest extends TestCase {

	/**
	 * Helper to extract translations from JavaScript code.
	 *
	 * @param string       $code    JavaScript code.
	 * @param array<mixed> $options Extraction options.
	 * @return Translations
	 */
	private function extract( $code, array $options = [] ) {
		$translations = Translations::create();

		JsCodeExtractor::fromString( $code, $translations, $options + [ 'file' => 'test.js' ] );

		return $translations;
	}

	public function test_does_not_extract_anything_without_functions(): void {
		$translations = $this->extract(
			"__( 'Hello', 'foo-plugin' );",
			[ 'functions' => [] ]
		);

		$this->assertCount( 0, $translations );
	}

	public function test_ignores_comments_if_comment_extraction_is_disabled(): void {
		$translations = $this->extract(
			"// translators: A comment.\n__( 'Hello', 'foo-plugin' );",
			[ 'extractComments' => false ]
		);

		$translation = $translations->find( null, 'Hello' );
		$this->assertNotNull( $translation );
		$this->assertSame( [], $translation->getExtractedComments()->toArray() );
	}

	public function test_extracts_all_comments_with_empty_prefix(): void {
		$translations = $this->extract(
			"// Any comment.\n__( 'Hello', 'foo-plugin' );",
			[ 'extractComments' => '' ]
		);

		$translation = $translations->find( null, 'Hello' );
		$this->assertNotNull( $translation );
		$this->assertSame( [ 'Any comment.' ], $translation->getExtractedComments()->toArray() );
	}

	public function test_extracts_translator_comments_with_prefix(): void {
		$translations = $this->extract(
			"// translators: A comment.\n__( 'Hello', 'foo-plugin' );",
			[ 'extractComments' => [ 'translators', 'Translators' ] ]
		);

		$translation = $translations->find( null, 'Hello' );
		$this->assertNotNull( $translation );
		$this->assertSame( [ 'translators: A comment.' ], $translation->getExtractedComments()->toArray() );
	}

	public function test_extracts_calls_with_unicode_escaped_names(): void {
		$translations = $this->extract(
			"\\u005f\\u005f( 'Escaped', 'foo-plugin' );\n_\\u{78}( 'Braced', 'context', 'foo-plugin' );"
		);

		$this->assertNotNull( $translations->find( null, 'Escaped' ) );
		$this->assertNotNull( $translations->find( 'context', 'Braced' ) );
	}

	public function test_skips_code_with_unrelated_unicode_escapes(): void {
		$translations = $this->extract( "var s = '\\u005fa'; var t = '\\u00e9';" );

		$this->assertCount( 0, $translations );
	}

	public function test_extracts_webpack_mangled_calls_when_comment_extraction_is_disabled(): void {
		$translations = $this->extract(
			"// translators: Ignored comment.\nObject(u[/* __ */ \"a\"])( 'Mangled', 'foo-plugin' );",
			[ 'extractComments' => false ]
		);

		$translation = $translations->find( null, 'Mangled' );
		$this->assertNotNull( $translation );
		$this->assertSame( [], $translation->getExtractedComments()->toArray() );
	}

	public function test_continues_scanning_after_unparsable_eval_string(): void {
		$translations = $this->extract(
			"eval( 'return __( \"broken\" );' );\n__( 'After eval', 'foo-plugin' );"
		);

		$this->assertNotNull( $translations->find( null, 'After eval' ) );
	}
}
