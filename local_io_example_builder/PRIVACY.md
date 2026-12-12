# Privacy information

The plugin stores Moodle user identifiers, inputs, predicted and reference outputs, explanations, AI declarations, and policy editor audit identifiers (`updated_by`). An AI declaration may include a tool name and the plain text extracted from a UTF-8 `.txt` or `.md` file (up to 12,000 characters), processed strictly as text in Moodle.

Teachers with `local/io_example_builder:review` or `local/io_example_builder:manage` can read explanations and escaped AI declarations. The student shared library displays normalised input and, only when enabled by the teacher, reference output. All personal data tables (`runs`, `contributions`, `quiz_settings`, `policies`) are covered by Moodle's Privacy API for discovery, JSON export (excluding hidden reference outputs), user deletion (with automatic promotion of duplicate examples when a canonical author is removed), and course deletion.

The dedicated Jobe runner receives only the teacher's standalone Python 3 reference program and the student's stdin input during execution. Student explanations, AI declarations, and uploaded conversation files stay exclusively in Moodle.
