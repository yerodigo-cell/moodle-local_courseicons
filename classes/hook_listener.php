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
 * Hook listeners and event observers for local_courseicons.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseicons;

/**
 * Class hook_listener
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_listener {
    /**
     * Hook callback for standard head HTML generation.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function before_standard_head_html_generation(
        \core\hook\output\before_standard_head_html_generation $hook
    ): void {
        $hook->add_html(local_courseicons_standard_head_html());
    }

    /**
     * Handler for Moodle course copy/restore.
     * Verifies same-site provenance and source course permissions before copying icons.
     *
     * @param \core\event\course_restored $event
     */
    public static function course_restored(\core\event\course_restored $event): void {
        try {
            global $DB;

            // Only copy from the live database when restoring a backup originating from this exact site.
            if (empty($event->other['samesite'])) {
                return;
            }

            $newcourseid = (int)$event->objectid;
            $oldcourseid = (int)($event->other['originalcourseid'] ?? 0);
            if ($oldcourseid <= 1 || $newcourseid <= 1 || $oldcourseid === $newcourseid) {
                return;
            }

            if (!$DB->record_exists('course', ['id' => $oldcourseid])) {
                return;
            }

            $oldcoursecontext = \context_course::instance($oldcourseid, IGNORE_MISSING);
            $newcoursecontext = \context_course::instance($newcourseid, IGNORE_MISSING);
            if (!$oldcoursecontext || !$newcoursecontext) {
                return;
            }

            // Ensure the user performing the restore has legitimate access to back up or manage the source course.
            $userid = (int)$event->userid;
            if (
                $userid <= 0 ||
                (!has_capability('moodle/backup:backupcourse', $oldcoursecontext, $userid) &&
                 !has_capability('local/courseicons:manage', $oldcoursecontext, $userid))
            ) {
                return;
            }

            $oldrecords = $DB->get_records('local_courseicons', ['courseid' => $oldcourseid]);
            $olddefaults = $DB->get_records('local_courseicons_def', ['courseid' => $oldcourseid]);
            if (empty($oldrecords) && empty($olddefaults)) {
                return;
            }

            $fs = get_file_storage();

            if (!empty($oldrecords)) {
                $oldmodinfo = get_fast_modinfo($oldcourseid);
                $newmodinfo = get_fast_modinfo($newcourseid);

                foreach ($oldrecords as $oldrecord) {
                    $oldcmid = (int)$oldrecord->cmid;
                    if (!isset($oldmodinfo->cms[$oldcmid])) {
                        continue;
                    }
                    $oldcm = $oldmodinfo->cms[$oldcmid];
                    $oldname = $oldcm->name;
                    $oldmodname = $oldcm->modname;

                    $newcmid = null;
                    foreach ($newmodinfo->get_cms() as $newcm) {
                        if ($newcm->name === $oldname && $newcm->modname === $oldmodname) {
                            $newcmid = (int)$newcm->id;
                            break;
                        }
                    }

                    if (!$newcmid) {
                        continue;
                    }

                    if (!$DB->record_exists('local_courseicons', ['courseid' => $newcourseid, 'cmid' => $newcmid])) {
                        $newrecord = new \stdClass();
                        $newrecord->courseid = $newcourseid;
                        $newrecord->cmid = $newcmid;
                        $newrecord->timecreated = time();
                        $newrecord->timemodified = time();
                        $DB->insert_record('local_courseicons', $newrecord);
                    }

                    $oldmodcontext = \context_module::instance($oldcmid, IGNORE_MISSING);
                    $newmodcontext = \context_module::instance($newcmid, IGNORE_MISSING);

                    if ($oldmodcontext && $newmodcontext) {
                        $oldfiles = $fs->get_area_files($oldmodcontext->id, 'local_courseicons', 'activityicon', 0, 'id', false);
                        foreach ($oldfiles as $oldfile) {
                            if ($oldfile->is_directory()) {
                                continue;
                            }
                            $filepath = $oldfile->get_filepath();
                            $filename = $oldfile->get_filename();
                            $exists = $fs->file_exists(
                                $newmodcontext->id,
                                'local_courseicons',
                                'activityicon',
                                0,
                                $filepath,
                                $filename
                            );
                            if ($exists) {
                                continue;
                            }
                            $newfilerecord = [
                                'contextid' => $newmodcontext->id,
                                'component' => 'local_courseicons',
                                'filearea'  => 'activityicon',
                                'itemid'    => 0,
                                'filepath'  => $filepath,
                                'filename'  => $filename,
                            ];
                            $fs->create_file_from_storedfile($newfilerecord, $oldfile);
                        }
                        image_optimizer::optimize_area_files($newmodcontext->id, 'local_courseicons', 'activityicon', 0);
                    }
                }
            }

            if (!empty($olddefaults)) {
                foreach ($olddefaults as $olddef) {
                    $modname = clean_param($olddef->modname, PARAM_ALPHANUMEXT);
                    if ($modname === '') {
                        continue;
                    }
                    if (!$DB->record_exists('local_courseicons_def', ['courseid' => $newcourseid, 'modname' => $modname])) {
                        $newdef = new \stdClass();
                        $newdef->courseid = $newcourseid;
                        $newdef->modname = $modname;
                        $newdef->timecreated = time();
                        $newdef->timemodified = time();
                        $newdef->id = $DB->insert_record('local_courseicons_def', $newdef);

                        $oldfiles = $fs->get_area_files(
                            $oldcoursecontext->id,
                            'local_courseicons',
                            'defaulticon',
                            $olddef->id,
                            'id',
                            false
                        );
                        foreach ($oldfiles as $oldfile) {
                            if ($oldfile->is_directory()) {
                                continue;
                            }
                            $newfilerecord = [
                                'contextid' => $newcoursecontext->id,
                                'component' => 'local_courseicons',
                                'filearea'  => 'defaulticon',
                                'itemid'    => $newdef->id,
                                'filepath'  => $oldfile->get_filepath(),
                                'filename'  => $oldfile->get_filename(),
                            ];
                            $fs->create_file_from_storedfile($newfilerecord, $oldfile);
                        }
                        image_optimizer::optimize_area_files(
                            $newcoursecontext->id,
                            'local_courseicons',
                            'defaulticon',
                            $newdef->id
                        );
                    }
                }
            }

            \cache::make('local_courseicons', 'course_css')->delete($newcourseid);
        } catch (\Throwable $e) {
            debugging("LOCAL_COURSEICONS OBSERVER ERROR: " . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Cleans up custom icon metadata when a course module is deleted.
     *
     * @param \core\event\course_module_deleted $event
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        global $DB;
        $cmid = (int)$event->objectid;
        $courseid = (int)$event->courseid;
        if ($cmid > 0) {
            $DB->delete_records('local_courseicons', ['cmid' => $cmid]);
        }
        if ($courseid > 0) {
            \cache::make('local_courseicons', 'course_css')->delete($courseid);
        }
    }

    /**
     * Cleans up custom and default icon metadata when a course is deleted.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $courseid = (int)$event->objectid;
        if ($courseid > 0) {
            $DB->delete_records('local_courseicons', ['courseid' => $courseid]);
            $DB->delete_records('local_courseicons_def', ['courseid' => $courseid]);
            \cache::make('local_courseicons', 'course_css')->delete($courseid);
        }
    }
}
