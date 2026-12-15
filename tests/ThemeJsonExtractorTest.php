<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\JsonSchemaExtractor;
use WP_CLI\I18n\ThemeJsonExtractor;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class ThemeJsonExtractorTest extends TestCase {
	/**
	 * @var array<string, mixed>
	 */
	private $default_options = [
		'schema'         => '',
		'schemaFallback' => JsonSchemaExtractor::THEME_JSON_FALLBACK,
		'file'           => 'theme.json',
		'addReferences'  => true,
	];

	public function test_extracts_font_on_off_string_with_name_and_font_face(): void {
		$json = (string) json_encode(
			[
				'version'  => 3,
				'settings' => [
					'typography' => [
						'fontFamilies' => [
							[
								'name'       => 'DM Sans',
								'slug'       => 'dm-sans',
								'fontFamily' => '"DM Sans", sans-serif',
								'fontFace'   => [
									[
										'fontFamily' => 'DM Sans',
										'src'        => [ 'file:./assets/fonts/dm-sans.woff2' ],
									],
								],
							],
						],
					],
				],
			]
		);

		$translations = Translations::create();
		ThemeJsonExtractor::fromString( $json, $translations, $this->default_options );

		$on_off = $translations->find( 'DM Sans font: on or off', 'on' );
		$this->assertNotNull( $on_off );
		$this->assertSame(
			[ "translators: If there are characters in your language that are not supported by DM Sans, translate this to 'off'. Do not translate into your own language." ],
			$on_off->getExtractedComments()->toArray()
		);
		$this->assertSame( [ [ 'theme.json', null ] ], Translations::getReferenceList( $on_off ) );

		$name_entry = $translations->find( 'Font family name', 'DM Sans' );
		$this->assertNotNull( $name_entry );
	}

	public function test_falls_back_to_slug_when_name_is_omitted_or_empty(): void {
		$json = (string) json_encode(
			[
				'version'  => 3,
				'settings' => [
					'typography' => [
						'fontFamilies' => [
							[
								'slug'       => 'fira-code',
								'fontFamily' => '"Fira Code", monospace',
								'fontFace'   => [
									[
										'fontFamily' => 'Fira Code',
										'src'        => [ 'file:./assets/fonts/fira-code.woff2' ],
									],
								],
							],
							[
								'name'       => '',
								'slug'       => 'inter',
								'fontFamily' => 'Inter, sans-serif',
								'fontFace'   => [
									[
										'fontFamily' => 'Inter',
										'src'        => [ 'file:./assets/fonts/inter.woff2' ],
									],
								],
							],
						],
					],
				],
			]
		);

		$translations = Translations::create();
		ThemeJsonExtractor::fromString( $json, $translations, $this->default_options );

		$this->assertNotNull( $translations->find( 'fira-code font: on or off', 'on' ) );
		$this->assertNotNull( $translations->find( 'inter font: on or off', 'on' ) );
	}

	public function test_skips_system_font_stacks_without_non_empty_font_face(): void {
		$json = (string) json_encode(
			[
				'version'  => 3,
				'settings' => [
					'typography' => [
						'fontFamilies' => [
							[
								'name'       => 'System Sans',
								'slug'       => 'system-sans',
								'fontFamily' => '-apple-system, BlinkMacSystemFont, sans-serif',
							],
							[
								'name'       => 'System Serif',
								'slug'       => 'system-serif',
								'fontFamily' => 'Georgia, serif',
								'fontFace'   => [],
							],
						],
					],
				],
			]
		);

		$translations = Translations::create();
		ThemeJsonExtractor::fromString( $json, $translations, $this->default_options );

		$this->assertNull( $translations->find( 'System Sans font: on or off', 'on' ) );
		$this->assertNull( $translations->find( 'System Serif font: on or off', 'on' ) );
		$this->assertNotNull( $translations->find( 'Font family name', 'System Sans' ) );
		$this->assertNotNull( $translations->find( 'Font family name', 'System Serif' ) );
	}

	public function test_extracts_block_level_font_families_with_font_face(): void {
		$json = (string) json_encode(
			[
				'version'  => 3,
				'settings' => [
					'blocks' => [
						'core/heading' => [
							'typography' => [
								'fontFamilies' => [
									[
										'name'       => 'Playfair Display',
										'slug'       => 'playfair-display',
										'fontFamily' => '"Playfair Display", serif',
										'fontFace'   => [
											[
												'fontFamily' => 'Playfair Display',
												'src' => [ 'file:./assets/fonts/playfair.woff2' ],
											],
										],
									],
									[
										'name'       => 'Heading System',
										'slug'       => 'heading-system',
										'fontFamily' => 'serif',
									],
								],
							],
						],
					],
				],
			]
		);

		$translations = Translations::create();
		ThemeJsonExtractor::fromString( $json, $translations, $this->default_options );

		$this->assertNotNull( $translations->find( 'Playfair Display font: on or off', 'on' ) );
		$this->assertNull( $translations->find( 'Heading System font: on or off', 'on' ) );
	}

	public function test_deduplicates_comments_and_respects_add_references(): void {
		$json = (string) json_encode(
			[
				'version'  => 3,
				'settings' => [
					'typography' => [
						'fontFamilies' => [
							[
								'name'     => 'DM Sans',
								'slug'     => 'dm-sans',
								'fontFace' => [
									[
										'fontFamily' => 'DM Sans',
										'src'        => [ 'file:./assets/fonts/dm-sans.woff2' ],
									],
								],
							],
						],
					],
				],
			]
		);

		$translations = Translations::create();
		ThemeJsonExtractor::fromString( $json, $translations, $this->default_options );
		ThemeJsonExtractor::fromString(
			$json,
			$translations,
			array_merge(
				$this->default_options,
				[ 'file' => 'styles/variation.json' ]
			)
		);

		$on_off = $translations->find( 'DM Sans font: on or off', 'on' );
		$this->assertNotNull( $on_off );
		$this->assertCount( 1, $on_off->getExtractedComments()->toArray() );
		$this->assertSame(
			[
				[ 'theme.json', null ],
				[ 'styles/variation.json', null ],
			],
			Translations::getReferenceList( $on_off )
		);

		$no_ref_translations = Translations::create();
		ThemeJsonExtractor::fromString(
			$json,
			$no_ref_translations,
			array_merge(
				$this->default_options,
				[ 'addReferences' => false ]
			)
		);

		$no_ref_on_off = $no_ref_translations->find( 'DM Sans font: on or off', 'on' );
		$this->assertNotNull( $no_ref_on_off );
		$this->assertSame( [], Translations::getReferenceList( $no_ref_on_off ) );
	}

	public function test_handles_invalid_json_cleanly(): void {
		$translations = Translations::create();
		ThemeJsonExtractor::fromString( '{invalid json', $translations, $this->default_options );

		$this->assertCount( 0, $translations );
	}
}
