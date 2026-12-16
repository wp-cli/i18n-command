<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\JedGenerator;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class JedGeneratorTest extends TestCase {
	private function get_translations(): Translations {
		$translations = Translations::create();
		$translations->insert( null, 'Save' )->translate( 'Speichern' );
		$translations->insert( null, 'Delete forever' )->translate( 'Löschen' )->getFlags()->add( 'fuzzy' );

		return $translations;
	}

	public function test_skips_fuzzy_translations_by_default(): void {
		$messages = JedGenerator::buildMessages( $this->get_translations() );

		$this->assertSame( [ 'Save' => [ 'Speichern' ] ], $messages );
	}

	public function test_includes_fuzzy_translations_when_requested(): void {
		$messages = JedGenerator::buildMessages( $this->get_translations(), true );

		$this->assertSame(
			[
				'Save'           => [ 'Speichern' ],
				'Delete forever' => [ 'Löschen' ],
			],
			$messages
		);
	}
}
