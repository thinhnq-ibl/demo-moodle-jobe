# Changelog

## 2.5.0-beta — 2026-12-12

- Targeted **Moodle 5.3 LTS** (`503`), PHP 8.3–8.4, MariaDB 11.4+, PostgreSQL 17+, and CodeRunner `5.10.6+`.
- Simplified the database schema in `db/install.xml` to the five active tables (`quiz_settings`, `policies`, `runs`, `contributions`, `canonical`) and added standard `db/upgrade.php`.
- Replaced single-error config-based pausing with a MUC application cache circuit breaker (`db/caches.php` `runnerstate`) that pauses for 15 seconds after 3 consecutive infrastructure failures and distinguishes Jobe busy (`outcome 21`) responses.
- Updated `execution_service` memory limit to 512 MB and validated port ranges (`1–65535`).
- Cached the admission lock factory per request in `admission.php` so same-process slot checks respect held locks.
- Granted `local/io_example_builder:review` to the `teacher` (non-editing teacher) archetype and updated `index.php` to load complete user name fields via `\core_user\fields::for_name()`.
- Migrated `before_footer` Quiz CTA rendering fully into `hook_callbacks.php`, updated `context_service` to use `$DB->sql_concat()` and `cm.deletioninprogress = 0`, and updated Mustache templates to Bootstrap 5.
- Completed Privacy API coverage across `runs`, `contributions`, `quiz_settings`, and `policies`, including atomic transaction rollbacks, `transform::datetime()`, and automatic promotion of the next duplicate contribution when a canonical author is deleted.
- Cleaned language packs (`en`/`vi`), aligned `pluginname` to `I/O Example Builder`, and expanded PHPUnit coverage (`execution_safety_test`, `normalizer_test`, `privacy_provider_test`, `workflow_test`).
