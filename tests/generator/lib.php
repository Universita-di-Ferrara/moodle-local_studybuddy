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

defined('MOODLE_INTERNAL') || die();

/**
 * Data generator for local_studybuddy.
 *
 * @package    local_studybuddy
 * @category   test
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_studybuddy_generator extends component_generator_base {
    /**
     * Create a teacher activity draft for Behat scenarios.
     *
     * @param array|\stdClass $record Draft data.
     * @return \stdClass Created draft.
     */
    public function create_draft($record): stdClass {
        global $DB;

        $record = (object)(array)$record;
        $now = time();
        $record->activitytype = $record->activitytype ?? 'quiz';
        $record->prompttext = $record->prompttext ?? 'Behat accessibility fixture';
        $record->status = $record->status ?? 'draft';
        $record->metadata = $record->metadata ?? null;
        $record->publishedcmid = $record->publishedcmid ?? null;
        $record->timecreated = $record->timecreated ?? $now;
        $record->timemodified = $record->timemodified ?? $now;
        $record->id = $DB->insert_record('local_studybuddy_drafts', $record);

        return $record;
    }
}
