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

namespace local_studybuddy\external;

/**
 * Tests authorization for chat creation.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\external\create_chat
 */
final class create_chat_test extends \advanced_testcase {
    /**
     * A course user without the chat capability cannot create a chat.
     *
     * @return void
     */
    public function test_create_chat_requires_chat_capability(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $context = \context_course::instance((int)$course->id);
        $roleid = create_role('No StudyBuddy chat', 'nostudybuddychat', 'No StudyBuddy chat access');
        assign_capability('local/studybuddy:chat', CAP_PROHIBIT, $roleid, $context->id);
        role_assign($roleid, $user->id, $context->id);
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);
        create_chat::execute((int)$course->id);
    }
}
