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
 * Reads the text submitted for an AI conversation.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Validates and reads a single uploaded conversation file.
 */
final class ai_session_upload {
    /** @var int Maximum number of characters in the conversation. */
    public const MAX_CHARACTERS = 12000;

    /**
     * Read plain text or Markdown from a PHP upload.
     *
     * @param array $upload File metadata from the multipart request.
     * @return string UTF-8 conversation text.
     */
    public static function read(array $upload): string {
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new \moodle_exception('mvp_ai_file_required', 'local_io_example_builder');
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \moodle_exception('mvp_ai_file_too_long', 'local_io_example_builder');
        }

        $name = $upload['name'] ?? '';
        $path = $upload['tmp_name'] ?? '';
        if (
            $error !== UPLOAD_ERR_OK || !is_string($name) || !preg_match('/\.(txt|md)$/iD', $name) ||
                !is_string($path) || !is_uploaded_file($path)
        ) {
            throw new \moodle_exception('mvp_ai_file_invalid', 'local_io_example_builder');
        }

        // Each UTF-8 character uses at most four bytes. Allow a leading byte-order mark.
        $maxbytes = self::MAX_CHARACTERS * 4 + 3;
        $text = file_get_contents($path, false, null, 0, $maxbytes + 1);
        if ($text === false) {
            throw new \moodle_exception('mvp_ai_file_invalid', 'local_io_example_builder');
        }
        if (strlen($text) > $maxbytes) {
            throw new \moodle_exception('mvp_ai_file_too_long', 'local_io_example_builder');
        }
        if (preg_match('//u', $text) !== 1 || str_contains($text, "\0")) {
            throw new \moodle_exception('mvp_ai_file_invalid', 'local_io_example_builder');
        }
        return str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
    }
}
