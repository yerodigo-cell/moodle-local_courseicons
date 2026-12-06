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
 * JS controller for the icon upload form tab switching and icon library grid in local_courseicons.
 *
 * @module     local_courseicons/form
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/str'], function($, Str) {
    return {
        init: function(isBulkMultiParam) {
            var isBulkMulti = typeof isBulkMultiParam === 'object' && isBulkMultiParam !== null
                ? Boolean(isBulkMultiParam.isBulkMulti)
                : Boolean(isBulkMultiParam);
            var strings = {};

            var activeTabInput = $('input[name="active_tab"]');
            var libraryIconInput = $('input[name="library_icon"]');
            var deleteIconCheckbox = $('input[name="deleteicon"]');
            var bulkModeInput = $('input[name="bulk_mode"]');
            var librarySeqInput = $('input[name="library_icons_seq"]');
            var uploadOrderInput = $('input[name="upload_sequence_order"]');

            var modeBtns = $('.courseicons-mode-btn');
            var tabBtns = $('.courseicons-tab-btn');
            var libraryGrid = $('.courseicons-grid');
            var libraryItems = $('.courseicons-grid-item');

            var libraryRow = $('#fitem_id_tab_pane_library');
            var filemanagerRow = $('#fitem_id_iconfile_filemanager');
            var seqFilemanagerRow = $('#fitem_id_iconfiles_seq_filemanager');
            var seqPreviewRow = $('#fitem_id_seq_preview');

            var seqPanel = $('#courseicons-seq-panel');
            var seqCounter = $('#courseicons-seq-counter');
            var seqHint = $('#courseicons-seq-hint');
            var seqError = $('#courseicons-seq-error');
            var seqSlots = $('#courseicons-seq-slots');
            var seqClearBtn = $('.courseicons-seq-clear');
            var seqSortBtn = $('.courseicons-seq-sort');

            var activities = [];
            if (isBulkMulti && seqSlots.length) {
                seqSlots.find('[data-cmid]').each(function() {
                    var el = $(this);
                    activities.push({
                        cmid: Number(el.attr('data-cmid')),
                        name: String(el.attr('data-name') || '')
                    });
                });
            }
            isBulkMulti = isBulkMulti && activities.length > 1;
            var expectedCount = activities.length;

            var libraryMeta = {};
            libraryItems.each(function() {
                var item = $(this);
                var iconFile = String(item.data('icon') || '');
                if (iconFile) {
                    libraryMeta[iconFile] = {
                        name: String(item.data('name') || iconFile),
                        url: String(item.find('img').attr('src') || '')
                    };
                }
            });

            var getMode = function() {
                return isBulkMulti ? (bulkModeInput.val() || 'same') : 'same';
            };

            var getTab = function() {
                return activeTabInput.val() || 'library';
            };

            var formatCountStr = function(template, actual, expected) {
                return String(template || '')
                    .replace('__ACTUAL__', String(actual))
                    .replace('__EXPECTED__', String(expected));
            };

            var naturalCompare = function(a, b) {
                return String(a).localeCompare(String(b), undefined, {
                    numeric: true,
                    sensitivity: 'base'
                });
            };

            // Initialize sequential state.
            var librarySeq = [];
            var activeSlotIndex = 0;
            var uploadOrder = [];

            var findNextEmptySlot = function(startIndex) {
                for (var offset = 0; offset < expectedCount; offset++) {
                    var idx = (startIndex + offset) % expectedCount;
                    if (!librarySeq[idx]) {
                        return idx;
                    }
                }
                return -1;
            };

            if (isBulkMulti) {
                for (var i = 0; i < expectedCount; i++) {
                    librarySeq.push(null);
                }

                try {
                    var parsedSeq = JSON.parse(librarySeqInput.val() || '[]');
                    if (Array.isArray(parsedSeq)) {
                        for (var j = 0; j < expectedCount && j < parsedSeq.length; j++) {
                            if (typeof parsedSeq[j] === 'string' && libraryMeta[parsedSeq[j]]) {
                                librarySeq[j] = parsedSeq[j];
                            }
                        }
                    }
                } catch (err) {
                    // Keep empty sequence if hidden JSON is malformed.
                }

                activeSlotIndex = findNextEmptySlot(0);
                librarySeqInput.val(JSON.stringify(librarySeq));

                try {
                    var parsedOrder = JSON.parse(uploadOrderInput.val() || '[]');
                    if (Array.isArray(parsedOrder)) {
                        parsedOrder.forEach(function(fname) {
                            if (typeof fname === 'string' && fname !== '') {
                                uploadOrder.push({name: fname, thumb: ''});
                            }
                        });
                    }
                } catch (err2) {
                    uploadOrder = [];
                }
            }

            var hideSeqError = function() {
                if (seqError.length) {
                    seqError.addClass('d-none').text('');
                }
            };

            var persistLibrarySeq = function() {
                if (librarySeqInput.length) {
                    librarySeqInput.val(JSON.stringify(librarySeq));
                }
            };

            var persistUploadOrder = function() {
                if (uploadOrderInput.length) {
                    uploadOrderInput.val(JSON.stringify(uploadOrder.map(function(item) {
                        return item.name;
                    })));
                }
            };

            var updateLibraryGridState = function() {
                libraryItems.find('.courseicons-grid-seq-badge').remove();

                if (getMode() !== 'sequence') {
                    var currentIcon = String(libraryIconInput.val() || '');
                    libraryItems.each(function() {
                        var item = $(this);
                        if (currentIcon !== '' && String(item.data('icon') || '') === currentIcon) {
                            item.addClass('selected');
                        } else {
                            item.removeClass('selected');
                        }
                    });
                    return;
                }

                var turnsByIcon = {};
                librarySeq.forEach(function(iconFile, idx) {
                    if (iconFile) {
                        if (!turnsByIcon[iconFile]) {
                            turnsByIcon[iconFile] = [];
                        }
                        turnsByIcon[iconFile].push(idx + 1);
                    }
                });

                libraryItems.each(function() {
                    var item = $(this);
                    var iconFile = String(item.data('icon') || '');
                    var turns = turnsByIcon[iconFile];
                    if (turns && turns.length) {
                        item.addClass('selected');
                        item.append(
                            $('<span>', {'class': 'courseicons-grid-seq-badge'})
                                .text(turns.join(', '))
                        );
                    } else {
                        item.removeClass('selected');
                    }
                });
            };

            var renderSequencePreview = function() {
                if (!isBulkMulti || !seqSlots.length) {
                    return;
                }

                var tab = getTab();
                var actualCount = 0;

                if (tab === 'library') {
                    librarySeq.forEach(function(iconFile) {
                        if (iconFile) {
                            actualCount++;
                        }
                    });
                    seqHint.text(strings.hintLibrary || '');
                } else {
                    actualCount = Math.min(uploadOrder.length, expectedCount);
                    seqHint.text(strings.hintUpload || '');
                }

                seqCounter.text(formatCountStr(strings.progress, actualCount, expectedCount));
                if (actualCount === expectedCount) {
                    seqCounter
                        .removeClass('bg-warning text-dark')
                        .addClass('bg-success text-white');
                } else {
                    seqCounter
                        .removeClass('bg-success text-white')
                        .addClass('bg-warning text-dark');
                }

                seqSlots.empty();

                activities.forEach(function(act, index) {
                    var slot = $('<div>', {'class': 'courseicons-seq-slot'});
                    var numEl = $('<span>', {'class': 'courseicons-seq-slot-num'}).text(String(index + 1));
                    var thumbBox = $('<div>', {'class': 'courseicons-seq-slot-thumb'});
                    var infoBox = $('<div>', {'class': 'courseicons-seq-slot-info'});
                    var actTitle = $('<div>', {'class': 'courseicons-seq-slot-activity'})
                        .text(act.name)
                        .attr('title', act.name);
                    var iconLabel = $('<div>', {'class': 'courseicons-seq-slot-iconname'});
                    var controls = $('<div>', {'class': 'courseicons-seq-slot-controls'});

                    if (tab === 'library') {
                        var chosenIcon = librarySeq[index];
                        if (index === activeSlotIndex) {
                            slot.addClass('is-target');
                        }
                        slot.attr('tabindex', '0');

                        if (chosenIcon && libraryMeta[chosenIcon]) {
                            var meta = libraryMeta[chosenIcon];
                            thumbBox.append($('<img>', {src: meta.url, alt: meta.name}));
                            iconLabel.text(meta.name).attr('title', meta.name);

                            var removeBtn = $('<button>', {
                                type: 'button',
                                'class': 'courseicons-seq-slot-btn',
                                title: strings.removeSlotIcon || '',
                                'aria-label': strings.removeSlotIcon || ''
                            }).text('\u00d7');

                            removeBtn.on('click', function(e) {
                                e.stopPropagation();
                                librarySeq[index] = null;
                                activeSlotIndex = index;
                                persistLibrarySeq();
                                hideSeqError();
                                updateLibraryGridState();
                                renderSequencePreview();
                            });
                            controls.append(removeBtn);
                        } else {
                            slot.addClass('is-empty');
                            thumbBox.append($('<span>', {'class': 'courseicons-seq-slot-placeholder'}).text('?'));
                            iconLabel.text(strings.noIconAssigned || '');
                        }

                        var selectSlot = function() {
                            activeSlotIndex = index;
                            renderSequencePreview();
                        };
                        slot.on('click', selectSlot);
                        slot.on('keydown', function(e) {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                selectSlot();
                            }
                        });
                    } else {
                        var fileEntry = uploadOrder[index];
                        if (fileEntry) {
                            if (fileEntry.thumb) {
                                thumbBox.append($('<img>', {src: fileEntry.thumb, alt: fileEntry.name}));
                            } else {
                                thumbBox.append(
                                    $('<span>', {'class': 'courseicons-seq-slot-placeholder'}).text(String(index + 1))
                                );
                            }
                            iconLabel.text(fileEntry.name).attr('title', fileEntry.name);

                            var upBtn = $('<button>', {
                                type: 'button',
                                'class': 'courseicons-seq-slot-btn',
                                title: strings.moveUp || '',
                                'aria-label': strings.moveUp || ''
                            }).text('\u2190');
                            if (index === 0) {
                                upBtn.prop('disabled', true);
                            }
                            upBtn.on('click', function(e) {
                                e.stopPropagation();
                                if (index > 0) {
                                    var tmp = uploadOrder[index - 1];
                                    uploadOrder[index - 1] = uploadOrder[index];
                                    uploadOrder[index] = tmp;
                                    persistUploadOrder();
                                    hideSeqError();
                                    renderSequencePreview();
                                }
                            });

                            var downBtn = $('<button>', {
                                type: 'button',
                                'class': 'courseicons-seq-slot-btn',
                                title: strings.moveDown || '',
                                'aria-label': strings.moveDown || ''
                            }).text('\u2192');
                            if (index >= uploadOrder.length - 1) {
                                downBtn.prop('disabled', true);
                            }
                            downBtn.on('click', function(e) {
                                e.stopPropagation();
                                if (index < uploadOrder.length - 1) {
                                    var tmpNext = uploadOrder[index + 1];
                                    uploadOrder[index + 1] = uploadOrder[index];
                                    uploadOrder[index] = tmpNext;
                                    persistUploadOrder();
                                    hideSeqError();
                                    renderSequencePreview();
                                }
                            });

                            controls.append(upBtn, downBtn);
                        } else {
                            slot.addClass('is-empty');
                            thumbBox.append($('<span>', {'class': 'courseicons-seq-slot-placeholder'}).text('?'));
                            iconLabel.text(strings.waitingForFile || '');
                        }
                    }

                    infoBox.append(actTitle, iconLabel);
                    slot.append(numEl, thumbBox, infoBox, controls);
                    seqSlots.append(slot);
                });
            };

            var syncUploadFilesFromDom = function() {
                if (!isBulkMulti || !seqFilemanagerRow.length) {
                    return;
                }
                var fm = seqFilemanagerRow.find('.filemanager');
                if (!fm.length || fm.hasClass('fm-updating')) {
                    return;
                }

                if (fm.hasClass('fm-nofiles')) {
                    uploadOrder = [];
                    persistUploadOrder();
                    if (getMode() === 'sequence' && getTab() === 'upload') {
                        renderSequencePreview();
                    }
                    return;
                }

                var domFiles = [];
                var seen = {};
                fm.find('.fp-content .fp-filename').each(function() {
                    var fname = $.trim($(this).text());
                    if (!fname || seen[fname]) {
                        return;
                    }
                    seen[fname] = true;
                    var thumb = $(this)
                        .closest('.fp-file, tr, .fp-filename-icon')
                        .find('.fp-thumbnail img, .fp-icon img')
                        .first()
                        .attr('src') || '';
                    domFiles.push({name: fname, thumb: thumb});
                });

                if (domFiles.length === 0) {
                    return;
                }

                var domMap = {};
                domFiles.forEach(function(f) {
                    domMap[f.name] = f;
                });

                var nextOrder = [];
                var inOrder = {};
                uploadOrder.forEach(function(entry) {
                    if (domMap[entry.name]) {
                        nextOrder.push(domMap[entry.name]);
                        inOrder[entry.name] = true;
                    }
                });

                var newFiles = domFiles.filter(function(f) {
                    return !inOrder[f.name];
                });
                if (newFiles.length > 1) {
                    newFiles.sort(function(a, b) {
                        return naturalCompare(a.name, b.name);
                    });
                }

                uploadOrder = nextOrder.concat(newFiles);
                persistUploadOrder();

                if (uploadOrder.length === expectedCount) {
                    hideSeqError();
                }
                if (getMode() === 'sequence' && getTab() === 'upload') {
                    renderSequencePreview();
                }
            };

            var updateVisibility = function() {
                var mode = getMode();
                var tab = getTab();

                modeBtns.removeClass('active');
                modeBtns.filter('[data-mode="' + mode + '"]').addClass('active');

                tabBtns.removeClass('active');
                tabBtns.filter('[data-tab="' + tab + '"]').addClass('active');

                if (mode === 'sequence') {
                    seqPreviewRow.removeClass('courseicons-hidden');
                    libraryGrid.addClass('courseicons-grid-sequence');

                    if (tab === 'library') {
                        libraryRow.removeClass('courseicons-hidden');
                        filemanagerRow.addClass('courseicons-hidden');
                        seqFilemanagerRow.addClass('courseicons-hidden');
                        seqClearBtn.removeClass('d-none');
                        seqSortBtn.addClass('d-none');
                    } else {
                        libraryRow.addClass('courseicons-hidden');
                        filemanagerRow.addClass('courseicons-hidden');
                        seqFilemanagerRow.removeClass('courseicons-hidden');
                        seqClearBtn.addClass('d-none');
                        seqSortBtn.removeClass('d-none');
                        syncUploadFilesFromDom();
                    }
                    renderSequencePreview();
                } else {
                    seqPreviewRow.addClass('courseicons-hidden');
                    seqFilemanagerRow.addClass('courseicons-hidden');
                    libraryGrid.removeClass('courseicons-grid-sequence');

                    if (tab === 'library') {
                        libraryRow.removeClass('courseicons-hidden');
                        filemanagerRow.addClass('courseicons-hidden');
                    } else {
                        libraryRow.addClass('courseicons-hidden');
                        filemanagerRow.removeClass('courseicons-hidden');
                    }
                }

                updateLibraryGridState();
            };

            // Mode Switching.
            if (isBulkMulti && modeBtns.length) {
                modeBtns.on('click', function(e) {
                    e.preventDefault();
                    var targetMode = $(this).data('mode');
                    bulkModeInput.val(targetMode);
                    hideSeqError();
                    updateVisibility();
                });
            }

            // Tab Switching.
            tabBtns.on('click', function(e) {
                e.preventDefault();
                var targetTab = $(this).data('tab');
                activeTabInput.val(targetTab);
                hideSeqError();
                updateVisibility();
            });

            // Initialize visibility.
            updateVisibility();

            if (isBulkMulti) {
                Str.get_strings([
                    {
                        key: 'sequenceprogress',
                        component: 'local_courseicons',
                        param: {actual: '__ACTUAL__', expected: '__EXPECTED__'}
                    },
                    {
                        key: 'sequencecountmismatch',
                        component: 'local_courseicons',
                        param: {actual: '__ACTUAL__', expected: '__EXPECTED__'}
                    },
                    {key: 'sequencehintlibrary', component: 'local_courseicons'},
                    {key: 'sequencehintupload', component: 'local_courseicons', param: expectedCount},
                    {key: 'noiconassigned', component: 'local_courseicons'},
                    {key: 'waitingforfile', component: 'local_courseicons'},
                    {key: 'removesloticon', component: 'local_courseicons'},
                    {key: 'moveup', component: 'local_courseicons'},
                    {key: 'movedown', component: 'local_courseicons'}
                ]).done(function(s) {
                    strings = {
                        progress: s[0],
                        mismatch: s[1],
                        hintLibrary: s[2],
                        hintUpload: s[3],
                        noIconAssigned: s[4],
                        waitingForFile: s[5],
                        removeSlotIcon: s[6],
                        moveUp: s[7],
                        moveDown: s[8]
                    };
                    if (getMode() === 'sequence') {
                        renderSequencePreview();
                    }
                });
            }

            // Library Icon Selection.
            libraryItems.on('click', function() {
                var item = $(this);
                var iconFile = String(item.data('icon') || '');

                if (getMode() === 'sequence') {
                    var targetIdx = (activeSlotIndex >= 0 && activeSlotIndex < expectedCount)
                        ? activeSlotIndex
                        : findNextEmptySlot(0);
                    if (targetIdx === -1) {
                        return;
                    }

                    librarySeq[targetIdx] = iconFile;
                    activeSlotIndex = findNextEmptySlot((targetIdx + 1) % expectedCount);
                    persistLibrarySeq();
                    hideSeqError();

                    if (deleteIconCheckbox.length) {
                        deleteIconCheckbox.prop('checked', false);
                    }
                    updateLibraryGridState();
                    renderSequencePreview();
                    return;
                }

                var isAlreadySelected = item.hasClass('selected');
                libraryItems.removeClass('selected');

                if (isAlreadySelected) {
                    libraryIconInput.val('');
                } else {
                    item.addClass('selected');
                    libraryIconInput.val(iconFile);

                    // Automatically uncheck delete checkbox if selecting a library icon.
                    if (deleteIconCheckbox.length) {
                        deleteIconCheckbox.prop('checked', false);
                    }
                }
            });

            if (isBulkMulti) {
                seqClearBtn.on('click', function(e) {
                    e.preventDefault();
                    for (var k = 0; k < expectedCount; k++) {
                        librarySeq[k] = null;
                    }
                    activeSlotIndex = 0;
                    persistLibrarySeq();
                    hideSeqError();
                    updateLibraryGridState();
                    renderSequencePreview();
                });

                seqSortBtn.on('click', function(e) {
                    e.preventDefault();
                    uploadOrder.sort(function(a, b) {
                        return naturalCompare(a.name, b.name);
                    });
                    persistUploadOrder();
                    hideSeqError();
                    renderSequencePreview();
                });

                if (seqFilemanagerRow.length && typeof MutationObserver !== 'undefined') {
                    var syncTimer = null;
                    var observer = new MutationObserver(function() {
                        if (syncTimer) {
                            clearTimeout(syncTimer);
                        }
                        syncTimer = setTimeout(syncUploadFilesFromDom, 100);
                    });
                    observer.observe(seqFilemanagerRow[0], {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['class']
                    });
                    syncUploadFilesFromDom();
                }

                var form = seqPanel.closest('form');
                if (form.length) {
                    var isCancelling = false;
                    form.find('input[name="cancel"], button[name="cancel"]').on('click', function() {
                        isCancelling = true;
                    });

                    form.on('submit', function(e) {
                        var submitter = e.originalEvent && e.originalEvent.submitter;
                        if (isCancelling || (submitter && submitter.name === 'cancel')) {
                            return;
                        }
                        if (deleteIconCheckbox.length && deleteIconCheckbox.is(':checked')) {
                            return;
                        }
                        if (getMode() !== 'sequence') {
                            return;
                        }

                        var tab = getTab();
                        var actualCount = 0;

                        if (tab === 'library') {
                            persistLibrarySeq();
                            librarySeq.forEach(function(iconFile) {
                                if (iconFile) {
                                    actualCount++;
                                }
                            });
                        } else {
                            syncUploadFilesFromDom();
                            actualCount = uploadOrder.length;
                            var fm = seqFilemanagerRow.find('.filemanager');
                            if (actualCount === 0 && fm.length && !fm.hasClass('fm-nofiles')) {
                                return;
                            }
                        }

                        if (actualCount !== expectedCount) {
                            e.preventDefault();
                            seqError
                                .text(formatCountStr(strings.mismatch, actualCount, expectedCount))
                                .removeClass('d-none');
                            if (seqPanel.length && seqPanel[0].scrollIntoView) {
                                seqPanel[0].scrollIntoView({behavior: 'smooth', block: 'nearest'});
                            }
                        }
                    });
                }
            }
        }
    };
});
