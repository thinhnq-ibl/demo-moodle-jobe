# I/O Example Builder 2.5.0-beta

Public beta release of the Moodle components `local_io_example_builder` (`2.5.0-beta`, `2026121205`) and `quizaccess_io_example_builder` (`2.4.0-beta`, `2026121205`).

## Compatibility & verification summary

- **Verified runtime stack:** Moodle 5.3.2+ LTS (`503`), PHP 8.4.28, MariaDB 11.4.14, CodeRunner `v5.10.6` (`2026092600`), `qbehaviour_adaptive_adapted_for_coderunner` `v1.4.8`, and isolated `trampgeek/jobeinabox` behind Caddy HTTPS TLS.
- **Automated checks:**
  - `php -l` across all PHP files in both plugins: 0 syntax errors.
  - Moodle `admin/cli/check_database_schema.php`: schema OK.
  - Moodle PHPUnit (`local_io_example_builder_testsuite` + `quizaccess_io_example_builder_testsuite`): 20 tests, 76 assertions passed.
  - Live HTTP & CLI end-to-end verification on Moodle 5.3 LTS + real HTTPS Jobe: health check, role isolation (student, editing teacher, non-editing teacher, outsider), match/mismatch/deduplication, server-side output hiding, concurrency slot enforcement, Jobe pool isolation & outage recovery, container log inspection, and Privacy API export/deletion with canonical promotion.

## Installation notes

Follow the steps in [README.md](README.md) to install CodeRunner, both I/O Example Builder components, and a dedicated HTTPS Jobe runner. For source issues and bug reports, open an issue at <https://github.com/thinhnq-ibl/demo-moodle-jobe/issues>.
