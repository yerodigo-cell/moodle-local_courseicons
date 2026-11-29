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
 * Core library functions and hooks for local_courseicons.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

/**
 * Escapes a URL safely for inclusion inside CSS url('...').
 *
 * @param string $url
 * @return string
 */
function local_courseicons_escape_css_url(string $url): string {
    return str_replace(["'", "\\", "\r", "\n", ")"], ['%27', '%5C', '', '', '%29'], $url);
}

/**
 * Injects CSS and Preloads globally.
 * Consolidates instant loading while filtering module icons by per-user visibility.
 *
 * @return string
 */
function local_courseicons_standard_head_html(): string {
    global $COURSE, $DB;
    static $alreadyinjected = false;

    if ($alreadyinjected || empty($COURSE->id) || $COURSE->id <= 1) {
        return '';
    }

    $cache = cache::make('local_courseicons', 'course_css');
    $cached = $cache->get($COURSE->id);
    if ($cached === 'empty') {
        $alreadyinjected = true;
        return '';
    }

    if (!is_array($cached) || ($cached['v'] ?? 0) !== 2) {
        $records = $DB->get_records('local_courseicons', ['courseid' => $COURSE->id]);
        $defaults = $DB->get_records('local_courseicons_def', ['courseid' => $COURSE->id]);
        $globals = $DB->get_records('local_courseicons_global');

        if (empty($records) && empty($defaults) && empty($globals)) {
            $cache->set($COURSE->id, 'empty');
            $alreadyinjected = true;
            return '';
        }

        $fs = get_file_storage();
        $globaldata = [];
        $defaultdata = [];
        $moduledata = [];

        // Process globals first (lowest specificity).
        $syscontext = context_system::instance();
        foreach ($globals as $globalrecord) {
            $modname = clean_param($globalrecord->modname, PARAM_ALPHANUMEXT);
            if ($modname === '') {
                continue;
            }
            $files = $fs->get_area_files($syscontext->id, 'local_courseicons', 'globalicon', $globalrecord->id, 'id', false);
            if (!empty($files)) {
                $file = reset($files);
                if ($file->get_filesize() <= 102400) {
                    $mimetype = $file->get_mimetype();
                    $base64 = base64_encode($file->get_content());
                    $url = "data:{$mimetype};base64,{$base64}";
                } else {
                    $murl = moodle_url::make_pluginfile_url(
                        $syscontext->id,
                        'local_courseicons',
                        'globalicon',
                        $globalrecord->id,
                        '/',
                        $file->get_filename()
                    );
                    $murl->param('t', $globalrecord->timemodified);
                    $url = $murl->out(false);
                }
                $globaldata[] = ['modname' => $modname, 'url' => $url];
            }
        }

        // Process course defaults next.
        $coursecontext = context_course::instance($COURSE->id);
        foreach ($defaults as $defrecord) {
            $modname = clean_param($defrecord->modname, PARAM_ALPHANUMEXT);
            if ($modname === '') {
                continue;
            }
            $files = $fs->get_area_files($coursecontext->id, 'local_courseicons', 'defaulticon', $defrecord->id, 'id', false);
            if (!empty($files)) {
                $file = reset($files);
                if ($file->get_filesize() <= 102400) {
                    $mimetype = $file->get_mimetype();
                    $base64 = base64_encode($file->get_content());
                    $url = "data:{$mimetype};base64,{$base64}";
                } else {
                    $murl = moodle_url::make_pluginfile_url(
                        $coursecontext->id,
                        'local_courseicons',
                        'defaulticon',
                        $defrecord->id,
                        '/',
                        $file->get_filename()
                    );
                    $murl->param('t', $defrecord->timemodified);
                    $url = $murl->out(false);
                }
                $defaultdata[] = ['modname' => $modname, 'url' => $url];
            }
        }

        // Process individual module icons.
        foreach ($records as $record) {
            $cmid = (int)$record->cmid;
            $modcontext = context_module::instance($cmid, IGNORE_MISSING);
            if (!$modcontext) {
                continue;
            }

            $files = $fs->get_area_files($modcontext->id, 'local_courseicons', 'activityicon', 0, 'id', false);
            if (!empty($files)) {
                $file = reset($files);
                if ($file->get_filesize() <= 102400) {
                    $mimetype = $file->get_mimetype();
                    $base64 = base64_encode($file->get_content());
                    $url = "data:{$mimetype};base64,{$base64}";
                } else {
                    $murl = moodle_url::make_pluginfile_url(
                        $modcontext->id,
                        'local_courseicons',
                        'activityicon',
                        0,
                        '/',
                        $file->get_filename()
                    );
                    $murl->param('t', $record->timemodified);
                    $url = $murl->out(false);
                }
                $moduledata[$cmid] = $url;
            }
        }

        if (empty($globaldata) && empty($defaultdata) && empty($moduledata)) {
            $cache->set($COURSE->id, 'empty');
            $alreadyinjected = true;
            return '';
        }

        $cached = [
            'v' => 2,
            'globals' => $globaldata,
            'defaults' => $defaultdata,
            'modules' => $moduledata,
        ];
        $cache->set($COURSE->id, $cached);
    }

    $alreadyinjected = true;

    $globaldata = $cached['globals'] ?? [];
    $defaultdata = $cached['defaults'] ?? [];
    $icondata = [];

    // Filter individual module icons by current user visibility to avoid leaking hidden activities.
    if (!empty($cached['modules'])) {
        $modinfo = get_fast_modinfo($COURSE);
        foreach ($cached['modules'] as $cmid => $url) {
            $cmid = (int)$cmid;
            if (!empty($modinfo->cms[$cmid]) && $modinfo->cms[$cmid]->uservisible) {
                $icondata[] = ['cmid' => $cmid, 'url' => $url];
            }
        }
    }

    if (empty($globaldata) && empty($defaultdata) && empty($icondata)) {
        return '';
    }

    $selectorsbg = [];
    $selectorsicon = [];
    $selectorsheadericon = [];
    $selectorstileicon = [];
    $selectorstilecontainer = [];
    $dynamiccontent = '';

    foreach (array_merge($globaldata, $defaultdata) as $moditem) {
        $modname = clean_param($moditem['modname'], PARAM_ALPHANUMEXT);
        if ($modname === '') {
            continue;
        }
        $cssurl = local_courseicons_escape_css_url($moditem['url']);

        $selectorsbg[] = ".path-course-view .activity-item.modtype_{$modname} .activityiconcontainer, " .
            ".path-mod-{$modname} .activity-item.modtype_{$modname} .activityiconcontainer";
        $selectorsbg[] = ".path-course-view li.activity.{$modname} .activityiconcontainer";
        $selectorsbg[] = ".path-course-view li.subtile.{$modname} .tile-icon";
        $selectorsbg[] = ".path-mod-{$modname} .page-header-image .activityiconcontainer";
        $selectorsbg[] = ".path-mod-{$modname} .page-header-headings .activityiconcontainer";

        $selicon = [
            ".path-course-view .activity-item.modtype_{$modname} .activityiconcontainer img, " .
            ".path-mod-{$modname} .activity-item.modtype_{$modname} .activityiconcontainer img",
            ".path-course-view li.activity.{$modname} .activityiconcontainer img",
            ".path-course-view li.activity.{$modname} .activityinstance > a > img.activityicon",
            ".path-course-view li.activity.{$modname} .activityinstance > a > img.icon",
        ];
        $selectorsicon = array_merge($selectorsicon, $selicon);

        $selheader = [
            ".path-mod-{$modname} .page-header-image img",
            ".path-mod-{$modname} .page-header-headings img.activityicon",
        ];
        $selectorsheadericon = array_merge($selectorsheadericon, $selheader);

        $seltile = [".path-course-view li.subtile.{$modname} .tile-icon img"];
        $selectorstileicon = array_merge($selectorstileicon, $seltile);

        $selectorstilecontainer[] = ".path-course-view li.subtile.{$modname} .tile-icon";

        $dynamiccontent .= implode(', ', $selicon) . ", " . implode(', ', $selheader) .
            ", " . implode(', ', $seltile) . " { content: url('{$cssurl}') !important; }\n";
    }

    foreach ($icondata as $item) {
        $cmid = (int)$item['cmid'];
        $cssurl = local_courseicons_escape_css_url($item['url']);

        $selectorsbg[] = ".path-course-view .activity-item[data-id=\"{$cmid}\"] .activityiconcontainer, " .
            ".path-mod .activity-item[data-id=\"{$cmid}\"] .activityiconcontainer";
        $selectorsbg[] = ".path-course-view #module-{$cmid} .activityiconcontainer";
        $selectorsbg[] = ".path-course-view li.subtile#module-{$cmid} .tile-icon";
        $selectorsbg[] = ".path-course-view li.subtile[data-id=\"{$cmid}\"] .tile-icon";
        $selectorsbg[] = ".path-mod.cmid-{$cmid} .page-header-image .activityiconcontainer";
        $selectorsbg[] = ".path-mod.cmid-{$cmid} .page-header-headings .activityiconcontainer";

        $selicon = [
            ".path-course-view .activity-item[data-id=\"{$cmid}\"] .activityiconcontainer img, " .
            ".path-mod .activity-item[data-id=\"{$cmid}\"] .activityiconcontainer img",
            ".path-course-view #module-{$cmid} .activityiconcontainer img",
            ".path-course-view #module-{$cmid} .activityinstance > a > img.activityicon",
            ".path-course-view #module-{$cmid} .activityinstance > a > img.icon",
        ];
        $selectorsicon = array_merge($selectorsicon, $selicon);

        $selheader = [
            ".path-mod.cmid-{$cmid} .page-header-image img",
            ".path-mod.cmid-{$cmid} .page-header-headings img.activityicon",
        ];
        $selectorsheadericon = array_merge($selectorsheadericon, $selheader);

        $seltile = [
            ".path-course-view li.subtile#module-{$cmid} .tile-icon img",
            ".path-course-view li.subtile[data-id=\"{$cmid}\"] .tile-icon img",
        ];
        $selectorstileicon = array_merge($selectorstileicon, $seltile);

        $selectorstilecontainer[] = ".path-course-view li.subtile#module-{$cmid} .tile-icon";
        $selectorstilecontainer[] = ".path-course-view li.subtile[data-id=\"{$cmid}\"] .tile-icon";

        $dynamiccontent .= implode(', ', $selicon) . ", " . implode(', ', $selheader) .
            ", " . implode(', ', $seltile) . " { content: url('{$cssurl}') !important; }\n";
    }

    $css = "\n<!-- local_courseicons CSS -->\n<style type=\"text/css\">\n";
    if (!empty($selectorsbg)) {
        $css .= implode(",\n", $selectorsbg) . " {\n" .
            "    background-color: transparent !important;\n" .
            "    background: transparent !important;\n" .
            "    box-shadow: none !important;\n" .
            "    border: none !important;\n}\n\n";
        $css .= implode(",\n", $selectorsicon) . " {\n" .
            "    object-fit: contain !important;\n" .
            "    width: 50px !important;\n" .
            "    height: 50px !important;\n" .
            "    filter: none !important;\n" .
            "    border-radius: 0 !important;\n}\n\n";
        $css .= implode(",\n", $selectorsheadericon) . " {\n" .
            "    object-fit: contain !important;\n" .
            "    width: 50px !important;\n" .
            "    height: 50px !important;\n" .
            "    filter: none !important;\n" .
            "    border-radius: 0 !important;\n}\n\n";
        $css .= implode(",\n", $selectorstileicon) . " {\n" .
            "    object-fit: contain !important;\n" .
            "    width: 100% !important;\n" .
            "    height: 110px !important;\n" .
            "    transform: scale(1.4) !important;\n" .
            "    padding: 0 !important;\n" .
            "    margin: 0 !important;\n" .
            "    max-width: none !important;\n}\n\n";
        $css .= implode(",\n", $selectorstilecontainer) . " {\n" .
            "    display: flex !important;\n" .
            "    justify-content: center !important;\n" .
            "    align-items: center !important;\n" .
            "    width: 100% !important;\n}\n\n";
        $css .= $dynamiccontent;
    }
    $css .= "</style>\n";

    $jsondata = json_encode(
        ['icons' => $icondata, 'defaults' => $defaultdata, 'globals' => $globaldata],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    $css .= "<script id=\"local-courseicons-data\" type=\"application/json\">{$jsondata}</script>\n";

    return $css;
}

/**
 * Compatibility alias to ensure injection in older Moodle versions.
 *
 * @return string
 */
function local_courseicons_before_standard_html_head(): string {
    global $CFG;
    // Prevent double execution in Moodle >= 4.4, which uses the Hooks API instead.
    if (!empty($CFG->branch) && $CFG->branch >= '404') {
        return '';
    }
    return local_courseicons_standard_head_html();
}

/**
 * Extends the global navigation.
 * We use this global hook to guarantee our JS is injected on the course page.
 *
 * @param \global_navigation $navigation
 */
function local_courseicons_extend_navigation(global_navigation $navigation): void {
    global $PAGE, $COURSE;

    if (empty($COURSE->id) || $COURSE->id <= 1) {
        return;
    }

    static $jsloaded = false;
    if ($jsloaded) {
        return;
    }
    $jsloaded = true;

    // Trigger the AMD module which will read its data from the JSON script injected by standard_head_html.
    $PAGE->requires->js_call_amd('local_courseicons/swapper', 'init');
}

/**
 * Extends the course navigation (Moodle 4.0+ secondary navigation).
 * This purely adds the "Customize activity icons" button for teachers.
 *
 * @param \navigation_node $navigation
 * @param \stdClass $course
 * @param \context $context
 */
function local_courseicons_extend_navigation_course(
    navigation_node $navigation,
    stdClass $course,
    context $context
): void {
    if (has_capability('local/courseicons:manage', $context)) {
        $url = new moodle_url('/local/courseicons/manage.php', ['id' => $course->id]);
        $node = $navigation->add(
            get_string('manageicons', 'local_courseicons'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'local_courseicons_manage',
            new pix_icon('i/settings', '')
        );
        $node->showinflatnavigation = true;
    }
}

/**
 * Serves the custom activity icons files securely.
 *
 * @param \stdClass $course
 * @param \cm_info $cm
 * @param \context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 */
function local_courseicons_pluginfile(
    $course,
    $cm,
    $context,
    $filearea,
    $args,
    $forcedownload,
    array $options = []
) {
    global $CFG;

    if ($context->contextlevel == CONTEXT_MODULE && $filearea === 'activityicon') {
        require_course_login($course, true, $cm);
    } else if ($context->contextlevel == CONTEXT_COURSE && $filearea === 'defaulticon') {
        require_course_login($course);
    } else if ($context->contextlevel == CONTEXT_SYSTEM && $filearea === 'globalicon') {
        if (!empty($CFG->forcelogin)) {
            require_login();
        }
    } else {
        return false;
    }

    $itemid = (int)array_shift($args);
    $filename = array_pop($args);

    if (!$filename) {
        return false;
    }

    $fs = get_file_storage();
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $file = $fs->get_file($context->id, 'local_courseicons', $filearea, $itemid, $filepath, $filename);

    if (!$file || $file->is_directory()) {
        return false;
    }

    // Isolate SVG responses in a strict CSP sandbox so embedded scripts can never execute on Moodle's origin.
    $ext = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
    if (($file->get_mimetype() === 'image/svg+xml' || $ext === 'svg') && !headers_sent()) {
        header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox");
        header('X-Content-Type-Options: nosniff');
    }

    send_stored_file($file, 604800, 0, $forcedownload, $options);
}
