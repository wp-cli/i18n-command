<?php

namespace WP_CLI\I18n;

use Gettext\Scanner\ParsedFunction;
use Gettext\Scanner\PhpFunctionsScanner as GettextPhpFunctionsScanner;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\NodeTraverser;

/**
 * Finds function calls and their arguments in PHP code.
 *
 * Unlike the scanner of gettext/php-scanner, this one recovers from syntax errors
 * instead of skipping the whole file.
 */
class PhpFunctionsScanner extends GettextPhpFunctionsScanner {

	/**
	 * {@inheritdoc}
	 *
	 * @return ParsedFunction[]
	 */
	public function scan( string $code, string $filename ): array {
		$ast = $this->parser->parse( $code, new Collecting() );

		if ( empty( $ast ) ) {
			return [];
		}

		$visitor = $this->createNodeVisitor( $filename );

		// Lets the visitor find comments that are not attached to any node,
		// like the ones in front of a ternary operator. The parser created by
		// gettext/php-scanner has getTokens() with both nikic/php-parser 4 and 5.
		if ( method_exists( $this->parser, 'getTokens' ) ) {
			$visitor->setTokens( $this->parser->getTokens() );
		}

		$traverser = new NodeTraverser();
		$traverser->addVisitor( $visitor );
		$traverser->traverse( $ast );

		return $visitor->getFunctions();
	}
}
