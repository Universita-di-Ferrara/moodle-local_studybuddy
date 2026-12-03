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

namespace local_studybuddy;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../db/uninstall.php');

/**
 * Tests local file cleanup during plugin uninstall.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     ::xmldb_local_studybuddy_uninstall
 */
final class uninstall_test extends \advanced_testcase {
    /**
     * Uninstall deletes StudyBuddy packages and preserves other file areas.
     *
     * @return void
     */
    public function test_uninstall_removes_only_studybuddy_package_files(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance((int)$course->id);
        $filestorage = get_file_storage();
        $studybuddyfile = $filestorage->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_studybuddy',
            'filearea' => 'h5p_package',
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'package.h5p',
        ], 'package');
        $otherfile = $filestorage->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_studybuddy',
            'filearea' => 'other_area',
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'keep.txt',
        ], 'keep');

        $this->assertTrue(\xmldb_local_studybuddy_uninstall());

        $this->assertFalse($filestorage->file_exists(
            $context->id,
            'local_studybuddy',
            'h5p_package',
            1,
            '/',
            'package.h5p'
        ));
        $this->assertTrue($filestorage->file_exists(
            $context->id,
            'local_studybuddy',
            'other_area',
            1,
            '/',
            'keep.txt'
        ));
    }
}
