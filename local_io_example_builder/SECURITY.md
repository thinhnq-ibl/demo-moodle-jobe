# Security and deployment

The activity sends only the teacher's standalone Python 3 reference program and the student's input as separate JSON fields (`sourcecode` and `input`) to a dedicated Jobe HTTPS endpoint. Question templates, custom compilation options, student code, and uploaded AI files are never sent to Jobe.

## Deployment

- Use a dedicated, isolated Jobe pool with a valid TLS certificate and a hostname different from CodeRunner grading (`qtype_coderunner | jobe_host`). Restrict incoming traffic to Moodle and block runner access to the Internet, Moodle, databases, and other internal services.
- Keep Moodle HTTP security controls (`curlsecurityblockedhosts`) active. Ensure reference programs parse stdin safely as data without dynamic code evaluation or sensitive file access.
- For multi-node Moodle clusters, configure a shared lock backend and shared MUC application cache. Start with 2 site slots and 1 slot per Quiz and tune according to isolated Jobe capacity.
- Limit HTTP request bodies for `/local/io_example_builder/` at your reverse proxy to 128 KiB and apply suitable PHP `post_max_size` / `upload_max_filesize` limits. Keep Moodle debug display disabled in production.
- Use ungraded practice quizzes (`grade = 0`) without time limits (`timelimit = 0`) or separate groups (`groupmode != SEPARATEGROUPS`). Remind learners to include only relevant excerpts of AI conversations and omit credentials or personal secrets.

## Application limits

Input is capped at 8 KiB, predicted and returned output at 16 KiB, reference source at 64 KiB, raw Jobe HTTP response at 256 KiB, and AI text at 12,000 UTF-8 characters. Jobe execution limits request `cputime = 2s`, `memorylimit = 512 MB`, `numprocs = 4`, `disklimit = 1 MB`, and `streamsize = 0.032 MB`. Each account is limited to at most 10 checks per minute across all quizzes and 200 checks in a rolling 24-hour window. Non-waiting Moodle locks bound concurrent checks per user (1), Quiz (1–4), and site (1–8). Three consecutive runner infrastructure failures pause uncached dispatch for 15 seconds via MUC (`runnerstate`), resetting automatically on the next valid runner outcome. The HTTPS transport enforces `CURLOPT_SSL_VERIFYPEER`, `CURLOPT_SSL_VERIFYHOST = 2`, `CURLOPT_FOLLOWLOCATION = false`, 2s connect timeout, and 8s request timeout.

## Reporting

Report security concerns privately to the maintainer at `nqt900@gmail.com`, or track general bugs at <https://github.com/thinhnq-ibl/demo-moodle-jobe/issues>. Include the plugin version and observed impact, and keep credentials and student data out of public reports.
