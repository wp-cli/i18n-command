<?php

namespace WP_CLI\I18n\Tests;

use WP_CLI;
use WP_CLI\I18n\Translations;
use WP_CLI\I18n\UpdatePoCommand;
use WP_CLI\Loggers\Execution;
use WP_CLI\Tests\TestCase;

class UpdatePoCommandTest extends TestCase {

	/**
	 * @var string
	 */
	private $dir;

	/**
	 * @var \WP_CLI\Loggers\Base|null
	 */
	private $previous_logger;

	public function set_up() {
		parent::set_up();

		$logger                = WP_CLI::get_logger();
		$this->previous_logger = $logger instanceof \WP_CLI\Loggers\Base ? $logger : null;
		$this->dir             = sys_get_temp_dir() . '/' . uniqid( 'wp-cli-i18n-update-po-test-', true );
		mkdir( $this->dir );
	}

	public function tear_down() {
		WP_CLI::set_logger( $this->previous_logger ?? new Execution() );

		$files = glob( $this->dir . '/*' );
		if ( false !== $files ) {
			array_map( 'unlink', $files );
		}
		rmdir( $this->dir );

		parent::tear_down();
	}

	public function test_updates_changed_msgid_plural_and_reports_file_updated(): void {
		$pot = "$this->dir/foo.pot";
		$po  = "$this->dir/foo-de_DE.po";

		file_put_contents(
			$pot,
			<<<'POT'
msgid ""
msgstr ""
"Project-Id-Version: Foo\n"
"X-Domain: foo\n"

#: foo.php:1
msgid "%d cat"
msgid_plural "%d felines"
msgstr[0] ""
msgstr[1] ""

POT
		);

		file_put_contents(
			$po,
			<<<'PO'
msgid ""
msgstr ""
"Project-Id-Version: Foo\n"
"Language: de_DE\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\n"
"X-Domain: foo\n"

#: foo.php:1
msgid "%d cat"
msgid_plural "%d cats"
msgstr[0] "%d Katze"
msgstr[1] "%d Katzen"

PO
		);

		$logger = new Execution();
		WP_CLI::set_logger( $logger );

		$command = new UpdatePoCommand();
		$command( [ $pot, $po ], [] );

		$this->assertStringContainsString( 'Updated 1 file.', $logger->stdout );

		$updated     = Translations::fromPoFiles( $po );
		$translation = $updated->find( null, '%d cat' );
		$this->assertNotNull( $translation );
		$this->assertSame( '%d felines', $translation->getPlural() );
		$this->assertSame( '%d Katze', $translation->getTranslation() );
		$this->assertSame( [ '%d Katzen' ], $translation->getPluralTranslations() );
	}

	public function test_reports_file_updated_when_flags_change(): void {
		$pot = "$this->dir/foo.pot";
		$po  = "$this->dir/foo-de_DE.po";

		file_put_contents(
			$pot,
			<<<'POT'
msgid ""
msgstr ""
"Project-Id-Version: Foo\n"
"X-Domain: foo\n"

#: foo.php:1
#, php-format
msgid "Hello %s"
msgstr ""

POT
		);

		file_put_contents(
			$po,
			<<<'PO'
msgid ""
msgstr ""
"Project-Id-Version: Foo\n"
"Language: de_DE\n"
"X-Domain: foo\n"

#: foo.php:1
msgid "Hello %s"
msgstr "Hallo %s"

PO
		);

		$logger = new Execution();
		WP_CLI::set_logger( $logger );

		$command = new UpdatePoCommand();
		$command( [ $pot, $po ], [] );

		$this->assertStringContainsString( 'Updated 1 file.', $logger->stdout );
		$this->assertStringNotContainsString( 'unchanged', $logger->stdout );
	}

	public function test_reports_file_updated_when_domain_changes(): void {
		$pot = "$this->dir/foo.pot";
		$po  = "$this->dir/foo-de_DE.po";

		file_put_contents(
			$pot,
			<<<'POT'
msgid ""
msgstr ""
"Project-Id-Version: Foo\n"
"X-Domain: new-domain\n"

#: foo.php:1
msgid "Hello"
msgstr ""

POT
		);

		file_put_contents(
			$po,
			<<<'PO'
msgid ""
msgstr ""
"Project-Id-Version: Foo\n"
"Language: de_DE\n"
"X-Domain: old-domain\n"

#: foo.php:1
msgid "Hello"
msgstr "Hallo"

PO
		);

		$logger = new Execution();
		WP_CLI::set_logger( $logger );

		$command = new UpdatePoCommand();
		$command( [ $pot, $po ], [] );

		$this->assertStringContainsString( 'Updated 1 file.', $logger->stdout );
		$this->assertStringNotContainsString( 'unchanged', $logger->stdout );

		$updated = Translations::fromPoFiles( $po );
		$this->assertSame( 'new-domain', $updated->getDomain() );
	}
}
