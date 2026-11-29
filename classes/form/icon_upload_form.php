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
 * Form for uploading a custom SVG/image icon for a course module.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseicons\form;

use local_courseicons\image_optimizer;
use moodleform;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Class icon_upload_form.
 */
class icon_upload_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition(): void {
        global $CFG, $PAGE, $DB;

        $mform = $this->_form;
        $customdata = $this->_customdata;

        $courseid = (int)$customdata['courseid'];
        $cmid = (int)$customdata['cmid'];
        $context = \context_course::instance($courseid);
        $modname = format_string((string)$customdata['modname'], true, ['context' => $context]);

        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'cmid', $cmid);
        $mform->setType('cmid', PARAM_INT);

        $defmodname = $customdata['defmodname'] ?? '';
        if (!empty($defmodname)) {
            $mform->addElement('hidden', 'defmodname', $defmodname);
            $mform->setType('defmodname', PARAM_ALPHANUMEXT);
        }

        $bulkcmids = $customdata['bulkcmids'] ?? '';
        if (!empty($bulkcmids)) {
            $mform->addElement('hidden', 'bulkcmids', $bulkcmids);
            $mform->setType('bulkcmids', PARAM_SEQUENCE);
        }

        $bulkactivities = $customdata['bulkactivities'] ?? [];
        $bulkcount = count($bulkactivities);
        $isbulkmulti = !empty($bulkcmids) && $bulkcount > 1;

        if (!empty($defmodname)) {
            $headingtext = get_string('uploaddefaulticon', 'local_courseicons', $modname);
        } else if (!empty($bulkcmids)) {
            $headingtext = s($modname);
        } else {
            $headingtext = get_string('uploadicon', 'local_courseicons', $modname);
        }
        $mform->addElement('static', 'form_heading', '', \html_writer::tag('h3', $headingtext, ['class' => 'mb-4 mt-2']));

        // Get library icons.
        $librarydir = $CFG->dirroot . '/local/courseicons/pix/library';
        $libraryicons = [];
        if (is_dir($librarydir)) {
            $files = scandir($librarydir);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $ext = pathinfo($file, PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), ['svg', 'png', 'jpg', 'jpeg', 'gif'], true)) {
                    $libraryicons[] = $file;
                }
            }
            natcasesort($libraryicons);
            $libraryicons = array_values($libraryicons);
        }

        // Detect current icon file to determine default tab and selected icon.
        $currentfilename = '';
        if (empty($bulkcmids)) {
            $fs = get_file_storage();
            if (!empty($defmodname)) {
                $defrecord = $DB->get_record('local_courseicons_def', ['courseid' => $courseid, 'modname' => $defmodname]);
                if ($defrecord) {
                    $files = $fs->get_area_files($context->id, 'local_courseicons', 'defaulticon', $defrecord->id, 'id', false);
                    if (!empty($files)) {
                        $file = reset($files);
                        $currentfilename = $file->get_filename();
                    }
                }
            } else if ($cmid > 0) {
                $cm = get_coursemodule_from_id('', $cmid, $courseid, false, IGNORE_MISSING);
                if ($cm) {
                    $modcontext = \context_module::instance($cm->id, IGNORE_MISSING);
                    if ($modcontext) {
                        $files = $fs->get_area_files($modcontext->id, 'local_courseicons', 'activityicon', 0, 'id', false);
                        if (!empty($files)) {
                            $file = reset($files);
                            $currentfilename = $file->get_filename();
                        }
                    }
                }
            }
        }

        $iscurrentinlibrary = !empty($currentfilename) && in_array($currentfilename, $libraryicons, true);

        $defaulttab = 'library';
        $selectedicon = $iscurrentinlibrary ? $currentfilename : '';

        // Add hidden inputs for library support.
        $mform->addElement('hidden', 'active_tab', $defaulttab);
        $mform->setType('active_tab', PARAM_ALPHA);

        $mform->addElement('hidden', 'library_icon', $selectedicon);
        $mform->setType('library_icon', PARAM_FILE);

        if ($isbulkmulti) {
            $mform->addElement('hidden', 'bulk_mode', 'same');
            $mform->setType('bulk_mode', PARAM_ALPHA);

            $mform->addElement('hidden', 'library_icons_seq', '[]');
            $mform->setType('library_icons_seq', PARAM_RAW);

            $mform->addElement('hidden', 'upload_sequence_order', '[]');
            $mform->setType('upload_sequence_order', PARAM_RAW);

            $modehtml = '<div class="courseicons-mode-switcher" role="group" aria-label="' .
                s(get_string('sequenceorderheading', 'local_courseicons')) . '">';
            $modehtml .= '<button type="button" class="courseicons-mode-btn active" data-mode="same">';
            $modehtml .= '<span class="courseicons-mode-title">' .
                s(get_string('bulkmode_same', 'local_courseicons')) . '</span>';
            $modehtml .= '<span class="courseicons-mode-desc">' .
                s(get_string('bulkmode_same_desc', 'local_courseicons', $bulkcount)) . '</span>';
            $modehtml .= '</button>';
            $modehtml .= '<button type="button" class="courseicons-mode-btn" data-mode="sequence">';
            $modehtml .= '<span class="courseicons-mode-title">' .
                s(get_string('bulkmode_sequence', 'local_courseicons')) . '</span>';
            $modehtml .= '<span class="courseicons-mode-desc">' .
                s(get_string('bulkmode_sequence_desc', 'local_courseicons', $bulkcount)) . '</span>';
            $modehtml .= '</button>';
            $modehtml .= '</div>';

            $mform->addElement('static', 'bulk_mode_switcher', '', $modehtml);
        }

        // Add Tabs Switcher.
        $tabshtml = '<div class="courseicons-tabs">';

        $libactiveclass = ($defaulttab === 'library') ? ' active' : '';
        $tabshtml .= '<button type="button" class="courseicons-tab-btn' . $libactiveclass . '" data-tab="library">' .
            get_string('selectfromlibrary', 'local_courseicons') . '</button>';

        $uploadactiveclass = ($defaulttab === 'upload') ? ' active' : '';
        $tabshtml .= '<button type="button" class="courseicons-tab-btn' . $uploadactiveclass . '" data-tab="upload">' .
            get_string('uploadcustom', 'local_courseicons') . '</button>';

        $tabshtml .= '</div>';

        $mform->addElement('static', 'tab_switcher', '', $tabshtml);

        if ($isbulkmulti) {
            $seqhtml = '<div class="courseicons-seq-panel" id="courseicons-seq-panel">';
            $seqhtml .= '<div class="courseicons-seq-header">';
            $seqhtml .= '<div class="courseicons-seq-title-group">';
            $seqhtml .= '<span class="courseicons-seq-title">' .
                s(get_string('sequenceorderheading', 'local_courseicons')) . '</span>';
            $seqhtml .= '<span class="badge courseicons-seq-counter" id="courseicons-seq-counter"></span>';
            $seqhtml .= '</div>';
            $seqhtml .= '<div class="courseicons-seq-actions">';
            $seqhtml .= '<button type="button" class="btn btn-sm btn-outline-secondary courseicons-seq-clear d-none">' .
                s(get_string('clearselection', 'local_courseicons')) . '</button>';
            $seqhtml .= '<button type="button" class="btn btn-sm btn-outline-secondary courseicons-seq-sort d-none">' .
                s(get_string('sortbyname', 'local_courseicons')) . '</button>';
            $seqhtml .= '</div>';
            $seqhtml .= '</div>';
            $seqhtml .= '<p class="courseicons-seq-hint text-muted small mb-2" id="courseicons-seq-hint"></p>';
            $seqhtml .= '<div class="alert alert-danger py-2 px-3 mb-2 d-none" ' .
                'id="courseicons-seq-error" role="alert"></div>';
            $seqhtml .= '<div class="courseicons-seq-slots" id="courseicons-seq-slots"></div>';
            $seqhtml .= '</div>';

            $mform->addElement('static', 'seq_preview', '', $seqhtml);
        }

        // Library panel (grid only).
        $libpanehtml = '<div class="courseicons-grid">';

        foreach ($libraryicons as $iconfile) {
            $iconname = pathinfo($iconfile, PATHINFO_FILENAME);
            $displayname = ucfirst(str_replace(['-', '_'], ' ', $iconname));
            $mtime = @filemtime($librarydir . '/' . $iconfile) ?: 1;
            $staticurl = new \moodle_url(
                '/local/courseicons/pix/library/' . rawurlencode($iconfile),
                ['v' => $mtime]
            );
            $iconurl = $staticurl->out(false);
            $selectedclass = ($selectedicon === $iconfile) ? ' selected' : '';

            $libpanehtml .= '<div class="courseicons-grid-item' . $selectedclass . '" ' .
                'data-icon="' . s($iconfile) . '" data-name="' . s($displayname) . '">';
            $libpanehtml .= '<img src="' . s($iconurl) . '" alt="' . s($displayname) . '" loading="lazy" decoding="async">';
            $libpanehtml .= '<span class="courseicons-grid-item-name">' . s($displayname) . '</span>';
            $libpanehtml .= '</div>';
        }

        $libpanehtml .= '</div>';

        $mform->addElement('static', 'tab_pane_library', '', $libpanehtml);

        // Standard filemanager.
        $filemanageropts = [
            'subdirs' => 0,
            'maxbytes' => 2097152,
            'maxfiles' => 1,
            'accepted_types' => ['.svg', '.png', '.jpg', '.jpeg', '.gif'],
        ];

        $mform->addElement(
            'filemanager',
            'iconfile_filemanager',
            get_string('uploadicon', 'local_courseicons', $modname),
            null,
            $filemanageropts
        );

        if ($isbulkmulti) {
            $seqfilemanageropts = [
                'subdirs' => 0,
                'maxbytes' => 2097152,
                'maxfiles' => $bulkcount,
                'accepted_types' => ['.svg', '.png', '.jpg', '.jpeg', '.gif'],
            ];
            $mform->addElement(
                'filemanager',
                'iconfiles_seq_filemanager',
                get_string('uploadiconbulk', 'local_courseicons', $bulkcount),
                null,
                $seqfilemanageropts
            );
        }

        if (!empty($defmodname)) {
            $mform->addElement('checkbox', 'deleteicon', get_string('deletedefault', 'local_courseicons'));
        } else {
            $mform->addElement('checkbox', 'deleteicon', get_string('deleteicon', 'local_courseicons'));
        }

        $this->add_action_buttons(true, get_string('savechanges', 'local_courseicons'));

        // Require AMD JavaScript.
        $jsconfig = [
            'noIconsFoundStr' => get_string('noiconsfound', 'local_courseicons'),
            'isBulkMulti' => $isbulkmulti,
            'activities' => $isbulkmulti ? array_values($bulkactivities) : [],
            'strings' => [
                'progress' => get_string('sequenceprogress', 'local_courseicons', (object)[
                    'actual' => '__ACTUAL__',
                    'expected' => '__EXPECTED__',
                ]),
                'mismatch' => get_string('sequencecountmismatch', 'local_courseicons', (object)[
                    'actual' => '__ACTUAL__',
                    'expected' => '__EXPECTED__',
                ]),
                'hintLibrary' => get_string('sequencehintlibrary', 'local_courseicons'),
                'hintUpload' => get_string('sequencehintupload', 'local_courseicons', $bulkcount),
                'noIconAssigned' => get_string('noiconassigned', 'local_courseicons'),
                'waitingForFile' => get_string('waitingforfile', 'local_courseicons'),
                'removeSlotIcon' => get_string('removesloticon', 'local_courseicons'),
                'moveUp' => get_string('moveup', 'local_courseicons'),
                'moveDown' => get_string('movedown', 'local_courseicons'),
            ],
        ];
        $PAGE->requires->js_call_amd('local_courseicons/form', 'init', [$jsconfig]);
    }

    /**
     * Retrieves draft files uploaded by the current user for a given draft itemid.
     *
     * @param int $draftitemid
     * @return \stored_file[]
     */
    private function fetch_icon_draft_files(int $draftitemid): array {
        global $USER;
        if ($draftitemid <= 0) {
            return [];
        }
        $usercontext = \context_user::instance($USER->id);
        $fs = get_file_storage();
        return $fs->get_area_files(
            $usercontext->id,
            'user',
            'draft',
            $draftitemid,
            'id',
            false
        );
    }

    /**
     * Validates an array of draft files (SVG sanitization and image dimensions).
     *
     * @param \stored_file[] $draftfiles
     * @return string|null Error message if invalid, null if all files are valid.
     */
    private function check_icon_draft_files(array $draftfiles): ?string {
        foreach ($draftfiles as $draftfile) {
            $mimetype = $draftfile->get_mimetype();
            $ext = strtolower(pathinfo($draftfile->get_filename(), PATHINFO_EXTENSION));
            $content = $draftfile->get_content();

            if ($mimetype === 'image/svg+xml' || $ext === 'svg') {
                if (image_optimizer::sanitize_svg($content) === null) {
                    return get_string('invalidfiletype', 'error', $draftfile->get_filename());
                }
            } else {
                $imginfo = @getimagesizefromstring($content);
                if (
                    $imginfo === false ||
                    $imginfo[0] <= 0 ||
                    $imginfo[1] <= 0 ||
                    $imginfo[0] > image_optimizer::MAX_SOURCE_DIMENSION ||
                    $imginfo[1] > image_optimizer::MAX_SOURCE_DIMENSION
                ) {
                    return get_string('invalidfiletype', 'error', $draftfile->get_filename());
                }
            }
        }
        return null;
    }

    /**
     * Checks whether a filename points to a valid image inside pix/library.
     *
     * @param string $filename
     * @return bool
     */
    private function is_valid_courseicon_library_file(string $filename): bool {
        global $CFG;
        $cleaned = clean_param($filename, PARAM_FILE);
        if ($cleaned === '' || $cleaned !== $filename) {
            return false;
        }
        $allowedexts = ['svg', 'png', 'jpg', 'jpeg', 'gif'];
        $ext = strtolower(pathinfo($cleaned, PATHINFO_EXTENSION));
        $realbase = realpath($CFG->dirroot . '/local/courseicons/pix/library');
        $realfile = ($realbase !== false)
            ? realpath($CFG->dirroot . '/local/courseicons/pix/library/' . $cleaned)
            : false;

        return $realbase !== false &&
            $realfile !== false &&
            strpos($realfile, $realbase . DIRECTORY_SEPARATOR) === 0 &&
            in_array($ext, $allowedexts, true) &&
            is_file($realfile);
    }

    /**
     * Validates uploaded custom icon files before saving.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (!empty($data['deleteicon'])) {
            return $errors;
        }

        $bulkactivities = $this->_customdata['bulkactivities'] ?? [];
        $expectedcount = count($bulkactivities);
        $issequence = ($expectedcount > 1 && ($data['bulk_mode'] ?? 'same') === 'sequence');

        if ($issequence) {
            $activetab = $data['active_tab'] ?? 'library';
            if ($activetab === 'library') {
                $seqicons = json_decode((string)($data['library_icons_seq'] ?? ''), true);
                $actual = 0;
                $hasinvalid = false;
                if (is_array($seqicons)) {
                    foreach ($seqicons as $item) {
                        if (is_string($item) && $item !== '') {
                            if (!$this->is_valid_courseicon_library_file($item)) {
                                $hasinvalid = true;
                                break;
                            }
                            $actual++;
                        }
                    }
                }
                if ($hasinvalid) {
                    $errors['seq_preview'] = get_string('sequenceinvalidicon', 'local_courseicons');
                } else if (!is_array($seqicons) || count($seqicons) !== $expectedcount || $actual !== $expectedcount) {
                    $errors['seq_preview'] = get_string('sequencecountmismatch', 'local_courseicons', (object)[
                        'expected' => $expectedcount,
                        'actual' => $actual,
                    ]);
                }
                return $errors;
            }

            $draftfiles = $this->fetch_icon_draft_files((int)($data['iconfiles_seq_filemanager'] ?? 0));
            $fileerr = $this->check_icon_draft_files($draftfiles);
            if ($fileerr !== null) {
                $errors['iconfiles_seq_filemanager'] = $fileerr;
                return $errors;
            }
            if (count($draftfiles) !== $expectedcount) {
                $errors['iconfiles_seq_filemanager'] = get_string(
                    'sequencecountmismatch',
                    'local_courseicons',
                    (object)['expected' => $expectedcount, 'actual' => count($draftfiles)]
                );
            }
            return $errors;
        }

        if (($data['active_tab'] ?? 'upload') === 'library' && !empty($data['library_icon'])) {
            return $errors;
        }

        if (!empty($data['iconfile_filemanager'])) {
            $draftfiles = $this->fetch_icon_draft_files((int)$data['iconfile_filemanager']);
            $fileerr = $this->check_icon_draft_files($draftfiles);
            if ($fileerr !== null) {
                $errors['iconfile_filemanager'] = $fileerr;
            }
        }

        return $errors;
    }
}
