#!/bin/bash
set -euo pipefail

install -m 0644 /var/run/mvp-ca/root.crt /usr/local/share/ca-certificates/mvp-jobe.crt
update-ca-certificates
install -d -o www-data -g www-data -m 0770 /var/www/moodledata

cat > config.php <<'PHP'
<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();
$CFG->dbtype = 'mariadb';
$CFG->dblibrary = 'native';
$CFG->dbhost = getenv('MOODLE_DB_HOST');
$CFG->dbname = getenv('MOODLE_DB_NAME');
$CFG->dbuser = getenv('MOODLE_DB_USER');
$CFG->dbpass = getenv('MOODLE_DB_PASSWORD');
$CFG->prefix = 'mdl_';
$CFG->dboptions = ['dbcollation' => 'utf8mb4_unicode_ci'];
$CFG->wwwroot = getenv('MOODLE_WWWROOT');
$CFG->dataroot = '/var/www/moodledata';
$CFG->admin = 'admin';
$CFG->directorypermissions = 0770;
require_once(__DIR__ . '/lib/setup.php');
PHP
chown root:www-data config.php
chmod 0640 config.php

database_installed=$(php -r '
    $db = new mysqli(getenv("MOODLE_DB_HOST"), getenv("MOODLE_DB_USER"),
        getenv("MOODLE_DB_PASSWORD"), getenv("MOODLE_DB_NAME"));
    $stmt = $db->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $table = "mdl_config";
    $stmt->bind_param("s", $table);
    $stmt->execute();
    echo $stmt->get_result()->num_rows > 0 ? "yes" : "no";
')
if [ "$database_installed" = yes ]; then
    runuser -u www-data -- php admin/cli/upgrade.php --non-interactive
else
    runuser -u www-data -- php admin/cli/install_database.php --agree-license \
        --adminuser=admin --adminpass="$MOODLE_ADMIN_PASSWORD" --adminemail=admin@example.com \
        --fullname='I/O Example Builder MVP' --shortname='IO MVP'
fi
runuser -u www-data -- php admin/cli/adhoc_task.php --execute

runuser -u www-data -- php admin/cli/cfg.php --component=qtype_coderunner --name=jobe_host --set="$JOBE_HOST"
runuser -u www-data -- php admin/cli/cfg.php --component=local_io_example_builder --name=executionhost \
    --set="$IO_EXAMPLE_BUILDER_JOBE_ORIGIN"
runuser -u www-data -- php admin/cli/cfg.php --name=curlsecurityblockedhosts --set="$(cat /etc/moodle-mvp/blocked-hosts)"

for runner in "http://${JOBE_HOST}" "$IO_EXAMPLE_BUILDER_JOBE_ORIGIN"; do
    if ! curl --fail --silent --show-error --retry 20 --retry-delay 2 --retry-all-errors \
        --connect-timeout 3 --max-time 5 "$runner/jobe/index.php/restapi/languages" >/dev/null; then
        echo "Jobe failed its startup check at $runner" >&2
        exit 1
    fi
done

if [ "$MOODLE_SEED_DEMO" = 1 ]; then
    runuser -u www-data -- php /opt/ioeb-demo/reviewer-demo.php
fi

echo 'Moodle and I/O Example Builder are ready.'
exec moodle-docker-php-entrypoint apache2-foreground
