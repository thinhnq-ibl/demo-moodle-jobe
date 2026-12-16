# Verify I/O Example Builder

With the Docker setup in [README.md](README.md), begin at **Test the quiz**. For an existing Moodle 5.3 site, restore the sample course first.

## Restore on an existing Moodle site

1. Install [CodeRunner 5.10.6](https://github.com/trampgeek/moodle-qtype_coderunner/tree/v5.10.6) with [adaptive behaviour 1.4.8](https://github.com/trampgeek/moodle-qbehaviour_adaptive_adapted_for_coderunner/tree/v1.4.8), [I/O Example Builder 1.0.1](https://github.com/thinhnq-ibl/moodle-local_io_example_builder/tree/v1.0.1), and [Quiz Integration 1.0.0](https://github.com/thinhnq-ibl/moodle-quizaccess_io_example_builder/tree/v1.0.0).
2. Open **Site administration → Plugins → Local plugins → I/O Example Builder**. Set **Dedicated Jobe HTTPS origin** to a Jobe endpoint on a separate hostname from CodeRunner grading. Configure Moodle to trust its TLS certificate. Then verify connection and Python 3 under **I/O Example Builder runner health**.
3. Download `io-example-builder-demo-nu.mbz` from the [demo release](https://github.com/thinhnq-ibl/demo-moodle-jobe/releases/tag/v1.0.0). Go to **Site administration → Courses → Restore course**, upload the file and restore it as a new course. Include activities and the quiz question bank at the restore settings step.
4. Enrol an editing teacher and two students in **I/O Example Builder reviewer demo**. Open **I/O Example Builder practice quiz**. Its maximum grade is 0, the time limit is off, and group mode is **No groups**. The Builder is enabled, with standard input checking for **Double an integer**.

## Test the quiz

Each time you repeat these steps on the same course, use fresh inputs. Choose one integer for the match and duplicate steps and another for the mismatch step.

| Step | Action | Expected result |
| --- | --- | --- |
| 1 | As student 1, open the quiz. Select **Open I/O Example Builder**. Enter input `7`, expected output `14`, purpose `Checks doubling a positive integer`, and choose no AI assistance. Check the example. | The example matches the teacher's reference output. |
| 2 | Publish the matching example. | The class library shows one entry for `7`, with output `14`. |
| 3 | As student 1, check input `8` with expected output `17` and a purpose. | The example does not match. The reference output is `16`. |
| 4 | As student 2, check input `7` again. | The Builder reports a duplicate. The library still contains a single entry for `7`. |
| 5 | As the editing teacher, open the Builder and find **Student submissions**. | The published matching example appears with the student's name and purpose. The mismatching example stays in the student's own feedback. |

## Re-create the course backup

From the running Compose demo, use Moodle's course backup API through the fixture script. It excludes users and their submissions.

```bash
docker compose exec -T --user www-data moodle php /opt/ioeb-demo/reviewer-demo.php \
  --backup=/tmp/io-example-builder-demo-nu.mbz
docker compose cp moodle:/tmp/io-example-builder-demo-nu.mbz .
```
