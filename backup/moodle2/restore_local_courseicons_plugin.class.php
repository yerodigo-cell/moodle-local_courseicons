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
 * Restore class for local_courseicons.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Class restore_local_courseicons_plugin
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_courseicons_plugin extends restore_local_plugin {
    /**
     * Tracks whether the current module restore task includes a custom activity icon.
     *
     * @var bool
     */
    private bool $hasactivityicon = false;

    /**
     * Defines the module-level restore paths for individual activity icons.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        return [
            new restore_path_element(
                'local_courseicons_activityicon',
                $this->get_pathfor('/activityicon')
            ),
        ];
    }

    /**
     * Defines the course-level restore paths for per-course module default icons.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [
            new restore_path_element(
                'local_courseicons_defaulticon',
                $this->get_pathfor('/defaulticons/defaulticon')
            ),
        ];
    }

    /**
     * Restores an individual activity icon database record during module.xml processing.
     *
     * @param array|object $data
     * @return void
     */
    public function process_local_courseicons_activityicon($data): void {
        global $DB;

        $data = (object)$data;
        $courseid = (int)$this->task->get_courseid();
        $cmid = (int)$this->task->get_moduleid();
        if ($courseid <= 0 || $cmid <= 0) {
            return;
        }

        $now = time();
        $existing = $DB->get_record('local_courseicons', ['courseid' => $courseid, 'cmid' => $cmid]);
        if ($existing) {
            $existing->timemodified = !empty($data->timemodified) ? (int)$data->timemodified : $now;
            $DB->update_record('local_courseicons', $existing);
        } else {
            $record = new stdClass();
            $record->courseid = $courseid;
            $record->cmid = $cmid;
            $record->timecreated = !empty($data->timecreated) ? (int)$data->timecreated : $now;
            $record->timemodified = !empty($data->timemodified) ? (int)$data->timemodified : $now;
            $DB->insert_record('local_courseicons', $record);
        }

        $this->hasactivityicon = true;
    }

    /**
     * Restores and sanitizes the activity icon file once the module context mapping exists.
     *
     * @return void
     */
    public function after_restore_module(): void {
        global $DB;

        if (!$this->hasactivityicon) {
            return;
        }

        $courseid = (int)$this->task->get_courseid();
        $cmid = (int)$this->task->get_moduleid();
        $contextid = (int)$this->task->get_contextid();
        if ($courseid <= 0 || $cmid <= 0 || $contextid <= 0) {
            return;
        }

        $this->add_related_files('local_courseicons', 'activityicon', null);
        \local_courseicons\image_optimizer::optimize_area_files($contextid, 'local_courseicons', 'activityicon', 0);

        $fs = get_file_storage();
        $files = $fs->get_area_files($contextid, 'local_courseicons', 'activityicon', 0, 'id', false);
        if (empty($files)) {
            $DB->delete_records('local_courseicons', ['courseid' => $courseid, 'cmid' => $cmid]);
        }

        \cache::make('local_courseicons', 'course_css')->delete($courseid);
    }

    /**
     * Restores a course default icon record and its associated file.
     *
     * @param array|object $data
     * @return void
     */
    public function process_local_courseicons_defaulticon($data): void {
        global $DB;

        $data = (object)$data;
        $oldid = (int)($data->id ?? 0);
        $courseid = (int)$this->task->get_courseid();
        $contextid = (int)$this->task->get_contextid();
        $modname = clean_param((string)($data->modname ?? ''), PARAM_ALPHANUMEXT);
        $installedmods = \core_component::get_plugin_list('mod');

        if ($oldid <= 0 || $courseid <= 0 || $contextid <= 0 || $modname === '' || !isset($installedmods[$modname])) {
            return;
        }

        $fs = get_file_storage();
        $existing = $DB->get_record('local_courseicons_def', ['courseid' => $courseid, 'modname' => $modname]);
        if ($existing) {
            $existingfiles = $fs->get_area_files(
                $contextid,
                'local_courseicons',
                'defaulticon',
                $existing->id,
                'id',
                false
            );
            if (!empty($existingfiles)) {
                return;
            }
            $newid = (int)$existing->id;
        } else {
            $now = time();
            $record = new stdClass();
            $record->courseid = $courseid;
            $record->modname = $modname;
            $record->timecreated = !empty($data->timecreated) ? (int)$data->timecreated : $now;
            $record->timemodified = !empty($data->timemodified) ? (int)$data->timemodified : $now;
            $newid = (int)$DB->insert_record('local_courseicons_def', $record);
        }

        $this->set_mapping('local_courseicons_def', $oldid, $newid, true);
        $this->add_related_files('local_courseicons', 'defaulticon', 'local_courseicons_def', null, $oldid);
        \local_courseicons\image_optimizer::optimize_area_files($contextid, 'local_courseicons', 'defaulticon', $newid);

        $files = $fs->get_area_files($contextid, 'local_courseicons', 'defaulticon', $newid, 'id', false);
        if (empty($files)) {
            $DB->delete_records('local_courseicons_def', ['id' => $newid]);
        }

        \cache::make('local_courseicons', 'course_css')->delete($courseid);
    }
}
