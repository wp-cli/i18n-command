<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\IterableCodeExtractor;
use WP_CLI\I18n\Translations;

class TestIterableCodeExtractor {
	use IterableCodeExtractor;

	/**
	 * No-op implementation of the method the IterableCodeExtractor trait relies on.
	 *
	 * @param string       $text         The text to extract strings from.
	 * @param Translations $translations Translations instance to add strings to.
	 * @param array<mixed> $options      Extraction options.
	 * @return void
	 */
	public static function fromString( $text, Translations $translations, array $options = [] ) {
	}
}
