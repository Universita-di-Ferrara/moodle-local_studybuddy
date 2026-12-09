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
 * Tests course source synchronization state recovery.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\local\source_service
 */
final class source_service_test extends \advanced_testcase {
    /**
     * Stale running jobs are failed once and completed jobs remain unchanged.
     *
     * @return void
     */
    public function test_stale_job_recovery_is_idempotent(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $now = time();
        $stalejobid = $DB->insert_record('local_studybuddy_syncjob', (object)[
            'courseid' => $course->id,
            'provider' => 'openai',
            'trigger_type' => 'manual',
            'status' => 'running',
            'payload' => null,
            'started_at' => $now - 3600,
            'finished_at' => null,
            'error_text' => null,
            'timecreated' => $now - 3600,
            'timemodified' => $now - 3600,
        ]);
        $completedjobid = $DB->insert_record('local_studybuddy_syncjob', (object)[
            'courseid' => $course->id,
            'provider' => 'openai',
            'trigger_type' => 'manual',
            'status' => 'completed',
            'payload' => null,
            'started_at' => $now - 3600,
            'finished_at' => $now - 3500,
            'error_text' => null,
            'timecreated' => $now - 3600,
            'timemodified' => $now - 3500,
        ]);

        $service = new source_service();
        $this->assertSame(1, $service->recover_stale_jobs((int)$course->id));
        $this->assertSame(0, $service->recover_stale_jobs((int)$course->id));
        $this->assertSame('failed', $DB->get_field('local_studybuddy_syncjob', 'status', ['id' => $stalejobid]));
        $this->assertSame('completed', $DB->get_field('local_studybuddy_syncjob', 'status', ['id' => $completedjobid]));
    }
}
