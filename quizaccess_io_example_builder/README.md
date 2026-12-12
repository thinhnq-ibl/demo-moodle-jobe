# I/O Example Builder – Quiz Integration

This Moodle quiz access rule lets teachers enable **I/O Example Builder** directly from quiz settings for eligible practice quizzes (maximum grade `0`, no time limit, and not using separate groups). When enabled, it renders a direct action button to the builder on the quiz view page for users with `local/io_example_builder:view`, and preserves quiz settings and question policies across quiz backup, restore, and duplication.

## Supported platforms

- **Moodle:** 5.3 LTS (`2026100500`, branch `503`)
- **Required plugin:** `local_io_example_builder` `1.0.0` (`2026121206`) or newer

## Install and configure

1. Install CodeRunner (`qtype_coderunner`) and `local_io_example_builder` (plus a dedicated self-hosted HTTPS Jobe server configured in `local_io_example_builder`).
2. Place this plugin in `public/mod/quiz/accessrule/io_example_builder` in your Moodle installation.
3. Open **Site administration → Notifications** (or run `php admin/cli/upgrade.php`) to complete installation.
4. Edit a practice quiz (maximum grade `0`, no time limit, no separate groups) containing eligible CodeRunner Python 3 questions, enable **I/O Example Builder**, and save.

## Project information

- **Component:** `quizaccess_io_example_builder`
- **Release:** `1.0.0` (`2026121206`, `MATURITY_BETA`)
- **Required main plugin build:** `2026121206` or newer
- **Bug tracker & support:** <https://github.com/thinhnq-ibl/demo-moodle-jobe/issues>
- **License:** [GPL-3.0-or-later](COPYING)
