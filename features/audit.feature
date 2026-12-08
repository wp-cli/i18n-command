Feature: Audit strings in a WordPress project

  Background:
    Given a WP install

  Scenario: Audits a plugin for translation issues
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s', 'foo-plugin' );
      """

    When I try `wp i18n audit foo-plugin`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: The string "Hello %s" contains placeholders but has no "translators:" comment to clarify their meaning.
      """
    And STDERR should contain:
      """
      Warning: Found 1 issue.
      """
    And the return code should be 0

  Scenario: Audits a plugin and finds no issues
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello World', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin`
    Then STDOUT should contain:
      """
      Success: No issues found.
      """
    And STDERR should be empty

  Scenario: Outputs audit results as JSON
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --format=json`
    Then STDOUT should contain:
      """
      "file": "foo-plugin.php"
      """
    And STDOUT should contain:
      """
      "line": 7
      """
    And STDOUT should contain:
      """
      "message": "The string \"Hello %s\" contains placeholders but has no \"translators:\" comment to clarify their meaning."
      """
    And STDOUT should contain:
      """
      "code": "missing-translator-comment"
      """

  Scenario: Outputs audit results in GitHub Actions format
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --format=github-actions`
    Then STDOUT should contain:
      """
      ::warning file=foo-plugin.php,line=7::The string "Hello %s" contains placeholders but has no "translators:" comment to clarify their meaning.
      """

  Scenario: Detects multiple unordered placeholders
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s %s', 'foo-plugin' ); // phpcs:ignore WordPress.WP.I18n.UnorderedPlaceholdersText -- Unordered on purpose, this is what the audit is expected to flag.
      """

    When I try `wp i18n audit foo-plugin`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: Multiple placeholders should be ordered.
      """

  Scenario: Detects strings without translatable content
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( '%s', 'foo-plugin' );
      """

    When I try `wp i18n audit foo-plugin`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: Found string without translatable content.
      """

  Scenario: Detects multiple translator comments
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      /* translators: Comment 1 */
      __( 'Hello World', 'foo-plugin' );

      /* translators: Comment 2 */
      __( 'Hello World', 'foo-plugin' );
      """

    When I try `wp i18n audit foo-plugin`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:
      """
    And STDERR should contain:
      """
      different translator comments
      """

  Scenario: Detects missing singular placeholder
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      _n( 'One comment', '%s Comments', $count, 'foo-plugin' );
      """

    When I try `wp i18n audit foo-plugin`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: Missing singular placeholder, needed for some languages.
      """

  Scenario: Detects mismatched placeholders in plural strings
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      _n( '%s Comment', '%d Comments', $count, 'foo-plugin' );
      """

    When I try `wp i18n audit foo-plugin`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: Mismatched placeholders for singular and plural string.
      """

  Scenario: Respects --ignore-domain flag
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s', 'different-domain' );
      """

    When I try `wp i18n audit foo-plugin --ignore-domain`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: The string "Hello %s" contains placeholders but has no "translators:" comment to clarify their meaning.
      """

  Scenario: Respects --skip-php flag
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --skip-php`
    Then STDOUT should contain:
      """
      Success: No issues found.
      """

  Scenario: Shows file before warning message in plaintext format
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello %s', 'foo-plugin' );
      """

    When I try `wp i18n audit foo-plugin --format=plaintext`
    Then STDERR should contain:
      """
      Warning: foo-plugin.php:7: The string "Hello %s" contains placeholders but has no "translators:" comment to clarify their meaning.
      """

  Scenario: Preserves default exclusions and strips slashes when --exclude is passed
    Given an empty foo-plugin directory
    And an empty foo-plugin/vendor directory
    And an empty foo-plugin/custom-excluded directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello World', 'foo-plugin' );
      """
    And a foo-plugin/vendor/lib.php file:
      """
      <?php
      __( 'Vendor %s', 'foo-plugin' );
      """
    And a foo-plugin/custom-excluded/file.php file:
      """
      <?php
      __( 'Excluded %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --exclude=/custom-excluded/`
    Then STDOUT should contain:
      """
      Success: No issues found.
      """
    And STDERR should be empty

  Scenario: Outputs empty JSON array when no issues are found with --format=json
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      __( 'Hello World', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --format=json`
    Then STDOUT should be:
      """
      []
      """
    And STDERR should be empty

  Scenario: Escapes newlines in multiline GitHub Actions annotations
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */

      /* translators: Comment 1 */
      __( 'Hello World', 'foo-plugin' );

      /* translators: Comment 2 */
      __( 'Hello World', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --format=github-actions`
    Then STDOUT should be:
      """
      ::warning file=foo-plugin.php,line=8::The string "Hello World" has 2 different translator comments.%0Atranslators: Comment 1%0Atranslators: Comment 2
      """
    And STDERR should be empty

  Scenario: Strips leading and trailing slashes when --include is passed
    Given an empty foo-plugin directory
    And an empty foo-plugin/included directory
    And an empty foo-plugin/other directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */
      """
    And a foo-plugin/included/file.php file:
      """
      <?php
      __( 'Included %s', 'foo-plugin' );
      """
    And a foo-plugin/other/file.php file:
      """
      <?php
      __( 'Other %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --include=/included/ --format=json`
    Then STDOUT should contain:
      """
      "file": "included/file.php"
      """
    And STDOUT should not contain:
      """
      other
      """
    And STDERR should be empty

  Scenario: Detects nested theme stylesheet and audits using its text domain
    Given an empty my-themes directory
    And an empty my-themes/theme-a directory
    And a my-themes/theme-a/style.css file:
      """
      /*
      Theme Name: Theme A
      Text Domain: theme-a
      */
      """
    And a my-themes/theme-a/index.php file:
      """
      <?php
      __( 'Hello %s', 'theme-a' );
      """

    When I run `wp i18n audit my-themes --format=json`
    Then STDOUT should contain:
      """
      "file": "theme-a/index.php"
      """
    And STDERR should be empty

  Scenario: Preserves path "0" in --include and --exclude selectors
    Given an empty foo-plugin directory
    And an empty foo-plugin/0 directory
    And an empty foo-plugin/other directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */
      """
    And a foo-plugin/0/zero.php file:
      """
      <?php
      __( 'Zero %s', 'foo-plugin' );
      """
    And a foo-plugin/other/other.php file:
      """
      <?php
      __( 'Other %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --include=0 --format=json`
    Then STDOUT should contain:
      """
      "file": "0/zero.php"
      """
    And STDOUT should not contain:
      """
      other/other.php
      """
    And STDERR should be empty

    When I run `wp i18n audit foo-plugin --exclude=0 --format=json`
    Then STDOUT should contain:
      """
      "file": "other/other.php"
      """
    And STDOUT should not contain:
      """
      0/zero.php
      """
    And STDERR should be empty

  Scenario: Explicit --exclude takes precedence over matching --include despite default exclusions
    Given an empty foo-plugin directory
    And an empty foo-plugin/vendor directory
    And a foo-plugin/foo-plugin.php file:
      """
      <?php
      /**
       * Plugin Name: Foo Plugin
       * Text Domain: foo-plugin
       */
      """
    And a foo-plugin/vendor/lib.php file:
      """
      <?php
      __( 'Vendor %s', 'foo-plugin' );
      """

    When I run `wp i18n audit foo-plugin --include=vendor/lib.php --exclude=vendor/lib.php --format=json`
    Then STDOUT should be:
      """
      []
      """
    And STDERR should be empty
