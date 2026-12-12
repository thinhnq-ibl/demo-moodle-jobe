# I/O Example Builder 2.4.4 beta

The Moodle components are `local_io_example_builder` and `quizaccess_io_example_builder`. Existing beta installations can transfer their data with the migration below. New sites can follow the installation steps in the [README](README.md).

## Move an existing beta installation

1. If needed, upgrade the original `local_testcase_exchange` plugin to `2.4.2-mvp-beta` (build `2026121202`) first. Back up the database and Moodle data directory, enable maintenance mode, and stop background workers.
2. Keep the original plugins installed during the migration. Install both new components, then run `php local/io_example_builder/cli/migrate_legacy.php --execute` from the Moodle directory before configuring the new builder or accepting submissions.
3. Verify that the new component has the expected quiz settings, examples, AI disclosures, runner configuration and role permissions. If you use `$CFG->forced_plugin_settings`, switch the applicable keys to `local_io_example_builder` in Moodle configuration.
4. After verification, uninstall `quizaccess_testcaseexchange` through Moodle and remove its source folder. Then uninstall `local_testcase_exchange` and remove its source folder. Uninstalling the old main component deletes the original copy of its data. The new component has its own tables. Resume background workers and disable maintenance mode after cutover. Update any bookmarks to use `/local/io_example_builder/`.

The migration copies the original rows with their IDs and links intact. A repeated run after successful migration leaves the imported data in place. Existing security settings come from the 2.4.2 beta, which disables legacy execution modes. Verify the isolated Jobe runner and the eligible practice quizzes before reopening access.

## Checks before Marketplace submission

- Verify clean install and upgrade on the supported Moodle and CodeRunner versions.
- Verify feedback, duplicate publication, private AI text and both output settings as a student and teacher.
- Verify that legacy execution modes, unsupported questions, inaccessible quizzes and oversized requests fail before dispatch.
- Exercise bounded concurrency, timeout and overload recovery with benign classroom examples on a disposable installation. Verify that the sandbox pool is separate from grading.
- Run Moodle Plugin CI and verify data export and deletion. The static demo is for reviewing the interface.
