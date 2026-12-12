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

/**
 * Integration tests for local_courseicons.
 *
 * @package    local_courseicons
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseicons;

use local_courseicons\form\icon_upload_form;

/**
 * Integration tests for upload validation, head injection, and backup/restore.
 *
 * @package    local_courseicons
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class courseicons_test extends \advanced_testcase {
    /**
     * Ensures bulk 'same icon' mode rejects empty library/upload submissions unless deleteicon is checked.
     *
     * @covers \local_courseicons\form\icon_upload_form::validation
     */
    public function test_bulk_form_validation_rejects_empty_choice(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Page 1']);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Page 2']);

        $customdata = [
            'courseid' => $course->id,
            'cmid' => 0,
            'bulkcmids' => $page1->cmid . ',' . $page2->cmid,
            'bulkactivities' => [
                ['cmid' => (int)$page1->cmid, 'name' => 'Page 1'],
                ['cmid' => (int)$page2->cmid, 'name' => 'Page 2'],
            ],
            'defmodname' => '',
            'modname' => 'Bulk',
        ];

        $form = new icon_upload_form(null, $customdata);

        // Empty library choice in 'same' mode must fail validation.
        $errors = $form->validation([
            'active_tab' => 'library',
            'bulk_mode' => 'same',
            'library_icon' => '',
        ], []);
        $this->assertArrayHasKey('tab_pane_library', $errors);

        // Empty upload draft in 'same' mode must fail validation.
        $errorsupload = $form->validation([
            'active_tab' => 'upload',
            'bulk_mode' => 'same',
            'iconfile_filemanager' => 0,
        ], []);
        $this->assertArrayHasKey('iconfile_filemanager', $errorsupload);

        // Valid library icon passes validation.
        $errorsvalid = $form->validation([
            'active_tab' => 'library',
            'bulk_mode' => 'same',
            'library_icon' => '1.png',
        ], []);
        $this->assertEmpty($errorsvalid);

        // Explicit deleteicon bypasses icon requirement.
        $errorsdelete = $form->validation([
            'active_tab' => 'library',
            'bulk_mode' => 'same',
            'library_icon' => '',
            'deleteicon' => 1,
        ], []);
        $this->assertEmpty($errorsdelete);
    }

    /**
     * Ensures sequence bulk validation enforces exact count and rejects path traversal filenames.
     *
     * @covers \local_courseicons\form\icon_upload_form::validation
     */
    public function test_sequence_bulk_validation(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);

        $form = new icon_upload_form(null, [
            'courseid' => $course->id,
            'cmid' => 0,
            'bulkcmids' => $page1->cmid . ',' . $page2->cmid,
            'bulkactivities' => [
                ['cmid' => (int)$page1->cmid, 'name' => 'P1'],
                ['cmid' => (int)$page2->cmid, 'name' => 'P2'],
            ],
            'defmodname' => '',
            'modname' => 'Bulk',
        ]);

        $mismatch = $form->validation([
            'active_tab' => 'library',
            'bulk_mode' => 'sequence',
            'library_icons_seq' => json_encode(['1.png']),
        ], []);
        $this->assertArrayHasKey('seq_preview', $mismatch);

        $traversal = $form->validation([
            'active_tab' => 'library',
            'bulk_mode' => 'sequence',
            'library_icons_seq' => json_encode(['../icon.png', '2.png']),
        ], []);
        $this->assertArrayHasKey('seq_preview', $traversal);

        $valid = $form->validation([
            'active_tab' => 'library',
            'bulk_mode' => 'sequence',
            'library_icons_seq' => json_encode(['1.png', '2.png']),
        ], []);
        $this->assertEmpty($valid);
    }

    /**
     * Ensures Moodle2 backup and restore preserves activity icons (even with duplicate names) and course defaults.
     *
     * @coversNothing
     */
    public function test_backup_and_restore_preserves_icons(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Duplicate Title']);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Duplicate Title']);

        $fs = get_file_storage();
        $svg1 = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg>';
        $svg2 = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="8" height="8"/></svg>';
        $svgdef = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><path d="M0 0h10v10z"/></svg>';

        $now = time();
        $DB->insert_record('local_courseicons', [
            'courseid' => $course->id,
            'cmid' => $page1->cmid,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $fs->create_file_from_string([
            'contextid' => \context_module::instance($page1->cmid)->id,
            'component' => 'local_courseicons',
            'filearea' => 'activityicon',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'first.svg',
        ], $svg1);

        $DB->insert_record('local_courseicons', [
            'courseid' => $course->id,
            'cmid' => $page2->cmid,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $fs->create_file_from_string([
            'contextid' => \context_module::instance($page2->cmid)->id,
            'component' => 'local_courseicons',
            'filearea' => 'activityicon',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'second.svg',
        ], $svg2);

        $defid = $DB->insert_record('local_courseicons_def', [
            'courseid' => $course->id,
            'modname' => 'page',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $fs->create_file_from_string([
            'contextid' => $coursecontext->id,
            'component' => 'local_courseicons',
            'filearea' => 'defaulticon',
            'itemid' => $defid,
            'filepath' => '/',
            'filename' => 'default-page.svg',
        ], $svgdef);

        // Execute backup.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->execute_plan();
        $results = $bc->get_results();
        $backupfile = $results['backup_destination'];
        $bc->destroy();

        $backupdir = 'test_local_courseicons_restore';
        $fp = get_file_packer('application/vnd.moodle.backup');
        $backupfile->extract_to_pathname($fp, make_backup_temp_directory($backupdir));
        $backupfile->delete();

        // Restore into a new course.
        $newcourseid = \restore_dbops::create_new_course('Restored', 'RESTORED1', $course->category);
        $rc = new \restore_controller(
            $backupdir,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        // Verify both duplicate-named modules got their distinct icons mapped accurately.
        $restoredicons = $DB->get_records('local_courseicons', ['courseid' => $newcourseid], 'cmid ASC');
        $this->assertCount(2, $restoredicons);

        $restoredfilenames = [];
        foreach ($restoredicons as $ricon) {
            $rctx = \context_module::instance($ricon->cmid);
            $rfiles = $fs->get_area_files($rctx->id, 'local_courseicons', 'activityicon', 0, 'id', false);
            $this->assertCount(1, $rfiles);
            $restoredfilenames[] = reset($rfiles)->get_filename();
        }
        sort($restoredfilenames);
        $this->assertSame(['first.svg', 'second.svg'], $restoredfilenames);

        // Verify course default icon was restored with remapped itemid.
        $restoreddef = $DB->get_record('local_courseicons_def', ['courseid' => $newcourseid, 'modname' => 'page'], '*', MUST_EXIST);
        $newcoursecontext = \context_course::instance($newcourseid);
        $deffiles = $fs->get_area_files($newcoursecontext->id, 'local_courseicons', 'defaulticon', $restoreddef->id, 'id', false);
        $this->assertCount(1, $deffiles);
        $this->assertSame('default-page.svg', reset($deffiles)->get_filename());
    }

    /**
     * Ensures head injection emits cacheable pluginfile URLs once and filters unused module types.
     *
     * @coversNothing
     */
    public function test_head_html_emits_pluginfile_urls_once_and_filters_unused_modules(): void {
        global $CFG, $COURSE, $DB;
        require_once($CFG->dirroot . '/local/courseicons/lib.php');

        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $hiddenpage = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'visible' => 0]);

        $fs = get_file_storage();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>';
        $now = time();

        // Global icon for 'page' (used) and 'wiki' (unused in this course).
        $gpageid = $DB->insert_record('local_courseicons_global', [
            'modname' => 'page',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $fs->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'local_courseicons',
            'filearea' => 'globalicon',
            'itemid' => $gpageid,
            'filepath' => '/',
            'filename' => 'global-page.svg',
        ], $svg);

        $gwikiid = $DB->insert_record('local_courseicons_global', [
            'modname' => 'wiki',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $fs->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'local_courseicons',
            'filearea' => 'globalicon',
            'itemid' => $gwikiid,
            'filepath' => '/',
            'filename' => 'global-wiki.svg',
        ], $svg);

        // Individual icons on visible and hidden activities.
        foreach ([$page->cmid => 'visible-act.svg', $hiddenpage->cmid => 'hidden-act.svg'] as $cmid => $fname) {
            $DB->insert_record('local_courseicons', [
                'courseid' => $course->id,
                'cmid' => $cmid,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            $fs->create_file_from_string([
                'contextid' => \context_module::instance($cmid)->id,
                'component' => 'local_courseicons',
                'filearea' => 'activityicon',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $fname,
            ], $svg);
        }

        \cache::make('local_courseicons', 'course_css')->delete($course->id);
        $this->setUser($student);
        $COURSE = $course;

        $html = local_courseicons_standard_head_html();
        $this->assertNotEmpty($html);
        $this->assertStringNotContainsString('data:image/', $html);
        $this->assertStringContainsString(':not([data-courseicon-ready="1"])', $html);
        $this->assertStringContainsString('.path-course-section', $html);
        $this->assertSame(1, substr_count($html, 'visible-act.svg'));
        $this->assertSame(1, substr_count($html, 'global-page.svg'));
        $this->assertStringNotContainsString('hidden-act.svg', $html);
        $this->assertStringNotContainsString('global-wiki.svg', $html);
    }
}
