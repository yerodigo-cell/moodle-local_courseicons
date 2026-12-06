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
 * Manage custom icons for course activities.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

require_once('../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/course/lib.php');

use local_courseicons\form\icon_upload_form;

$courseid = required_param('id', PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);
$defmodname = optional_param('defmodname', '', PARAM_ALPHANUMEXT);
$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$tab = optional_param('tab', 'default', PARAM_ALPHA);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

require_login($course);
$context = context_course::instance($course->id);
require_capability('local/courseicons:manage', $context);

$installedmods = core_component::get_plugin_list('mod');
if (!empty($defmodname) && !isset($installedmods[$defmodname])) {
    throw new \moodle_exception('invalidrecord');
}

$url = new moodle_url('/local/courseicons/manage.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('manageicons', 'local_courseicons'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

if ($action === 'delete') {
    require_sesskey();
    $delcmid = required_param('delcmid', PARAM_INT);
    $delcm = get_coursemodule_from_id('', $delcmid, $course->id, false, MUST_EXIST);
    $DB->delete_records('local_courseicons', ['courseid' => $course->id, 'cmid' => $delcm->id]);
    $modcontext = context_module::instance($delcm->id);
    $fs = get_file_storage();
    $fs->delete_area_files($modcontext->id, 'local_courseicons', 'activityicon', 0);

    cache::make('local_courseicons', 'course_css')->delete($course->id);

    $redirecturl = new moodle_url($url, ['tab' => 'individual']);
    redirect(
        $redirecturl,
        get_string('successdeleted', 'local_courseicons'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
} else if ($action === 'deletedefault' && !empty($defmodname)) {
    require_sesskey();
    if ($defrecord = $DB->get_record('local_courseicons_def', ['courseid' => $course->id, 'modname' => $defmodname])) {
        $DB->delete_records('local_courseicons_def', ['id' => $defrecord->id]);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'local_courseicons', 'defaulticon', $defrecord->id);
    }
    cache::make('local_courseicons', 'course_css')->delete($course->id);

    $redirecturl = new moodle_url($url, ['tab' => 'default']);
    redirect(
        $redirecturl,
        get_string('successdeleted', 'local_courseicons'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
} else if ($action === 'bulkdelete' || $action === 'bulkuploadform') {
    require_sesskey();
    $rawcmids = optional_param_array('cmids', [], PARAM_INT);
    $orderedcmidsraw = optional_param('orderedcmids', '', PARAM_SEQUENCE);
    if ($orderedcmidsraw !== '' && !empty($rawcmids)) {
        $orderedids = array_values(array_filter(array_map('intval', explode(',', $orderedcmidsraw))));
        $checkedmap = array_flip(array_map('intval', $rawcmids));
        $prioritized = [];
        $seen = [];
        foreach ($orderedids as $oid) {
            if (isset($checkedmap[$oid]) && !isset($seen[$oid])) {
                $prioritized[] = $oid;
                $seen[$oid] = true;
            }
        }
        foreach ($rawcmids as $rcmid) {
            $rcmid = (int)$rcmid;
            if ($rcmid > 0 && !isset($seen[$rcmid])) {
                $prioritized[] = $rcmid;
                $seen[$rcmid] = true;
            }
        }
        $rawcmids = $prioritized;
    }
    $cmids = [];
    foreach ($rawcmids as $candidatecmid) {
        if ($candidatecmid > 0) {
            $validcm = get_coursemodule_from_id('', (int)$candidatecmid, $course->id, false, MUST_EXIST);
            $cmids[] = (int)$validcm->id;
        }
    }
    $cmids = array_values(array_unique($cmids));

    if (!empty($cmids)) {
        if ($action === 'bulkdelete') {
            $fs = get_file_storage();
            foreach ($cmids as $delcmid) {
                $DB->delete_records('local_courseicons', ['courseid' => $course->id, 'cmid' => $delcmid]);
                $modcontext = context_module::instance($delcmid);
                $fs->delete_area_files($modcontext->id, 'local_courseicons', 'activityicon', 0);
            }

            cache::make('local_courseicons', 'course_css')->delete($course->id);

            $redirecturl = new moodle_url($url, ['tab' => 'individual']);
            redirect(
                $redirecturl,
                get_string('successdeleted', 'local_courseicons'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
    } else {
        redirect($url);
    }
} else if ($action === 'bulkdeletedefaults') {
    require_sesskey();
    $defmodnames = optional_param_array('defmodnames', [], PARAM_ALPHANUMEXT);
    if (!empty($defmodnames)) {
        $fs = get_file_storage();
        foreach ($defmodnames as $dmodname) {
            if (!isset($installedmods[$dmodname])) {
                continue;
            }
            if ($defrecord = $DB->get_record('local_courseicons_def', ['courseid' => $course->id, 'modname' => $dmodname])) {
                $DB->delete_records('local_courseicons_def', ['id' => $defrecord->id]);
                $fs->delete_area_files($context->id, 'local_courseicons', 'defaulticon', $defrecord->id);
            }
        }

        cache::make('local_courseicons', 'course_css')->delete($course->id);

        $redirecturl = new moodle_url($url, ['tab' => 'default']);
        redirect(
            $redirecturl,
            get_string('successdeleted', 'local_courseicons'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else {
        redirect(new moodle_url($url, ['tab' => 'default']));
    }
}

$bulkcmids = optional_param('bulkcmids', '', PARAM_SEQUENCE);
if ($action === 'bulkuploadform' && !empty($cmids) && is_array($cmids)) {
    $bulkcmids = implode(',', $cmids);
}

$cmidslist = [];
if (!empty($bulkcmids)) {
    foreach (explode(',', $bulkcmids) as $rawid) {
        $cid = (int)$rawid;
        if ($cid > 0) {
            $validcm = get_coursemodule_from_id('', $cid, $course->id, false, MUST_EXIST);
            $cmidslist[] = (int)$validcm->id;
        }
    }
    $cmidslist = array_values(array_unique($cmidslist));
    $bulkcmids = implode(',', $cmidslist);
}

if ($cmid > 0 || !empty($cmidslist) || !empty($defmodname)) {
    $defrecord = false;
    $bulkactivities = [];
    $draftsourceitemid = null;
    if (!empty($defmodname)) {
        $defrecord = $DB->get_record('local_courseicons_def', ['courseid' => $course->id, 'modname' => $defmodname]);
        $modcontext = $context;
        $filearea = 'defaulticon';
        $fileitemid = $defrecord ? (int)$defrecord->id : null;
        $draftsourceitemid = $fileitemid;
        $modname = format_string(get_string('pluginname', 'mod_' . $defmodname), true, ['context' => $context]);
    } else if (!empty($cmidslist)) {
        $modcontext = context_module::instance($cmidslist[0]);
        $filearea = 'activityicon';
        $fileitemid = 0;
        $draftsourceitemid = null;
        $modname = get_string('uploadiconbulk', 'local_courseicons', count($cmidslist));
        foreach ($cmidslist as $bcmid) {
            $bcm = get_coursemodule_from_id('', $bcmid, $course->id, false, MUST_EXIST);
            $bcmcontext = context_module::instance($bcm->id);
            $bulkactivities[] = [
                'cmid' => (int)$bcm->id,
                'name' => format_string($bcm->name, true, ['context' => $bcmcontext]),
            ];
        }
    } else {
        $cm = get_coursemodule_from_id('', $cmid, $course->id, false, MUST_EXIST);
        $modcontext = context_module::instance($cm->id);
        $filearea = 'activityicon';
        $fileitemid = 0;
        $draftsourceitemid = 0;
        $modname = format_string($cm->name, true, ['context' => $modcontext]);
    }

    $draftitemid = file_get_submitted_draft_itemid('iconfile_filemanager');
    $fileopts = ['subdirs' => 0, 'maxfiles' => 1];
    file_prepare_draft_area(
        $draftitemid,
        $modcontext->id,
        'local_courseicons',
        $filearea,
        $draftsourceitemid,
        $fileopts
    );

    $formdata = [
        'id' => $course->id,
        'cmid' => $cmid,
        'bulkcmids' => $bulkcmids,
        'defmodname' => $defmodname,
        'iconfile_filemanager' => $draftitemid,
    ];

    if (count($cmidslist) > 1) {
        $seqdraftitemid = file_get_submitted_draft_itemid('iconfiles_seq_filemanager');
        file_prepare_draft_area(
            $seqdraftitemid,
            $context->id,
            'local_courseicons',
            'activityicon',
            null,
            ['subdirs' => 0, 'maxfiles' => count($cmidslist)]
        );
        $formdata['iconfiles_seq_filemanager'] = $seqdraftitemid;
    }

    $mform = new icon_upload_form($url, [
        'courseid' => $course->id,
        'cmid' => $cmid,
        'bulkcmids' => $bulkcmids,
        'bulkactivities' => $bulkactivities,
        'defmodname' => $defmodname,
        'modname' => $modname,
    ]);

    $mform->set_data($formdata);

    if ($mform->is_cancelled()) {
        $redirecturl = new moodle_url($url);
        if (!empty($defmodname)) {
            $redirecturl->param('tab', 'default');
        } else {
            $redirecturl->param('tab', 'individual');
        }
        redirect($redirecturl);
    } else if ($data = $mform->get_data()) {
        if (!empty($data->deleteicon)) {
            $fs = get_file_storage();
            if (!empty($defmodname)) {
                if ($defrecord) {
                    $DB->delete_records('local_courseicons_def', ['id' => $defrecord->id]);
                    $fs->delete_area_files($context->id, 'local_courseicons', 'defaulticon', $defrecord->id);
                }
            } else if (!empty($cmidslist)) {
                foreach ($cmidslist as $delcmid) {
                    $DB->delete_records('local_courseicons', ['courseid' => $course->id, 'cmid' => $delcmid]);
                    $delcontext = context_module::instance($delcmid);
                    $fs->delete_area_files($delcontext->id, 'local_courseicons', 'activityicon', 0);
                }
            } else {
                $DB->delete_records('local_courseicons', ['courseid' => $course->id, 'cmid' => $cmid]);
                $fs->delete_area_files($modcontext->id, 'local_courseicons', 'activityicon', 0);
            }

            cache::make('local_courseicons', 'course_css')->delete($course->id);

            $redirecturl = new moodle_url($url);
            if (!empty($defmodname)) {
                $redirecturl->param('tab', 'default');
            } else {
                $redirecturl->param('tab', 'individual');
            }
            redirect(
                $redirecturl,
                get_string('successdeleted', 'local_courseicons'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        } else {
            // Ensure default icon record exists only upon validated POST submission.
            if (!empty($defmodname) && !$defrecord) {
                $defrecord = new \stdClass();
                $defrecord->courseid = $course->id;
                $defrecord->modname = $defmodname;
                $defrecord->timecreated = time();
                $defrecord->timemodified = time();
                $defrecord->id = $DB->insert_record('local_courseicons_def', $defrecord);
                $fileitemid = (int)$defrecord->id;
            }

            $activetab = $data->active_tab ?? 'upload';
            $issequence = !empty($cmidslist) && count($cmidslist) > 1 && ($data->bulk_mode ?? 'same') === 'sequence';

            if ($issequence) {
                $fs = get_file_storage();
                $assignedsources = [];

                if ($activetab === 'library') {
                    $seqicons = json_decode((string)($data->library_icons_seq ?? '[]'), true);
                    $allowedexts = ['svg', 'png', 'jpg', 'jpeg', 'gif'];
                    $realbase = realpath($CFG->dirroot . '/local/courseicons/pix/library');

                    if (is_array($seqicons) && count($seqicons) === count($cmidslist) && $realbase !== false) {
                        foreach ($seqicons as $rawicon) {
                            if (!is_string($rawicon)) {
                                $assignedsources = [];
                                break;
                            }
                            $iconfile = clean_param($rawicon, PARAM_FILE);
                            $ext = strtolower(pathinfo($iconfile, PATHINFO_EXTENSION));
                            $realfile = ($iconfile !== '' && $iconfile === $rawicon)
                                ? realpath($CFG->dirroot . '/local/courseicons/pix/library/' . $iconfile)
                                : false;

                            if (
                                $realfile !== false &&
                                strpos($realfile, $realbase . DIRECTORY_SEPARATOR) === 0 &&
                                in_array($ext, $allowedexts, true) &&
                                is_file($realfile)
                            ) {
                                $assignedsources[] = [
                                    'type' => 'path',
                                    'path' => $realfile,
                                    'filename' => $iconfile,
                                ];
                            } else {
                                $assignedsources = [];
                                break;
                            }
                        }
                    }
                } else {
                    $usercontext = context_user::instance($USER->id);
                    $draftfiles = $fs->get_area_files(
                        $usercontext->id,
                        'user',
                        'draft',
                        (int)($data->iconfiles_seq_filemanager ?? 0),
                        'id',
                        false
                    );

                    $filesbyname = [];
                    foreach ($draftfiles as $draftfile) {
                        $filesbyname[$draftfile->get_filename()] = $draftfile;
                    }

                    $orderedfiles = [];
                    $usednames = [];
                    $userorder = json_decode((string)($data->upload_sequence_order ?? '[]'), true);
                    if (is_array($userorder)) {
                        foreach ($userorder as $uname) {
                            if (is_string($uname) && isset($filesbyname[$uname]) && !isset($usednames[$uname])) {
                                $orderedfiles[] = $filesbyname[$uname];
                                $usednames[$uname] = true;
                            }
                        }
                    }

                    $remaining = [];
                    foreach ($filesbyname as $fname => $dfile) {
                        if (!isset($usednames[$fname])) {
                            $remaining[] = $dfile;
                        }
                    }
                    usort($remaining, static function ($a, $b) {
                        return strnatcasecmp($a->get_filename(), $b->get_filename());
                    });
                    $orderedfiles = array_merge($orderedfiles, $remaining);

                    if (count($orderedfiles) === count($cmidslist)) {
                        foreach ($orderedfiles as $sourcefile) {
                            $assignedsources[] = [
                                'type' => 'stored',
                                'file' => $sourcefile,
                                'filename' => $sourcefile->get_filename(),
                            ];
                        }
                    }
                }

                if (count($assignedsources) === count($cmidslist)) {
                    $now = time();
                    foreach ($cmidslist as $idx => $savecmid) {
                        $savecontext = context_module::instance($savecmid);
                        $fs->delete_area_files($savecontext->id, 'local_courseicons', 'activityicon', 0);

                        $source = $assignedsources[$idx];
                        $filerecord = [
                            'contextid' => $savecontext->id,
                            'component' => 'local_courseicons',
                            'filearea'  => 'activityicon',
                            'itemid'    => 0,
                            'filepath'  => '/',
                            'filename'  => $source['filename'],
                        ];

                        if ($source['type'] === 'path') {
                            $fs->create_file_from_pathname($filerecord, $source['path']);
                        } else {
                            $fs->create_file_from_storedfile($filerecord, $source['file']);
                        }

                        \local_courseicons\image_optimizer::optimize_area_files(
                            $savecontext->id,
                            'local_courseicons',
                            'activityicon',
                            0
                        );

                        $savedfiles = $fs->get_area_files(
                            $savecontext->id,
                            'local_courseicons',
                            'activityicon',
                            0,
                            'id',
                            false
                        );
                        if (!empty($savedfiles)) {
                            $record = new stdClass();
                            $record->courseid = $course->id;
                            $record->cmid = $savecmid;
                            $record->timemodified = $now;

                            $existing = $DB->get_record('local_courseicons', [
                                'courseid' => $course->id,
                                'cmid' => $savecmid,
                            ]);
                            if ($existing) {
                                $record->id = $existing->id;
                                $DB->update_record('local_courseicons', $record);
                            } else {
                                $record->timecreated = $now;
                                $DB->insert_record('local_courseicons', $record);
                            }
                        } else {
                            $DB->delete_records('local_courseicons', [
                                'courseid' => $course->id,
                                'cmid' => $savecmid,
                            ]);
                        }
                    }
                }
            } else {
                $fs = get_file_storage();
                $libraryicon = $data->library_icon ?? '';
                $saved = false;

                if ($activetab === 'library') {
                    if (!empty($libraryicon)) {
                        $libraryicon = clean_param($libraryicon, PARAM_FILE);
                        $allowedexts = ['svg', 'png', 'jpg', 'jpeg', 'gif'];
                        $ext = strtolower(pathinfo($libraryicon, PATHINFO_EXTENSION));
                        $realbase = realpath($CFG->dirroot . '/local/courseicons/pix/library');
                        $realfile = ($libraryicon !== '' && $realbase !== false)
                            ? realpath($CFG->dirroot . '/local/courseicons/pix/library/' . $libraryicon)
                            : false;

                        if (
                            $realbase !== false &&
                            $realfile !== false &&
                            strpos($realfile, $realbase . DIRECTORY_SEPARATOR) === 0 &&
                            in_array($ext, $allowedexts, true) &&
                            is_file($realfile)
                        ) {
                            $fs->delete_area_files($modcontext->id, 'local_courseicons', $filearea, $fileitemid);

                            $filerecord = [
                                'contextid' => $modcontext->id,
                                'component' => 'local_courseicons',
                                'filearea'  => $filearea,
                                'itemid'    => $fileitemid,
                                'filepath'  => '/',
                                'filename'  => $libraryicon,
                            ];
                            $fs->create_file_from_pathname($filerecord, $realfile);
                            $saved = true;
                        }
                    }
                } else {
                    $usercontext = context_user::instance($USER->id);
                    $draftfiles = $fs->get_area_files(
                        $usercontext->id,
                        'user',
                        'draft',
                        (int)($data->iconfile_filemanager ?? 0),
                        'id',
                        false
                    );
                    if (!empty($draftfiles)) {
                        $fileopts = ['subdirs' => 0, 'maxfiles' => 1];
                        file_save_draft_area_files(
                            $data->iconfile_filemanager,
                            $modcontext->id,
                            'local_courseicons',
                            $filearea,
                            $fileitemid,
                            $fileopts
                        );
                        $saved = true;
                    }
                }

                if ($saved) {
                    // Optimize raster images and sanitize SVGs immediately.
                    \local_courseicons\image_optimizer::optimize_area_files(
                        $modcontext->id,
                        'local_courseicons',
                        $filearea,
                        $fileitemid
                    );

                    $savedfiles = $fs->get_area_files($modcontext->id, 'local_courseicons', $filearea, $fileitemid, 'id', false);
                    $sourcefile = !empty($savedfiles) ? reset($savedfiles) : null;

                    if (!empty($defmodname)) {
                        if ($sourcefile) {
                            $defrecord->timemodified = time();
                            $DB->update_record('local_courseicons_def', $defrecord);
                        } else if ($defrecord) {
                            $DB->delete_records('local_courseicons_def', ['id' => $defrecord->id]);
                        }
                    } else if (!empty($cmidslist)) {
                        if ($sourcefile) {
                            $now = time();
                            foreach ($cmidslist as $savecmid) {
                                $savecontext = context_module::instance($savecmid);

                                if ($savecmid != $cmidslist[0]) {
                                    $fs->delete_area_files($savecontext->id, 'local_courseicons', 'activityicon', 0);
                                    $filerecord = [
                                        'contextid' => $savecontext->id,
                                        'component' => 'local_courseicons',
                                        'filearea'  => 'activityicon',
                                        'itemid'    => 0,
                                        'filepath'  => '/',
                                        'filename'  => $sourcefile->get_filename(),
                                    ];
                                    $fs->create_file_from_storedfile($filerecord, $sourcefile);
                                }

                                $record = new stdClass();
                                $record->courseid = $course->id;
                                $record->cmid = $savecmid;
                                $record->timemodified = $now;

                                $existing = $DB->get_record('local_courseicons', [
                                    'courseid' => $course->id,
                                    'cmid' => $savecmid,
                                ]);
                                if ($existing) {
                                    $record->id = $existing->id;
                                    $DB->update_record('local_courseicons', $record);
                                } else {
                                    $record->timecreated = $now;
                                    $DB->insert_record('local_courseicons', $record);
                                }
                            }
                        }
                    } else {
                        if ($sourcefile) {
                            $record = new stdClass();
                            $record->courseid = $course->id;
                            $record->cmid = $cmid;
                            $record->timemodified = time();

                            $existing = $DB->get_record('local_courseicons', ['courseid' => $course->id, 'cmid' => $cmid]);
                            if ($existing) {
                                $record->id = $existing->id;
                                $DB->update_record('local_courseicons', $record);
                            } else {
                                $record->timecreated = time();
                                $DB->insert_record('local_courseicons', $record);
                            }
                        } else {
                            $DB->delete_records('local_courseicons', ['courseid' => $course->id, 'cmid' => $cmid]);
                        }
                    }
                } else if (!empty($defmodname) && $defrecord) {
                    $existingfiles = $fs->get_area_files(
                        $modcontext->id,
                        'local_courseicons',
                        $filearea,
                        $fileitemid,
                        'id',
                        false
                    );
                    if (empty($existingfiles)) {
                        $DB->delete_records('local_courseicons_def', ['id' => $defrecord->id]);
                    }
                }
            }

            cache::make('local_courseicons', 'course_css')->delete($course->id);

            $redirecturl = new moodle_url($url);
            if (!empty($defmodname)) {
                $redirecturl->param('tab', 'default');
            } else {
                $redirecturl->param('tab', 'individual');
            }
            redirect(
                $redirecturl,
                get_string('successupdated', 'local_courseicons'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manageicons', 'local_courseicons'));

if (($cmid > 0 || !empty($cmidslist) || !empty($defmodname)) && isset($mform)) {
    echo $OUTPUT->box_start('generalbox');
    $mform->display();
    echo $OUTPUT->box_end();
} else {
    $modinfo = get_fast_modinfo($course);
    $courseformat = course_get_format($course);

    // Get full records to have the modification date (timemodified).
    $customicons = $DB->get_records('local_courseicons', ['courseid' => $course->id], '', 'cmid, id, timemodified');
    $defaulticons = $DB->get_records('local_courseicons_def', ['courseid' => $course->id], '', 'modname, id, timemodified');

    // PHPCS: Extract strings outside loops to optimize memory.
    $strcustomized = get_string('customized', 'local_courseicons');
    $strdefault = get_string('default', 'local_courseicons');

    // Retrieve and cache section names.
    $sectionnames = [];
    foreach ($modinfo->get_section_info_all() as $snum => $sinfo) {
        $sectionnames[$snum] = $courseformat->get_section_name($sinfo);
    }

    // Order activities according to course sections and sequence.
    $orderedmodules = [];
    $processedcmids = [];
    foreach ($modinfo->get_section_info_all() as $snum => $sinfo) {
        if (!empty($modinfo->sections[$snum])) {
            foreach ($modinfo->sections[$snum] as $scmid) {
                if (isset($modinfo->cms[$scmid])) {
                    $orderedmodules[] = $modinfo->cms[$scmid];
                    $processedcmids[$scmid] = true;
                }
            }
        }
    }
    foreach ($modinfo->cms as $scmid => $module) {
        if (!isset($processedcmids[$scmid])) {
            $orderedmodules[] = $module;
        }
    }

    $modnames = [];
    $sectionhasactivities = [];
    foreach ($orderedmodules as $module) {
        $ignoredmodules = ['label', 'subsection', 'qbank', 'questionbank', 'course_questionbank'];
        if (in_array($module->modname, $ignoredmodules) || !$module->has_view()) {
            continue;
        }
        $modnames[$module->modname] = get_string('pluginname', 'mod_' . $module->modname);
        $sectionhasactivities[$module->sectionnum] = true;
    }
    asort($modnames);

    $sectionoptions = ['all' => get_string('allsections', 'local_courseicons')];
    foreach ($modinfo->get_section_info_all() as $snum => $sinfo) {
        if (!empty($sectionhasactivities[$snum])) {
            $sname = $sectionnames[$snum] ?? $courseformat->get_section_name($sinfo);
            $sectionoptions[$snum] = format_string($sname, true, ['context' => $context]);
        }
    }

    // Output the Tabs Navigation.
    $defaultactive = ($tab === 'default') ? 'active' : '';
    $defaultselected = ($tab === 'default') ? 'true' : 'false';
    $individualactive = ($tab === 'individual') ? 'active' : '';
    $individualselected = ($tab === 'individual') ? 'true' : 'false';

    echo html_writer::start_tag('ul', ['class' => 'nav nav-tabs mb-4', 'id' => 'iconTabs', 'role' => 'tablist']);
    echo html_writer::start_tag('li', ['class' => 'nav-item', 'role' => 'presentation']);
    echo html_writer::tag('button', get_string('defaulticons', 'local_courseicons'), [
        'class' => 'nav-link ' . $defaultactive,
        'id' => 'default-tab',
        'data-toggle' => 'tab',
        'data-bs-toggle' => 'tab',
        'data-target' => '#default-icons',
        'data-bs-target' => '#default-icons',
        'type' => 'button',
        'role' => 'tab',
        'aria-controls' => 'default-icons',
        'aria-selected' => $defaultselected,
    ]);
    echo html_writer::end_tag('li');
    echo html_writer::start_tag('li', ['class' => 'nav-item', 'role' => 'presentation']);
    echo html_writer::tag('button', get_string('individualicons', 'local_courseicons'), [
        'class' => 'nav-link ' . $individualactive,
        'id' => 'individual-tab',
        'data-toggle' => 'tab',
        'data-bs-toggle' => 'tab',
        'data-target' => '#individual-icons',
        'data-bs-target' => '#individual-icons',
        'type' => 'button',
        'role' => 'tab',
        'aria-controls' => 'individual-icons',
        'aria-selected' => $individualselected,
    ]);
    echo html_writer::end_tag('li');
    echo html_writer::end_tag('ul');

    echo html_writer::start_div('tab-content', ['id' => 'iconTabsContent']);

    // Tab 1: Default Icons.
    $defaultpaneclass = ($tab === 'default') ? 'tab-pane fade show active' : 'tab-pane fade';
    echo html_writer::start_div($defaultpaneclass, [
        'id' => 'default-icons',
        'role' => 'tabpanel',
        'aria-labelledby' => 'default-tab',
    ]);

    echo $OUTPUT->heading(get_string('defaulticons', 'local_courseicons'), 3);
    echo html_writer::tag('p', get_string('defaulticonscoursedesc', 'local_courseicons'), ['class' => 'text-muted']);

    $thdefselect = new html_table_cell(html_writer::empty_tag('input', [
        'type' => 'checkbox',
        'id' => 'courseicons-select-all-def',
        'title' => get_string('selectall'),
        'class' => 'm-0',
    ]));
    $thdefselect->style = 'background-color: #f5f9fd;';

    $thdeftypes = new html_table_cell(get_string('activitytypes', 'local_courseicons'));
    $thdeftypes->style = 'background-color: #f5f9fd;';

    $thdefprev = new html_table_cell(get_string('preview', 'local_courseicons'));
    $thdefprev->style = 'background-color: #f5f9fd;';

    $thdefcurr = new html_table_cell(get_string('currenticon', 'local_courseicons'));
    $thdefcurr->style = 'background-color: #f5f9fd;';

    $thdefact = new html_table_cell(html_writer::span(get_string('actions'), 'accesshide'));
    $thdefact->style = 'background-color: #f5f9fd;';

    $deftable = new html_table();
    $deftable->head = [$thdefselect, $thdeftypes, $thdefprev, $thdefcurr, $thdefact];
    $deftable->attributes['class'] = 'generaltable table table-hover align-middle';

    foreach ($modnames as $mname => $pluginname) {
        $previewhtml = '';
        $hascustom = 0;

        $actionmenu = new action_menu();
        $actionmenu->set_menu_trigger($OUTPUT->pix_icon('i/moremenu', get_string('actions')));
        $actionmenu->set_boundary('window');

        $editurl = new moodle_url('/local/courseicons/manage.php', [
            'id' => $course->id,
            'defmodname' => $mname,
        ]);

        $actionmenu->add(new action_menu_link_secondary(
            $editurl,
            new pix_icon('t/edit', get_string('edit')),
            get_string('edit')
        ));

        if (isset($defaulticons[$mname])) {
            $defrecord = $defaulticons[$mname];
            $fs = get_file_storage();
            $files = $fs->get_area_files($context->id, 'local_courseicons', 'defaulticon', $defrecord->id, 'id', false);

            if (!empty($files)) {
                $hascustom = 1;
                $file = reset($files);
                $murl = moodle_url::make_pluginfile_url(
                    $context->id,
                    'local_courseicons',
                    'defaulticon',
                    $defrecord->id,
                    '/',
                    $file->get_filename()
                );
                $murl->param('t', $defrecord->timemodified);
                $previewhtml = html_writer::empty_tag('img', [
                    'src' => $murl->out(false),
                    'alt' => get_string('defaulticons', 'local_courseicons'),
                    'style' => 'width: 36px; height: 36px; object-fit: contain;',
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]);

                $delurl = new moodle_url('/local/courseicons/manage.php', [
                    'id' => $course->id,
                    'action' => 'deletedefault',
                    'defmodname' => $mname,
                    'sesskey' => sesskey(),
                ]);

                $actionmenu->add(new action_menu_link_secondary(
                    $delurl,
                    new pix_icon('t/delete', get_string('delete')),
                    get_string('delete'),
                    [
                        'data-confirm' => get_string('deleteiconconfirm', 'local_courseicons'),
                        'class' => 'text-danger courseicons-delete-single',
                    ]
                ));
            }
        }

        if (!$hascustom) {
            $previewhtml = $OUTPUT->pix_icon(
                'monologo',
                '',
                $mname,
                ['style' => 'width: 32px; height: 32px; opacity: 0.4;']
            );
        }

        if ($hascustom) {
            $statushtml = html_writer::span(get_string('customized', 'local_courseicons'), 'badge bg-success text-white');
        } else {
            $statushtml = html_writer::span(get_string('default', 'local_courseicons'), 'badge bg-secondary text-white');
        }

        $checkboxhtml = html_writer::empty_tag('input', [
            'type' => 'checkbox',
            'name' => 'defmodnames[]',
            'value' => $mname,
            'class' => 'courseicons-bulk-checkbox-def m-0',
            'data-hascustom' => $hascustom,
        ]);

        $actionhtml = $OUTPUT->render($actionmenu);

        $modicon = $OUTPUT->pix_icon('monologo', '', $mname, ['class' => 'icon']);
        $modnamecell = $modicon . ' ' . format_string($pluginname, true, ['context' => $context]);

        $cellaction = new html_table_cell($actionhtml);
        $cellaction->attributes['class'] = 'text-end';

        $row = new html_table_row([$checkboxhtml, $modnamecell, $previewhtml, $statushtml, $cellaction]);
        $row->style = 'background-color: #ffffff;';
        $row->attributes['class'] = 'courseicons-def-row';
        $deftable->data[] = $row;
    }

    echo html_writer::start_tag('form', [
        'action' => new moodle_url('/local/courseicons/manage.php'),
        'method' => 'post',
        'id' => 'courseicons-bulk-def-form',
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $course->id]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'action',
        'id' => 'courseicons-bulk-def-action',
        'value' => 'bulkdeletedefaults',
    ]);

    echo html_writer::table($deftable);

    echo html_writer::start_div('mt-3 mb-5 courseicons-floating-buttons');
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('bulkdelete', 'local_courseicons'),
        'class' => 'btn btn-secondary',
        'id' => 'courseicons-bulk-def-submit',
        'data-confirm' => get_string('deleteselectedconfirm', 'local_courseicons'),
        'disabled' => 'disabled',
    ]);
    echo html_writer::end_div();

    echo html_writer::end_tag('form');
    echo html_writer::end_div(); // End Tab 1.

    // Tab 2: Individual Icons.
    $individualpaneclass = ($tab === 'individual') ? 'tab-pane fade show active' : 'tab-pane fade';
    echo html_writer::start_div($individualpaneclass, [
        'id' => 'individual-icons',
        'role' => 'tabpanel',
        'aria-labelledby' => 'individual-tab',
    ]);

    echo $OUTPUT->heading(get_string('individualicons', 'local_courseicons'), 3);

    echo html_writer::start_div('row mb-3');
    echo html_writer::start_div('col-md-4 col-sm-12 mb-2');
    echo html_writer::empty_tag('input', [
        'type' => 'text',
        'id' => 'courseicons-search',
        'class' => 'form-control',
        'placeholder' => get_string('searchactivities', 'local_courseicons'),
    ]);
    echo html_writer::end_div();

    echo html_writer::start_div('col-md-4 col-sm-12 mb-2');
    echo html_writer::select($sectionoptions, 'sectionfilter', 'all', false, [
        'id' => 'courseicons-section-filter',
        'class' => 'form-control custom-select form-select',
    ]);
    echo html_writer::end_div();

    echo html_writer::start_div('col-md-4 col-sm-12 mb-2');
    $filteroptions = ['all' => get_string('alltypes', 'local_courseicons')] + $modnames;
    echo html_writer::select($filteroptions, 'filter', 'all', false, [
        'id' => 'courseicons-filter',
        'class' => 'form-control custom-select form-select',
    ]);
    echo html_writer::end_div();
    echo html_writer::end_div();

    $thselect = new html_table_cell(html_writer::empty_tag('input', [
        'type' => 'checkbox',
        'id' => 'courseicons-select-all',
        'title' => get_string('selectall'),
        'class' => 'm-0',
    ]));
    $thselect->style = 'background-color: #f5f9fd;';

    $thmod = new html_table_cell(get_string('modulename', 'local_courseicons'));
    $thmod->style = 'background-color: #f5f9fd;';

    $thprev = new html_table_cell(get_string('preview', 'local_courseicons'));
    $thprev->style = 'background-color: #f5f9fd;';

    $thcurr = new html_table_cell(get_string('currenticon', 'local_courseicons'));
    $thcurr->style = 'background-color: #f5f9fd;';

    $thact = new html_table_cell(html_writer::span(get_string('actions'), 'accesshide'));
    $thact->style = 'background-color: #f5f9fd;';

    $table = new html_table();
    $table->head = [$thselect, $thmod, $thprev, $thcurr, $thact];
    $table->attributes['class'] = 'generaltable table table-hover align-middle';

    $currentsection = null;
    foreach ($orderedmodules as $module) {
        $ignoredmodules = ['label', 'subsection', 'qbank', 'questionbank', 'course_questionbank'];
        if (in_array($module->modname, $ignoredmodules) || !$module->has_view()) {
            continue;
        }

        $sectionnum = $module->sectionnum;
        $rawsectionname = $sectionnames[$sectionnum] ?? (get_string('section') . ' ' . $sectionnum);
        $sectionname = format_string($rawsectionname, true, ['context' => $context]);

        if ($currentsection !== $sectionnum) {
            $currentsection = $sectionnum;
            $iconfolder = '<i class="fa fa-folder-open courseicons-section-folder-icon me-2 mr-2" '
                . 'style="color: #5cc0ed;" aria-hidden="true"></i>';
            $headertitle = html_writer::tag('span', $sectionname, ['class' => 'fw-bold font-weight-bold text-dark']);
            $headercell = new html_table_cell($iconfolder . $headertitle);
            $headercell->colspan = 5;
            $headercell->style = 'background-color: #f8f9fa; border-top: 2px solid #dee2e6; '
                . 'border-bottom: 1px solid #dee2e6; padding: 0.75rem 1rem;';
            $headercell->attributes['class'] = 'courseicons-section-heading-cell';
            $headerrow = new html_table_row([$headercell]);
            $headerrow->style = 'background-color: #f8f9fa;';
            $headerrow->attributes['class'] = 'courseicons-section-header';
            $headerrow->attributes['data-section'] = (string)$sectionnum;
            $table->data[] = $headerrow;
        }

        $previewhtml = '';
        $hascustom = 0;

        $actionmenu = new action_menu();
        $actionmenu->set_menu_trigger($OUTPUT->pix_icon('i/moremenu', get_string('actions')));
        $actionmenu->set_boundary('window');

        $editurl = new moodle_url('/local/courseicons/manage.php', [
            'id' => $course->id,
            'cmid' => $module->id,
        ]);

        $actionmenu->add(new action_menu_link_secondary(
            $editurl,
            new pix_icon('t/edit', get_string('edit')),
            get_string('edit')
        ));

        if (isset($customicons[$module->id])) {
            $record = $customicons[$module->id];
            $modcontext = context_module::instance($module->id);
            $fs = get_file_storage();
            $files = $fs->get_area_files($modcontext->id, 'local_courseicons', 'activityicon', 0, 'id', false);

            if (!empty($files)) {
                $hascustom = 1;
                $file = reset($files);
                $murl = moodle_url::make_pluginfile_url(
                    $modcontext->id,
                    'local_courseicons',
                    'activityicon',
                    0,
                    '/',
                    $file->get_filename()
                );
                $murl->param('t', $record->timemodified);
                $previewhtml = html_writer::empty_tag('img', [
                    'src' => $murl->out(false),
                    'alt' => get_string('customiconpreview', 'local_courseicons'),
                    'style' => 'width: 36px; height: 36px; object-fit: contain;',
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]);

                $delurl = new moodle_url('/local/courseicons/manage.php', [
                    'id' => $course->id,
                    'action' => 'delete',
                    'delcmid' => $module->id,
                    'sesskey' => sesskey(),
                ]);

                $actionmenu->add(new action_menu_link_secondary(
                    $delurl,
                    new pix_icon('t/delete', get_string('delete')),
                    get_string('delete'),
                    [
                        'data-confirm' => get_string('deleteiconconfirm', 'local_courseicons'),
                        'class' => 'text-danger courseicons-delete-single',
                    ]
                ));
            }
        }

        if ($hascustom) {
            $status = html_writer::span($strcustomized, 'badge badge-success bg-success text-white');
        } else {
            $status = html_writer::span($strdefault, 'badge badge-secondary bg-secondary text-white');
            $previewhtml = $OUTPUT->pix_icon(
                'monologo',
                '',
                $module->modname,
                ['style' => 'width: 32px; height: 32px; opacity: 0.4;']
            );
        }

        $checkboxhtml = html_writer::div(
            html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'name' => 'cmids[]',
                'value' => $module->id,
                'class' => 'courseicons-bulk-checkbox m-0',
                'data-hascustom' => $hascustom,
            ]) .
            html_writer::span('', 'courseicons-order-badge d-none', ['aria-hidden' => 'true']),
            'courseicons-select-cell'
        );

        $actionhtml = $OUTPUT->render($actionmenu);

        $modicon = $OUTPUT->pix_icon('monologo', '', $module->modname, ['class' => 'icon']);
        $formattedmodname = format_string($module->name, true, ['context' => context_module::instance($module->id)]);
        $modnamecell = $modicon . ' ' . $formattedmodname;

        $cellaction = new html_table_cell($actionhtml);
        $cellaction->attributes['class'] = 'text-end';

        $row = new html_table_row([$checkboxhtml, $modnamecell, $previewhtml, $status, $cellaction]);
        $row->style = 'background-color: #ffffff;';
        $row->attributes['class'] = 'courseicons-row';
        $row->attributes['data-modname'] = $module->modname;
        $row->attributes['data-name'] = $formattedmodname;
        $row->attributes['data-section'] = (string)$sectionnum;
        $row->attributes['data-sectionname'] = $sectionname;
        $table->data[] = $row;
    }

    echo html_writer::start_tag('form', [
        'action' => new moodle_url('/local/courseicons/manage.php'),
        'method' => 'post',
        'id' => 'courseicons-bulk-form',
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $course->id]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'action',
        'id' => 'courseicons-bulk-action',
        'value' => 'bulkdelete',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'orderedcmids',
        'id' => 'courseicons-ordered-cmids',
        'value' => '',
    ]);

    echo html_writer::table($table);

    echo html_writer::start_div('mt-3 courseicons-floating-buttons');
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('bulkupload', 'local_courseicons'),
        'class' => 'btn btn-primary me-2',
        'id' => 'courseicons-bulk-upload',
        'disabled' => 'disabled',
    ]);

    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('bulkdelete', 'local_courseicons'),
        'class' => 'btn btn-secondary',
        'id' => 'courseicons-bulk-submit',
        'data-confirm' => get_string('deleteselectedconfirm', 'local_courseicons'),
        'disabled' => 'disabled',
    ]);
    echo html_writer::end_div();

    echo html_writer::end_tag('form');
    echo html_writer::end_div(); // End Tab 2.
    echo html_writer::end_div(); // End Tab Content.

    $PAGE->requires->js_call_amd('local_courseicons/manage', 'init');
}

echo $OUTPUT->footer();
