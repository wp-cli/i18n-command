<?php

namespace WP_CLI\I18n;

use Gettext\Translation;
use Gettext\Translations;

/**
 * PHP array file generator.
 *
 * Returns output in the form WordPress uses.
 */
class PhpArrayGenerator extends Generator {
	/**
	 * @var array<string, bool>
	 */
	public static $options = [
		'includeHeaders' => false,
		'prettyPrint'    => false,
		'includeFuzzy'   => false,
	];

	/**
	 * {@inheritdoc}
	 *
	 * @param array<mixed> $options
	 * @return string
	 */
	public static function toString( Translations $translations, array $options = [] ) {
		$options      = array_merge( static::$options, $options );
		$array        = static::generate( $translations, $options );
		$pretty_print = isset( $options['prettyPrint'] ) ? (bool) $options['prettyPrint'] : false;

		return '<?php' . PHP_EOL . 'return ' . self::var_export( $array, $pretty_print ) . ';';
	}

	/**
	 * Generates an array with the translations.
	 *
	 * @param Translations $translations
	 * @param array<mixed> $options
	 *
	 * @return array<string, mixed>
	 */
	public static function generate( Translations $translations, array $options = [] ) {
		$options += static::$options;

		$include_headers = isset( $options['includeHeaders'] ) ? (bool) $options['includeHeaders'] : false;
		$include_fuzzy   = isset( $options['includeFuzzy'] ) ? (bool) $options['includeFuzzy'] : false;

		return static::toArray( $translations, $include_headers, false, $include_fuzzy );
	}

	/**
	 * Returns an array containing headers and translations.
	 *
	 * @param Translations $translations
	 * @param bool         $include_headers
	 * @param bool         $force_array   Unused.
	 * @param bool         $include_fuzzy Whether to include translations flagged as fuzzy, like msgfmt --use-fuzzy.
	 *
	 * @return array<string, mixed>
	 */
	protected static function toArray( Translations $translations, $include_headers, $force_array = false, $include_fuzzy = false ) {
		$messages = [];

		$result = [
			'domain'       => $translations->getDomain(),
			'plural-forms' => $translations->getHeaders()->get( 'Plural-Forms' ),
		];

		$language = $translations->getLanguage();
		if ( null !== $language ) {
			$result['language'] = $language;
		}

		// GlotPress exports the revision date as `translation-revision-date`, so use that name here too.
		$headers_allowlist = [
			'Project-Id-Version' => 'project-id-version',
			'POT-Creation-Date'  => 'pot-creation-date',
			'PO-Revision-Date'   => 'translation-revision-date',
			'X-Generator'        => 'x-generator',
		];

		foreach ( $headers_allowlist as $name => $key ) {
			$value = $translations->getHeaders()->get( $name );

			if ( null !== $value ) {
				$result[ $key ] = $value;
			}
		}

		/**
		 * @var Translation $translation
		 */
		foreach ( $translations as $translation ) {
			if ( $translation->isDisabled() || null === $translation->getTranslation() || '' === $translation->getTranslation() ) {
				continue;
			}

			// Like msgfmt, skip fuzzy translations: they are often outdated, e.g. after msgmerge.
			if ( ! $include_fuzzy && $translation->getFlags()->has( 'fuzzy' ) ) {
				continue;
			}

			$context  = $translation->getContext();
			$original = $translation->getOriginal();

			$key = ( null !== $context && '' !== $context ) ? $context . "\4" . $original : $original;

			$plural_translations = $translation->getPluralTranslations();
			if ( '' !== implode( '', $plural_translations ) ) {
				array_unshift( $plural_translations, $translation->getTranslation() );
				$messages[ $key ] = implode( "\0", $plural_translations );
			} else {
				$messages[ $key ] = $translation->getTranslation();
			}
		}

		$result['messages'] = $messages;

		return $result;
	}

	/**
	 * Determines if the given array is a list.
	 *
	 * An array is considered a list if its keys consist of consecutive numbers from 0 to count($array)-1.
	 *
	 * Polyfill for array_is_list() in PHP 8.1.
	 *
	 * @see https://github.com/symfony/polyfill-php81/tree/main
	 *
	 * @since 4.0.0
	 *
	 * @codeCoverageIgnore
	 *
	 * @param array<mixed> $arr The array being evaluated.
	 * @return bool True if array is a list, false otherwise.
	 */
	private static function array_is_list( array $arr ) {
		if ( function_exists( 'array_is_list' ) ) {
			// phpcs:ignore PHPCompatibility.FunctionUse.NewFunctions.array_is_listFound
			return array_is_list( $arr );
		}

		if ( ( array() === $arr ) || ( array_values( $arr ) === $arr ) ) {
			return true;
		}

		$next_key = -1;

		foreach ( $arr as $k => $v ) {
			if ( ++$next_key !== $k ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Outputs or returns a parsable string representation of a variable.
	 *
	 * Like {@see var_export()} but "minified", using short array syntax
	 * and no newlines.
	 *
	 * @since 4.0.0
	 *
	 * @param mixed $value       The variable you want to export.
	 * @param bool  $pretty_print Whether to pretty-print the output.
	 * @param int   $indent_level Current indentation level (used for recursion).
	 * @return string The variable representation.
	 */
	private static function var_export( $value, $pretty_print = false, $indent_level = 0 ) {
		if ( ! is_array( $value ) ) {
			return var_export( $value, true );
		}

		$entries = array();
		$is_list = self::array_is_list( $value );

		if ( $pretty_print ) {
			$indent         = str_repeat( "\t", $indent_level + 1 );
			$closing_indent = str_repeat( "\t", $indent_level );
			$separator      = ',' . PHP_EOL;

			foreach ( $value as $key => $val ) {
				if ( $is_list ) {
					$entries[] = $indent . self::var_export( $val, $pretty_print, $indent_level + 1 );
				} else {
					$entries[] = $indent . var_export( $key, true ) . ' => ' . self::var_export( $val, $pretty_print, $indent_level + 1 );
				}
			}

			if ( empty( $entries ) ) {
				return '[]';
			}

			return '[' . PHP_EOL . implode( $separator, $entries ) . ',' . PHP_EOL . $closing_indent . ']';
		} else {
			foreach ( $value as $key => $val ) {
				$entries[] = $is_list ? self::var_export( $val, $pretty_print, $indent_level ) : var_export( $key, true ) . '=>' . self::var_export( $val, $pretty_print, $indent_level );
			}

			return '[' . implode( ',', $entries ) . ']';
		}
	}
}
