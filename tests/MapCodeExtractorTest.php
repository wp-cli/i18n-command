<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\MapCodeExtractor;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class MapCodeExtractorTest extends TestCase {

	public function test_scans_valid_sources_when_another_source_entry_is_unparsable(): void {
		$map = json_encode(
			[
				'version'        => 3,
				'sources'        => [ 'broken.ts', 'a.js', 'b.js' ],
				'sourcesContent' => [
					"const x: string = __( 'Broken TS', 'foo-plugin' );",
					"export default function a() { return __( 'From A', 'foo-plugin' ); }",
					"export default function b() { return __( 'From B', 'foo-plugin' ); }",
				],
			]
		);
		$this->assertIsString( $map );

		$translations = Translations::create( 'foo-plugin' );
		MapCodeExtractor::fromString(
			$map,
			$translations,
			[
				'file'          => 'build/bundle.js.map',
				'addReferences' => true,
			]
		);

		$this->assertCount( 2, $translations );
		$this->assertNotNull( $translations->find( null, 'From A' ) );
		$this->assertNotNull( $translations->find( null, 'From B' ) );
	}

	public function test_respects_disabled_comment_extraction(): void {
		$map = json_encode(
			[
				'version'        => 3,
				'sources'        => [ 'index.js' ],
				'sourcesContent' => [
					"/* translators: Should not be extracted */\n__( 'Hello', 'foo-plugin' );",
				],
			]
		);
		$this->assertIsString( $map );

		$translations = Translations::create( 'foo-plugin' );
		MapCodeExtractor::fromString(
			$map,
			$translations,
			[
				'file'            => 'build/index.js.map',
				'extractComments' => false,
			]
		);

		$translation = $translations->find( null, 'Hello' );
		$this->assertNotNull( $translation );
		$this->assertSame( [], $translation->getExtractedComments()->toArray() );
	}
}
