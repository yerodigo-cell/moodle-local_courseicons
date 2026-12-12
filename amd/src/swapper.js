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

    /**
     * Reads icon configuration from the head JSON script element when not passed directly.
     *
     * @param {Array} icons
     * @param {Array} defaults
     * @param {Array} globals
     * @returns {{icons: Array, defaults: Array, globals: Array}|null}
     */
    const resolveIconConfig = function(icons, defaults, globals) {
        let resolvedIcons = Array.isArray(icons) ? icons : [];
        let resolvedDefaults = Array.isArray(defaults) ? defaults : [];
        let resolvedGlobals = Array.isArray(globals) ? globals : [];

        if (resolvedIcons.length === 0 && resolvedDefaults.length === 0 && resolvedGlobals.length === 0) {
            const dataElement = document.getElementById('local-courseicons-data');
            if (!dataElement) {
                return null;
            }
            try {
                const data = JSON.parse(dataElement.textContent);
                resolvedIcons = Array.isArray(data.icons) ? data.icons : [];
                resolvedDefaults = Array.isArray(data.defaults) ? data.defaults : [];
                resolvedGlobals = Array.isArray(data.globals) ? data.globals : [];
            } catch (e) {
                return null;
            }
        }

        if (resolvedIcons.length === 0 && resolvedDefaults.length === 0 && resolvedGlobals.length === 0) {
            return null;
        }

        return {
            icons: resolvedIcons,
            defaults: resolvedDefaults,
            globals: resolvedGlobals,
        };
    };

    /**
     * Locates or creates the activity icon image element inside a wrapper.
     *
     * @param {Element} wrapper
     * @param {Element|null} m4Container
     * @param {Element|null} tileIcon
     * @returns {HTMLImageElement|null}
     */
    const resolveWrapperImage = function(wrapper, m4Container, tileIcon) {
        let img = null;
        if (m4Container) {
            img = m4Container.querySelector('img');
        } else if (tileIcon) {
            img = tileIcon.querySelector('img');
        } else if (wrapper.classList && wrapper.classList.contains('page-header-image')) {
            img = wrapper.querySelector('img');
        }

        if (!img) {
            const possibleImgs = wrapper.querySelectorAll('img.activityicon, img.icon');
            for (let i = 0; i < possibleImgs.length; i++) {
                if (!possibleImgs[i].closest('.action-menu') && !possibleImgs[i].closest('.dropdown-menu')) {
                    img = possibleImgs[i];
                    break;
                }
            }
        }

        if (!img) {
            const target = m4Container || tileIcon;
            if (target) {
                const newImg = document.createElement('img');
                newImg.className = 'activityicon';
                newImg.alt = '';
                target.appendChild(newImg);
                img = newImg;
            }
        }

        return img;
    };

    /**
     * Applies layout styles to the swapped icon and its container.
     *
     * @param {Element} wrapper
     * @param {HTMLImageElement} img
     * @param {Element|null} m4Container
     * @param {Element|null} tileIcon
     */
    const styleWrapperIcon = function(wrapper, img, m4Container, tileIcon) {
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
    };

    /**
     * Swaps the activity icon inside a wrapper without flashing the previous image.
     *
     * @param {Element} wrapper
     * @param {string} url
     */
    const applyToWrapper = function(wrapper, url) {
        if (!SAFE_URL_RE.test(url)) {
            return;
        }

        const tileIcon = wrapper.querySelector('.tile-icon');
        const m4Container = wrapper.querySelector('.activityiconcontainer');
        const img = resolveWrapperImage(wrapper, m4Container, tileIcon);

        if (!img) {
            return;
        }

        if (img.dataset.courseiconApplied === url) {
            img.dataset.courseiconReady = '1';
            wrapper.dataset.courseiconApplied = url;
            return;
        }

        delete img.dataset.courseiconReady;
        img.dataset.courseiconApplied = url;
        wrapper.dataset.courseiconApplied = url;

        const markReady = function() {
            if (img.dataset.courseiconApplied === url) {
                img.dataset.courseiconReady = '1';
            }
        };

        img.addEventListener('load', markReady, {once: true});
        img.addEventListener('error', markReady, {once: true});

        if (img.hasAttribute('srcset')) {
            img.removeAttribute('srcset');
        }
        img.removeAttribute('src');
        img.src = url;

        styleWrapperIcon(wrapper, img, m4Container, tileIcon);
    };

    /**
     * Attaches the MutationObserver to course content and header containers.
     *
     * @param {MutationObserver} observer
     */
    const observeContainers = function(observer) {
        const courseContent = document.querySelector('.course-content') ||
            document.querySelector('#region-main');
        if (courseContent) {
            observer.observe(courseContent, {childList: true, subtree: true});
        }
        const pageHeader = document.querySelector('#page-header');
        if (pageHeader && pageHeader !== courseContent) {
            observer.observe(pageHeader, {childList: true, subtree: true});
        }
    };

    return {
        init: function(icons, defaults, globals) {
            const config = resolveIconConfig(icons, defaults, globals);
            if (!config) {
                return;
            }

            const applyModRules = function(list, levelAttr) {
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

            const applyIcons = function() {
                // Apply highest precedence first so each icon image only loads once.
                config.icons.forEach(function(icon) {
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

                applyModRules(config.defaults, 'default');
                applyModRules(config.globals, 'global');
            };

            const start = function() {
                applyIcons();

                if (typeof MutationObserver === 'undefined') {
                    return;
                }

                let rafScheduled = false;
                const observer = new MutationObserver(function(mutations) {
                    if (rafScheduled) {
                        return;
                    }
                    let hasNewNodes = false;
                    for (let i = 0; i < mutations.length; i++) {
                        if (mutations[i].addedNodes && mutations[i].addedNodes.length > 0) {
                            hasNewNodes = true;
                            break;
                        }
                    }

                    if (!hasNewNodes) {
                        return;
                    }

                    rafScheduled = true;
                    const flush = function() {
                        rafScheduled = false;
                        observer.disconnect();
                        applyIcons();
                        observeContainers(observer);
                    };

                    if (typeof window.requestAnimationFrame === 'function') {
                        window.requestAnimationFrame(flush);
                    } else {
                        setTimeout(flush, 16);
                    }
                });

                observeContainers(observer);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', start, {once: true});
            } else {
                start();
            }
        }
    };
});
