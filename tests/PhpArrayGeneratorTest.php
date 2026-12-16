<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\PhpArrayGenerator;
use WP_CLI\I18n\Translations;
use WP_CLI\Tests\TestCase;

class PhpArrayGeneratorTest extends TestCase {
	private function get_translations(): Translations {
		$translations = Translations::create();
		$translations->insert( null, 'Save' )->translate( 'Speichern' );
		$translations->insert( null, 'Delete forever' )->translate( 'Löschen' )->getFlags()->add( 'fuzzy' );

		return $translations;
	}

	public function test_skips_fuzzy_translations_by_default(): void {
		$result = PhpArrayGenerator::generate( $this->get_translations() );

		$this->assertSame( [ 'Save' => 'Speichern' ], $result['messages'] );
	}

	public function test_includes_fuzzy_translations_when_requested(): void {
		$result = PhpArrayGenerator::generate( $this->get_translations(), [ 'includeFuzzy' => true ] );

		$this->assertSame(
			[
				'Save'           => 'Speichern',
				'Delete forever' => 'Löschen',
			],
			$result['messages']
		);
	}
}
