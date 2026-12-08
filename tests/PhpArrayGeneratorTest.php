<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\PhpArrayGenerator;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class PhpArrayGeneratorTest extends TestCase {

	public function test_preserves_zero_context(): void {
		$translations = Translations::create( 'foo-plugin', 'de_DE' );
		$translations->insert( '0', 'Hello' )->translate( 'Hallo mit Kontext 0' );
		$translations->insert( null, 'Hello' )->translate( 'Hallo ohne Kontext' );

		$result = PhpArrayGenerator::generate( $translations );

		$this->assertIsArray( $result['messages'] );
		$this->assertSame( 'Hallo mit Kontext 0', $result['messages']["0\x04Hello"] );
		$this->assertSame( 'Hallo ohne Kontext', $result['messages']['Hello'] );
	}

	public function test_does_not_append_nul_byte_when_plural_translations_are_empty(): void {
		$translations = Translations::fromPoString(
			<<<'PO'
msgid ""
msgstr ""
"Language: de_DE\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"
"X-Domain: foo-plugin\n"

msgid "%d item"
msgid_plural "%d items"
msgstr[0] "%d Eintrag"
msgstr[1] ""

PO
		);

		$result = PhpArrayGenerator::generate( $translations );

		$this->assertIsArray( $result['messages'] );
		$this->assertSame( '%d Eintrag', $result['messages']['%d item'] );
	}

	public function test_preserves_zero_plural_translation(): void {
		$translations = Translations::fromPoString(
			<<<'PO'
msgid ""
msgstr ""
"Language: de_DE\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"
"X-Domain: foo-plugin\n"

msgid "%d item"
msgid_plural "%d items"
msgstr[0] "0"
msgstr[1] "0"

PO
		);

		$result = PhpArrayGenerator::generate( $translations );

		$this->assertIsArray( $result['messages'] );
		$this->assertSame( "0\x00" . '0', $result['messages']['%d item'] );
	}
}
