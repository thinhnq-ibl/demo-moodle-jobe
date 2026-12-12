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
 * Shared concurrency limits for the I/O Example Builder runner.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Acquires Moodle locks shared across application workers.
 */
final class admission {
    /** @var int Maximum lifetime of an admission lock in seconds. */
    private const LOCK_LIFETIME = 60;
    /** @var ?\core\lock\lock_factory Cached lock factory for this request. */
    private static ?\core\lock\lock_factory $factory = null;

    /**
     * Return a shared lock factory so same-process slot checks see held locks.
     *
     * @return \core\lock\lock_factory
     */
    private static function factory(): \core\lock\lock_factory {
        $expected = ltrim(\core\lock\lock_config::get_lock_factory_class(), '\\');
        if (self::$factory === null || get_class(self::$factory) !== $expected) {
            self::$factory = \core\lock\lock_config::get_lock_factory('local_io_example_builder');
        }
        return self::$factory;
    }

    /**
     * Serialize admission by user across all quizzes.
     *
     * @param int $userid User ID.
     * @return \core\lock\lock The lock held for this user.
     */
    public static function for_user(int $userid): \core\lock\lock {
        return self::take_slot('user:' . $userid, 1);
    }

    /**
     * Take a bounded slot at the quiz or site level without waiting.
     *
     * @param string $scope Name shared by workers for this limit.
     * @param int $capacity Number of available slots.
     * @return \core\lock\lock The acquired slot lock.
     */
    public static function take_slot(string $scope, int $capacity): \core\lock\lock {
        $factory = self::factory();
        for ($slot = 0; $slot < $capacity; $slot++) {
            $lock = $factory->get_lock($scope . ':' . $slot, 0, self::LOCK_LIFETIME);
            if ($lock) {
                return $lock;
            }
        }
        throw new \moodle_exception('safe_runner_busy', 'local_io_example_builder');
    }
}
