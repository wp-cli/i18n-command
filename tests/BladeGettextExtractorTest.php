<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\BladeCodeExtractor;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class BladeGettextExtractorTest extends TestCase {

	/**
	 * Helper to extract translations from a Blade string.
	 *
	 * @param string $blade  Blade template content.
	 * @param string $domain Text domain.
	 * @return Translations
	 */
	private function extract( $blade, $domain = 'foo-theme' ) {
		$translations = Translations::create();
		$translations->setDomain( $domain );

		$options = array_merge(
			BladeCodeExtractor::$options,
			[ 'file' => 'test.blade.php' ]
		);

		BladeCodeExtractor::fromString( $blade, $translations, $options );

		return $translations;
	}

	public function test_extracts_bound_prop_with_translation_function(): void {
		$translations = $this->extract(
			'<x-alert :message="__(\'Hello\', \'foo-theme\')" />'
		);

		$this->assertNotNull( $translations->find( null, 'Hello' ) );
	}

	public function test_extracts_multiple_bound_props(): void {
		$translations = $this->extract(
			'<x-no-results :title="__(\'Not found\', \'foo-theme\')" :subtitle="__(\'Try again\', \'foo-theme\')" />'
		);

		$this->assertNotNull( $translations->find( null, 'Not found' ) );
		$this->assertNotNull( $translations->find( null, 'Try again' ) );
	}

	public function test_extracts_bound_props_from_multiline_component_tag(): void {
		$blade = <<<'BLADE'
<x-no-results
    :title="__('Page not found', 'foo-theme')"
    :subtitle="esc_html__('Please try again', 'foo-theme')"
/>
BLADE;

		$translations = $this->extract( $blade );

		$this->assertNotNull( $translations->find( null, 'Page not found' ) );
		$this->assertNotNull( $translations->find( null, 'Please try again' ) );
	}

	public function test_extracts_bound_props_from_open_component_tag(): void {
		$blade = <<<'BLADE'
<x-alert :message="__('Warning message', 'foo-theme')">
    {!! __('Content inside', 'foo-theme') !!}
</x-alert>
BLADE;

		$translations = $this->extract( $blade );

		$this->assertNotNull( $translations->find( null, 'Warning message' ) );
		$this->assertNotNull( $translations->find( null, 'Content inside' ) );
	}

	public function test_ignores_static_props(): void {
		$translations = $this->extract(
			'<x-alert type="warning" :message="__(\'Hello\', \'foo-theme\')" />'
		);

		$this->assertNotNull( $translations->find( null, 'Hello' ) );
		$this->assertNull( $translations->find( null, 'warning' ) );
	}

	public function test_does_not_match_non_component_html(): void {
		$translations = $this->extract(
			'<a href="https://example.com">{{ __(\'Link text\', \'foo-theme\') }}</a>'
		);

		$this->assertNotNull( $translations->find( null, 'Link text' ) );
		// Only 1 translation should exist.
		$this->assertCount( 1, $translations );
	}

	public function test_extracts_context_function_in_prop(): void {
		$translations = $this->extract(
			'<x-button :label="_x(\'Read\', \'verb\', \'foo-theme\')" />'
		);

		$translation = $translations->find( 'verb', 'Read' );
		$this->assertNotNull( $translation );
	}

	public function test_extracts_esc_functions_in_props(): void {
		$blade = <<<'BLADE'
<x-field
    :label="esc_html__('Username', 'foo-theme')"
    :placeholder="esc_attr__('Enter username', 'foo-theme')"
/>
BLADE;

		$translations = $this->extract( $blade );

		$this->assertNotNull( $translations->find( null, 'Username' ) );
		$this->assertNotNull( $translations->find( null, 'Enter username' ) );
	}

	public function test_extracts_single_quoted_bound_props(): void {
		$translations = $this->extract(
			"<x-alert :message='__(\"Single quoted\", \"foo-theme\")' />"
		);

		$this->assertNotNull( $translations->find( null, 'Single quoted' ) );
	}

	public function test_existing_blade_extraction_still_works(): void {
		$blade = <<<'BLADE'
@php
    __('PHP block string', 'foo-theme');
@endphp
{{ __('Echo string', 'foo-theme') }}
{!! __('Raw string', 'foo-theme') !!}
@php(__('Directive string', 'foo-theme'))
BLADE;

		$translations = $this->extract( $blade );

		$this->assertNotNull( $translations->find( null, 'PHP block string' ) );
		$this->assertNotNull( $translations->find( null, 'Echo string' ) );
		$this->assertNotNull( $translations->find( null, 'Raw string' ) );
		$this->assertNotNull( $translations->find( null, 'Directive string' ) );
	}

	public function test_preserves_line_numbers_for_component_props(): void {
		$blade = <<<'BLADE'
<div>
    <p>{{ __('Line two', 'foo-theme') }}</p>
    <x-alert
        :title="__('Line four', 'foo-theme')"
        :subtitle="__('Line five', 'foo-theme')"
    />
</div>
BLADE;

		$translations = Translations::create( 'foo-theme' );
		BladeCodeExtractor::fromString(
			$blade,
			$translations,
			[
				'file'          => 'test.blade.php',
				'addReferences' => true,
			]
		);

		$title    = $translations->find( null, 'Line four' );
		$subtitle = $translations->find( null, 'Line five' );

		$this->assertNotNull( $title );
		$this->assertNotNull( $subtitle );
		$this->assertSame( [ [ 'test.blade.php', 4 ] ], Translations::getReferenceList( $title ) );
		$this->assertSame( [ [ 'test.blade.php', 5 ] ], Translations::getReferenceList( $subtitle ) );
	}

	public function test_ignores_components_inside_blade_comments(): void {
		$blade = <<<'BLADE'
{{--
<x-alert :message="__('Commented out', 'foo-theme')" />
--}}
<x-alert :message="__('Visible', 'foo-theme')" />
BLADE;

		$translations = Translations::create( 'foo-theme' );
		BladeCodeExtractor::fromString(
			$blade,
			$translations,
			[
				'file'          => 'test.blade.php',
				'addReferences' => true,
			]
		);

		$this->assertNull( $translations->find( null, 'Commented out' ) );
		$visible = $translations->find( null, 'Visible' );
		$this->assertNotNull( $visible );
		$this->assertSame( [ [ 'test.blade.php', 4 ] ], Translations::getReferenceList( $visible ) );
	}

	public function test_ignores_escaped_double_colon_props_and_non_component_x_tags(): void {
		$blade = <<<'BLADE'
<x-alert ::title="__('Escaped Alpine prop', 'foo-theme')" :message="__('Real prop', 'foo-theme')" />
<xmp :label="__('Not a component', 'foo-theme')"></xmp>
BLADE;

		$translations = $this->extract( $blade );

		$this->assertNull( $translations->find( null, 'Escaped Alpine prop' ) );
		$this->assertNull( $translations->find( null, 'Not a component' ) );
		$this->assertNotNull( $translations->find( null, 'Real prop' ) );
	}
}
