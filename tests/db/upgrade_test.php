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

require_once(__DIR__ . '/../../db/upgrade.php');
require_once(__DIR__ . '/../../../../lib/upgradelib.php');

/**
 * Tests the usage table migration from a pre-tracking schema.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     ::xmldb_local_studybuddy_upgrade
 */
final class upgrade_test extends \advanced_testcase {
    /**
     * Upgrade adds tracking fields and preserves existing usage records.
     *
     * @return void
     */
    public function test_upgrade_adds_usage_tracking_fields_and_keeps_rows(): void {
        global $DB;

        $this->resetAfterTest();
        $this->preventResetByRollback();
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('local_studybuddy_usage');
        $feature = new \xmldb_field(
            'feature',
            XMLDB_TYPE_CHAR,
            '32',
            null,
            XMLDB_NOTNULL,
            null,
            'chat',
            'model'
        );
        $activitytype = new \xmldb_field('activitytype', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'feature');
        $usageid = (int)$DB->insert_record('local_studybuddy_usage', (object)[
            'courseid' => 2,
            'userid' => 2,
            'provider' => 'openai',
            'model' => 'test-model',
            'prompttext' => 'Existing prompt',
            'responsetext' => 'Existing response',
            'inputtokens' => 3,
            'outputtokens' => 4,
            'totaltokens' => 7,
            'timecreated' => time(),
        ]);

        try {
            $dbman->drop_field($table, $activitytype);
            $dbman->drop_field($table, $feature);
            set_config('version', 2026111900, 'local_studybuddy');

            $this->assertTrue(xmldb_local_studybuddy_upgrade(2026111900));
            $this->assertTrue($dbman->field_exists($table, $feature));
            $this->assertTrue($dbman->field_exists($table, $activitytype));

            $usage = $DB->get_record('local_studybuddy_usage', ['id' => $usageid], '*', MUST_EXIST);
            $this->assertSame('chat', $usage->feature);
            $this->assertNull($usage->activitytype);
            $this->assertSame('Existing prompt', $usage->prompttext);
            $this->assertSame('Existing response', $usage->responsetext);
            $this->assertSame(7, (int)$usage->totaltokens);
            $this->assertSame(2026112600, (int)get_config('local_studybuddy', 'version'));
        } finally {
            if (!$dbman->field_exists($table, $feature)) {
                $dbman->add_field($table, $feature);
            }
            if (!$dbman->field_exists($table, $activitytype)) {
                $dbman->add_field($table, $activitytype);
            }
        }
    }
}
