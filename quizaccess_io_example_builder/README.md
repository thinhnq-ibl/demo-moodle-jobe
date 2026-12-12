# I/O Example Builder – Quiz Integration

This Moodle quiz access rule lets teachers enable **I/O Example Builder** directly from quiz settings for eligible practice quizzes (maximum grade `0`, no time limit, and not using separate groups). When enabled, it renders a direct banner and link to the builder for users with `local/io_example_builder:view`.

## Supported platforms

- **Moodle:** 5.3 LTS (`2026100500`, branch `503`)
- **Required plugin:** `local_io_example_builder` `2.5.0-beta` (`2026121205`) or newer

## Install and configure

1. Install CodeRunner and `local_io_example_builder`.
2. Place this plugin in `public/mod/quiz/accessrule/io_example_builder` in your Moodle installation.
3. Open **Site administration → Notifications** (or run `php admin/cli/upgrade.php`) to complete installation.
4. Edit a practice quiz (maximum grade `0`, no time limit, no separate groups) containing eligible CodeRunner Python 3 questions, enable **I/O Example Builder**, and save.

## Project information

- **Component:** `quizaccess_io_example_builder`
- **Release:** `2.4.0-beta` (`2026121205`)
- **Required main plugin build:** `2026121205` or newer
- **Bug tracker & support:** <https://github.com/thinhnq-ibl/demo-moodle-jobe/issues>
- **License:** [GPL-3.0-or-later](COPYING)
