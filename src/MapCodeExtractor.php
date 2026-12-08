<?php

namespace WP_CLI\I18n;

use Peast\Syntax\Exception as PeastException;
use WP_CLI;

final class MapCodeExtractor {
	use IterableCodeExtractor;

	/**
	 * @var array<mixed>
	 */
	public static $options = [
		'extractComments' => [ 'translators', 'Translators' ],
		'constants'       => [],
		'functions'       => [
			'__'  => 'text_domain',
			'_x'  => 'text_context_domain',
			'_n'  => 'single_plural_number_domain',
			'_nx' => 'single_plural_number_context_domain',
		],
	];

	/**
	 * Extracts translations from the sources embedded in a JavaScript source map.
	 *
	 * @param string       $text         The source map contents.
	 * @param Translations $translations Translations instance.
	 * @param array<mixed> $options      Extraction options.
	 * @return void
	 */
	public static function fromString( $text, Translations $translations, array $options = [] ) {
		if ( ! array_key_exists( 'file', $options ) || substr( $options['file'], -7 ) !== '.js.map' ) {
			return;
		}
		$options['file'] = substr( $options['file'], 0, -7 ) . '.js';

		$options += self::$options;

		$map_object = json_decode( $text, true );

		if ( ! is_array( $map_object ) || ! isset( $map_object['sourcesContent'] ) || ! is_array( $map_object['sourcesContent'] ) ) {
			return;
		}

		$sources_content = array_filter( $map_object['sourcesContent'], 'is_string' );

		WP_CLI::debug( "Parsing file {$options['file']}.map", 'make-pot' );

		foreach ( $sources_content as $index => $source_content ) {
			try {
				$functions = new JsFunctionsScanner( $source_content );

				if ( isset( $options['extractComments'] ) && ( is_string( $options['extractComments'] ) || is_array( $options['extractComments'] ) ) ) {
					/** @var array<string>|string $extract_comments */
					$extract_comments = $options['extractComments'];
					$functions->enableCommentsExtraction( $extract_comments );
				}

				$functions->saveGettextFunctions( $translations, $options );
			} catch ( PeastException $e ) {
				WP_CLI::debug(
					sprintf(
						'Could not parse source %1$d of %2$s.map: %3$s (line %4$d, column %5$d)',
						(int) $index,
						$options['file'],
						$e->getMessage(),
						$e->getPosition()->getLine(),
						$e->getPosition()->getColumn()
					),
					'make-pot'
				);
			}
		}
	}
}
