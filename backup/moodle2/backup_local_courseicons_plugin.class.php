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
 * Backup class for local_courseicons.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Class backup_local_courseicons_plugin
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_courseicons_plugin extends backup_local_plugin {
    /**
     * Defines the module-level backup structure for individual activity icons.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $icon = new backup_nested_element('activityicon', ['id'], ['timecreated', 'timemodified']);
        $pluginwrapper->add_child($icon);

        $icon->set_source_table('local_courseicons', [
            'courseid' => backup::VAR_COURSEID,
            'cmid' => backup::VAR_MODID,
        ]);

        $icon->annotate_files('local_courseicons', 'activityicon', null);

        return $plugin;
    }

    /**
     * Defines the course-level backup structure for per-course module default icons.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $defaults = new backup_nested_element('defaulticons');
        $default = new backup_nested_element('defaulticon', ['id'], ['modname', 'timecreated', 'timemodified']);
        $pluginwrapper->add_child($defaults);
        $defaults->add_child($default);

        $default->set_source_table('local_courseicons_def', [
            'courseid' => backup::VAR_COURSEID,
        ]);

        $default->annotate_files('local_courseicons', 'defaulticon', 'id');

        return $plugin;
    }
}
