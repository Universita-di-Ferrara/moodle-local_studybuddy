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
 * Tests creation of temporary H5P flashcards packages.
 *
 * @package    local_studybuddy
 * @copyright  2026 Università degli Studi di Ferrara - Unife
 * @author     Andrea Bertelli <andrea.bertelli@unife.it>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @group      local_studybuddy
 * @covers     \local_studybuddy\local\h5p_flashcards_builder
 */
final class h5p_flashcards_builder_test extends \advanced_testcase {
    /**
     * The builder creates a readable H5P archive with reviewed card content.
     *
     * @return void
     */
    public function test_build_package_contains_manifest_and_flashcards(): void {
        global $DB, $CFG;

        $this->resetAfterTest();
        $DB->insert_record('h5p_libraries', (object)[
            'machinename' => 'H5P.Dialogcards',
            'title' => 'Dialog Cards',
            'majorversion' => 1,
            'minorversion' => 0,
            'patchversion' => 0,
            'runnable' => 1,
            'embedtypes' => 'div',
            'enabled' => 1,
        ]);

        $packagepath = (new h5p_flashcards_builder())->build_package([
            'title' => 'Study cards',
            'flashcards' => [
                ['front' => '  What is Moodle? ', 'back' => '<script>alert(1)</script>', 'hint' => 'Think LMS'],
            ],
        ]);

        try {
            $archive = new \ZipArchive();
            $this->assertSame(true, $archive->open($packagepath));
            $this->assertNotFalse($archive->locateName('h5p.json'));
            $this->assertNotFalse($archive->locateName('content/content.json'));
            $manifest = json_decode((string)$archive->getFromName('h5p.json'), true);
            $content = json_decode((string)$archive->getFromName('content/content.json'), true);
            $archive->close();

            $this->assertSame('H5P.Dialogcards', $manifest['mainLibrary']);
            $this->assertSame(
                '<p style="text-align: center;">What is Moodle?</p>',
                $content['dialogs'][0]['text']
            );
            $this->assertSame(
                '<p style="text-align: center;">&lt;script&gt;alert(1)&lt;/script&gt;</p>',
                $content['dialogs'][0]['answer']
            );
            $this->assertSame('Think LMS', $content['dialogs'][0]['tips']['front']);
        } finally {
            remove_dir(dirname($packagepath));
        }

        $this->assertSame([], glob($CFG->tempdir . '/local_studybuddy/h5p_*') ?: []);
    }
}
