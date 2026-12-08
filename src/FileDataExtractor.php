<?php

namespace WP_CLI\I18n;

class FileDataExtractor {
	/**
	 * Retrieves metadata from a file.
	 *
	 * Searches for metadata in the first 8kiB of a file, such as a plugin or theme.
	 * Each piece of metadata must be on its own line. Fields can not span multiple
	 * lines, the value will get cut at the end of the first line.
	 *
	 * If the file data is not within that first 8kiB, then the author should correct
	 * their plugin file and move the data headers to the top.
	 *
	 * @see get_file_data()
	 *
	 * @param string               $file    Path to the file.
	 * @param array<string, string> $headers List of headers, in the format array('HeaderKey' => 'Header Name').
	 *
	 * @return array<string, array{value: string, line: int}> Array of file headers in `HeaderKey => ['value' => Header Value, 'line' => Line Number]` format.
	 */
	public static function get_file_data( $file, $headers ) {
		// We don't need to write to the file, so just open for reading.
		$fp = fopen( $file, 'rb' );
		if ( false === $fp ) {
			return [];
		}

		// Pull only the first 8kiB of the file in.
		$file_data = fread( $fp, 8192 );

		// PHP will close file handle, but we are good citizens.
		fclose( $fp );

		if ( false === $file_data ) {
			return [];
		}

		return static::get_file_data_from_string( $file_data, $headers );
	}

	/**
	 * Retrieves metadata from a string.
	 *
	 * @param string               $text    String to look for metadata in.
	 * @param array<string, string> $headers List of headers.
	 *
	 * @return array<string, array{value: string, line: int}> Array of file headers in `HeaderKey => ['value' => Header Value, 'line' => Line Number]` format.
	 */
	public static function get_file_data_from_string( $text, $headers ) {
		// Normalize CRLF and CR-only line endings before matching and counting lines.
		$text = str_replace( [ "\r\n", "\r" ], "\n", $text );

		foreach ( $headers as $field => $regex ) {
			if ( preg_match( '/^[ \t\/*#@]*' . preg_quote( $regex, '/' ) . ':(.*)$/mi', $text, $match, PREG_OFFSET_CAPTURE ) && '' !== $match[1][0] ) {
				$value = static::_cleanup_header_comment( $match[1][0] );

				// Calculate line number from the offset
				$line_num          = substr_count( $text, "\n", 0, $match[0][1] ) + 1;
				$headers[ $field ] = [
					'value' => $value,
					'line'  => $line_num,
				];
			} else {
				$headers[ $field ] = [
					'value' => '',
					'line'  => 0,
				];
			}
		}

		return $headers;
	}

	/**
	 * Strip close comment and close php tags from file headers used by WP.
	 *
	 * @see _cleanup_header_comment()
	 *
	 * @param string $str Header comment to clean up.
	 *
	 * @return string
	 */
	protected static function _cleanup_header_comment( $str ) { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore -- Not changing because third-party commands might use/extend.
		$replaced = preg_replace( '/\s*(?:\*\/|\?>).*/', '', $str );
		return trim( is_string( $replaced ) ? $replaced : '' );
	}
}
