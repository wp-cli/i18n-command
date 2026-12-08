Feature: Update existing PO files from a POT file

  Background:
    Given an empty directory

  Scenario: Bail for invalid source file
    When I try `wp i18n update-po bar/baz.pot`
    Then STDERR should contain:
      """
      Error: Source file does not exist.
      """
    And the return code should be 1

  Scenario: Does nothing if there are no PO files
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.js:15
      msgid "Foo Plugin"
      msgstr ""
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 0 files.
      """
    And STDERR should be empty

  Scenario: Updates all PO files in the source directory by default
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""

      #: foo-plugin.php:30
      msgid "You have %d new message"
      msgid_plural "You have %d new messages"
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #. translators: Old Comment.
      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:60
      msgid "You have %d new message"
      msgid_plural "You have %d new messages"
      msgstr[0] "Sie haben %d neue Nachricht"
      msgstr[1] "Sie haben %d neue Nachrichten"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:30
      msgid "You have %d new message"
      msgid_plural "You have %d new messages"
      msgstr[0] "Sie haben %d neue Nachricht"
      msgstr[1] "Sie haben %d neue Nachrichten"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should not contain:
      """
      #. translators: Old Comment.
      """
    And the foo-plugin/foo-plugin-de_DE.po file should not contain:
      """
      #: foo-plugin.php:10
      """

  Scenario: Updates the specified target PO file
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #. translators: Old Comment.
      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"
      """
    And a foo-plugin/foo-plugin-es_ES.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #. translators: Old Comment.
      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot foo-plugin/foo-plugin-de_DE.po`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And the foo-plugin/foo-plugin-es_ES.po file should contain:
      """
      #. translators: Old Comment.
      """
    And the foo-plugin/foo-plugin-es_ES.po file should contain:
      """
      #: foo-plugin.php:10
      """

  Scenario: Updates all PO files in the specified target directory
    Given an empty source directory
    And an empty target directory
    And a source/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And a target/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #. translators: Old Comment.
      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"
      """
    And a target/foo-plugin-es_ES.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #. translators: Old Comment.
      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"
      """

    When I run `wp i18n update-po source/foo-plugin.pot target`
    Then STDOUT should be:
      """
      Success: Updated 2 files.
      """
    And STDERR should be empty
    And the target/foo-plugin-de_DE.po file should contain:
      """
      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And the target/foo-plugin-es_ES.po file should contain:
      """
      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
  Scenario: Return error in case of incorrect destination set
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""

      #: foo-plugin.php:30
      msgid "You have %d new message"
      msgid_plural "You have %d new messages"
      """
    When I try `wp i18n update-po foo-plugin/foo-plugin.pot foo-plugin/test`
    Then STDERR should contain:
      """
      Error: Destination file/folder does not exist.
      """
    And the return code should be 1

  Scenario: Empty target PO file
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #. translators: Old Comment.
      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"
      """
    And a foo-plugin/foo-plugin-es_ES.po file:
      """
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot foo-plugin/foo-plugin-de_DE.po`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #. translators: New Comment.
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      "X-Domain: foo-plugin\n"
      """

  Scenario: Preserves obsolete translations and file-level comments with --no-purge
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #~ msgid "Obsolete string"
      #~ msgstr "Veralteter String"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot foo-plugin/foo-plugin-de_DE.po --no-purge`
    Then STDOUT should be:
      """
      Success: Updated 0 files. 1 file unchanged.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #~ msgid "Obsolete string"
      #~ msgstr "Veralteter String"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """

  Scenario: Removes obsolete translations and comments by default
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #~ msgid "Obsolete string"
      #~ msgstr "Veralteter String"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot foo-plugin/foo-plugin-de_DE.po`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should not contain:
      """
      # Copyright (C) 2018 Foo Plugin
      """
    And the foo-plugin/foo-plugin-de_DE.po file should not contain:
      """
      #~ msgid "Obsolete string"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """

  Scenario: Updates PO-Revision-Date when updating a PO file
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2023-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2023-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:2
      msgid "Some other string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      "PO-Revision-Date:
      """
    And the foo-plugin/foo-plugin-de_DE.po file should not contain:
      """
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      """

  Scenario: Does not update PO-Revision-Date when the PO file is unchanged
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2023-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2023-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 0 files. 1 file unchanged.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      """

    When I run `cp foo-plugin/foo-plugin-de_DE.po foo-plugin/first-run.po.bak`
    And I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 0 files. 1 file unchanged.
      """
    And STDERR should be empty

    When I run `cmp foo-plugin/foo-plugin-de_DE.po foo-plugin/first-run.po.bak`
    Then the return code should be 0

  Scenario: Keeps POT file order of translations
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "First string"
      msgstr ""

      #: foo-plugin.php:10
      msgid "Second string"
      msgstr ""

      #: foo-plugin.php:20
      msgid "Third string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Language: de_DE\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:20
      msgid "Third string"
      msgstr "Dritte Zeichenfolge"

      #: foo-plugin.php:1
      msgid "First string"
      msgstr "Erste Zeichenfolge"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot foo-plugin/foo-plugin-de_DE.po`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the contents of the foo-plugin/foo-plugin-de_DE.po file should match /First string.*Second string.*Third string/s

  Scenario: Reports unchanged files when POT hasn't changed
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 0 files. 1 file unchanged.
      """
    And STDERR should be empty

  Scenario: Reports both updated and unchanged files
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:10
      msgid "Some string"
      msgstr "Some translated string"
      """
    And a foo-plugin/foo-plugin-es_ES.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      # This file is distributed under the same license as the Foo Plugin package.
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/foo-plugin\n"
      "Last-Translator: FULL NAME <EMAIL@ADDRESS>\n"
      "Language-Team: LANGUAGE <LL@li.org>\n"
      "Language: es_ES\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "POT-Creation-Date: 2018-05-02T22:06:24+00:00\n"
      "PO-Revision-Date: 2018-05-02T22:06:24+00:00\n"
      "X-Domain: foo-plugin\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:15
      msgid "Another new string"
      msgstr "Otra nueva cadena"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file. 1 file unchanged.
      """
    And STDERR should be empty

  Scenario: Keeps strings and translations that are "0"
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgctxt "start of week"
      msgid "1"
      msgstr ""

      #: foo-plugin.php:2
      msgid "0"
      msgstr ""

      #: foo-plugin.php:3
      msgid "%d item"
      msgid_plural "%d items"
      msgstr[0] ""
      msgstr[1] ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:10
      msgctxt "start of week"
      msgid "1"
      msgstr "0"

      #: foo-plugin.php:30
      msgid "%d item"
      msgid_plural "%d items"
      msgstr[0] "0"
      msgstr[1] "0"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgctxt "start of week"
      msgid "1"
      msgstr "0"

      #: foo-plugin.php:2
      msgid "0"
      msgstr ""

      #: foo-plugin.php:3
      msgid "%d item"
      msgid_plural "%d items"
      msgstr[0] "0"
      msgstr[1] "0"
      """

  Scenario: Sorts headers and flags and groups references by file
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:20
      #: build/index.js:1
      #: foo-plugin.php:10
      #, php-format,js-format
      msgid "Hello %s"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "X-Poedit-Basepath: ..\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"
      "X-Generator: Poedit 3.0\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      #, php-format,fuzzy
      msgid "Hello %s"
      msgstr "Hallo %s"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"
      "Project-Id-Version: Foo Plugin\n"
      "Report-Msgid-Bugs-To: \n"
      "X-Domain: foo-plugin\n"
      "X-Generator: Poedit 3.0\n"
      "X-Poedit-Basepath: ..\n"

      #: foo-plugin.php:20
      #: foo-plugin.php:10
      #: build/index.js:1
      #, fuzzy,js-format,php-format
      msgid "Hello %s"
      msgstr "Hallo %s"
      """

  Scenario: Reactivates obsolete translations that are back in the POT file
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      # Copyright (C) 2018 Foo Plugin
      #, fuzzy
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "X-Domain: foo-plugin\n"

      #~ msgid "Some string"
      #~ msgstr "Some translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot --no-purge`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      # Copyright (C) 2018 Foo Plugin
      #
      #, fuzzy
      msgid ""
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should not contain:
      """
      #~ msgid "Some string"
      """

  Scenario: Marks translations that are no longer in the POT file as obsolete with --no-purge
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"

      #: foo-plugin.php:2
      msgid "Removed string"
      msgstr "Removed translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot --no-purge`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #~ msgid "Removed string"
      #~ msgstr "Removed translated string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot --no-purge`
    Then STDOUT should be:
      """
      Success: Updated 0 files. 1 file unchanged.
      """

  Scenario: Marks multiline translations that are no longer in the POT file as obsolete with --no-purge
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid ""
      "Some\n"
      "string"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid ""
      "Some\n"
      "string"
      msgstr ""
      "Some translated\n"
      "string"

      #: foo-plugin.php:2
      msgid ""
      "Removed\n"
      "string"
      msgstr ""
      "Removed translated\n"
      "string"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot --no-purge`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid ""
      "Some\n"
      "string"
      msgstr ""
      "Some translated\n"
      "string"
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #~ msgid ""
      #~ "Removed\n"
      #~ "string"
      #~ msgstr ""
      #~ "Removed translated\n"
      #~ "string"
      """

  Scenario: Bails when the POT file cannot be read
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """
    And I run `chmod 000 foo-plugin/foo-plugin.pot`

    When I try `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDERR should be:
      """
      Error: Could not read source file.
      """
    And the return code should be 1
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid "Some string"
      msgstr "Some translated string"
      """

    When I run `chmod 644 foo-plugin/foo-plugin.pot`
    Then STDERR should be empty

  Scenario: Updates msgid_plural when changed in the POT file
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "%d cat"
      msgid_plural "%d felines"
      msgstr[0] ""
      msgstr[1] ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "Plural-Forms: nplurals=2; plural=(n != 1);\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "%d cat"
      msgid_plural "%d cats"
      msgstr[0] "%d Katze"
      msgstr[1] "%d Katzen"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #: foo-plugin.php:1
      msgid "%d cat"
      msgid_plural "%d felines"
      msgstr[0] "%d Katze"
      msgstr[1] "%d Katzen"
      """

  Scenario: Reports file as updated when entry flags change
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      #, php-format
      msgid "Hello %s"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "X-Domain: foo-plugin\n"

      #: foo-plugin.php:1
      msgid "Hello %s"
      msgstr "Hallo %s"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      #, php-format
      """

  Scenario: Merges references from duplicate entries in headerless POT files
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      #: file-a.php:10
      msgid "Duplicate"
      msgstr ""

      #: file-b.php:20
      msgid "Duplicate"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"

      #: file-a.php:10
      msgid "Duplicate"
      msgstr "Duplikat"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      file-a.php:10
      """
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      file-b.php:20
      """

  Scenario: Reports PO file as updated when only X-Domain changes
    Given an empty foo-plugin directory
    And a foo-plugin/foo-plugin.pot file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "X-Domain: new-domain\n"

      #: foo-plugin.php:1
      msgid "Hello"
      msgstr ""
      """
    And a foo-plugin/foo-plugin-de_DE.po file:
      """
      msgid ""
      msgstr ""
      "Project-Id-Version: Foo Plugin\n"
      "Language: de_DE\n"
      "MIME-Version: 1.0\n"
      "Content-Type: text/plain; charset=UTF-8\n"
      "Content-Transfer-Encoding: 8bit\n"
      "X-Domain: old-domain\n"

      #: foo-plugin.php:1
      msgid "Hello"
      msgstr "Hallo"
      """

    When I run `wp i18n update-po foo-plugin/foo-plugin.pot`
    Then STDOUT should be:
      """
      Success: Updated 1 file.
      """
    And STDERR should be empty
    And the foo-plugin/foo-plugin-de_DE.po file should contain:
      """
      "X-Domain: new-domain\n"
      """
