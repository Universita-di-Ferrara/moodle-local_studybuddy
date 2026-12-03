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
 * Tests authorization for H5P publication.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\local\h5p_publisher
 */
final class h5p_publisher_test extends \advanced_testcase {
    /**
     * A student cannot publish a valid flashcards draft.
     *
     * @return void
     */
    public function test_student_cannot_publish_flashcards(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $draftid = (int)$DB->insert_record('local_studybuddy_drafts', (object)[
            'courseid' => $course->id,
            'userid' => $student->id,
            'activitytype' => 'h5p_flashcards',
            'title' => 'Review cards',
            'prompttext' => 'Make flashcards',
            'resultjson' => json_encode(['flashcards' => [['front' => 'Question', 'back' => 'Answer']]]),
            'status' => 'reviewed',
            'metadata' => '{}',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $this->setUser($student);

        $this->expectException(\required_capability_exception::class);
        (new h5p_publisher())->publish_flashcards($draftid);
    }

    /**
     * A draft with invalid flashcards is rejected before publication.
     *
     * @return void
     */
    public function test_invalid_flashcards_are_rejected(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $draftid = (int)$DB->insert_record('local_studybuddy_drafts', (object)[
            'courseid' => $course->id,
            'userid' => 2,
            'activitytype' => 'h5p_flashcards',
            'title' => 'Invalid cards',
            'prompttext' => 'Make flashcards',
            'resultjson' => '{"flashcards":[{"front":"Question","back":""}]}',
            'status' => 'reviewed',
            'metadata' => '{}',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('The generated JSON is not valid.');
        (new h5p_publisher())->publish_flashcards($draftid);
    }
}
