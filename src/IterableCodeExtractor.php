<?php

namespace WP_CLI\I18n;

use InvalidArgumentException;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use WP_CLI;
use WP_CLI\Path;



trait IterableCodeExtractor {

	/**
	 * @var string
	 */
	protected static $dir = '';

	/**
	 * Extract the translations from a file.
	 *
	 * @param array<mixed>|string $file_or_files A path of a file or files
	 * @param Translations         $translations  The translations instance to append the new translations.
	 * @param array<mixed>         $options      {
	 *     Optional. An array of options passed down to static::fromString()
	 *
	 *     @type bool  $wpExtractTemplates  Extract 'Template Name' headers in theme files. Default 'false'.
	 *     @type bool  $wpExtractPatterns   Extract 'Title' and 'Description' headers in pattern files. Default 'false'.
	 *     @type array<string> $restrictFileNames   Skip all files which are not included in this array.
	 *     @type array<string> $restrictDirectories Skip all directories which are not included in this array.
	 * }
	 * @return null
	 */
	public static function fromFile( $file_or_files, Translations $translations, array $options = [] ) {
		foreach ( static::getFiles( $file_or_files ) as $file ) {
			if ( ! empty( $options['restrictFileNames'] ) && is_array( $options['restrictFileNames'] ) ) {
				$basename = Path::basename( $file );
				if ( ! in_array( $basename, $options['restrictFileNames'], true ) ) {
					continue;
				}
			}

			$relative_file_path = ltrim( static::strip_base_dir( Path::normalize( $file ) ), '/' );

			// Make sure a relative file path is added as a comment.
			$options['file'] = $relative_file_path;

			if ( ! empty( $options['restrictDirectories'] ) && is_array( $options['restrictDirectories'] ) ) {
				$top_level_dirname = explode( '/', $relative_file_path )[0];

				if ( ! in_array( $top_level_dirname, $options['restrictDirectories'], true ) ) {
					continue;
				}
			}

			$text = file_get_contents( $file );

			if ( ! $text ) {
				WP_CLI::debug(
					sprintf(
						'Could not load file %1s',
						$file
					),
					'make-pot'
				);

				continue;
			}

			$add_references = ! isset( $options['addReferences'] ) || (bool) $options['addReferences'];

			if ( ! empty( $options['wpExtractTemplates'] ) ) {
				$headers = FileDataExtractor::get_file_data_from_string( $text, [ 'Template Name' => 'Template Name' ] );

				if ( ! empty( $headers['Template Name']['value'] ) ) {
					$translation = $translations->insert( null, $headers['Template Name']['value'] );
					$translation->getExtractedComments()->add( 'Template Name of the theme' );

					// Add file reference with line number if available
					if ( $add_references && ! empty( $headers['Template Name']['line'] ) ) {
						$translation->getReferences()->add( $options['file'], $headers['Template Name']['line'] );
					}
				}
			}

			// Patterns are only supported when in a top-level patterns/ folder.
			if ( ! empty( $options['wpExtractPatterns'] ) && 0 === strpos( $options['file'], 'patterns/' ) ) {
				$headers = FileDataExtractor::get_file_data_from_string(
					$text,
					[
						'Title'       => 'Title',
						'Description' => 'Description',
					]
				);

				if ( ! empty( $headers['Title']['value'] ) ) {
					$translation = $translations->insert( 'Pattern title', $headers['Title']['value'] );

					// Add file reference with line number if available
					if ( $add_references ) {
						if ( ! empty( $headers['Title']['line'] ) ) {
							$translation->getReferences()->add( $options['file'], $headers['Title']['line'] );
						} else {
							$translation->getReferences()->add( $options['file'] );
						}
					}
				}

				if ( ! empty( $headers['Description']['value'] ) ) {
					$translation = $translations->insert( 'Pattern description', $headers['Description']['value'] );

					// Add file reference with line number if available
					if ( $add_references ) {
						if ( ! empty( $headers['Description']['line'] ) ) {
							$translation->getReferences()->add( $options['file'], $headers['Description']['line'] );
						} else {
							$translation->getReferences()->add( $options['file'] );
						}
					}
				}
			}

			static::fromString( $text, $translations, $options );
		}

		return null;
	}

	/**
	 * Checks and returns all files.
	 *
	 * @param array<mixed>|string $file_or_files A path of a file or files.
	 * @return array<string> The file paths.
	 *
	 * @throws InvalidArgumentException If a file does not exist or is not readable.
	 */
	protected static function getFiles( $file_or_files ) {
		if ( empty( $file_or_files ) ) {
			throw new InvalidArgumentException( 'There is not any file defined' );
		}

		if ( is_string( $file_or_files ) ) {
			if ( ! is_file( $file_or_files ) ) {
				throw new InvalidArgumentException( "'$file_or_files' is not a valid file" );
			}

			if ( ! is_readable( $file_or_files ) ) {
				throw new InvalidArgumentException( "'$file_or_files' is not a readable file" );
			}

			return [ $file_or_files ];
		}

		if ( is_array( $file_or_files ) ) {
			$files = [];

			foreach ( $file_or_files as $file ) {
				/** @var array<mixed>|string $file */
				$files = array_merge( $files, static::getFiles( $file ) );
			}

			return $files;
		}

		throw new InvalidArgumentException( 'The first argument must be string or array' );
	}

	/**
	 * Extract the translations from a file.
	 *
	 * @param string               $dir                Root path to start the recursive traversal in.
	 * @param Translations         $translations The translations instance to append the new translations.
	 * @param array<string, mixed> $options      {
	 *     Optional. An array of options passed down to static::fromString()
	 *
	 *     @type bool $wpExtractTemplates Extract 'Template Name' headers in theme files. Default 'false'.
	 *     @type array<string> $exclude           A list of path to exclude. Default [].
	 *     @type array<string> $extensions        A list of extensions to process. Default [].
	 * }
	 * @return void
	 */
	public static function fromDirectory( $dir, Translations $translations, array $options = [] ) {
		$dir = Path::normalize( $dir );

		static::$dir = $dir;

		try {
			$include    = isset( $options['include'] ) && is_array( $options['include'] ) ? array_filter( $options['include'], 'is_string' ) : [];
			$exclude    = isset( $options['exclude'] ) && is_array( $options['exclude'] ) ? array_filter( $options['exclude'], 'is_string' ) : [];
			$extensions = isset( $options['extensions'] ) && is_array( $options['extensions'] ) ? array_filter( $options['extensions'], 'is_string' ) : [];

			/** @var array<string> $include */
			/** @var array<string> $exclude */
			/** @var array<string> $extensions */

			$files = static::getFilesFromDirectory( $dir, $include, $exclude, $extensions );

			if ( ! empty( $files ) ) {
				static::fromFile( $files, $translations, $options );
			}
		} finally {
			static::$dir = '';
		}
	}

	/**
	 * Determines whether a file is valid based on given matchers.
	 *
	 * @param SplFileInfo   $file     File or directory.
	 * @param array<string> $matchers List of files and directories to match.
	 * @return int How strongly the file is matched.
	 */
	protected static function calculateMatchScore( SplFileInfo $file, array $matchers = [] ) {
		if ( empty( $matchers ) ) {
			return 0;
		}

		// Check for more complex paths, e.g. /some/sub/folder.
		$root_relative_path = static::strip_base_dir( $file->getPathname() );
		$basename           = $file->getBasename();
		$max_score          = 0;

		foreach ( $matchers as $path_or_file ) {
			if ( $path_or_file === $basename ) {
				$max_score = max( $max_score, 10 );
				continue;
			}

			$pattern = preg_quote( str_replace( '*', '__wildcard__', $path_or_file ), '#' );
			$pattern = '(^|/)' . str_replace( '__wildcard__', '(.+)', $pattern );

			// Base score is the amount of nested directories, discounting wildcards.
			// Scaled by 10 to avoid floats.
			$base_score = count(
				array_filter(
					explode( '/', $path_or_file ),
					static function ( $component ) {
						return '*' !== $component;
					}
				)
			) * 10;
			if ( 0 === $base_score ) {
				// If the matcher is simply * it gets a score above the implicit score but below 1.
				$base_score = 2; // Was 0.2
			}

			// If the matcher contains no wildcards and matches the end of the path.
			if (
				false === strpos( $path_or_file, '*' ) &&
				preg_match( '#' . $pattern . '$#', $root_relative_path )
			) {
				$max_score = max( $max_score, $base_score * 10 );
				continue;
			}

			// If the matcher matches the end of the path or a full directory contained.
			if ( preg_match( '#' . $pattern . '(/|$)#', $root_relative_path ) ) {
				$max_score = max( $max_score, $base_score );
			}
		}

		return $max_score;
	}

	/**
	 * Determines whether or not a directory has children that may be matched.
	 *
	 * @param SplFileInfo   $dir      Directory.
	 * @param array<string> $matchers List of files and directories to match.
	 * @return bool Whether or not there are any matchers for children of this directory.
	 */
	protected static function containsMatchingChildren( SplFileInfo $dir, array $matchers = [] ) {
		if ( empty( $matchers ) ) {
			return false;
		}

		$root_relative_path = static::strip_base_dir( $dir->getPathname() );
		$root_relative_path = static::trim_leading_slash( $root_relative_path );

		// Build all segment-aligned suffixes (e.g. "src/vendor" -> ["src/vendor", "vendor"])
		// to align with calculateMatchScore()'s (^|/) suffix matching so winning descendants stay reachable.
		$candidates = [];
		if ( '' !== $root_relative_path ) {
			$parts      = explode( '/', $root_relative_path );
			$part_count = count( $parts );
			for ( $i = 0; $i < $part_count; $i++ ) {
				$candidates[] = implode( '/', array_slice( $parts, $i ) );
			}
		}

		foreach ( $matchers as $path_or_file ) {
			$base = current( explode( '*', $path_or_file ) );

			foreach ( $candidates as $candidate ) {
				// If the matcher contains no wildcards and the candidate matches the start of the matcher.
				if (
					false === strpos( $path_or_file, '*' ) &&
					0 === strpos( $path_or_file . '/', $candidate . '/' )
				) {
					return true;
				}

				// If start of the candidate matches the start of the matcher until the first wildcard.
				// Or the start of the matcher until the first wildcard matches the start of the candidate.
				if (
					0 === strpos( $base, $candidate ) ||
					( '' !== $base && 0 === strpos( $candidate, $base ) )
				) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Recursively gets all PHP files within a directory.
	 *
	 * @param string        $dir A path of a directory.
	 * @param array<string> $includes List of files and directories to include.
	 * @param array<string> $excludes List of files and directories to skip.
	 * @param array<string> $extensions List of filename extensions to process.
	 *
	 * @return array<string> File list.
	 */
	public static function getFilesFromDirectory( $dir, array $includes = [], array $excludes = [], $extensions = [] ) {
		$filtered_files = [];

		// Normalize include and exclude paths once before iterating.
		$includes = array_map( self::class . '::trim_leading_slash', $includes );
		$excludes = array_map( self::class . '::trim_leading_slash', $excludes );

		$files = new RecursiveIteratorIterator(
			new RecursiveCallbackFilterIterator(
				new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS | RecursiveDirectoryIterator::UNIX_PATHS | RecursiveDirectoryIterator::FOLLOW_SYMLINKS ),
				static function ( $file, $key, $iterator ) use ( $includes, $excludes, $extensions ) {
					/** @var RecursiveCallbackFilterIterator $iterator */
					/** @var SplFileInfo $file */

					// If no $includes is passed everything gets the weakest possible matching score.
					$inclusion_score = empty( $includes ) ? 0.1 : static::calculateMatchScore( $file, $includes );
					$exclusion_score = static::calculateMatchScore( $file, $excludes );

					// Always include directories that aren't excluded.
					if ( 0 === $exclusion_score && $iterator->hasChildren() ) {
						return true;
					}

					if ( ( 0 === $inclusion_score || $exclusion_score > $inclusion_score ) && $iterator->hasChildren() ) {
						// Always include directories that may have matching children even if they are excluded.
						return static::containsMatchingChildren( $file, $includes );
					}

					// Include directories that are excluded but include score is higher.
					if ( $exclusion_score > 0 && $inclusion_score >= $exclusion_score && $iterator->hasChildren() ) {
						return true;
					}

					if ( ! $file->isFile() || ! static::file_has_file_extension( $file, $extensions ) ) {
						return false;
					}

					return $inclusion_score > $exclusion_score;
				}
			),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ( $files as $file ) {
			/** @var SplFileInfo $file */
			if ( ! $file->isFile() || ! static::file_has_file_extension( $file, $extensions ) ) {
				continue;
			}

			$filtered_files[] = Path::normalize( $file->getPathname() );
		}

		sort( $filtered_files, SORT_NATURAL | SORT_FLAG_CASE );

		return $filtered_files;
	}

	/**
	 * Determines whether the file extension of a file matches any of the given file extensions.
	 * The end/last part of a multi file extension must also match (`js` of `min.js`).
	 *
	 * @param SplFileInfo   $file       File or directory.
	 * @param array<string> $extensions List of file extensions to match.
	 * @return bool Whether the file has a file extension that matches any of the ones in the list.
	 */
	protected static function file_has_file_extension( $file, $extensions ) {
		if ( ! is_array( $extensions ) ) {
			return false;
		}
		return in_array( $file->getExtension(), $extensions, true ) ||
			in_array( static::file_get_extension_multi( $file ), $extensions, true );
	}

	/**
	 * Gets the single- (e.g. `php`) or multi-file extension (e.g. `blade.php`) of a file.
	 *
	 * @param SplFileInfo $file File or directory.
	 * @return string The single- or multi-file extension of the file.
	 */
	protected static function file_get_extension_multi( $file ) {
		$file_extension_separator = '.';

		$filename = $file->getFilename();
		$parts    = explode( $file_extension_separator, $filename, 2 );
		if ( count( $parts ) <= 1 ) {
			// if ever something goes wrong, fall back to SPL
			return $file->getExtension();
		}
		return $parts[1];
	}

	/**
	 * Trim leading slash from a path.
	 *
	 * @param string $path Path to trim.
	 * @return string Trimmed path.
	 */
	protected static function trim_leading_slash( $path ) {
		return ltrim( $path, '/' );
	}

	/**
	 * Strips the base directory prefix from a path without modifying matching subdirectories.
	 *
	 * @param string $path File or directory path.
	 * @return string Path relative to static::$dir.
	 */
	protected static function strip_base_dir( $path ) {
		if ( '' === static::$dir ) {
			return $path;
		}

		$normalized_path = Path::normalize( $path );
		$normalized_dir  = rtrim( Path::normalize( static::$dir ), '/' );

		if ( '' === $normalized_dir ) {
			return $normalized_path;
		}

		if ( $normalized_path === $normalized_dir ) {
			return '';
		}

		if ( 0 === strpos( $normalized_path, $normalized_dir . '/' ) ) {
			return substr( $normalized_path, strlen( $normalized_dir ) );
		}

		return $normalized_path;
	}
}
