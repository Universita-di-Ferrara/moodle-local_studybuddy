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
 * Tests state transitions for asynchronous generation jobs.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\local\async_generation_service
 */
final class async_generation_service_test extends \advanced_testcase {
    /**
     * A pending draft for a disabled course transitions to failed.
     *
     * @return void
     */
    public function test_processing_draft_for_disabled_course_marks_it_failed(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        set_config('course_scope', 'selected', 'local_studybuddy');
        set_config('enabled_course_ids', '2', 'local_studybuddy');
        $draftid = (int)$DB->insert_record('local_studybuddy_drafts', (object)[
            'courseid' => $course->id,
            'userid' => 2,
            'activitytype' => 'quiz',
            'title' => 'Queued quiz',
            'prompttext' => 'Create a quiz',
            'resultjson' => '{}',
            'status' => 'pending',
            'metadata' => json_encode(['params' => ['activitytype' => 'quiz']]),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        try {
            (new async_generation_service())->process_draft($draftid);
            $this->fail('Processing a disabled course should fail.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('courseunavailable', $exception->errorcode);
        }

        $draft = $DB->get_record('local_studybuddy_drafts', ['id' => $draftid], '*', MUST_EXIST);
        $this->assertSame('failed', $draft->status);
        $result = json_decode($draft->resultjson, true);
        $this->assertNotEmpty($result['error']);
    }

    /**
     * A job that is no longer pending is not processed again.
     *
     * @return void
     */
    public function test_processing_non_pending_draft_leaves_it_unchanged(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        set_config('course_scope', 'selected', 'local_studybuddy');
        set_config('enabled_course_ids', '2', 'local_studybuddy');
        $draftid = (int)$DB->insert_record('local_studybuddy_drafts', (object)[
            'courseid' => $course->id,
            'userid' => 2,
            'activitytype' => 'quiz',
            'title' => 'Reviewed quiz',
            'prompttext' => 'Create a quiz',
            'resultjson' => '{"questions":[]}',
            'status' => 'reviewed',
            'metadata' => '{}',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        (new async_generation_service())->process_draft($draftid);

        $draft = $DB->get_record('local_studybuddy_drafts', ['id' => $draftid], '*', MUST_EXIST);
        $this->assertSame('reviewed', $draft->status);
        $this->assertSame('{"questions":[]}', $draft->resultjson);
    }
}
