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
 * Behat steps for local_studybuddy.
 *
 * @package    local_studybuddy
 * @category   test
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: No MOODLE_INTERNAL test here; Behat loads this file before config.php.
require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps for local_studybuddy.
 *
 * @package    local_studybuddy
 * @category   test
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_studybuddy extends behat_base {
    /**
     * Open a StudyBuddy page using the course name rather than a fixed course id.
     *
     * @When /^I open the StudyBuddy (?P<page_type>chat|teacher|practice) page for course "(?P<course_name_string>(?:[^"]|\\")*)"$/
     * @param string $pagetype Page type.
     * @param string $coursename Course full name.
     * @return void
     * @throws Exception If the course does not exist.
     */
    public function i_open_studybuddy_page_for_course(string $pagetype, string $coursename): void {
        global $DB;

        $courseid = $DB->get_field('course', 'id', ['fullname' => $coursename]);
        if (!$courseid) {
            throw new Exception("A course with name '{$coursename}' does not exist");
        }

        $url = new moodle_url('/local/studybuddy/' . $pagetype . '.php', ['courseid' => $courseid]);
        $this->execute('behat_general::i_visit', [$url]);
    }
}
