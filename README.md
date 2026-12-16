# I/O Example Builder reviewer demo

Try the Moodle plugins with a ready-to-use practice quiz, a teacher, and two students. The demo uses Moodle 5.3 LTS, PHP 8.4, MariaDB 11.4, CodeRunner 5.10.6, its adaptive behaviour plugin 1.4.8, I/O Example Builder 1.0.1, and Quiz Integration 1.0.0.

## Run with Docker Compose

Start Docker with Linux containers and use Docker Compose v2. The first run downloads the images, Moodle and the pinned plugin releases.

```bash
git clone --branch v1.0.0 --depth 1 https://github.com/thinhnq-ibl/demo-moodle-jobe.git
cd demo-moodle-jobe
docker compose up --build --detach --wait --wait-timeout 600
```

Open [Moodle](http://localhost:8081) and select **I/O Example Builder reviewer demo** in **My courses**. Open **I/O Example Builder practice quiz**. The setup creates this quiz, its CodeRunner question and policy, and the following local demo accounts.

| Role | Username | Default local demo password |
| --- | --- | --- |
| Teacher | `reviewer_teacher` | `ReviewerDemo!2026` |
| Student | `reviewer_student1` | `ReviewerDemo!2026` |
| Second student | `reviewer_student2` | `ReviewerDemo!2026` |
| Site administrator | `admin` | `ReviewerAdmin!2026` |

Only the loopback interface publishes Moodle. Keep this environment local. To change the port or initial demo passwords, set `MVP_PORT`, `MVP_DEMO_PASSWORD`, or `MVP_ADMIN_PASSWORD` before the first start. You can also put those variables in a local `.env` file. Subsequent starts reuse the database, accounts and coursework.

Use [REVIEWER.md](REVIEWER.md) for the test steps and expected results. The Compose stack starts separate servers for CodeRunner grading and Builder reference checks. It installs the demo's Caddy CA into Moodle so the Builder can use its dedicated HTTPS endpoint.

If startup fails, inspect the relevant service logs:

```bash
docker compose ps -a
docker compose logs moodle export-ca builder-jobe builder-tls grading-jobe mariadb
```

Stop the demo with `docker compose down`. Its volumes preserve course data and submissions.

## Use an existing Moodle site

Download `io-example-builder-demo-nu.mbz` from the [demo release](https://github.com/thinhnq-ibl/demo-moodle-jobe/releases/tag/v1.0.0). Follow the restore instructions in [REVIEWER.md](REVIEWER.md). You will need permission to restore a Moodle course and an administrator to configure the Builder's dedicated HTTPS Jobe. The course backup carries the quiz, question and Builder policy. Create or enrol test users on your site.

## Plugin source and feedback

- [I/O Example Builder](https://github.com/thinhnq-ibl/moodle-local_io_example_builder)
- [Quiz Integration](https://github.com/thinhnq-ibl/moodle-quizaccess_io_example_builder)
- [Report a demo setup issue](https://github.com/thinhnq-ibl/demo-moodle-jobe/issues)
