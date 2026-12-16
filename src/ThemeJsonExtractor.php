<?php

namespace WP_CLI\I18n;

final class ThemeJsonExtractor extends JsonSchemaExtractor {
	/**
	 * @inheritdoc
	 */
	public static function fromString( $text, Translations $translations, array $options = [] ) {
		parent::fromString( $text, $translations, $options );

		$json = json_decode( $text, true );

		if ( ! is_array( $json ) ) {
			return;
		}

		$file          = $options['file'] ?? '';
		$file_str      = is_scalar( $file ) ? (string) $file : '';
		$reference     = ! empty( $options['addReferences'] ) && '' !== $file_str ? $file_str : null;
		$font_families = self::collect_font_families( $json );

		foreach ( $font_families as $font_family ) {
			if ( ! is_array( $font_family ) ) {
				continue;
			}

			self::extract_font_on_off_string( $translations, $reference, $font_family );
		}
	}

	/**
	 * Collects font family entries from global and block level theme.json settings.
	 *
	 * @param array<mixed> $json Decoded theme.json data.
	 * @return array<int, mixed> List of font family entries.
	 */
	private static function collect_font_families( array $json ) {
		$font_families = [];

		if ( ! isset( $json['settings'] ) || ! is_array( $json['settings'] ) ) {
			return $font_families;
		}

		$settings = $json['settings'];

		if ( isset( $settings['typography'] ) && is_array( $settings['typography'] ) && isset( $settings['typography']['fontFamilies'] ) && is_array( $settings['typography']['fontFamilies'] ) ) {
			$font_families = $settings['typography']['fontFamilies'];
		}

		if ( isset( $settings['blocks'] ) && is_array( $settings['blocks'] ) ) {
			foreach ( $settings['blocks'] as $block_settings ) {
				if ( is_array( $block_settings ) && isset( $block_settings['typography'] ) && is_array( $block_settings['typography'] ) && isset( $block_settings['typography']['fontFamilies'] ) && is_array( $block_settings['typography']['fontFamilies'] ) ) {
					foreach ( $block_settings['typography']['fontFamilies'] as $font_family ) {
						$font_families[] = $font_family;
					}
				}
			}
		}

		return $font_families;
	}

	/**
	 * Extracts the "on or off" translation entry for a single font family if it declares fontFace.
	 *
	 * @param Translations $translations Translations instance.
	 * @param string|null  $reference    JSON file path for reference, or null.
	 * @param array<mixed> $font_family  Font family configuration array.
	 * @return void
	 */
	private static function extract_font_on_off_string( Translations $translations, $reference, array $font_family ) {
		if ( empty( $font_family['fontFace'] ) || ! is_array( $font_family['fontFace'] ) ) {
			return;
		}

		$font_name = '';
		if ( isset( $font_family['name'] ) && is_string( $font_family['name'] ) && '' !== $font_family['name'] ) {
			$font_name = $font_family['name'];
		} elseif ( isset( $font_family['slug'] ) && is_string( $font_family['slug'] ) && '' !== $font_family['slug'] ) {
			$font_name = $font_family['slug'];
		}

		if ( '' === $font_name ) {
			return;
		}

		$context     = sprintf( '%s font: on or off', $font_name );
		$translation = $translations->insert( $context, 'on' );
		$comment     = sprintf(
			"translators: If there are characters in your language that are not supported by %s, translate this to 'off'. Do not translate into your own language.",
			str_replace( [ "\r\n", "\r", "\n" ], ' ', $font_name )
		);

		if ( ! in_array( $comment, $translation->getExtractedComments()->toArray(), true ) ) {
			$translation->getExtractedComments()->add( $comment );
		}

		if ( null !== $reference ) {
			$translation->getReferences()->add( $reference );
		}
	}
}
