<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI\I18n\MakeJsonCommand;
use WP_CLI\Tests\TestCase;

class MakeJsonCommandTest extends TestCase {

	/**
	 * @var string
	 */
	private $dir;

	public function set_up() {
		parent::set_up();

		$this->dir = sys_get_temp_dir() . '/' . uniqid( 'wp-cli-i18n-make-json-test-', true );
		mkdir( $this->dir );
	}

	public function tear_down() {
		$files = glob( $this->dir . '/*' );
		if ( false !== $files ) {
			array_map( 'unlink', $files );
		}
		rmdir( $this->dir );

		parent::tear_down();
	}

	public function test_ignores_extensionless_file_references(): void {
		$po = "$this->dir/foo-plugin-de_DE.po";

		file_put_contents(
			$po,
			<<<'PO'
msgid ""
msgstr ""
"Language: de_DE\n"
"X-Domain: foo-plugin\n"

#: bin/script:10
msgid "CLI String"
msgstr "CLI Zeichenkette"

#: app.js:5
msgid "JS String"
msgstr "JS Zeichenkette"

PO
		);

		$command = new MakeJsonCommand();
		$command( [ $po, $this->dir ], [] );

		$json_files = glob( $this->dir . '/*.json' );
		$this->assertIsArray( $json_files );
		$this->assertCount( 1, $json_files );
		$this->assertFileExists( $this->dir . '/foo-plugin-de_DE-' . md5( 'app.js' ) . '.json' );
		$this->assertFileDoesNotExist( $this->dir . '/foo-plugin-de_DE-' . md5( 'bin/script' ) . '.json' );
	}

	public function test_ignores_disabled_obsolete_entries(): void {
		$po = "$this->dir/foo-plugin-de_DE.po";

		file_put_contents(
			$po,
			<<<'PO'
msgid ""
msgstr ""
"Language: de_DE\n"
"X-Domain: foo-plugin\n"

#: obsolete.js:10
#~ msgid "Old JS String"
#~ msgstr "Alter JS String"

#: active.js:5
msgid "Active JS String"
msgstr "Aktiver JS String"

PO
		);

		$command = new MakeJsonCommand();
		$command( [ $po, $this->dir ], [] );

		$json_files = glob( $this->dir . '/*.json' );
		$this->assertIsArray( $json_files );
		$this->assertCount( 1, $json_files );
		$this->assertFileExists( $this->dir . '/foo-plugin-de_DE-' . md5( 'active.js' ) . '.json' );
		$this->assertFileDoesNotExist( $this->dir . '/foo-plugin-de_DE-' . md5( 'obsolete.js' ) . '.json' );
	}

	public function test_escapes_regex_metacharacters_in_custom_extensions(): void {
		$po = "$this->dir/foo-plugin-de_DE.po";

		file_put_contents(
			$po,
			<<<'PO'
msgid ""
msgstr ""
"Language: de_DE\n"
"X-Domain: foo-plugin\n"

#: app.min.js+:5
msgid "Custom Ext String"
msgstr "Benutzerdefinierter String"

#: bin/script:10
msgid "No Ext String"
msgstr "Ohne Erweiterung"

PO
		);

		$command = new MakeJsonCommand();
		$command( [ $po, $this->dir ], [ 'extensions' => 'js+,' ] );

		$json_files = glob( $this->dir . '/*.json' );
		$this->assertIsArray( $json_files );
		$this->assertCount( 1, $json_files );
		$this->assertFileExists( $this->dir . '/foo-plugin-de_DE-' . md5( 'app.js+' ) . '.json' );
		$this->assertFileDoesNotExist( $this->dir . '/foo-plugin-de_DE-' . md5( 'bin/script' ) . '.json' );
	}
}
