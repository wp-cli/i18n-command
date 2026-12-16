<?php

namespace WP_CLI\I18n;

use Gettext\Translation;
use WP_CLI;
use WP_CLI_Command;
use WP_CLI\Utils;
use DirectoryIterator;
use IteratorIterator;
use SplFileInfo;

class MakeJsonCommand extends WP_CLI_Command {
	/**
	 * Options passed to json_encode().
	 *
	 * @var int JSON options.
	 */
	protected $json_options = 0;

	/**
	 * Whether to include translations flagged as fuzzy.
	 *
	 * @var bool
	 */
	protected $include_fuzzy = false;

	/**
	 * Extract JavaScript strings from PO files and add them to individual JSON files.
	 *
	 * For JavaScript internationalization purposes, WordPress requires translations to be split up into
	 * one Jed-formatted JSON file per JavaScript source file.
	 *
	 * See https://make.wordpress.org/core/2018/11/09/new-javascript-i18n-support-in-wordpress/ to learn more
	 * about WordPress JavaScript internationalization.
	 *
	 * ## OPTIONS
	 *
	 * <source>
	 * : Path to an existing PO file or a directory containing multiple PO files.
	 *
	 * [<destination>]
	 * : Path to the destination directory for the resulting JSON files. Defaults to the source directory.
	 *
	 * [--domain=<domain>]
	 * : Text domain to use for the JSON file name. Overrides the default one extracted from the PO file.
	 *
	 * [--extensions=<extensions>]
	 * : Additional custom JS extensions, comma separated list. By default searches for .min.js and .js extensions.
	 *
	 * [--pretty-print]
	 * : Pretty-print resulting JSON files.
	 *
	 * [--use-map=<paths_or_maps>]
	 * : Whether to use a mapping file for the strings, as a JSON value, array to specify multiple.
	 * Each element can either be a string (file path) or object (map).
	 *
	 * [--use-fuzzy]
	 * : Include translations flagged as fuzzy. By default, they are skipped, as msgfmt does.
	 *
	 * ## EXAMPLES
	 *
	 *     # Create JSON files for all PO files in the languages directory
	 *     $ wp i18n make-json languages
	 *
	 *     # Create JSON files for my-plugin-de_DE.po
	 *     $ wp i18n make-json my-plugin-de_DE.po /tmp
	 *
	 *     # Create JSON files with mapping
	 *     $ wp i18n make-json languages --use-map=build/map.json
	 *
	 *     # Create JSON files with multiple mappings
	 *     $ wp i18n make-json languages '--use-map=["build/map.json","build/map2.json"]'
	 *
	 *     # Create JSON files with object mapping
	 *     $ wp i18n make-json languages '--use-map={"source/index.js":"build/index.js"}'
	 *
	 * @param array<string> $args       Command arguments.
	 * @param array<mixed>  $assoc_args Associative arguments.
	 * @return void
	 *
	 * @when before_wp_load
	 *
	 * @throws WP_CLI\ExitException
	 */
	public function __invoke( $args, $assoc_args ) {
		/** @var array<string, string> $assoc_args_array */
		$assoc_args_array = $assoc_args;
		$assoc_args       = Utils\parse_shell_arrays( $assoc_args_array, array( 'use-map' ) );
		/** @var array<string, mixed> $assoc_args */

		$map_paths = $assoc_args['use-map'] ?? false;
		if ( ! is_string( $map_paths ) && ! is_array( $map_paths ) && ! is_bool( $map_paths ) ) {
			$map_paths = false;
		}

		/** @var array<string, bool|string> $assoc_args_simple */
		$assoc_args_simple = $assoc_args;

		$domain          = Utils\get_flag_value( $assoc_args_simple, 'domain', '' );
		$domain_str      = is_string( $domain ) ? $domain : '';
		$extensions_flag = Utils\get_flag_value( $assoc_args_simple, 'extensions', '' );
		$extensions_str  = is_string( $extensions_flag ) ? $extensions_flag : '';

		$extensions = array_filter(
			array_map(
				function ( $extension ) {
					return trim( $extension, ' .' );
				},
				explode( ',', $extensions_str )
			),
			static function ( $extension ) {
				return '' !== $extension;
			}
		);

		if ( Utils\get_flag_value( $assoc_args_simple, 'pretty-print', false ) ) {
			$this->json_options |= JSON_PRETTY_PRINT;
		}

		$this->include_fuzzy = (bool) Utils\get_flag_value( $assoc_args_simple, 'use-fuzzy', false );

		$source = realpath( $args[0] );

		if ( ! $source || ( ! is_file( $source ) && ! is_dir( $source ) ) ) {
			WP_CLI::error( 'Source file or directory does not exist.' );
		}

		$destination = is_file( $source ) ? dirname( $source ) : $source;

		if ( isset( $args[1] ) ) {
			$destination = $args[1];
		}

		$map = $this->build_map( $map_paths );
		if ( is_array( $map ) && empty( $map ) ) {
			WP_CLI::error( 'No valid keys found. No file was created.' );
		}

		if ( ! is_dir( $destination ) && ! mkdir( $destination, 0777, true ) ) {
			WP_CLI::error( 'Could not create destination directory.' );
		}

		$result_count = 0;

		if ( is_file( $source ) ) {
			$files = [ new SplFileInfo( $source ) ];
		} else {
			$files = new IteratorIterator( new DirectoryIterator( $source ) );
		}

		/** @var DirectoryIterator $file */
		foreach ( $files as $file ) {
			if ( $file->isFile() && $file->isReadable() && 'po' === $file->getExtension() ) {
				$result        = $this->make_json( (string) $file->getRealPath(), $destination, $map, $domain_str, $extensions );
				$result_count += count( $result );
			}
		}

		WP_CLI::success( sprintf( 'Created %d %s.', $result_count, Utils\pluralize( 'file', $result_count ) ) );
	}

	/**
	 * Collect maps from paths, normalize and merge
	 *
	 * @param string|array<mixed>|bool $paths_or_maps argument. False to do nothing.
	 * @return array<string, mixed>|null Mapping array. Null if no maps specified.
	 */
	protected function build_map( $paths_or_maps ) {
		if ( false === $paths_or_maps ) {
			return null;
		}

		$map = [];

		// not an array: single value could also be object (associative array)
		if ( ! is_array( $paths_or_maps ) || empty( array_filter( array_keys( $paths_or_maps ), 'is_int' ) ) ) {
			$paths_or_maps = [ $paths_or_maps ];
		}
		$paths = array_filter( $paths_or_maps, 'is_string' );
		WP_CLI::debug( sprintf( 'Using %d map files: %s', count( $paths ), implode( ', ', $paths ) ), 'make-json' );
		$maps = array_filter( $paths_or_maps, 'is_array' );
		WP_CLI::debug( sprintf( 'Using %d inline map objects', count( $maps ) ), 'make-json' );
		WP_CLI::debug( sprintf( 'Dropping %d invalid values from map argument', count( $paths_or_maps ) - count( $paths ) - count( $maps ) ), 'make-json' );

		$to_transform = array_map(
			static function ( $value, $index ) {
				return [ $value, sprintf( 'inline object %d', $index ) ];
			},
			$maps,
			array_keys( $maps )
		);

		foreach ( $paths as $path ) {
			if ( ! file_exists( $path ) || is_dir( $path ) ) {
				WP_CLI::warning( sprintf( 'Map file %s does not exist', $path ) );
				continue;
			}

			$contents = file_get_contents( $path );
			if ( false === $contents ) {
				WP_CLI::warning( sprintf( 'Could not read map file %s', $path ) );
				continue;
			}

			$json = json_decode( $contents, true );
			if ( ! is_array( $json ) ) {
				WP_CLI::warning( sprintf( 'Map file %s invalid', $path ) );
				continue;
			}

			$to_transform[] = [ $json, $path ];
		}

		foreach ( $to_transform as $transform ) {
			list( $json, $file ) = $transform;
			$key_num             = count( $json );
			// normalize contents to string[]
			$json = array_map(
				static function ( $value ) {
					if ( is_array( $value ) ) {
						$value = array_values( array_filter( $value, 'is_string' ) );
						if ( ! empty( $value ) ) {
							return $value;
						}
					}

					if ( is_string( $value ) ) {
						return [ $value ];
					}

					return null;
				},
				$json
			);
			WP_CLI::debug( sprintf( 'Dropped %d keys from %s', count( $json ) - $key_num, $file ), 'make-json' );

			$map = array_merge_recursive( $map, $json );
		}

		return $map;
	}

	/**
	 * Splits a single PO file into multiple JSON files.
	 *
	 * @param string                    $source_file Path to the source file.
	 * @param string                    $destination Path to the destination directory.
	 * @param array<string, mixed>|null $map         Source to build file mapping.
	 * @param string                    $domain      Override text domain to use.
	 * @param array<string>             $extensions  Additional extensions.
	 * @return array<string>     List of created JSON files.
	 */
	protected function make_json( $source_file, $destination, $map, $domain, $extensions ) {
		/** @var Translations[] $mapping */
		$mapping      = [];
		$translations = Translations::fromPoFiles( $source_file );
		$result       = [];
		$extensions   = array_values(
			array_filter(
				array_merge( [ 'js' ], $extensions ),
				static function ( $extension ) {
					return '' !== $extension;
				}
			)
		);

		$base_file_name = basename( $source_file, '.po' );

		$domain = ( ! empty( $domain ) ) ? $domain : $translations->getDomain();

		if ( ! empty( $domain ) ) {
			$domain = preg_replace( '/[^a-z0-9-]/i', '', $domain );
		}

		if ( $domain && 0 !== strpos( $base_file_name, $domain ) ) {
			$base_file_name = "{$domain}-{$base_file_name}";
		}

		foreach ( $translations as $translation ) {
			/** @var Translation $translation */

			// Obsolete translations are omitted by JedGenerator, so don't create empty JSON files for them.
			if ( $translation->isDisabled() ) {
				continue;
			}

			// Same for fuzzy translations, unless they are explicitly included.
			if ( ! $this->include_fuzzy && $translation->getFlags()->has( 'fuzzy' ) ) {
				continue;
			}

			// Find all unique sources this translation originates from.
			$sources = array_map(
				static function ( $reference ) use ( $extensions ) {
					if ( ! is_array( $reference ) || ! isset( $reference[0] ) ) {
						return null;
					}
					$file = $reference[0];
					if ( ! is_string( $file ) ) {
						return null;
					}
					$extension = pathinfo( $file, PATHINFO_EXTENSION );

					if ( '' === $extension || ! in_array( $extension, $extensions, true ) ) {
						return null;
					}

					$min_suffix = '.min.' . $extension;
					$min_length = strlen( $min_suffix );

					if ( strlen( $file ) >= $min_length && substr( $file, -$min_length ) === $min_suffix ) {
						return substr( $file, 0, strlen( $file ) - $min_length ) . '.' . $extension;
					}

					return $file;
				},
				$this->reference_map( Translations::getReferenceList( $translation ), $map )
			);

			$sources = array_unique( array_filter( $sources ) );

			foreach ( $sources as $source ) {
				if ( ! isset( $mapping[ $source ] ) ) {
					$mapping[ $source ] = Translations::create();

					// phpcs:ignore Squiz.PHP.CommentedOutCode.Found -- Provide code that is meant to be used once the bug is fixed.
					// See https://core.trac.wordpress.org/ticket/45441
					// $mapping[ $source ]->setDomain( $translations->getDomain() );

					$mapping[ $source ]->getHeaders()->set( 'Language', (string) $translations->getLanguage() );
					$mapping[ $source ]->getHeaders()->set( 'PO-Revision-Date', (string) $translations->getHeaders()->get( 'PO-Revision-Date' ) );

					$plural_forms = $translations->getHeaders()->getPluralForm();

					if ( $plural_forms ) {
						list( $count, $rule ) = $plural_forms;
						$mapping[ $source ]->getHeaders()->setPluralForm( $count, $rule );
					}
				}

				$mapping[ $source ]->addOrMerge( $translation );
			}
		}

		$result += $this->build_json_files( $mapping, $base_file_name, $destination );

		return $result;
	}

	/**
	 * Takes the references and applies map, if given
	 *
	 * @param array<mixed>              $references translation references
	 * @param array<string, mixed>|null $map file mapping
	 * @return array<mixed>     mapped references
	 */
	protected function reference_map( $references, $map ) {
		if ( is_null( $map ) ) {
			return $references;
		}

		// translate using map
		$temp = array_map(
			static function ( $reference ) use ( &$map ) {
				if ( ! is_array( $reference ) || ! isset( $reference[0] ) ) {
					return null;
				}
				$file = $reference[0];

				if ( is_string( $file ) && array_key_exists( $file, $map ) ) {
					return $map[ $file ];
				}

				return null;
			},
			$references
		);
		// this is now an array of arrays of sources, translate to array of sources
		$references = [];
		foreach ( $temp as $sources ) {
			if ( ! is_array( $sources ) ) {
				continue;
			}
			array_push( $references, ...$sources );
		}
		// and wrap to array
		return array_map(
			static function ( $value ) {
				return [ $value ];
			},
			$references
		);
	}

	/**
	 * Builds a mapping of JS file names to translation entries.
	 *
	 * Exports translations for each JS file to a separate translation file.
	 *
	 * @param array<string, Translations> $mapping        A mapping of files to translation entries.
	 * @param string                      $base_file_name Base file name for JSON files.
	 * @param string                      $destination    Path to the destination directory.
	 *
	 * @return array<string> List of created JSON files.
	 */
	protected function build_json_files( $mapping, $base_file_name, $destination ) {
		$result = [];

		foreach ( $mapping as $file => $translations ) {
			/** @var Translations $translations */

			$hash             = md5( $file );
			$destination_file = "{$destination}/{$base_file_name}-{$hash}.json";

			$success = JedGenerator::toFile(
				$translations,
				$destination_file,
				[
					'json'         => $this->json_options,
					'source'       => $file,
					'includeFuzzy' => $this->include_fuzzy,
				]
			);

			if ( ! $success ) {
				WP_CLI::warning( sprintf( 'Could not create file %s', basename( $destination_file, '.json' ) ) );

				continue;
			}

			$result[] = $destination_file;
		}

		return $result;
	}
}
