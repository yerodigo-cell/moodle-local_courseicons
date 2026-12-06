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
 * AMD module to dynamically swap activity icons using safe DOM replacement.
 *
 * @module     local_courseicons/swapper
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([], function() {
    const SAFE_MODNAME_RE = /^[a-z0-9_-]+$/i;
    const SAFE_CMID_RE = /^\d+$/;
    const SAFE_URL_RE = /^(https?:\/\/[^\s"'<>]+|\/[^\s"'<>]+|data:image\/(png|jpeg|gif|webp|svg\+xml);base64,[A-Za-z0-9+/=]+)$/i;

    return {
        init: function(icons, defaults, globals) {
            if (
                (!icons || icons.length === 0) &&
                (!defaults || defaults.length === 0) &&
                (!globals || globals.length === 0)
            ) {
                const dataElement = document.getElementById('local-courseicons-data');
                if (!dataElement) {
                    return;
                }
                try {
                    const data = JSON.parse(dataElement.textContent);
                    icons = Array.isArray(data.icons) ? data.icons : [];
                    defaults = Array.isArray(data.defaults) ? data.defaults : [];
                    globals = Array.isArray(data.globals) ? data.globals : [];
                } catch (e) {
                    return;
                }
            }

            if (
                (!icons || icons.length === 0) &&
                (!defaults || defaults.length === 0) &&
                (!globals || globals.length === 0)
            ) {
                return;
            }

            const applyToWrapper = (wrapper, url) => {
                if (!SAFE_URL_RE.test(url) || wrapper.dataset.courseiconApplied === url) {
                    return;
                }

                const tileIcon = wrapper.querySelector('.tile-icon');
                const m4Container = wrapper.querySelector('.activityiconcontainer');

                let img = null;
                const possibleImgs = wrapper.querySelectorAll('img.activityicon, img.icon');
                for (let i = 0; i < possibleImgs.length; i++) {
                    if (!possibleImgs[i].closest('.action-menu') && !possibleImgs[i].closest('.dropdown-menu')) {
                        img = possibleImgs[i];
                        break;
                    }
                }

                if (!img) {
                    const target = m4Container || tileIcon;
                    if (target) {
                        const newImg = document.createElement('img');
                        newImg.src = '';
                        newImg.className = 'activityicon';
                        newImg.alt = '';
                        target.appendChild(newImg);
                        img = newImg;
                    }
                }

                if (img) {
                    img.src = url;
                    img.srcset = '';
                    img.style.setProperty('filter', 'none', 'important');
                    img.style.setProperty('object-fit', 'contain', 'important');
                    img.style.setProperty('border-radius', '0', 'important');

                    if (tileIcon || wrapper.closest('li.subtile')) {
                        img.style.setProperty('width', '100%', 'important');
                        img.style.setProperty('height', '110px', 'important');
                        img.style.setProperty('transform', 'scale(1.4)', 'important');
                        img.style.setProperty('padding', '0', 'important');
                        img.style.setProperty('margin', '0', 'important');
                        img.style.setProperty('max-width', 'none', 'important');

                        if (tileIcon) {
                            tileIcon.style.setProperty('display', 'flex', 'important');
                            tileIcon.style.setProperty('justify-content', 'center', 'important');
                            tileIcon.style.setProperty('align-items', 'center', 'important');
                            tileIcon.style.setProperty('width', '100%', 'important');
                        }
                    } else if (m4Container) {
                        img.style.setProperty('width', '50px', 'important');
                        img.style.setProperty('height', '50px', 'important');
                        img.style.setProperty('transform', 'none', 'important');
                        img.style.setProperty('padding', '0', 'important');
                        img.style.setProperty('margin', '0', 'important');
                        m4Container.style.setProperty('background-color', 'transparent', 'important');
                        m4Container.style.setProperty('background', 'transparent', 'important');
                        m4Container.style.setProperty('box-shadow', 'none', 'important');
                        m4Container.style.setProperty('border', 'none', 'important');
                        m4Container.style.setProperty('display', 'flex', 'important');
                        m4Container.style.setProperty('justify-content', 'center', 'important');
                        m4Container.style.setProperty('align-items', 'center', 'important');
                    } else {
                        img.style.setProperty('width', '50px', 'important');
                        img.style.setProperty('height', '50px', 'important');
                        img.style.setProperty('transform', 'none', 'important');
                        img.style.setProperty('margin-right', '12px', 'important');
                        img.style.setProperty('vertical-align', 'middle', 'important');
                    }

                    if (img.parentElement && !m4Container && !tileIcon) {
                        img.parentElement.style.setProperty('background-color', 'transparent', 'important');
                        img.parentElement.style.setProperty('background', 'transparent', 'important');
                    }
                }

                wrapper.dataset.courseiconApplied = url;
            };

            const applyModRules = (list, levelAttr) => {
                if (!list || list.length === 0) {
                    return;
                }
                list.forEach(function(item) {
                    if (
                        !item ||
                        !SAFE_MODNAME_RE.test(String(item.modname || '')) ||
                        !SAFE_URL_RE.test(String(item.url || ''))
                    ) {
                        return;
                    }
                    const modWrappers = document.querySelectorAll(
                        '.activity-item.modtype_' + item.modname + ', ' +
                        'li.activity.' + item.modname + ', ' +
                        'li.subtile.' + item.modname + ', ' +
                        '.path-mod-' + item.modname + ' .page-header-image, ' +
                        '.path-mod-' + item.modname + ' .page-header-headings'
                    );

                    modWrappers.forEach(function(wrapper) {
                        if (wrapper.dataset.courseiconIndividual) {
                            return;
                        }
                        if (levelAttr === 'global' && wrapper.dataset.courseiconDefault) {
                            return;
                        }
                        if (levelAttr === 'default') {
                            wrapper.dataset.courseiconDefault = '1';
                        }
                        applyToWrapper(wrapper, item.url);
                    });
                });
            };

            const applyIcons = () => {
                // Precedence: globals < course defaults < individual module icons.
                applyModRules(globals, 'global');
                applyModRules(defaults, 'default');

                if (icons && icons.length > 0) {
                    icons.forEach(function(icon) {
                        const cmid = String(icon && icon.cmid !== undefined ? icon.cmid : '');
                        const url = String(icon && icon.url ? icon.url : '');
                        if (!SAFE_CMID_RE.test(cmid) || !SAFE_URL_RE.test(url)) {
                            return;
                        }
                        const wrappers = document.querySelectorAll(
                            '#module-' + cmid + ', ' +
                            '.activity-item[data-id="' + cmid + '"], ' +
                            'li.subtile[data-id="' + cmid + '"], ' +
                            '.path-mod.cmid-' + cmid + ' .page-header-image, ' +
                            '.path-mod.cmid-' + cmid + ' .page-header-headings'
                        );

                        wrappers.forEach(function(wrapper) {
                            wrapper.dataset.courseiconIndividual = '1';
                            applyToWrapper(wrapper, url);
                        });
                    });
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', applyIcons);
            } else {
                applyIcons();
            }

            const getObserveContainer = function() {
                return document.querySelector('.course-content') ||
                    document.querySelector('#region-main') ||
                    document.querySelector('#page-header');
            };

            if (typeof MutationObserver !== 'undefined') {
                const initialContainer = getObserveContainer();
                if (initialContainer) {
                    let debounceTimer;
                    const observer = new MutationObserver(function(mutations) {
                        let hasNewNodes = false;
                        for (let i = 0; i < mutations.length; i++) {
                            if (mutations[i].addedNodes && mutations[i].addedNodes.length > 0) {
                                hasNewNodes = true;
                                break;
                            }
                        }

                        if (hasNewNodes) {
                            clearTimeout(debounceTimer);
                            debounceTimer = setTimeout(function() {
                                observer.disconnect();
                                applyIcons();
                                const container = getObserveContainer();
                                if (container) {
                                    observer.observe(container, {childList: true, subtree: true});
                                }
                            }, 150);
                        }
                    });

                    observer.observe(initialContainer, {childList: true, subtree: true});
                }
            }
        }
    };
});
