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
 * Form for uploading a global custom SVG/image icon for a course module type.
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
 * Class global_icon_upload_form.
 */
class global_icon_upload_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition(): void {
        global $CFG, $PAGE, $DB;

        $mform = $this->_form;
        $customdata = $this->_customdata;

        $modname = clean_param((string)$customdata['modname'], PARAM_ALPHANUMEXT);
        $context = \context_system::instance();
        $pluginlabel = format_string(get_string('pluginname', 'mod_' . $modname), true, ['context' => $context]);

        $mform->addElement('hidden', 'modname', $modname);
        $mform->setType('modname', PARAM_ALPHANUMEXT);

        $headingtext = get_string('uploaddefaulticon', 'local_courseicons', $pluginlabel);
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
        }

        // Detect current icon file to determine default tab and selected icon.
        $currentfilename = '';
        $fs = get_file_storage();
        $globalrecord = $DB->get_record('local_courseicons_global', ['modname' => $modname]);

        if ($globalrecord) {
            $files = $fs->get_area_files($context->id, 'local_courseicons', 'globalicon', $globalrecord->id, 'id', false);
            if (!empty($files)) {
                $file = reset($files);
                $currentfilename = $file->get_filename();
            }
        }

        $iscurrentinlibrary = !empty($currentfilename) && in_array($currentfilename, $libraryicons, true);

        $defaulttab = (!empty($currentfilename) && !$iscurrentinlibrary) ? 'upload' : 'library';
        $selectedicon = $iscurrentinlibrary ? $currentfilename : '';

        // Add hidden inputs for library support.
        $mform->addElement('hidden', 'active_tab', $defaulttab);
        $mform->setType('active_tab', PARAM_ALPHA);

        $mform->addElement('hidden', 'library_icon', $selectedicon);
        $mform->setType('library_icon', PARAM_FILE);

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
            get_string('uploadicon', 'local_courseicons', $pluginlabel),
            null,
            $filemanageropts
        );

        $mform->addElement('checkbox', 'deleteicon', get_string('deletedefault', 'local_courseicons'));

        $this->add_action_buttons(true, get_string('savechanges', 'local_courseicons'));

        // Require AMD JavaScript.
        $PAGE->requires->js_call_amd('local_courseicons/form', 'init', [false]);
    }

    /**
     * Validates uploaded custom icon files before saving.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        global $CFG, $USER;
        $errors = parent::validation($data, $files);

        if (!empty($data['deleteicon'])) {
            return $errors;
        }

        $activetab = $data['active_tab'] ?? 'library';
        if ($activetab === 'library') {
            $chosenicon = (string)($data['library_icon'] ?? '');
            if ($chosenicon === '') {
                $errors['tab_pane_library'] = get_string('required');
                return $errors;
            }
            $cleaned = clean_param($chosenicon, PARAM_FILE);
            $ext = strtolower(pathinfo($cleaned, PATHINFO_EXTENSION));
            $realbase = realpath($CFG->dirroot . '/local/courseicons/pix/library');
            $realfile = ($cleaned !== '' && $cleaned === $chosenicon && $realbase !== false)
                ? realpath($CFG->dirroot . '/local/courseicons/pix/library/' . $cleaned)
                : false;
            if (
                $realbase === false ||
                $realfile === false ||
                strpos($realfile, $realbase . DIRECTORY_SEPARATOR) !== 0 ||
                !in_array($ext, ['svg', 'png', 'jpg', 'jpeg', 'gif'], true) ||
                !is_file($realfile)
            ) {
                $errors['tab_pane_library'] = get_string('sequenceinvalidicon', 'local_courseicons');
            }
            return $errors;
        }

        $draftfiles = [];
        if (!empty($data['iconfile_filemanager'])) {
            $usercontext = \context_user::instance($USER->id);
            $fs = get_file_storage();
            $draftfiles = $fs->get_area_files(
                $usercontext->id,
                'user',
                'draft',
                (int)$data['iconfile_filemanager'],
                'id',
                false
            );
        }

        if (empty($draftfiles)) {
            $errors['iconfile_filemanager'] = get_string('required');
            return $errors;
        }

        foreach ($draftfiles as $draftfile) {
            $mimetype = $draftfile->get_mimetype();
            $ext = strtolower(pathinfo($draftfile->get_filename(), PATHINFO_EXTENSION));
            $content = $draftfile->get_content();

            if ($mimetype === 'image/svg+xml' || $ext === 'svg') {
                if (image_optimizer::sanitize_svg($content) === null) {
                    $errors['iconfile_filemanager'] = get_string('invalidfiletype', 'error', $draftfile->get_filename());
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
                    $errors['iconfile_filemanager'] = get_string('invalidfiletype', 'error', $draftfile->get_filename());
                }
            }
        }

        return $errors;
    }
}
