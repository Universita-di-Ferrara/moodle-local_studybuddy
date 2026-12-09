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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Behat data generator for local_studybuddy.
 *
 * @package    local_studybuddy
 * @category   test
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_studybuddy_generator extends behat_generator_base {
    /**
     * Describes entities created by the plugin generator.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'drafts' => [
                'singular' => 'draft',
                'datagenerator' => 'draft',
                'required' => ['course', 'user', 'title', 'resultjson'],
                'switchids' => ['course' => 'courseid', 'user' => 'userid'],
            ],
        ];
    }
}
