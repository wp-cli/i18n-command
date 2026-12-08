<?php

namespace WP_CLI\I18n;

use WP_CLI;
use Peast\Peast;
use Peast\Syntax\Exception as PeastException;
use Peast\Syntax\Node;
use Peast\Traverser;

final class JsFunctionsScanner {

	/**
	 * The JavaScript code to scan.
	 *
	 * @var string
	 */
	private $code;

	/**
	 * If not false, comments will be extracted.
	 *
	 * @var string|false|array<string>
	 */
	private $extract_comments = false;

	/**
	 * Holds a list of source code comments already added to a string.
	 *
	 * Prevents associating the same comment to multiple strings.
	 *
	 * @var Node\Comment[] $comments_cache
	 */
	private $comments_cache = [];

	/**
	 * @param string $code The JavaScript code to scan.
	 */
	public function __construct( $code ) {
		// Normalize newline characters.
		$this->code = str_replace( [ "\r\n", "\n\r", "\r" ], "\n", $code );
	}

	/**
	 * Enable extracting comments that start with a tag (if $tag is empty all the comments will be extracted).
	 *
	 * @param string|array<string> $tag Tag to extract.
	 * @return void
	 */
	public function enableCommentsExtraction( $tag = '' ) {
		$this->extract_comments = $tag;
	}

	/**
	 * Disable comments extraction.
	 *
	 * @return void
	 */
	public function disableCommentsExtraction() {
		$this->extract_comments = false;
	}

	/**
	 * Searches for specific functions and creates translations.
	 *
	 * @param Translations $translations Translations instance.
	 * @param array<mixed> $options      Options.
	 * @return void
	 */
	public function saveGettextFunctions( Translations $translations, array $options ) {
		$functions = isset( $options['functions'] ) && is_array( $options['functions'] ) ? array_keys( $options['functions'] ) : [];

		// Parsing is by far the most expensive part, so skip it for code that
		// can't contain any translations, and skip collecting comments if
		// none of them can matter. The checks below work on the raw code, so
		// they don't apply to code in `eval()` strings or to identifiers
		// written with Unicode escapes.
		$parse_all = $this->containsName( [ 'eval' ] ) || $this->containsEscapedName( $functions );
		if ( ! $parse_all && ! $this->containsName( $functions ) ) {
			$file = isset( $options['file'] ) && is_scalar( $options['file'] ) ? (string) $options['file'] : '';
			WP_CLI::debug( "Skipping file {$file}: no translation function calls found", 'make-pot' );
			return;
		}

		$peast_options = [
			'sourceType' => Peast::SOURCE_TYPE_MODULE,
			'comments'   => ( $parse_all && false !== $this->extract_comments ) || $this->needsComments( $functions ),
			'jsx'        => true,
		];
		$ast           = Peast::latest( $this->code, $peast_options )->parse();

		$traverser = new Traverser();

		$all_comments = [];

		/**
		 * Traverse through JS code to find and extract gettext functions.
		 *
		 * Make sure translator comments in front of variable declarations
		 * and inside nested call expressions are available when parsing the function call.
		 */
		$traverser->addFunction(
			function ( $node ) use ( &$translations, $options, &$all_comments ) {
				$functions = $options['functions'] ?? [];
				if ( ! is_array( $functions ) ) {
					return;
				}
				$file          = isset( $options['file'] ) && is_scalar( $options['file'] ) ? (string) $options['file'] : '';
				$add_reference = ! empty( $options['addReferences'] );

				foreach ( $node->getLeadingComments() as $comment ) {
					$all_comments[] = $comment;
				}

				/** @var Node\CallExpression $node */
				if ( ! $node instanceof Node\CallExpression ) {
					return;
				}

				$callee = $this->resolveExpressionCallee( $node, $functions );

				if ( ! is_array( $callee ) || ! isset( $callee['name'] ) || ! is_string( $callee['name'] ) || ! isset( $functions[ $callee['name'] ] ) ) {
					return;
				}

				foreach ( $node->getArguments() as $argument ) {
					// Support nested function calls.
					if ( method_exists( $argument, 'getLeadingComments' ) && method_exists( $argument, 'setLeadingComments' ) ) {
						$argument->setLeadingComments( $argument->getLeadingComments() + $node->getLeadingComments() );
					}
				}

				if ( isset( $callee['comments'] ) && is_array( $callee['comments'] ) ) {
					foreach ( $callee['comments'] as $comment ) {
						$all_comments[] = $comment;
					}
				}

				$domain   = null;
				$original = null;
				$context  = null;
				$plural   = null;
				$args     = [];

				foreach ( $node->getArguments() as $argument ) {
					if ( method_exists( $argument, 'getLeadingComments' ) ) {
						foreach ( $argument->getLeadingComments() as $comment ) {
							$all_comments[] = $comment;
						}
					}

					if ( method_exists( $argument, 'getType' ) ) {
						if (
							'Identifier' === $argument->getType() ||
							'Expression' === substr( $argument->getType(), -strlen( 'Expression' ) )
						) {
							$args[] = ''; // The value doesn't matter as it's unused.
							continue;
						}
					}

					if ( $argument instanceof Node\Literal ) {
						/** @var Node\Literal $argument */
						$args[] = $argument->getValue();
						continue;
					}

					if ( $argument instanceof Node\TemplateLiteral && 0 === count( $argument->getExpressions() ) ) {
						/** @var Node\TemplateLiteral $argument */
						/** @var Node\TemplateElement[] $parts */

						// Since there are no expressions within the TemplateLiteral, there is only one TemplateElement.
						$parts  = $argument->getParts();
						$args[] = $parts[0]->getValue();
						continue;
					}

					// If we reach this, an unsupported argument type has been encountered.
					// Do not try to parse this function call at all.
					return;
				}

				switch ( $functions[ $callee['name'] ] ) {
					case 'text_domain':
					case 'gettext':
						list( $original, $domain ) = array_pad( $args, 2, null );
						break;

					case 'text_context_domain':
						list( $original, $context, $domain ) = array_pad( $args, 3, null );
						break;

					case 'single_plural_number_domain':
						list( $original, $plural, $number, $domain ) = array_pad( $args, 4, null );
						break;

					case 'single_plural_number_context_domain':
						list( $original, $plural, $number, $context, $domain ) = array_pad( $args, 5, null );
						break;
				}

				if ( ! is_string( $original ) || '' === $original ) {
					return;
				}

				if ( $domain !== $translations->getDomain() && null !== $translations->getDomain() ) {
					return;
				}

				if ( isset( $options['line'] ) ) {
					$line = is_numeric( $options['line'] ) ? (int) $options['line'] : null;
				} else {
					$line = $node->getLocation()->getStart()->getLine();
				}

				$translation = $translations->insert(
					is_scalar( $context ) ? (string) $context : null,
					$original,
					is_scalar( $plural ) ? (string) $plural : null
				);

				if ( $add_reference ) {
					$translation->getReferences()->add( $file, $line );
				}

				if (
					1 === preg_match( MakePotCommand::SPRINTF_PLACEHOLDER_REGEX, $original ) ||
					1 === preg_match( MakePotCommand::UNORDERED_SPRINTF_PLACEHOLDER_REGEX, $original )
				) {
					$translation->getFlags()->add( 'js-format' );
				}

				if ( false === $this->extract_comments ) {
					return;
				}

				/** @var Node\Comment $comment */
				foreach ( $all_comments as $comment ) {
					// Comments should be before the translation.
					if ( ! $this->commentPrecedesNode( $comment, $node ) ) {
						continue;
					}

					if ( in_array( $comment, $this->comments_cache, true ) ) {
						continue;
					}

					$parsed_comment = ParsedComment::create( $comment->getRawText(), $comment->getLocation()->getStart()->getLine() );
					$prefixes       = array_filter( (array) $this->extract_comments );

					if ( $parsed_comment->checkPrefixes( $prefixes ) ) {
						$translation->getExtractedComments()->add( $parsed_comment->getComment() );

						$this->comments_cache[] = $comment;
					}
				}

				if ( isset( $parsed_comment ) ) {
					$all_comments = [];
				}
			}
		);

		/**
		 * Traverse through JS code contained within eval() to find and extract gettext functions.
		 */
		$scanner = $this;
		$traverser->addFunction(
			function ( $node ) use ( &$translations, $options, $scanner ) {
				/** @var Node\CallExpression $node */
				if ( 'CallExpression' !== $node->getType() ) {
					return;
				}

				$callee = $this->resolveExpressionCallee( $node );

				if ( ! is_array( $callee ) || 'eval' !== $callee['name'] ) {
					return;
				}

				$eval_contents = '';
				foreach ( $node->getArguments() as $argument ) {
					if ( method_exists( $argument, 'getType' ) && 'Literal' === $argument->getType() ) {
						/** @var Node\Literal $argument */
						$eval_contents = $argument->getValue();
						break;
					}
				}

				if ( ! is_string( $eval_contents ) ) {
					return;
				}

				// Override the line location to be that of the eval().
				$options['line'] = $node->getLocation()->getStart()->getLine();

				$class = get_class( $scanner );
				$evals = new $class( $eval_contents );

				$extract_comments = $options['extractComments'] ?? '';
				if ( is_string( $extract_comments ) ) {
					$evals->enableCommentsExtraction( $extract_comments );
				} elseif ( is_array( $extract_comments ) ) {
					$valid_tags = [];
					foreach ( $extract_comments as $tag ) {
						if ( is_string( $tag ) ) {
							$valid_tags[] = $tag;
						}
					}
					$evals->enableCommentsExtraction( $valid_tags );
				}

				try {
					$evals->saveGettextFunctions( $translations, $options );
				} catch ( PeastException $exception ) {
					$file = isset( $options['file'] ) && is_scalar( $options['file'] ) ? (string) $options['file'] : '';
					WP_CLI::debug(
						sprintf(
							'Could not parse eval() in %1$s on line %2$d: %3$s',
							$file,
							$options['line'],
							$exception->getMessage()
						),
						'make-pot'
					);
				}
			}
		);

		$traverser->traverse( $ast );
	}

	/**
	 * Whether the code contains any of the given names as a whole word.
	 *
	 * Every call that resolveExpressionCallee() can resolve contains the
	 * function name as a whole word: as an identifier (`__(`, `u.__(`,
	 * `(0, u.__)(`), as a string (`u["__"]`) or as a comment (`u[/* __ *\/ "a"]`).
	 *
	 * This doesn't hold for code inside string literals passed to `eval()`,
	 * as in `eval("\n__(...)")`, so callers must check for `eval` too.
	 *
	 * @param array<int|string> $names Names to look for.
	 * @return bool
	 */
	private function containsName( array $names ) {
		if ( empty( $names ) ) {
			return false;
		}

		$pattern = implode( '|', array_map( 'preg_quote', array_map( 'strval', $names ) ) );

		return 1 === preg_match( '/(?<![\w$])(?:' . $pattern . ')(?![\w$])/', $this->code );
	}

	/**
	 * Whether the code contains a Unicode escape for a character of any of the given names.
	 *
	 * Identifiers can be written with escapes, like `\u005f\u005f( 'Hello' )`
	 * for `__( 'Hello' )`. Such a call doesn't contain the name itself.
	 *
	 * @param array<int|string> $names Names to look for.
	 * @return bool
	 */
	private function containsEscapedName( array $names ) {
		if ( false === strpos( $this->code, '\\u' ) ) {
			return false;
		}

		$codes = [];
		foreach ( $names as $name ) {
			foreach ( str_split( (string) $name ) as $char ) {
				if ( ord( $char ) > 0x7f ) {
					// Not worth handling precisely for non-ASCII names.
					return true;
				}
				$codes[] = sprintf( '%x', ord( $char ) );
			}
		}

		if ( empty( $codes ) ) {
			return false;
		}

		$pattern = implode( '|', array_unique( $codes ) );

		// Either `\uXXXX` with exactly four hex digits, or `\u{X…}`.
		return 1 === preg_match( '/\\\\u(?:00(?:' . $pattern . ')|\{0*(?:' . $pattern . ')\})/i', $this->code );
	}

	/**
	 * Whether the code needs to be parsed with comments.
	 *
	 * Comments are needed for translator comments, and for the function names
	 * in mangled webpack output like `u[/* __ *\/ "a"]( "translation" )`.
	 *
	 * Only called for code that contains at least one of the function names.
	 *
	 * @param array<int|string> $functions Function names, not empty.
	 * @return bool
	 */
	private function needsComments( array $functions ) {
		if ( false !== $this->extract_comments ) {
			foreach ( (array) $this->extract_comments as $prefix ) {
				if ( '' === $prefix || false !== strpos( $this->code, $prefix ) ) {
					return true;
				}
			}
		}

		if ( empty( $functions ) ) {
			return false;
		}

		$pattern = implode( '|', array_map( 'preg_quote', array_map( 'strval', $functions ) ) );

		return 1 === preg_match( '#/\*\s*(?:' . $pattern . ')\s*\*/#', $this->code );
	}

	/**
	 * Resolve the callee of a call expression using known formats.
	 *
	 * @param Node\CallExpression  $node      The call expression whose callee to resolve.
	 * @param array<mixed>        $functions Optional map of configured function names.
	 *
	 * @return array<string, mixed>|bool Array containing the name and comments of the identifier if resolved. False if not.
	 */
	private function resolveExpressionCallee( Node\CallExpression $node, array $functions = [] ) {
		$callee = $node->getCallee();

		// If the callee is a simple identifier it can simply be returned.
		// For example: __( "translation" ).
		if ( $callee instanceof Node\Identifier ) {
			return [
				'name'     => $callee->getName(),
				'comments' => $callee->getLeadingComments(),
			];
		}

		// If the callee is a member expression resolve it to the property.
		// For example: wp.i18n.__( "translation" ) or u.__( "translation" ).
		if (
			$callee instanceof Node\MemberExpression &&
			$callee->getProperty() instanceof Node\Identifier
		) {
			// Make sure to unpack wp.i18n which is a nested MemberExpression.
			$object   = $callee->getObject();
			$comments = [];
			if ( $object instanceof Node\MemberExpression ) {
				$sub_object = $object->getObject();
				if ( method_exists( $sub_object, 'getLeadingComments' ) ) {
					$comments = $sub_object->getLeadingComments();
				}
			} elseif ( method_exists( $object, 'getLeadingComments' ) ) {
					$comments = $object->getLeadingComments();
			}

			return [
				'name'     => $callee->getProperty()->getName(),
				'comments' => $comments,
			];
		}

		// If the callee is a call expression as created by Webpack resolve it.
		// For example: Object(u.__)( "translation" ).
		if (
			$callee instanceof Node\CallExpression &&
			$callee->getCallee() instanceof Node\Identifier &&
			'Object' === $callee->getCallee()->getName() &&
			[] !== $callee->getArguments() &&
			$callee->getArguments()[0] instanceof Node\MemberExpression
		) {
			$property = $callee->getArguments()[0]->getProperty();

			// Matches minified webpack statements: Object(u.__)( "translation" ).
			if ( $property instanceof Node\Identifier ) {
				return [
					'name'     => $property->getName(),
					'comments' => $callee->getCallee()->getLeadingComments(),
				];
			}

			// Matches unminified webpack statements:
			// Object(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_7__["__"])( "translation" );
			if ( $property instanceof Node\Literal ) {
				$name = $property->getValue();

				// Matches mangled webpack statement:
				// Object(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_7__[/* __ */ "a"])( "translation" );
				// Only override the literal property name when the comment names a configured function
				// so unrelated comments (e.g. /* note */ "__") do not clobber valid property names.
				$leading_property_comments = $property->getLeadingComments();
				if ( count( $leading_property_comments ) === 1 && $leading_property_comments[0]->getKind() === 'multiline' ) {
					$comment_name = trim( $leading_property_comments[0]->getText() );
					if ( empty( $functions ) || isset( $functions[ $comment_name ] ) ) {
						$name = $comment_name;
					}
				}

				return [
					'name'     => $name,
					'comments' => $callee->getCallee()->getLeadingComments(),
				];
			}
		}

		// If the callee is an indirect function call as created by babel, resolve it.
		// For example: `(0, u.__)( "translation" )`.
		if (
			$callee instanceof Node\ParenthesizedExpression
			&& $callee->getExpression() instanceof Node\SequenceExpression
			&& 2 === count( $callee->getExpression()->getExpressions() )
			&& $callee->getExpression()->getExpressions()[0] instanceof Node\Literal
			&& [] !== $node->getArguments()
		) {
			// Matches any general indirect function call: `(0, __)( "translation" )`.
			if ( $callee->getExpression()->getExpressions()[1] instanceof Node\Identifier ) {
				return [
					'name'     => $callee->getExpression()->getExpressions()[1]->getName(),
					'comments' => $callee->getLeadingComments(),
				];
			}

			// Matches indirect function calls used by babel for module imports: `(0, _i18n.__)( "translation" )`.
			if ( $callee->getExpression()->getExpressions()[1] instanceof Node\MemberExpression ) {
				$property = $callee->getExpression()->getExpressions()[1]->getProperty();

				if ( $property instanceof Node\Identifier ) {
					return [
						'name'     => $property->getName(),
						'comments' => $callee->getLeadingComments(),
					];
				}
			}
		}

		// Unknown format.
		return false;
	}

	/**
	 * Returns whether or not a comment precedes a node.
	 * The comment must be before the node and on the same line or the one before.
	 *
	 * @param Node\Comment $comment The comment.
	 * @param Node\Node    $node    The node.
	 *
	 * @return bool Whether or not the comment precedes the node.
	 */
	private function commentPrecedesNode( Node\Comment $comment, Node\Node $node ) {
		// Comments should be on the same or an earlier line than the translation.
		if ( $node->getLocation()->getStart()->getLine() - $comment->getLocation()->getEnd()->getLine() > 1 ) {
			return false;
		}

		// Comments on the same line should be before the translation.
		if (
			$node->getLocation()->getStart()->getLine() === $comment->getLocation()->getEnd()->getLine() &&
			$node->getLocation()->getStart()->getColumn() < $comment->getLocation()->getStart()->getColumn()
		) {
			return false;
		}

		return true;
	}
}
