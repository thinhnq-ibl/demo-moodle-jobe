# Security and deployment

The activity sends the teacher's standalone reference program and the student's input as separate values to a dedicated Jobe HTTPS endpoint. Student input goes only to stdin. Question templates, student programs, custom compilation options and uploaded files are excluded from execution.

## Deployment

- Use a dedicated, isolated Jobe pool with a valid TLS certificate and a hostname different from CodeRunner grading. Restrict incoming traffic to Moodle. Block runner access to the Internet, Moodle, databases and other internal services as appropriate. Configure Jobe resource limits and monitor the pool separately from grading.
- Keep the Moodle HTTP security controls in force. Authorise the dedicated HTTPS endpoint through your institution's network policy. Configure reference programs to parse input as data and avoid dynamic execution or access to sensitive files.
- Configure all Moodle nodes to use a shared lock backend. Start with 2 site slots and 1 slot per Quiz. Tune based on classroom traffic and keep proxy and runner queues bounded.
- Limit request bodies for the builder endpoint at the reverse proxy to 128 KiB and apply suitable PHP upload and post limits. PHP can begin processing the body before the application check runs. Keep debug traces off in production.
- Use ungraded practice quizzes without per-attempt time limits or separate groups. Ask learners to include only the relevant parts of their AI conversation and omit sensitive information.

## Application limits

Input is capped at 8 KiB, predicted and returned output at 16 KiB, and AI text at 12,000 UTF-8 characters. Each account can admit 10 checks per minute across all quizzes and 200 in a rolling day. A Quiz can set a lower per-user rate. Non-waiting locks bound concurrent checks per user, Quiz and site. Runner failures pause new uncached requests. The HTTPS transport uses bounded timeouts and response size, verifies certificates and follows no redirects.

## Reporting

Report security concerns privately to the maintainer at `nqt900@gmail.com`. Include the version and observed impact. Keep credentials and student data out of reports.
