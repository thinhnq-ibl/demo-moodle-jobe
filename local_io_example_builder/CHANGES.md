# Changelog

## 1.0.0 — 2026-12-12

Initial public beta release targeting Moodle 5.3 LTS (`503`), PHP 8.3–8.4, and CodeRunner `5.10.6+`:

- Added per-quiz settings, per-question execution policies, private example checks, and shared class example library with pre-execution duplicate checking and canonical fingerprint storage.
- Integrated a dedicated HTTPS Jobe sandbox runner separated from CodeRunner grading, guarded by per-quiz/site concurrency slots, rate limiting, and a 3-failure MUC circuit breaker (`runnerstate`).
- Added optional student AI tool declarations and bounded UTF-8 `.txt`/`.md` conversation excerpts visible only to authorised teachers/reviewers.
- Implemented full Moodle Privacy API (`runs`, `contributions`, `quiz_settings`, `policies`, and external Jobe metadata), including automatic canonical promotion upon contributor erasure.
- Added event observers for cascading cleanup when courses or quizzes are deleted, plus question image rewriting via `question_preview_pluginfile`.
