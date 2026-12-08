<?php

namespace WP_CLI\I18n;

use Exception;
use WP_CLI;

final class BladeCodeExtractor extends BladeGettextExtractor {
	use IterableCodeExtractor;

	/**
	 * @var array<mixed>
	 */
	public static $options = [
		'extractComments' => [ 'translators', 'Translators' ],
		'constants'       => [],
		'functions'       => [
			'__'              => 'text_domain',
			'esc_attr__'      => 'text_domain',
			'esc_html__'      => 'text_domain',
			'esc_xml__'       => 'text_domain',
			'_e'              => 'text_domain',
			'esc_attr_e'      => 'text_domain',
			'esc_html_e'      => 'text_domain',
			'esc_xml_e'       => 'text_domain',
			'_x'              => 'text_context_domain',
			'_ex'             => 'text_context_domain',
			'esc_attr_x'      => 'text_context_domain',
			'esc_html_x'      => 'text_context_domain',
			'esc_xml_x'       => 'text_context_domain',
			'_n'              => 'single_plural_number_domain',
			'_nx'             => 'single_plural_number_context_domain',
			'_n_noop'         => 'single_plural_domain',
			'_nx_noop'        => 'single_plural_context_domain',

			// Compat.
			'_'               => 'gettext', // Same as 'text_domain'.

			// Deprecated.
			'_c'              => 'text_domain',
			'_nc'             => 'single_plural_number_domain',
			'__ngettext'      => 'single_plural_number_domain',
			'__ngettext_noop' => 'single_plural_domain',
		],
	];

	/**
	 * Extracts translations from a Blade template.
	 *
	 * @param string       $text         The text to extract strings from.
	 * @param Translations $translations Translations instance.
	 * @param array<mixed> $options      Extraction options.
	 * @return void
	 */
	public static function fromString( $text, Translations $translations, array $options = [] ) {
		$file = isset( $options['file'] ) && is_scalar( $options['file'] ) ? (string) $options['file'] : '';
		WP_CLI::debug( "Parsing file {$file}", 'make-pot' );

		try {
			$scan_options = $options + self::$options;

			PhpCodeExtractor::scan( self::compileBladeToPhp( $text, $options ), $translations, $scan_options );

			$prop_php = self::extractComponentPropExpressions( $text );
			if ( '' !== $prop_php ) {
				PhpCodeExtractor::scan( $prop_php, $translations, $scan_options );
			}
		} catch ( Exception $exception ) {
			WP_CLI::debug(
				sprintf(
					'Could not parse file %1$s: %2$s',
					$file,
					$exception->getMessage()
				),
				'make-pot'
			);
		}
	}
}
