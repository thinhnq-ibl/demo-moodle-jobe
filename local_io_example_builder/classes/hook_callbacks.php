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

namespace local_io_example_builder;

use core\hook\output\before_footer_html_generation;

/**
 * Output hook callbacks.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Add the post-Quiz contribution call to action.
     *
     * @param before_footer_html_generation $hook Footer generation hook.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        $hook->add_html(local_io_example_builder_before_footer());
    }
}
