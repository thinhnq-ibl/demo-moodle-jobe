# I/O Example Builder 1.0.0

Initial public beta release of `local_io_example_builder` (`1.0.0`, `2026121206`) and companion subplugin `quizaccess_io_example_builder` (`1.0.0`, `2026121206`).

## Compatibility & verification summary

- **Target platform:** Moodle 5.3 LTS (`503`), PHP 8.3–8.4, MySQL 8.4+ / MariaDB 11.4+ / PostgreSQL 17+, CodeRunner `v5.10.6` (`2026092600`), `qbehaviour_adaptive_adapted_for_coderunner` `v1.4.8`, and a dedicated self-hosted `trampgeek/jobeinabox` instance behind HTTPS TLS.
- **Automated & runtime checks:**
  - `php -l` across all plugin PHP files: 0 syntax errors.
  - Official `moodlehq/moodle-cs` (`moodle` standard): 0 errors, 0 warnings across both plugins.
  - Moodle `admin/cli/check_database_schema.php`: schema OK.
  - Moodle PHPUnit suites (`local_io_example_builder_testsuite`, `quizaccess_io_example_builder_testsuite`, and core Privacy API compliance): all tests passing.
  - Live runtime verification on Moodle 5.3.2+ LTS + MariaDB 11.4.14 + real HTTPS Jobe: health check, role isolation, pre-Jobe duplicate prevention, server-side output hiding, concurrency slot limits, Jobe pool isolation & outage recovery, course/quiz deletion cascades, quiz backup/restore roundtrip, and Privacy API export/deletion.

## Installation notes

Follow [README.md](README.md) to install CodeRunner, both I/O Example Builder components, and a dedicated HTTPS Jobe runner. Report bugs or feature requests at <https://github.com/thinhnq-ibl/demo-moodle-jobe/issues>.
