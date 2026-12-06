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
 * Manage JS script for local_courseicons.
 *
 * @module     local_courseicons/manage
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/str', 'core/notification'], function($, str, Notification) {
    return {
        init: function() {
            var searchInput = $('#courseicons-search');
            var filterSelect = $('#courseicons-filter');
            var sectionSelect = $('#courseicons-section-filter');
            var tableRows = $('.courseicons-row');
            var sectionHeaders = $('.courseicons-section-header');

            var filterTable = function() {
                var searchText = searchInput.val().toLowerCase();
                var filterType = filterSelect.val();
                var filterSection = sectionSelect.length ? sectionSelect.val() : 'all';
                var visibleSections = {};

                tableRows.each(function() {
                    var row = $(this);
                    var modname = String(row.data('modname') || '');
                    var name = String(row.data('name') || '').toLowerCase();
                    var section = String(row.data('section') !== undefined ? row.data('section') : '');
                    var sectionname = String(row.data('sectionname') || '').toLowerCase();

                    var matchSearch = name.indexOf(searchText) !== -1 || sectionname.indexOf(searchText) !== -1;
                    var matchFilter = filterType === 'all' || modname === filterType;
                    var matchSection = filterSection === 'all' || section === String(filterSection);

                    if (matchSearch && matchFilter && matchSection) {
                        row.show();
                        visibleSections[section] = true;
                    } else {
                        row.hide();
                        // Uncheck hidden rows so they don't get bulk processed accidentally.
                        row.find('.courseicons-bulk-checkbox').prop('checked', false);
                    }
                });

                sectionHeaders.each(function() {
                    var header = $(this);
                    var secId = String(header.data('section') !== undefined ? header.data('section') : '');
                    if (visibleSections[secId]) {
                        header.show();
                    } else {
                        header.hide();
                    }
                });

                $('#courseicons-bulk-submit').trigger('update-state');
            };

            searchInput.on('input', filterTable);
            filterSelect.on('change', filterTable);
            if (sectionSelect.length) {
                sectionSelect.on('change', filterTable);
            }

            var bindBulkForm = function(
                selectAllId,
                checkboxClass,
                submitBtnId,
                uploadBtnId,
                formId,
                actionInputId,
                rowClass,
                orderedInputId
            ) {
                var selectAll = $(selectAllId);
                var checkboxes = $(checkboxClass);
                var submitBtn = $(submitBtnId);
                var uploadBtn = uploadBtnId ? $(uploadBtnId) : $();
                var bulkForm = $(formId);
                var actionInput = $(actionInputId);
                var orderedInput = orderedInputId ? $(orderedInputId) : $();
                var defaultAction = actionInput.val();
                var selectionOrder = [];

                var syncSelectionOrder = function() {
                    if (!orderedInput.length) {
                        return;
                    }
                    var checkedMap = {};
                    checkboxes.filter(':checked').each(function() {
                        checkedMap[String($(this).val())] = true;
                    });
                    selectionOrder = selectionOrder.filter(function(val) {
                        return Boolean(checkedMap[val]);
                    });
                    checkboxes.filter(':checked').each(function() {
                        var val = String($(this).val());
                        if (selectionOrder.indexOf(val) === -1) {
                            selectionOrder.push(val);
                        }
                    });
                    orderedInput.val(selectionOrder.join(','));

                    checkboxes.each(function() {
                        var cb = $(this);
                        var badge = cb.closest('.courseicons-select-cell').find('.courseicons-order-badge');
                        if (!badge.length) {
                            return;
                        }
                        var idx = selectionOrder.indexOf(String(cb.val()));
                        if (idx !== -1) {
                            badge.text(String(idx + 1)).removeClass('d-none');
                        } else {
                            badge.text('').addClass('d-none');
                        }
                    });
                };

                var updateButtonState = function() {
                    syncSelectionOrder();
                    var checkedCheckboxes = checkboxes.filter(':checked');
                    var checkedCount = checkedCheckboxes.length;

                    if (checkedCount > 0) {
                        if (uploadBtn.length) {
                            uploadBtn.removeAttr('disabled');
                        }

                        var hasCustom = false;
                        checkedCheckboxes.each(function() {
                            if ($(this).data('hascustom') == 1) {
                                hasCustom = true;
                                return false; // Break loop.
                            }
                            return true;
                        });

                        if (hasCustom) {
                            submitBtn.removeAttr('disabled');
                        } else {
                            submitBtn.attr('disabled', 'disabled');
                        }
                    } else {
                        submitBtn.attr('disabled', 'disabled');
                        if (uploadBtn.length) {
                            uploadBtn.attr('disabled', 'disabled');
                        }
                    }
                };

                // Expose update state for filtering
                submitBtn.on('update-state', updateButtonState);

                selectAll.on('change', function() {
                    var isChecked = $(this).prop('checked');
                    var useRowVisibility = Boolean(rowClass) && searchInput.length > 0 && $(rowClass).length > 0;
                    checkboxes.each(function() {
                        var cb = $(this);
                        var shouldAffect = !useRowVisibility || cb.closest(rowClass).is(':visible');
                        if (!shouldAffect) {
                            return;
                        }
                        cb.prop('checked', isChecked);
                        var val = String(cb.val());
                        var idx = selectionOrder.indexOf(val);
                        if (isChecked) {
                            if (idx === -1) {
                                selectionOrder.push(val);
                            }
                        } else if (idx !== -1) {
                            selectionOrder.splice(idx, 1);
                        }
                    });
                    updateButtonState();
                });

                checkboxes.on('change', function() {
                    var cb = $(this);
                    var val = String(cb.val());
                    var idx = selectionOrder.indexOf(val);
                    if (cb.prop('checked')) {
                        if (idx === -1) {
                            selectionOrder.push(val);
                        }
                    } else {
                        if (idx !== -1) {
                            selectionOrder.splice(idx, 1);
                        }
                        selectAll.prop('checked', false);
                    }
                    updateButtonState();
                });

                var submitAction = 'delete';
                if (submitBtn.length) {
                    submitBtn.on('click', function() {
                        submitAction = 'delete';
                    });
                }
                if (uploadBtn.length) {
                    uploadBtn.on('click', function() {
                        submitAction = 'upload';
                    });
                }

                if (bulkForm.length) {
                    bulkForm.on('submit', function(e) {
                        if (submitAction === 'upload') {
                            syncSelectionOrder();
                            if (actionInput.length) {
                                actionInput.val('bulkuploadform');
                            }
                            return true; // Allow normal submission.
                        }

                        e.preventDefault();
                        if (actionInput.length) {
                            actionInput.val(defaultAction);
                        }
                        var confirmMsg = submitBtn.data('confirm');

                        str.get_strings([
                            {key: 'confirm'},
                            {key: 'delete'},
                            {key: 'cancel'}
                        ]).done(function(s) {
                            Notification.confirm(s[0], confirmMsg, s[1], s[2], function() {
                                bulkForm[0].submit();
                            });
                        });
                        return false;
                    });
                }
            };

            // Single delete confirm is generic
            $(document).on('click', '.courseicons-delete-single', function(e) {
                e.preventDefault();
                var link = $(this).attr('href');
                var confirmMsg = $(this).data('confirm');

                str.get_strings([
                    {key: 'confirm'},
                    {key: 'delete'},
                    {key: 'cancel'}
                ]).done(function(s) {
                    Notification.confirm(s[0], confirmMsg, s[1], s[2], function() {
                        window.location.href = link;
                    });
                });
            });

            // Bind Individual Icons Form
            bindBulkForm(
                '#courseicons-select-all',
                '.courseicons-bulk-checkbox',
                '#courseicons-bulk-submit',
                '#courseicons-bulk-upload',
                '#courseicons-bulk-form',
                '#courseicons-bulk-action',
                '.courseicons-row',
                '#courseicons-ordered-cmids'
            );

            // Bind Default Icons Form
            bindBulkForm(
                '#courseicons-select-all-def',
                '.courseicons-bulk-checkbox-def',
                '#courseicons-bulk-def-submit',
                null,
                '#courseicons-bulk-def-form',
                '#courseicons-bulk-def-action',
                null,
                null
            );
        }
    };
});
