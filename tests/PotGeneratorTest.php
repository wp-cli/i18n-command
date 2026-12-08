<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\PotGenerator;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class PotGeneratorTest extends TestCase {
	public function test_adds_correct_amount_of_plural_strings(): void {
		$translations = Translations::create();

		$translations->insert( null, '%d cat', '%d cats' );

		$result = PotGenerator::toString( $translations );

		$this->assertStringContainsString( 'msgid "%d cat"', $result );
		$this->assertStringContainsString( 'msgid_plural "%d cats"', $result );
		$this->assertStringContainsString( 'msgstr[0] ""', $result );
		$this->assertStringContainsString( 'msgstr[1] ""', $result );
	}

	public function test_set_comment_before_headers_resets_previous_comments(): void {
		$translations = Translations::create();

		try {
			PotGenerator::setCommentBeforeHeaders( 'First comment' );
			PotGenerator::setCommentBeforeHeaders( 'Second comment' );

			$result = PotGenerator::toString( $translations );

			$this->assertStringNotContainsString( '# First comment', $result );
			$this->assertStringContainsString( '# Second comment', $result );

			PotGenerator::setCommentBeforeHeaders( '' );
			$cleared = PotGenerator::toString( $translations );
			$this->assertStringNotContainsString( '# Second comment', $cleared );
		} finally {
			PotGenerator::setCommentBeforeHeaders( '' );
		}
	}

	public function test_escapes_special_characters_in_header_values(): void {
		$translations = Translations::create();
		$translations->getHeaders()->set( 'Project-Id-Version', 'My "Awesome" \\ Plugin 1.0' );

		$result = PotGenerator::toString( $translations );

		$this->assertStringContainsString( '"Project-Id-Version: My \"Awesome\" \\\\ Plugin 1.0\n"', $result );

		$reloaded = Translations::fromPoString( $result );
		$this->assertSame( 'My "Awesome" \\ Plugin 1.0', $reloaded->getHeaders()->get( 'Project-Id-Version' ) );
	}

	public function test_prefixes_continuation_lines_for_multiline_disabled_entries(): void {
		$translations = Translations::create();
		$translations->insert( null, "Removed\nstring" )->translate( "Removed\ntranslation" )->disable();

		$result = PotGenerator::toString( $translations );

		$this->assertStringContainsString( "#~ msgid \"\"\n#~ \"Removed\\n\"\n#~ \"string\"", $result );
		$this->assertStringContainsString( "#~ msgstr \"\"\n#~ \"Removed\\n\"\n#~ \"translation\"", $result );
	}
}
