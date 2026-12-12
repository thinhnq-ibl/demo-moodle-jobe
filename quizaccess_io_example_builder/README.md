# I/O Example Builder – Quiz Integration

This Moodle quiz access rule lets teachers enable I/O Example Builder for individual quizzes. When enabled, it gives students a link to the example builder from the quiz page.

## Install and configure

1. Install CodeRunner and the main I/O Example Builder plugin (`local_io_example_builder`).
2. Place this repository's contents in `mod/quiz/accessrule/io_example_builder` in your Moodle installation.
3. Open **Site administration → Notifications** to install the plugin.
4. Edit a quiz containing CodeRunner questions, enable I/O Example Builder in the quiz settings, and save. Open the quiz as a student to check the link to the example builder.

For an existing `quizaccess_testcaseexchange` installation, follow the migration in the [main component's release notes](https://github.com/thinhnq-ibl/moodle-local_io_example_builder/blob/mvp/RELEASE.md#move-an-existing-beta-installation).

## Project information

- Moodle component: `quizaccess_io_example_builder`
- Source snapshot: `2.3.3-mvp-beta`
- Required main plugin build: `2026121203` or newer
- [GPL-3.0-or-later license](COPYING)
