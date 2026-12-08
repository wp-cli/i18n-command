<?php

namespace WP_CLI\I18n;

use eftec\bladeone\BladeOne;

/**
 * Turns Blade templates into PHP code using the BladeOne standalone Blade engine.
 */
class BladeGettextExtractor {

	/**
	 * Prepares a Blade compiler/engine and returns it.
	 *
	 * @param array<string, mixed> $options Options array.
	 * @return BladeOne
	 */
	protected static function getBladeCompiler( array $options = [] ) {

		$cache_path     = ! empty( $options['cachePath'] ) && is_string( $options['cachePath'] ) ? $options['cachePath'] : sys_get_temp_dir();
		$blade_compiler = new BladeOne( null, $cache_path );

		return $blade_compiler;
	}

	/**
	 * Compiles the Blade template string into a PHP string in one step.
	 *
	 * @param string               $text    Blade string to be compiled to a PHP string
	 * @param array<string, mixed> $options Options array.
	 * @return string
	 */
	protected static function compileBladeToPhp( $text, array $options = [] ) {
		return static::getBladeCompiler( $options )->compileString( $text );
	}

	/**
	 * Extracts PHP expressions from Blade component prop bindings.
	 *
	 * BladeOne does not compile <x-component> tags, so bound prop
	 * expressions like :prop="__('text', 'domain')" are left as-is
	 * and invisible to the PHP scanner. This method extracts those
	 * expressions and returns them as PHP code so that any gettext
	 * function calls within them can be detected.
	 *
	 * @param string $text Blade template string.
	 * @return string PHP code containing the extracted expressions.
	 */
	protected static function extractComponentPropExpressions( $text ) {
		$comments = [];

		// Capture Blade comments with their byte offsets before masking them so
		// commented-out components are ignored without shifting offsets or line numbers,
		// while translator comments preceding component props are preserved.
		if ( preg_match_all( '/\{\{--(.*?)--\}\}/s', $text, $comment_matches, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $comment_matches[0] as $index => $full_match ) {
				$comments[] = [
					'offset'     => $full_match[1],
					'end_offset' => $full_match[1] + strlen( $full_match[0] ),
					'text'       => $comment_matches[1][ $index ][0],
				];
			}
		}

		// Replace non-newline characters inside Blade comments with spaces so byte offsets
		// and line numbers in $stripped remain identical to $text.
		$stripped = preg_replace_callback(
			'/\{\{--.*?--\}\}/s',
			static function ( $matches ) {
				$masked = preg_replace( '/[^\n]/', ' ', $matches[0] );
				return is_string( $masked ) ? $masked : $matches[0];
			},
			$text
		);
		$stripped = is_string( $stripped ) ? $stripped : $text;

		// Match opening (and self-closing) Blade component tags: <x-name ...> or <x:name ...>
		// The attribute region handles quoted strings so that a '>' inside an
		// attribute value does not end the match prematurely.
		if ( ! preg_match_all( '/<x[-:][\w:-]*\s+((?:[^>"\']*(?:"[^"]*"|\'[^\']*\'))*[^>"]*)\/?>/', $stripped, $tag_matches, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}

		$tokens            = [];
		$tag_start_offsets = [];

		foreach ( $tag_matches[1] as $tag_index => $tag_match ) {
			list( $attributes, $attr_region_offset ) = $tag_match;

			// Find :prop="expression" or :prop='expression' bound attributes, skipping escaped ::prop bindings.
			if ( preg_match_all( '/(?<![\w:]):[\w.-]+=(["\'])(.*?)\1/s', $attributes, $attr_matches, PREG_OFFSET_CAPTURE ) ) {
				$tag_start_offsets[] = $tag_matches[0][ $tag_index ][1];
				foreach ( $attr_matches[2] as $expr_match ) {
					list( $expression, $relative_offset ) = $expr_match;
					$offset                               = $attr_region_offset + $relative_offset;
					$tokens[]                             = [
						'offset' => $offset,
						'line'   => substr_count( $stripped, "\n", 0, $offset ) + 1,
						'code'   => '<?php ' . $expression . '; ?>',
					];
				}
			}
		}

		if ( empty( $tokens ) ) {
			return '';
		}

		// Only replay Blade comments that directly precede a component tag (only whitespace/comments between them),
		// so comments already belonging to intervening template expressions are not reassigned to later component props.
		foreach ( $comments as $comment ) {
			$next_tag_offset = null;
			foreach ( $tag_start_offsets as $tag_start_offset ) {
				if ( $tag_start_offset >= $comment['end_offset'] ) {
					$next_tag_offset = $tag_start_offset;
					break;
				}
			}

			if ( null === $next_tag_offset ) {
				continue;
			}

			$between = substr( $stripped, $comment['end_offset'], $next_tag_offset - $comment['end_offset'] );
			if ( '' !== trim( $between ) ) {
				continue;
			}

			$safe_comment = str_replace( '*/', '* /', $comment['text'] );
			$tokens[]     = [
				'offset' => $comment['offset'],
				'line'   => substr_count( $text, "\n", 0, $comment['offset'] ) + 1,
				'code'   => '<?php /*' . $safe_comment . '*/ ?>',
			];
		}

		usort(
			$tokens,
			static function ( $a, $b ) {
				return $a['offset'] <=> $b['offset'];
			}
		);

		$php          = '';
		$current_line = 1;

		foreach ( $tokens as $token ) {
			if ( $token['line'] > $current_line ) {
				$php         .= str_repeat( "\n", $token['line'] - $current_line );
				$current_line = $token['line'];
			}

			$php          .= $token['code'];
			$current_line += substr_count( $token['code'], "\n" );
		}

		return $php;
	}

	/**
	 * Returns the PHP code to scan for a Blade template.
	 *
	 * @param string               $text    Blade template string.
	 * @param array<string, mixed> $options Options array.
	 * @return string
	 */
	protected static function toPhp( $text, array $options = [] ) {
		return static::compileBladeToPhp( $text, $options ) . static::extractComponentPropExpressions( $text );
	}
}
