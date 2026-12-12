# Changelog

## 2.4.0-beta — 2026-12-12

- Targeted **Moodle 5.3 LTS** (`503`) and aligned dependency to `local_io_example_builder` `2.5.0-beta` (`2026121205`).
- Added `validate_settings_form_fields()` to reject enabling the rule on graded, timed, or separate-groups quizzes with a clear form validation error.
- Added `local/io_example_builder:view` capability check in `description()` and migrated banner markup to Bootstrap 5 (`me-3`, `fw-bold`).
- Added standard `db/upgrade.php`, aligned `privacy:metadata` language strings, and added PHPUnit tests in `tests/rule_test.php`.
