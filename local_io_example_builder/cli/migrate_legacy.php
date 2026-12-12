<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Transfer data from the original I/O Example Builder beta to its public component.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(['help' => false, 'execute' => false], ['h' => 'help']);
if ($unrecognised) {
    cli_error('Unknown options: ' . implode(', ', $unrecognised));
}
if ($options['help'] || !$options['execute']) {
    echo "Copy data from local_testcase_exchange 2.4.2-mvp-beta to local_io_example_builder.\n";
    echo "Back up the site, install the new plugins, and enable Moodle maintenance mode first.\n";
    echo "Usage: php local/io_example_builder/cli/migrate_legacy.php --execute\n";
    exit(0);
}

$legacy = 'local_testcase_exchange';
$component = 'local_io_example_builder';
if (empty($CFG->maintenance_enabled) && !is_file($CFG->dataroot . '/climaintenance.html')) {
    cli_error('Enable Moodle maintenance mode and stop background workers before migrating.');
}
if (!get_config($component, 'version')) {
    cli_error('Install local_io_example_builder before migrating.');
}

$factory = \core\lock\lock_config::get_lock_factory($component . '_migration');
$lock = $factory->get_lock('legacy', 0);
if (!$lock) {
    cli_error('A migration is already running.');
}

$failure = null;
try {
    if (get_config($component, 'legacy_migrated')) {
        echo "The legacy data has already been copied.\n";
        return;
    }
    if ((int) get_config($legacy, 'version') !== 2026121202) {
        throw new RuntimeException('Bring the original plugin to build 2026121202 before migrating.');
    }

    $fields = [
        'quiz_settings', 'policies', 'revisions', 'runs', 'contributions', 'canonical',
        'reviews', 'rewards', 'seeds', 'views', 'solutions',
    ];
    $dbman = $DB->get_manager();
    foreach ($fields as $suffix) {
        $source = 'local_tce_' . $suffix;
        $target = $component . '_' . $suffix;
        if (!$dbman->table_exists($source) || !$dbman->table_exists($target)) {
            throw new RuntimeException("A required table is missing for $suffix.");
        }
        if ($DB->record_exists($target, [])) {
            throw new RuntimeException("The destination table $target already contains data.");
        }
    }

    $transaction = $DB->start_delegated_transaction();
    try {
        foreach ($fields as $suffix) {
            $source = 'local_tce_' . $suffix;
            $target = $component . '_' . $suffix;
            $records = $DB->get_recordset($source, null, 'id ASC');
            try {
                foreach ($records as $record) {
                    $DB->import_record($target, $record);
                }
            } finally {
                $records->close();
            }
            // PostgreSQL uses separate sequences. MySQL and SQL Server advance counters on explicit inserts.
            if ($DB->get_dbfamily() === 'postgres') {
                $dbman->reset_sequence($target);
            }
        }

        foreach (['executionhost', 'runnerrevision', 'jobe_api_key', 'siteslots', 'quizslots'] as $setting) {
            $value = get_config($legacy, $setting);
            if ($value !== false) {
                set_config($setting, $value, $component);
            }
        }

        foreach (['view', 'run', 'contribute', 'review', 'manage'] as $action) {
            $oldcapability = 'local/testcase_exchange:' . $action;
            $newcapability = 'local/io_example_builder:' . $action;
            $DB->delete_records('role_capabilities', ['capability' => $newcapability]);
            $DB->execute(
                'INSERT INTO {role_capabilities} (contextid, roleid, capability, permission, timemodified, modifierid)
                 SELECT contextid, roleid, :newcapability, permission, timemodified, modifierid
                   FROM {role_capabilities}
                  WHERE capability = :oldcapability',
                ['newcapability' => $newcapability, 'oldcapability' => $oldcapability]
            );
        }

        set_config('legacy_migrated', 1, $component);
        $transaction->allow_commit();
    } catch (Throwable $exception) {
        $transaction->rollback($exception);
    }
    context_system::instance()->mark_dirty();
    echo "Copied legacy data, runner settings and role permissions. See RELEASE.md for verification and cutover.\n";
} catch (Throwable $exception) {
    $failure = $exception;
} finally {
    $lock->release();
}
if ($failure) {
    cli_error($failure->getMessage());
}
