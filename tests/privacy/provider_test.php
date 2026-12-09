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

namespace local_studybuddy\privacy;

use core_privacy\local\request\approved_contextlist;

/**
 * Tests StudyBuddy user data discovery and deletion.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\privacy\provider
 */
final class provider_test extends \advanced_testcase {
    /**
     * User data is discovered and deleted without affecting another user.
     *
     * @return void
     */
    public function test_user_data_context_and_deletion_are_user_scoped(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        $coursecontext = \context_course::instance((int)$course->id);
        $now = time();

        $chatid = $DB->insert_record('local_studybuddy_chats', (object)[
            'courseid' => $course->id,
            'userid' => $user->id,
            'sessionid' => 'user-session',
            'title' => 'User chat',
            'status' => 'active',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $otherchatid = $DB->insert_record('local_studybuddy_chats', (object)[
            'courseid' => $course->id,
            'userid' => $otheruser->id,
            'sessionid' => 'other-session',
            'title' => 'Other chat',
            'status' => 'active',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $draftids = [];
        foreach ([$chatid, $otherchatid] as $id) {
            $DB->insert_record('local_studybuddy_messages', (object)[
                'chatid' => $id,
                'userid' => $id === $chatid ? $user->id : $otheruser->id,
                'role' => 'user',
                'content' => 'Test message',
                'sourcesjson' => null,
                'retrievaljson' => null,
                'timecreated' => $now,
            ]);
        }
        foreach ([$user, $otheruser] as $recorduser) {
            $DB->insert_record('local_studybuddy_practice', (object)[
                'courseid' => $course->id,
                'userid' => $recorduser->id,
                'querytext' => 'Test query',
                'paramsjson' => null,
                'resultjson' => '{}',
                'status' => 'ready',
                'timecreated' => $now,
                'timemodified' => $now,
                'expiresat' => $now + DAYSECS,
            ]);
            $draftids[$recorduser->id] = $DB->insert_record('local_studybuddy_drafts', (object)[
                'courseid' => $course->id,
                'userid' => $recorduser->id,
                'activitytype' => 'quiz',
                'title' => 'Test draft',
                'prompttext' => 'Test prompt',
                'resultjson' => '{}',
                'status' => 'draft',
                'metadata' => null,
                'publishedcmid' => null,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            $DB->insert_record('local_studybuddy_usage', (object)[
                'courseid' => $course->id,
                'userid' => $recorduser->id,
                'chatid' => null,
                'provider' => 'openai',
                'model' => 'test-model',
                'feature' => 'chat',
                'activitytype' => null,
                'prompttext' => 'Test prompt',
                'responsetext' => 'Test response',
                'inputtokens' => 1,
                'outputtokens' => 1,
                'totaltokens' => 2,
                'timecreated' => $now,
            ]);
        }

        $filestorage = get_file_storage();
        foreach ([$user, $otheruser] as $recorduser) {
            $filestorage->create_file_from_string([
                'contextid' => $coursecontext->id,
                'component' => 'local_studybuddy',
                'filearea' => 'h5p_package',
                'itemid' => $draftids[$recorduser->id],
                'filepath' => '/',
                'filename' => 'flashcards.h5p',
            ], 'temporary package');
        }

        $contexts = provider::get_contexts_for_userid((int)$user->id);
        $this->assertSame([(string)$coursecontext->id], $contexts->get_contextids());

        provider::delete_data_for_user(new approved_contextlist($user, 'local_studybuddy', [$coursecontext->id]));

        $this->assertFalse($DB->record_exists('local_studybuddy_chats', ['id' => $chatid]));
        $this->assertFalse($DB->record_exists('local_studybuddy_messages', ['chatid' => $chatid]));
        $this->assertFalse($DB->record_exists('local_studybuddy_practice', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_studybuddy_drafts', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_studybuddy_usage', ['userid' => $user->id]));
        $this->assertFalse($filestorage->file_exists(
            $coursecontext->id,
            'local_studybuddy',
            'h5p_package',
            $draftids[$user->id],
            '/',
            'flashcards.h5p'
        ));
        $this->assertTrue($DB->record_exists('local_studybuddy_chats', ['id' => $otherchatid]));
        $this->assertTrue($DB->record_exists('local_studybuddy_messages', ['chatid' => $otherchatid]));
        $this->assertTrue($DB->record_exists('local_studybuddy_practice', ['userid' => $otheruser->id]));
        $this->assertTrue($DB->record_exists('local_studybuddy_drafts', ['userid' => $otheruser->id]));
        $this->assertTrue($DB->record_exists('local_studybuddy_usage', ['userid' => $otheruser->id]));
        $this->assertTrue($filestorage->file_exists(
            $coursecontext->id,
            'local_studybuddy',
            'h5p_package',
            $draftids[$otheruser->id],
            '/',
            'flashcards.h5p'
        ));
    }
}
