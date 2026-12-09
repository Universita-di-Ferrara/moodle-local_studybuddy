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

namespace local_studybuddy\local;

/**
 * Tests visibility filtering for indexed course sources.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\local\course_source_access
 */
final class course_source_access_test extends \advanced_testcase {
    /**
     * Documents without a course module remain available.
     *
     * @return void
     */
    public function test_document_without_course_module_is_visible(): void {
        $access = new course_source_access();

        $this->assertTrue($access->document_is_visible((object)['cmid' => 0], [12 => true]));
        $this->assertTrue($access->document_is_visible(['cmid' => null], [12 => true]));
    }

    /**
     * Documents are filtered by the current user's visible module ids.
     *
     * @return void
     */
    public function test_document_visibility_respects_visible_module_ids(): void {
        $access = new course_source_access();
        $visiblecmids = [12 => true];

        $this->assertTrue($access->document_is_visible((object)['cmid' => 12], $visiblecmids));
        $this->assertFalse($access->document_is_visible((object)['cmid' => 34], $visiblecmids));
        $this->assertTrue($access->document_is_visible(['cmid' => 12], $visiblecmids));
        $this->assertFalse($access->document_is_visible(['cmid' => 34], $visiblecmids));
    }

    /**
     * A null visibility scope preserves administrative and indexing access.
     *
     * @return void
     */
    public function test_null_visibility_scope_is_unfiltered(): void {
        $access = new course_source_access();

        $this->assertTrue($access->document_is_visible((object)['cmid' => 34], null));
        $this->assertNull($access->get_visible_cmids(1, 0));
    }
}
