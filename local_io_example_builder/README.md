# I/O Example Builder

Students create input/output examples for CodeRunner practice questions, explain the rule or constraint they are checking, and compare their prediction against the teacher's reference solution. Matching examples can be published to the class library with automatic duplicate detection, while optional AI declarations and `.txt`/`.md` conversation excerpts remain visible only to authorised teachers.

> **External service requirement:** Checking examples requires a **free, self-hosted external Jobe sandbox server** (e.g. `trampgeek/jobeinabox`) exposed over **HTTPS** on a separate hostname from CodeRunner's grading Jobe pool. Only the teacher's standalone Python 3 reference solution and the student's raw `stdin` text are transmitted to Jobe for execution.

## Supported platforms

- **Moodle:** 5.3 LTS (`2026100500`, branch `503`)
- **PHP:** 8.3 or 8.4
- **Database:** MySQL 8.4+, MariaDB 11.4+, or PostgreSQL 17+
- **Required plugins:** `qtype_coderunner` `5.10.6` (`2026092600`) or newer (plus `qbehaviour_adaptive_adapted_for_coderunner`), and companion plugin `quizaccess_io_example_builder` `1.0.0`

## Install and configure

1. Install **CodeRunner** (`qtype_coderunner` and `qbehaviour_adaptive_adapted_for_coderunner`), then install `local_io_example_builder` in `public/local/io_example_builder` and `quizaccess_io_example_builder` in `public/mod/quiz/accessrule/io_example_builder`. Complete installation via **Site administration → Notifications** (or `php admin/cli/upgrade.php`).
2. Provision a **dedicated, isolated Jobe server** behind an HTTPS reverse proxy on a separate hostname from your CodeRunner grading Jobe pool.
3. In **Site administration → Plugins → Local plugins → I/O Example Builder**:
   - Set **Dedicated Jobe HTTPS origin** (`executionhost`) to `https://your-builder-jobe.example.edu` (origin only, no `/jobe/...` path).
   - Set **Jobe API key** (`jobe_api_key`) if your Jobe proxy/server validates `X-API-KEY`.
   - Adjust **Concurrent checks across the site** (`siteslots`, default `2`) and **Concurrent checks per quiz** (`quizslots`, default `1`) to match your isolated runner capacity.
4. Verify connectivity on **Site administration → Plugins → Local plugins → I/O Example Builder runner health** (`/local/io_example_builder/health.php`).
5. Create or open a practice **Quiz** with **Maximum grade = 0**, **Time limit = disabled (0)**, and **No groups** (or Visible groups; Separate groups are blocked). Enable **I/O Example Builder** in the Quiz settings, add **Python 3** or **Python 3 with input** questions whose reference answers run standalone via stdin, and enable **Standard input** checking in **Configure policy**.

## Dedicated HTTPS Jobe & reviewer demo setup

The builder rejects plain HTTP origins and refuses to share a hostname with `qtype_coderunner | jobe_host`. A typical setup places Caddy or Nginx with TLS in front of a dedicated `trampgeek/jobeinabox` container on an isolated network:

```caddyfile
https://builder-jobe.example.edu {
    @unauthorized not header X-API-KEY {$BUILDER_JOBE_API_KEY}
    respond @unauthorized 403
    reverse_proxy builder-jobe:80
}
```

- **Docker demo for reviewers / local evaluation:** A pre-wired Docker Compose environment (Moodle 5.3 LTS + CodeRunner + Caddy TLS + isolated `builder-jobe` + separate `grading-jobe` + seeded demo quiz) is available on branch `mvp` at <https://github.com/thinhnq-ibl/demo-moodle-jobe>.
- Ensure your Moodle host trusts the TLS certificate (public ACME/CA or institutional root CA installed in the system trust store).
- Keep Moodle's `curlsecurityblockedhosts` active; if an internal reverse proxy address must be authorised by institutional policy, allow only that specific IP/subnet rather than disabling SSRF protections.
- For multi-node Moodle deployments, configure a shared Moodle lock backend (`$CFG->lock_factory`, e.g. Redis or database) and shared MUC application cache so slot limits and the 3-failure circuit breaker apply across all web nodes.

## Project information

- **Component:** `local_io_example_builder`
- **Release:** `1.0.0` (`2026121206`, `MATURITY_BETA`)
- **Bug tracker & support:** <https://github.com/thinhnq-ibl/demo-moodle-jobe/issues>
- **Documentation & notes:** [RELEASE.md](RELEASE.md), [PRIVACY.md](PRIVACY.md), [SECURITY.md](SECURITY.md), [CHANGES.md](CHANGES.md)
- **License:** [GNU GPL v3 or later](COPYING)
