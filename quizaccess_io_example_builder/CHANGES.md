# Changelog

## 1.0.0 — 2026-12-12

Initial public beta release targeting Moodle 5.3 LTS (`503`) with dependency on `local_io_example_builder` `1.0.0` (`2026121206`):

- Added Quiz settings toggle (`Enable I/O Example Builder`) with `validate_settings_form_fields()` restricting activation to ungraded, untimed practice quizzes without separate groups.
- Added flush-left action button in `description()` gated by `local/io_example_builder:view`.
- Added Moodle 2 backup and restore subplugin classes (`backup/moodle2/`) preserving quiz settings and per-question policies across quiz duplication and course restore.
- Delegated `delete_settings()` cleanup to `local_io_example_builder` and added PHPUnit coverage in `tests/rule_test.php`.
