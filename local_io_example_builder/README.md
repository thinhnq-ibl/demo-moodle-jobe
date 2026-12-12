# I/O Example Builder

Students create input/output examples for CodeRunner practice questions, explain the rule they are checking and compare their prediction with the reference solution. They can share matching examples and privately submit an AI conversation as a UTF-8 TXT or Markdown file.

## Install and configure

1. Install CodeRunner, the main component in `local/io_example_builder` and the companion in `mod/quiz/accessrule/io_example_builder`.
2. In Site administration, configure a dedicated Jobe HTTPS origin under **I/O Example Builder**. Use an isolated pool and a hostname different from the CodeRunner grading pool. See [SECURITY.md](SECURITY.md) for network and capacity requirements.
3. Use a practice Quiz with maximum grade 0, no time limit and without separate groups. Use **Python 3** or **Python 3 with input** CodeRunner questions whose reference programs run standalone and read standard input.
4. In the builder's policy page, enable the Quiz and explicitly enable standard-input checks for each supported question. Use the output toggles to control private feedback and the shared library independently.
5. Test with a student account and verify the dedicated runner through the administrator health page.

Quiz dates, visibility, attempt capability and access-rule preflight restrictions apply. The application sends only the teacher's standalone reference program for execution. It passes input through stdin and runs no question templates. It leaves quiz grades unchanged. Update the runner configuration revision when the execution environment changes to invalidate cached outputs.

This build is `2.4.4-mvp-beta`. See [release notes](RELEASE.md), [privacy information](PRIVACY.md) and the [GPL-3.0-or-later license](COPYING).

An existing `local_testcase_exchange` installation requires the [legacy migration](RELEASE.md#move-an-existing-beta-installation).
