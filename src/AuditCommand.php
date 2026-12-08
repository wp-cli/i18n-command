<?php

namespace WP_CLI\I18n;

use Gettext\Translation;
use WP_CLI;
use WP_CLI\Path;
use WP_CLI\Utils;


/**
 * Audit strings in a WordPress project.
 *
 * Extends MakePotCommand to reuse string extraction logic while providing
 * specialized output formats for auditing purposes.
 */
class AuditCommand extends MakePotCommand {
	/**
	 * @var string
	 */
	protected $format = 'plaintext';

	/**
	 * Audit strings in a project.
	 *
	 * Scans PHP, Blade-PHP and JavaScript files for translatable strings to find possible mistakes.
	 *
	 * ## OPTIONS
	 *
	 * <source>
	 * : Directory to scan for string extraction.
	 *
	 * [--slug=<slug>]
	 * : Plugin or theme slug. Defaults to the source directory's basename.
	 *
	 * [--domain=<domain>]
	 * : Text domain to look for in the source code, unless the `--ignore-domain` option is used.
	 * By default, the "Text Domain" header of the plugin or theme is used.
	 * If none is provided, it falls back to the project slug.
	 *
	 * [--ignore-domain]
	 * : Ignore the text domain completely and extract strings with any text domain.
	 *
	 * [--include=<paths>]
	 * : Comma-separated list of files and paths that should be used for string extraction.
	 * If provided, only these files and folders will be taken into account.
	 *
	 * [--exclude=<paths>]
	 * : Comma-separated list of files and paths that should be ignored for string extraction.
	 * For example, `--exclude=.github,myfile.php` would ignore any strings found within `myfile.php` or the `.github`
	 * folder. Simple glob patterns can be used, i.e. `--exclude="foo-*.php"` excludes any PHP file with the `foo-`
	 * prefix. Leading and trailing slashes are ignored, i.e. `/my/directory/` is the same as `my/directory`. The
	 * following files and folders are always excluded: node_modules, .git, .svn, .CVS, .hg, vendor, *.min.js, test, tests.
	 *
	 * [--skip-js]
	 * : Skips JavaScript string extraction.
	 *
	 * [--skip-php]
	 * : Skips PHP string extraction.
	 *
	 * [--skip-blade]
	 * : Skips Blade-PHP string extraction.
	 *
	 * [--skip-block-json]
	 * : Skips string extraction from block.json files.
	 *
	 * [--skip-theme-json]
	 * : Skips string extraction from theme.json files.
	 *
	 * [--format=<format>]
	 * : Output format for the audit results.
	 * ---
	 * default: plaintext
	 * options:
	 *   - plaintext
	 *   - json
	 *   - github-actions
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     # Audit a plugin for possible translation issues.
	 *     $ wp i18n audit wp-content/plugins/hello-world
	 *
	 *     # Audit a plugin and output results as JSON.
	 *     $ wp i18n audit wp-content/plugins/hello-world --format=json
	 *
	 *     # Audit a plugin with GitHub Actions annotations format.
	 *     $ wp i18n audit wp-content/plugins/hello-world --format=github-actions
	 *
	 * @param array<string> $args       Positional arguments.
	 * @param array<mixed>  $assoc_args Associative arguments.
	 * @return void
	 * @throws WP_CLI\ExitException
	 */
	public function __invoke( $args, $assoc_args ) {
		$source = realpath( $args[0] );
		if ( ! $source || ! is_dir( $source ) ) {
			WP_CLI::error( 'Not a valid source directory.' );
		}

		$this->source = $source;

		/** @var array<string, bool|string> $assoc_args_simple */
		$assoc_args_simple = $assoc_args;

		$slug       = Utils\get_flag_value( $assoc_args_simple, 'slug', Path::basename( $this->source ) );
		$this->slug = is_string( $slug ) ? $slug : Path::basename( $this->source );

		$domain       = Utils\get_flag_value( $assoc_args_simple, 'domain', null );
		$this->domain = is_string( $domain ) ? $domain : null;

		$this->skip_js         = (bool) Utils\get_flag_value( $assoc_args_simple, 'skip-js', $this->skip_js );
		$this->skip_php        = (bool) Utils\get_flag_value( $assoc_args_simple, 'skip-php', $this->skip_php );
		$this->skip_blade      = (bool) Utils\get_flag_value( $assoc_args_simple, 'skip-blade', $this->skip_blade );
		$this->skip_block_json = (bool) Utils\get_flag_value( $assoc_args_simple, 'skip-block-json', $this->skip_block_json );
		$this->skip_theme_json = (bool) Utils\get_flag_value( $assoc_args_simple, 'skip-theme-json', $this->skip_theme_json );

		$format       = Utils\get_flag_value( $assoc_args_simple, 'format', $this->format );
		$this->format = is_string( $format ) ? $format : 'plaintext';

		$ignore_domain = (bool) Utils\get_flag_value( $assoc_args_simple, 'ignore-domain', false );

		$include = Utils\get_flag_value( $assoc_args_simple, 'include', null );
		if ( is_string( $include ) && '' !== $include ) {
			$include_paths = array_map( [ $this, 'unslashit' ], explode( ',', $include ) );
			$include_paths = array_filter(
				$include_paths,
				static function ( $path ) {
					return '' !== $path;
				}
			);
			$this->include = array_values( array_unique( $include_paths ) );
		}

		$exclude = Utils\get_flag_value( $assoc_args_simple, 'exclude', null );
		if ( is_string( $exclude ) && '' !== $exclude ) {
			$exclude_paths = array_map( [ $this, 'unslashit' ], explode( ',', $exclude ) );
			$exclude_paths = array_filter(
				$exclude_paths,
				static function ( $path ) {
					return '' !== $path;
				}
			);
			// Put user-specified exclusions before defaults so more specific exclusions
			// are not shadowed by broader default patterns (e.g. vendor vs vendor/lib.php).
			$this->exclude = array_values( array_unique( array_merge( $exclude_paths, $this->exclude ) ) );
		}

		$this->main_file_data = $this->get_main_file_data();

		if ( $ignore_domain ) {
			WP_CLI::debug( 'Extracting all strings regardless of text domain', 'audit' );
		}

		if ( ! $ignore_domain ) {
			if ( null === $this->domain ) {
				$this->domain = $this->slug;

				if ( ! empty( $this->main_file_data['Text Domain']['value'] ) && is_string( $this->main_file_data['Text Domain']['value'] ) ) {
					$this->domain = $this->main_file_data['Text Domain']['value'];
				}
			}

			WP_CLI::debug(
				sprintf(
					'Auditing strings for %s, using "%s" as text domain.',
					$this->slug,
					$this->domain
				),
				'audit'
			);
		}

		$translations = $this->extract_strings_for_audit();

		$issues = $this->collect_audit_issues( $translations );

		$this->output_results( $issues );

		// Only output summary messages in plaintext format.
		if ( 'plaintext' === $this->format ) {
			$issue_count = count( $issues );

			if ( $issue_count > 0 ) {
				WP_CLI::warning( sprintf( 'Found %d %s.', $issue_count, Utils\pluralize( 'issue', $issue_count ) ) );
			} else {
				WP_CLI::success( 'No issues found.' );
			}
		}
	}

	/**
	 * Returns the file data of the main plugin or theme file.
	 *
	 * Overrides parent method to suppress log messages when using non-plaintext formats.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	protected function get_main_file_data() {
		$files = new \IteratorIterator( new \DirectoryIterator( $this->source ) );

		/** @var \DirectoryIterator $file */
		foreach ( $files as $file ) {
			$real_path = $file->getRealPath();
			if ( false === $real_path ) {
				continue;
			}
			$stylesheet_path = null;
			$project_path    = null;

			// wp-content/themes/my-theme/style.css
			if ( $file->isFile() && 'style' === $file->getBasename( '.css' ) && $file->isReadable() ) {
				$stylesheet_path = $real_path;
				$project_path    = $real_path;
			} elseif ( $file->isDir() && ! $file->isDot() && is_readable( $real_path . '/style.css' ) ) {
				// wp-content/themes/my-themes/theme-a/style.css
				$stylesheet_path = $real_path . '/style.css';
				$project_path    = $stylesheet_path;
			}

			if ( $stylesheet_path ) {
				$theme_data = FileDataExtractor::get_file_data(
					$stylesheet_path,
					array_combine(
						$this->get_file_headers( 'theme' ),
						$this->get_file_headers( 'theme' )
					)
				);

				// Stop when it contains a valid Theme Name header.
				if ( ! empty( $theme_data['Theme Name']['value'] ) ) {
					if ( 'plaintext' === $this->format ) {
						WP_CLI::log( 'Theme stylesheet detected.' );
					}
					WP_CLI::debug( sprintf( 'Theme stylesheet: %s', $stylesheet_path ), 'audit' );

					$this->project_type = 'theme';
					if ( is_string( $project_path ) ) {
						$this->main_file_path = $project_path;
					}

					return $theme_data;
				}
			}

			// wp-content/plugins/my-plugin/my-plugin.php
			if ( $file->isFile() && $file->isReadable() && 'php' === $file->getExtension() ) {
				$plugin_data = FileDataExtractor::get_file_data(
					$real_path,
					array_combine(
						$this->get_file_headers( 'plugin' ),
						$this->get_file_headers( 'plugin' )
					)
				);

				// Stop when we find a file with a valid Plugin Name header.
				if ( ! empty( $plugin_data['Plugin Name']['value'] ) ) {
					if ( 'plaintext' === $this->format ) {
						WP_CLI::log( 'Plugin file detected.' );
					}
					WP_CLI::debug( sprintf( 'Plugin file: %s', $real_path ), 'audit' );

					$this->project_type   = 'plugin';
					$this->main_file_path = $real_path;

					return $plugin_data;
				}
			}
		}

		WP_CLI::debug( 'No valid theme stylesheet or plugin file found, treating as a regular project.', 'audit' );

		return [];
	}

	/**
	 * Extracts strings for auditing.
	 *
	 * Similar to extract_strings() in parent class but simplified for audit purposes.
	 *
	 * @return Translations A Translation set.
	 */
	protected function extract_strings_for_audit() {
		$translations = Translations::create();

		if ( $this->domain ) {
			$translations->setDomain( $this->domain );
		}

		$is_theme = isset( $this->main_file_data['Theme Name'] );

		try {
			if ( ! $this->skip_php ) {
				$options = [
					// Extract 'Template Name' headers in theme files.
					'wpExtractTemplates' => $is_theme,
					// Extract 'Title' and 'Description' headers from pattern files.
					'wpExtractPatterns'  => $is_theme,
					'include'            => $this->include,
					'exclude'            => $this->exclude,
					'extensions'         => [ 'php' ],
					'addReferences'      => $this->location,
				];
				PhpCodeExtractor::fromDirectory( $this->source, $translations, $options );
			}

			if ( ! $this->skip_blade ) {
				$options = [
					'include'       => $this->include,
					'exclude'       => $this->exclude,
					'extensions'    => [ 'blade.php' ],
					'addReferences' => $this->location,
				];
				BladeCodeExtractor::fromDirectory( $this->source, $translations, $options );
			}

			if ( ! $this->skip_js ) {
				JsCodeExtractor::fromDirectory(
					$this->source,
					$translations,
					[
						'include'       => $this->include,
						'exclude'       => $this->exclude,
						'extensions'    => [ 'js', 'jsx' ],
						'addReferences' => $this->location,
					]
				);

				MapCodeExtractor::fromDirectory(
					$this->source,
					$translations,
					[
						'include'       => $this->include,
						'exclude'       => $this->exclude,
						'extensions'    => [ 'map' ],
						'addReferences' => $this->location,
					]
				);
			}

			if ( ! $this->skip_block_json ) {
				BlockExtractor::fromDirectory(
					$this->source,
					$translations,
					[
						'schema'            => JsonSchemaExtractor::BLOCK_JSON_SOURCE,
						'schemaFallback'    => JsonSchemaExtractor::BLOCK_JSON_FALLBACK,
						// Only look for block.json files in any folder, nothing else.
						'restrictFileNames' => [ 'block.json' ],
						'include'           => $this->include,
						'exclude'           => $this->exclude,
						'extensions'        => [ 'json' ],
						'addReferences'     => $this->location,
					]
				);
			}

			if ( ! $this->skip_theme_json ) {
				JsonSchemaExtractor::fromDirectory(
					$this->source,
					$translations,
					[
						// Only look for theme.json files in any folder, nothing else.
						'restrictFileNames' => [ 'theme.json' ],
						'schema'            => JsonSchemaExtractor::THEME_JSON_SOURCE,
						'schemaFallback'    => JsonSchemaExtractor::THEME_JSON_FALLBACK,
						'include'           => $this->include,
						'exclude'           => $this->exclude,
						'extensions'        => [ 'json' ],
						'addReferences'     => $this->location,
					]
				);

				// Themes can have style variations in the top-level "styles" folder.
				// They're like theme.json but can have any name.
				if ( $is_theme ) {
					JsonSchemaExtractor::fromDirectory(
						$this->source,
						$translations,
						[
							'restrictDirectories' => [ 'styles' ],
							'schema'              => JsonSchemaExtractor::THEME_JSON_SOURCE,
							'schemaFallback'      => JsonSchemaExtractor::THEME_JSON_FALLBACK,
							'include'             => $this->include,
							'exclude'             => $this->exclude,
							'extensions'          => [ 'json' ],
							'addReferences'       => $this->location,
						]
					);
				}
			}
		} catch ( \Exception $e ) {
			WP_CLI::error( $e->getMessage() );
		}

		return $translations;
	}

	/**
	 * Collects audit issues from translations.
	 *
	 * Goes through all extracted strings to find possible mistakes.
	 *
	 * @param Translations $translations Translations object.
	 * @return array<int, array<string, mixed>> Array of issues found.
	 */
	protected function collect_audit_issues( $translations ) {
		$issues = [];

		foreach ( $translations as $translation ) {
			/** @var Translation $translation */

			$references = Translations::getReferenceList( $translation );

			// File headers don't have any file references.
			if ( empty( $references ) ) {
				continue;
			}

			$file = $references[0][0];
			$line = $references[0][1];

			$comments = $translation->getExtractedComments()->toArray();

			// Check 1: Flag strings with placeholders that should have translator comments.
			if (
				empty( $comments ) &&
				preg_match( self::SPRINTF_PLACEHOLDER_REGEX, $translation->getOriginal() ) >= 1
			) {
				$issues[] = [
					'file'    => $file,
					'line'    => $line,
					'message' => sprintf(
						'The string "%s" contains placeholders but has no "translators:" comment to clarify their meaning.',
						$translation->getOriginal()
					),
					'code'    => 'missing-translator-comment',
				];
			}

			// Check 2: Flag strings with different translator comments.
			if ( ! empty( $comments ) ) {
				// Remove plugin header information from comments.
				$comments = array_filter(
					$comments,
					function ( $comment ) {
						foreach ( $this->get_file_headers( $this->project_type ) as $file_header ) {
							if ( 0 === strpos( $comment, $file_header ) ) {
								return false;
							}
						}

						return true;
					}
				);

				$unique_comment_texts = array_unique( $comments );

				$comments_count = count( $unique_comment_texts );

				if ( $comments_count > 1 ) {
					$issues[] = [
						'file'    => $file,
						'line'    => $line,
						'message' => sprintf(
							"The string \"%s\" has %d different translator comments.\n%s",
							$translation->getOriginal(),
							$comments_count,
							implode( "\n", array_values( $unique_comment_texts ) )
						),
						'code'    => 'multiple-translator-comments',
					];
				}
			}

			$replaced                = preg_replace( self::SPRINTF_PLACEHOLDER_REGEX, '', $translation->getOriginal() );
			$non_placeholder_content = trim( is_string( $replaced ) ? $replaced : '' );

			// Check 3: Flag empty strings without any translatable content.
			if ( '' === $non_placeholder_content ) {
				$issues[] = [
					'file'    => $file,
					'line'    => $line,
					'message' => 'Found string without translatable content.',
					'code'    => 'empty-string',
				];
			}

			// Check 4: Flag strings with multiple unordered placeholders (%s %s %s vs. %1$s %2$s %3$s).
			$unordered_matches_count = preg_match_all( self::UNORDERED_SPRINTF_PLACEHOLDER_REGEX, $translation->getOriginal(), $unordered_matches );

			if ( $unordered_matches_count >= 2 ) {
				$issues[] = [
					'file'    => $file,
					'line'    => $line,
					'message' => 'Multiple placeholders should be ordered.',
					'code'    => 'unordered-placeholders',
				];
			}

			if ( Translations::hasValue( $translation->getPlural() ) ) {
				preg_match_all( self::SPRINTF_PLACEHOLDER_REGEX, $translation->getOriginal(), $single_placeholders );
				$single_placeholders = $single_placeholders[0];

				preg_match_all( self::SPRINTF_PLACEHOLDER_REGEX, (string) $translation->getPlural(), $plural_placeholders );
				$plural_placeholders = $plural_placeholders[0];

				// see https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/#plurals
				if ( count( $single_placeholders ) < count( $plural_placeholders ) ) {
					// Check 5: Flag things like _n( 'One comment', '%s Comments' )
					$issues[] = [
						'file'    => $file,
						'line'    => $line,
						'message' => 'Missing singular placeholder, needed for some languages. See https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/#plurals',
						'code'    => 'missing-singular-placeholder',
					];
				} else {
					// Reordering is fine, but mismatched placeholders is probably wrong.
					sort( $single_placeholders );
					sort( $plural_placeholders );

					// Check 6: Flag things like _n( '%s Comment (%d)', '%s Comments (%s)' )
					if ( $single_placeholders !== $plural_placeholders ) {
						$issues[] = [
							'file'    => $file,
							'line'    => $line,
							'message' => 'Mismatched placeholders for singular and plural string.',
							'code'    => 'mismatched-placeholders',
						];
					}
				}
			}
		}

		return $issues;
	}

	/**
	 * Outputs audit results in the specified format.
	 *
	 * @param array<int, array<string, mixed>> $issues Array of issues found.
	 * @return void
	 */
	protected function output_results( $issues ) {
		if ( 'json' === $this->format ) {
			$json = json_encode( $issues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
			WP_CLI::line( false !== $json ? $json : '[]' );
			return;
		}

		if ( empty( $issues ) ) {
			return;
		}

		switch ( $this->format ) {
			case 'github-actions':
				foreach ( $issues as $issue ) {
					$file    = isset( $issue['file'] ) && is_scalar( $issue['file'] ) ? (string) $issue['file'] : '';
					$line    = isset( $issue['line'] ) && is_scalar( $issue['line'] ) ? (int) $issue['line'] : 1;
					$message = isset( $issue['message'] ) && is_scalar( $issue['message'] ) ? (string) $issue['message'] : '';
					// Escape CR/LF so multiline messages don't break GitHub Actions workflow commands.
					$message = str_replace( [ "\r", "\n" ], [ '%0D', '%0A' ], $message );

					WP_CLI::line( sprintf( '::warning file=%s,line=%d::%s', $file, $line, $message ) );
				}
				break;

			case 'plaintext':
			default:
				foreach ( $issues as $issue ) {
					$file     = isset( $issue['file'] ) && is_scalar( $issue['file'] ) ? (string) $issue['file'] : '';
					$line     = isset( $issue['line'] ) && is_scalar( $issue['line'] ) ? (int) $issue['line'] : null;
					$message  = isset( $issue['message'] ) && is_scalar( $issue['message'] ) ? (string) $issue['message'] : '';
					$location = $line ? "$file:$line" : $file;

					WP_CLI::warning( sprintf( '%s: %s', $location, $message ) );
				}
				break;
		}
	}
}
