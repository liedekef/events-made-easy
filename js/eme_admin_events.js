function calculateRsvpStart() {
    // Get the target (start or end)
    const targetSelect = document.getElementById('eme_prop_rsvp_start_target');
    const displayElement = document.getElementById('rsvp-start-display');
    if (!targetSelect || !displayElement) {
        return;
    }
    const target = targetSelect.value; // "start" or "end"

    // Get hidden date and time values
    const dateField = target === 'start'
        ? EME.$('[name=event_start_date]')
        : EME.$('[name=event_end_date]');
    const timeField = target === 'start'
        ? EME.$('[name=event_start_time]')
        : EME.$('[name=event_end_date]');

    if (!dateField || !timeField) {
        displayElement.textContent = '';
        return;
    }

    const eventDateStr = dateField.value; // e.g. "2025-06-15"
    const eventTimeStr = timeField.value; // e.g. "14:30:00"
    if (!eventDateStr || !eventTimeStr) {
        displayElement.textContent = '';
        return;
    }

    // Combine into ISO string and create Date object
    const eventDateTime = new Date(eventDateStr + 'T' + eventTimeStr);
    if (isNaN(eventDateTime)) {
        displayElement.textContent = '';
        return;
    }

    // Get offset values
    const daysOffset = parseInt(document.getElementById('eme_prop_rsvp_start_number_days').value) || 0;
    const hoursOffset = parseFloat(document.getElementById('eme_prop_rsvp_start_number_hours').value) || 0;
    if (!daysOffset && !hoursOffset) {
        displayElement.textContent = '';
        return;
    }

    // Calculate start by subtracting offset
    const totalOffsetMs = (daysOffset * 24 + hoursOffset) * 60 * 60 * 1000;
    const startDateTime = new Date(eventDateTime.getTime() - totalOffsetMs);
    const formattedStart = startDateTime.toLocaleString();

    // Display it
    displayElement.textContent = formattedStart;
}

function calculateRsvpEnd() {
    // Get the target (start or end)
    const targetSelect = document.getElementById('eme_prop_rsvp_end_target');
    const displayElement = document.getElementById('rsvp-end-display');
    if (!targetSelect || !displayElement) {
        return;
    }
    const target = targetSelect.value; // "start" or "end"

    // Get hidden date and time values
    const dateField = target === 'start'
        ? EME.$('[name=event_start_date]')
        : EME.$('[name=event_end_date]');
    const timeField = target === 'start'
        ? EME.$('[name=event_start_time]')
        : EME.$('[name=event_end_date]');

    if (!dateField || !timeField) {
        displayElement.textContent = '';
        return;
    }

    const eventDateStr = dateField.value; // e.g. "2025-06-15"
    const eventTimeStr = timeField.value; // e.g. "14:30:00"
    if (!eventDateStr || !eventTimeStr) {
        displayElement.textContent = '';
        return;
    }

    // Combine into ISO string and create Date object
    const eventDateTime = new Date(eventDateStr + 'T' + eventTimeStr);
    if (isNaN(eventDateTime)) {
        displayElement.textContent = '';
        return;
    }

    // Get offset values
    const daysOffset = parseInt(document.getElementById('eme_prop_rsvp_end_number_days').value) || 0;
    const hoursOffset = parseFloat(document.getElementById('eme_prop_rsvp_end_number_hours').value) || 0;

    // Calculate start by subtracting offset
    const totalOffsetMs = (daysOffset * 24 + hoursOffset) * 60 * 60 * 1000;
    const endDateTime = new Date(eventDateTime.getTime() - totalOffsetMs);
    const formattedEnd = endDateTime.toLocaleString();

    // Display it
    displayElement.textContent = formattedEnd;
}

function calculateRsvpCutoffDisplay() {
    const displayElement = document.getElementById('rsvp-cancel-end-display');
    if (!displayElement) {
        return;
    }

    // Get hidden date and time values
    const dateField = EME.$('[name=event_start_date]');
    const timeField = EME.$('[name=event_start_time]');

    if (!dateField || !timeField) {
        displayElement.textContent = '';
        return;
    }

    const eventDateStr = dateField.value; // e.g. "2025-06-15"
    const eventTimeStr = timeField.value; // e.g. "14:30:00"
    if (!eventDateStr || !eventTimeStr) {
        displayElement.textContent = '';
        return;
    }

    // Combine into ISO string and create Date object
    const eventDateTime = new Date(eventDateStr + 'T' + eventTimeStr);
    if (isNaN(eventDateTime)) {
        displayElement.textContent = '';
        return;
    }

    // Get offset values
    const daysOffset = parseInt(document.getElementById('eme_prop_cancel_rsvp_days').value) || 0;
    if (!daysOffset) {
        displayElement.textContent = '';
        return;
    }

    // Calculate start by subtracting offset
    const totalOffsetMs = daysOffset * 24 * 60 * 60 * 1000;
    const startDateTime = new Date(eventDateTime.getTime() - totalOffsetMs);
    const formattedStart = startDateTime.toLocaleString();

    // Display it
    displayElement.textContent = formattedStart;
}

// seat layout editor: pick a tool, click or drag over the grid; the result is kept in one hidden JSON field
function eme_init_seatlayout_editor() {
    const root = EME.$('.eme-seatlayout-editor');
    if (!root) {
        return;
    }
    const hidden = root.querySelector('#eme_seatlayout_json');
    const gridEl = root.querySelector('.eme-seatlayout-grid');
    const rowsInput = root.querySelector('.eme-seatlayout-rows');
    const colsInput = root.querySelector('.eme-seatlayout-cols');
    const countEl = root.querySelector('.eme-seatlayout-count');
    const warnEl = root.querySelector('.eme-seatlayout-warning');
    const capacity = parseInt(root.dataset.capacity, 10) || 0;
    let data;
    try {
        data = JSON.parse(hidden.value);
    } catch (e) {
        data = { rows: 0, cols: 0, seats: [] };
    }
    const cells = new Map(); // "row:col" => { l: label, p: price index, d: disabled, b: booked }
    (data.seats || []).forEach(s => cells.set(s.r + ':' + s.c, { l: s.l || '', p: s.p || 0, d: s.d ? 1 : 0, b: s.b ? 1 : 0 }));
    let tool = 'price:0';
    let painting = false;
    let dragged = false;
    let touched = new Set();

    const letter = (row) => {
        let out = '';
        while (row > 0) {
            row--;
            out = String.fromCharCode(65 + (row % 26)) + out;
            row = Math.floor(row / 26);
        }
        return out;
    };
    const dim = (input) => Math.min(60, Math.max(0, parseInt(input.value, 10) || 0));

    // small modal (native <dialog>, appended to the body so it is not nested in the event form)
    // resolves to the new label, or null when cancelled (button or Esc)
    const askLabel = (current) => new Promise((resolve) => {
        const dlg = document.createElement('dialog');
        dlg.className = 'eme-seatlayout-dialog';
        const form = document.createElement('form');
        form.method = 'dialog';
        const label = document.createElement('label');
        label.textContent = root.dataset.prompt;
        const input = document.createElement('input');
        input.type = 'text';
        input.maxLength = 20;
        input.value = current;
        label.append(document.createElement('br'), input);
        const ok = document.createElement('button');
        ok.type = 'submit';
        ok.value = 'ok';
        ok.className = 'button button-primary';
        ok.textContent = root.dataset.save;
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'button';
        cancel.textContent = root.dataset.cancel;
        cancel.addEventListener('click', () => dlg.close('cancel'));
        const actions = document.createElement('p');
        actions.append(ok, ' ', cancel);
        form.append(label, actions);
        dlg.appendChild(form);
        dlg.addEventListener('close', () => {
            resolve(dlg.returnValue === 'ok' ? input.value : null);
            dlg.remove();
        });
        document.body.appendChild(dlg);
        dlg.showModal();
        input.select();
    });

    const renameCell = async (btn) => {
        const cell = cells.get(btn.dataset.r + ':' + btn.dataset.c);
        if (!cell) {
            return;
        }
        painting = false; // the mouseup may end up in the dialog
        const label = await askLabel(cell.l || letter(parseInt(btn.dataset.r, 10)) + btn.dataset.c);
        if (label !== null) {
            cell.l = label.trim().substring(0, 20);
            showCell(btn);
            serialize();
        }
    };

    const paintCell = (btn) => {
        const key = btn.dataset.r + ':' + btn.dataset.c;
        const cell = cells.get(key);
        if (touched.has(key) || (dragged && tool === 'rename')) {
            return;
        }
        touched.add(key);
        if (tool === 'remove') {
            if (cell && cell.b) {
                alert(root.dataset.msgReserved);
            } else {
                cells.delete(key);
            }
        } else if (tool === 'disable') {
            if (cell) {
                cell.d = cell.d ? 0 : 1;
            }
        } else if (tool === 'rename') {
            renameCell(btn);
        } else if (tool.startsWith('price:')) {
            const price = parseInt(tool.substring(6), 10) || 0;
            if (cell && cell.b) {
                if (cell.p !== price) {
                    alert(root.dataset.msgReserved);
                }
            } else if (cell) {
                cell.p = price;
            } else {
                cells.set(key, { l: '', p: price, d: 0, b: 0 });
            }
        }
        showCell(btn);
    };

    const showCell = (btn) => {
        const r = parseInt(btn.dataset.r, 10);
        const c = parseInt(btn.dataset.c, 10);
        const cell = cells.get(r + ':' + c);
        let cls = 'eme-seat eme-seatlayout-cell';
        if (!cell) {
            cls += ' eme-seat-empty';
            btn.textContent = '';
        } else {
            cls += ' eme-seat-price-' + (cell.p % 10);
            if (cell.d) {
                cls += ' eme-seat-unavailable';
            }
            if (cell.b) {
                cls += ' is-reserved';
            }
            btn.textContent = cell.l || letter(r) + c;
        }
        btn.className = cls;
    };

    const serialize = () => {
        const rows = dim(rowsInput);
        const cols = dim(colsInput);
        const seats = [];
        let count = 0;
        cells.forEach((cell, key) => {
            const [r, c] = key.split(':').map(Number);
            if (r <= rows && c <= cols) {
                seats.push({ r: r, c: c, l: cell.l, p: cell.p, d: cell.d });
                if (!cell.d) {
                    count++;
                }
            }
        });
        hidden.value = JSON.stringify({ rows: rows, cols: cols, seats: seats });
        countEl.textContent = count;
        warnEl.style.display = capacity > 0 && count !== capacity ? '' : 'none';
    };

    const build = () => {
        const rows = dim(rowsInput);
        const cols = dim(colsInput);
        gridEl.style.gridTemplateColumns = 'repeat(' + cols + ', 2.8em)';
        gridEl.textContent = '';
        const frag = document.createDocumentFragment();
        for (let r = 1; r <= rows; r++) {
            for (let c = 1; c <= cols; c++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.r = r;
                btn.dataset.c = c;
                showCell(btn);
                frag.appendChild(btn);
            }
        }
        gridEl.appendChild(frag);
        serialize();
    };

    gridEl.addEventListener('mousedown', (e) => {
        const btn = e.target.closest('.eme-seatlayout-cell');
        if (!btn) {
            return;
        }
        e.preventDefault();
        painting = true;
        dragged = false;
        touched = new Set();
        paintCell(btn);
    });
    gridEl.addEventListener('mouseover', (e) => {
        const btn = e.target.closest('.eme-seatlayout-cell');
        if (painting && btn) {
            dragged = true;
            paintCell(btn);
        }
    });
    document.addEventListener('mouseup', () => {
        if (painting) {
            painting = false;
            serialize();
        }
    });
    root.querySelectorAll('.eme-seatlayout-tool').forEach(btn => {
        btn.addEventListener('click', () => {
            tool = btn.dataset.tool;
            root.querySelectorAll('.eme-seatlayout-tool').forEach(b => b.classList.toggle('button-primary', b === btn));
        });
    });
    root.querySelector('.eme-seatlayout-tool').classList.add('button-primary');
    rowsInput.addEventListener('input', build);
    colsInput.addEventListener('input', build);
    const form = hidden.closest('form');
    if (form) {
        form.addEventListener('submit', serialize);
    }
    build();
}

document.addEventListener('DOMContentLoaded', function () {
    const EventsTableContainer = EME.$('#EventsTableContainer');
    let EventsTable;
    const RecurrencesTableContainer = EME.$('#RecurrencesTableContainer');
    let RecurrencesTable;

    function updateIntervalDescriptor() {
        EME.$$('.interval-desc').forEach(el => eme_toggle(el, false));
        
        // for specific months, we just hide and return
        if (EME.$('#recurrence-frequency')?.value === 'specific_months') {
            const intervalInput = EME.$('#recurrence-interval');
            const specificSpan = EME.$('span#specific_months_span');
            if (intervalInput) eme_toggle(intervalInput, false);
            if (specificSpan) eme_toggle(specificSpan, true);
            return;
        } else {
            const intervalInput = EME.$('#recurrence-interval');
            const specificSpan = EME.$('span#specific_months_span');
            if (intervalInput) eme_toggle(intervalInput, true);
            if (specificSpan) eme_toggle(specificSpan, false);
        }
        
        let number = '-plural';
        const intervalVal = EME.$('#recurrence-interval')?.value;
        if (intervalVal === '1' || intervalVal === '') {
            number = '-singular';
        }
        
        const frequency = EME.$('#recurrence-frequency')?.value;
        const descriptor = EME.$(`span#interval-${frequency}${number}`);
        if (descriptor) eme_toggle(descriptor, true);
    }

    function updateIntervalSelectors() {
        EME.$$('span.alternate-selector').forEach(el => eme_toggle(el, false));
        const frequency = EME.$('#recurrence-frequency')?.value;
        const selector = EME.$(`span#${frequency}-selector`);
        if (selector) eme_toggle(selector, true);
    }

    function updateShowHideRecurrence() {
        const recurrenceChecked = EME.$('#event-recurrence')?.checked;
        const patternEl = EME.$('#event_recurrence_pattern');
        const durationDiv = EME.$('#div_recurrence_event_duration');
        const recDateDiv = EME.$('#div_recurrence_date');
        const eventDateDiv = EME.$('#div_event_date');
        
        if (recurrenceChecked) {
            if (patternEl) {
                patternEl.style.opacity = '0';
                eme_toggle(patternEl, true);
                patternEl.style.transition = 'opacity 300ms';
                requestAnimationFrame(() => patternEl.style.opacity = '1');
            }
            if (durationDiv) eme_toggle(durationDiv, true);
            if (recDateDiv) eme_toggle(recDateDiv, true);
            if (eventDateDiv) eme_toggle(eventDateDiv, false);
        } else {
            if (patternEl) eme_toggle(patternEl, false);
            if (durationDiv) eme_toggle(durationDiv, false);
            if (recDateDiv) eme_toggle(recDateDiv, false);
            if (eventDateDiv) eme_toggle(eventDateDiv, true);
        }
    }

    function updateShowHideRecurrenceSpecificDays() {
        const frequency = EME.$('#recurrence-frequency')?.value;
        const intervalsDiv = EME.$('#recurrence-intervals');
        const endDateInput = EME.$('#recurrence_end_date');
        const explanationP = EME.$('p#recurrence-dates-explanation');
        const specificSpan = EME.$('span#recurrence-dates-explanation-specificdates');
        const startDateInput = EME.$('#recurrence_start_date');
        
        if (frequency === 'specific') {
            if (intervalsDiv) eme_toggle(intervalsDiv, false);
            if (endDateInput) eme_toggle(endDateInput, false);
            if (explanationP) eme_toggle(explanationP, false);
            if (specificSpan) eme_toggle(specificSpan, true);
            if (startDateInput) {
                startDateInput.setAttribute('required', 'true');
                if (startDateInput._fdatepicker) {
                    startDateInput._fdatepicker.setOption('multiple', true);
                }
            }
        } else {
            if (intervalsDiv) eme_toggle(intervalsDiv, true);
            if (endDateInput) eme_toggle(endDateInput, true);
            if (explanationP) eme_toggle(explanationP, true);
            if (specificSpan) eme_toggle(specificSpan, false);
            if (startDateInput) {
                startDateInput.removeAttribute('required');
                if (startDateInput._fdatepicker) {
                    startDateInput._fdatepicker.setOption('multiple', false);
                }
                // if the recurrence contained specific days before, clear those
                const submitInput = EME.$('[name=recurrence_start_date]');
                if (submitInput?.value.includes(',')) {
                    startDateInput._fdatepicker.clear();
                }
            }
        }
    }

    function updateShowHideRsvp() {
        const rsvpChecked = EME.$('#event_rsvp')?.checked;
        const elements = [
            EME.$('#rsvp-details'),
            EME.$('#div_event_rsvp'),
            EME.$('#div_dyndata'),
            EME.$('#div_event_dyndata_allfields'),
            EME.$('#div_event_payment_methods'),
            EME.$('#div_event_registration_form_format'),
            EME.$('#div_event_cancel_form_format'),
            EME.$('#div_event_registration_recorded_ok_html'),
            EME.$('#div_event_attendance_info')
        ];
        
        elements.forEach(el => {
            if (el) {
                if (rsvpChecked) {
                    el.style.opacity = '0';
                    eme_toggle(el, true);
                    el.style.transition = 'opacity 300ms';
                    requestAnimationFrame(() => el.style.opacity = '1');
                } else {
                    el.style.transition = 'opacity 300ms';
                    el.style.opacity = '0';
                    setTimeout(() => eme_toggle(el, false), 300);
                }
            }
        });
    }

    function updateShowHideTasks() {
        const tasksChecked = EME.$('#event_tasks')?.checked;
        const container = EME.$('#tab-tasks-container');
        const fieldset = EME.$('#eme_tasks_fieldset');
        if (container) {
            if (tasksChecked) {
                container.style.opacity = '0';
                eme_toggle(container, true);
                container.style.transition = 'opacity 300ms';
                requestAnimationFrame(() => container.style.opacity = '1');
                if (fieldset) fieldset.disabled = false;
            } else {
                if (fieldset) fieldset.disabled = true;
                container.style.transition = 'opacity 300ms';
                container.style.opacity = '0';
                setTimeout(() => eme_toggle(container, false), 300);
            }
        }
    }

    function updateShowHideTodos() {
        const todosChecked = EME.$('#event_todos')?.checked;
        const container = EME.$('#tab-todos-container');
        const fieldset = EME.$('#eme_todos_fieldset');
        if (container) {
            if (todosChecked) {
                container.style.opacity = '0';
                eme_toggle(container, true);
                container.style.transition = 'opacity 300ms';
                requestAnimationFrame(() => container.style.opacity = '1');
                if (fieldset) fieldset.disabled = false;
            } else {
                if (fieldset) fieldset.disabled = true;
                container.style.transition = 'opacity 300ms';
                container.style.opacity = '0';
                setTimeout(() => eme_toggle(container, false), 300);
            }
        }
    }

    function updateShowHideRsvpAutoApprove() {
        const approvalChecked = EME.$('#approval_required-checkbox')?.checked;
        const warningSpan = EME.$('span#span_approval_required_mail_warning');
        const settingsP = EME.$('#p_approve_settings');
        const pendingDetails = EME.$('#details_pending');
        const reminderDiv = EME.$('#div_event_registration_pending_reminder_email');
        
        if (approvalChecked) {
            if (warningSpan) {
                warningSpan.style.opacity = '0';
                eme_toggle(warningSpan, true);
                warningSpan.style.transition = 'opacity 300ms';
                requestAnimationFrame(() => warningSpan.style.opacity = '1');
            }
            if (settingsP) {
                settingsP.style.opacity = '0';
                eme_toggle(settingsP, true);
                settingsP.style.transition = 'opacity 300ms';
                requestAnimationFrame(() => settingsP.style.opacity = '1');
            }
            if (pendingDetails) eme_toggle(pendingDetails, true);
            if (reminderDiv) eme_toggle(reminderDiv, true);
        } else {
            if (warningSpan) eme_toggle(warningSpan, false);
            if (settingsP) {
                settingsP.style.transition = 'opacity 300ms';
                settingsP.style.opacity = '0';
                setTimeout(() => eme_toggle(settingsP, false), 300);
            }
            if (pendingDetails) eme_toggle(pendingDetails, false);
            if (reminderDiv) eme_toggle(reminderDiv, false);
        }
    }

    function updateShowHideRsvpRequireUserConfirmation() {
        const confirmChecked = EME.$('#eme_prop_require_user_confirmation')?.checked;
        const details = EME.$('#details_userconfirm');
        if (details) {
            eme_toggle(details, confirmChecked);
        }
    }

    function updateShowHideRsvpCancelDisabled() {
        const cancelDisabled = EME.$('#eme_prop_cancel_rsvp_disabled')?.checked;
        const cutoff = EME.$('#span_rsvp_cutoff');
        if (cutoff) {
            eme_toggle(cutoff, !cancelDisabled);
        }
    }

    function updateShowHideTime() {
        const allDayChecked = EME.$('#eme_prop_all_day')?.checked;
        const timeSelector = EME.$('#time-selector');
        if (timeSelector) {
            eme_toggle(timeSelector, !allDayChecked);
        }
    }

    function updateShowHideMultiPriceDescription() {
        const priceInput = EME.$('#price');
        if (priceInput) {
            const multiPriceRow = EME.$('#row_multiprice_desc');
            const priceRow = EME.$('#row_price_desc');
            
            if (priceInput.value.includes('||')) {
                if (multiPriceRow) eme_toggle(multiPriceRow, true);
                if (priceRow) eme_toggle(priceRow, false);
            } else {
                if (multiPriceRow) eme_toggle(multiPriceRow, false);
                if (priceRow) eme_toggle(priceRow, true);
            }
        }
    }

    function updateShowHideLocMaxCapWarning() {
        const capacityInput = EME.$('#eme_loc_prop_max_capacity');
        const warning = EME.$('#loc_max_cap_warning');
        if (capacityInput && warning) {
            const capacity = parseInt(capacityInput.value) || 0;
            eme_toggle(warning, capacity > 0);
        }
    }

    function eme_event_location_autocomplete() {
        const initialized = eme_initLocationAutocomplete({
            fetchFn: (formData, callback) => eme_postJSON(ajaxurl, formData, callback),
            nonceField: 'eme_admin_nonce',
            nonceValue: emeadmin.translate_adminnonce,
            nomatchText: emeadmin.translate_nomatchlocation,
            afterSelect: () => {
                if (typeof L !== 'undefined' && emeadmin.translate_map_is_active === "true") {
                    eme_displayAddress(0);
                }
            }
        });

        if (initialized) return;

        // no location name field, so handle the location select dropdown
        const locationSelect = EME.$('#location-select-id');
        if (locationSelect) {
            const selectFields = ['name', 'address1', 'address2', 'city', 'state', 'zip', 'country', 'latitude', 'longitude'];
            locationSelect.addEventListener('change', function() {
                const formData = new FormData();
                formData.append('eme_admin_nonce', emeadmin.translate_adminnonce);
                formData.append('id', this.value);
                formData.append('action', 'eme_autocomplete_locations');

                eme_postJSON(ajaxurl, formData, (item) => {
                    selectFields.forEach(key => {
                        eme_setFieldValue(EME.$(`input[name="location-select-${key}"]`), item[key]);
                    });

                    if (emeadmin.translate_map_is_active === 'true') {
                        loadMapLatLong(item.name, item.address1, item.address2, item.city, item.state, item.zip, item.country, item.latitude, item.longitude);
                        eme_scheduleBalloonRefresh();
                    }
                });
            });
        }
    }

    function applyDefaultOnFocusBlur() {
        EME.$$('input[data-default]').forEach(el => {
            const defaultValue = el.dataset.default.replace(/<br\s*\/?>/gi, '<br>');
            
            el.addEventListener('focus', function() {
                if (this.value.trim() === '') {
                    this.value = defaultValue;
                }
            });

            el.addEventListener('blur', function() {
                if (this.value.trim() === defaultValue) {
                    this.value = '';
                }
            });
        });

        // the next is only for tinymce, jodit has specific code for this
        if (emeadmin.translate_htmleditor === 'tinymce') {
            EME.$$('span[data-default]').forEach(span => {
                const defaultValue = span.dataset.default.replace(/<br\s*\/?>/gi, '<br>');
                const targetId = span.dataset.targetid;
                const target = EME.$(`#${targetId}`);

                if (target) {
                    target.addEventListener('focus', function() {
                        if (this.value.trim() === '') {
                            this.value = defaultValue;
                        }
                    });

                    target.addEventListener('blur', function() {
                        if (this.value.trim() === defaultValue) {
                            this.value = '';
                        }
                    });
                }
            });
        }
    }

    function validateEventForm() {
        const recurrenceChecked = EME.$('#event-recurrence')?.checked;
        const startDate = EME.$('#recurrence_start_date')?.value;
        const endDate = EME.$('#recurrence_end_date')?.value;
        const endDateField = EME.$('#recurrence_end_date');
        
        if (recurrenceChecked && startDate === endDate) {
            alert(emeadmin.translate_startenddate_identical || 'Start and end dates cannot be identical');
            if (endDateField) endDateField.style.border = '2px solid red';
            return false;
        } else {
            if (endDateField) endDateField.style.border = '1px solid #DFDFDF';
        }

        return true;
    }

    function changeEventAdminPageTitle() {
        const eventNameInput = EME.$('input[name=event_name]');
        if (!eventNameInput) return;
        const eventName = eventNameInput.value;
        document.title = eventName
            ? emeadmin.translate_editeventstring + ' ' + eventName
            : emeadmin.translate_insertnewevent;
    }

    // Initialize date pickers
    if (EME.$('#event_start_date')) {
        new FDatepicker('#event_start_date',{
            format: emeadmin.translate_fdateformat,
            firstDayOfWeek: parseInt(emeadmin.translate_firstDayOfWeek),
            onSelect: function(formattedDate, date, inst) {
                if (!date) {
                    return;
                }
                const endDatePicker = EME.$('#event_end_date');
                if (endDatePicker && endDatePicker._fdatepicker) {
                    const endDate = endDatePicker._fdatepicker.selectedDate;
                    if (endDate) {
                        if (endDate.getTime() < date.getTime()) {
                            endDatePicker._fdatepicker.setDate(date);
                        }
                    }
                }
            }
        });
    }

    if (EME.$('#event_end_date')) {
        new FDatepicker('#event_end_date',{
            format: emeadmin.translate_fdateformat,
            firstDayOfWeek: parseInt(emeadmin.translate_firstDayOfWeek),
            onSelect: function(formattedDate, date, inst) {
                if (!date) {
                    return;
                }
                const startDatePicker = EME.$('#event_start_date');
                if (startDatePicker && startDatePicker._fdatepicker) {
                    const startDate = startDatePicker._fdatepicker.selectedDate;
                    if (startDate) {
                        if (startDate.getTime() > date.getTime()) {
                            startDatePicker._fdatepicker.setDate(date);
                        }
                    }
                }
            }
        });
    }

    if (EME.$('#recurrence_start_date')) {
        new FDatepicker('#recurrence_start_date',{
            format: emeadmin.translate_fdateformat,
            firstDayOfWeek: parseInt(emeadmin.translate_firstDayOfWeek)
        });
    }

    if (EME.$('#recurrence_end_date')) {
        new FDatepicker('#recurrence_end_date',{
            format: emeadmin.translate_fdateformat,
            firstDayOfWeek: parseInt(emeadmin.translate_firstDayOfWeek),
            onSelect: function(formattedDate, date, inst) {
                if (!date) {
                    return;
                }
                if (!Array.isArray(date)) {
                    const startDatePicker = EME.$('#recurrence_start_date');
                    if (startDatePicker && startDatePicker._fdatepicker) {
                        const startDate = startDatePicker._fdatepicker.selectedDate;
                        if (startDate) {
                            if (startDate.getTime() > date.getTime()) {
                                startDatePicker._fdatepicker.setDate(date);
                            }
                        }
                    }
                }
            }
        });
    }

    // Bind event listeners
    const eventRecurrence = EME.$('#event-recurrence');
    if (eventRecurrence) eventRecurrence.addEventListener('change', updateShowHideRecurrence);
    
    const eventTasks = EME.$('#event_tasks');
    if (eventTasks) eventTasks.addEventListener('change', updateShowHideTasks);
    
    const eventTodos = EME.$('#event_todos');
    if (eventTodos) eventTodos.addEventListener('change', updateShowHideTodos);
    
    const eventRsvp = EME.$('#event_rsvp');
    if (eventRsvp) eventRsvp.addEventListener('change', updateShowHideRsvp);
    
    const allDay = EME.$('#eme_prop_all_day');
    if (allDay) allDay.addEventListener('change', updateShowHideTime);
    
    const price = EME.$('#price');
    if (price) price.addEventListener('change', updateShowHideMultiPriceDescription);
    
    const maxCapacity = EME.$('#eme_loc_prop_max_capacity');
    if (maxCapacity) maxCapacity.addEventListener('change', updateShowHideLocMaxCapWarning);
    
    const approvalRequired = EME.$('#approval_required-checkbox');
    if (approvalRequired) approvalRequired.addEventListener('change', updateShowHideRsvpAutoApprove);
    
    const userConfirmation = EME.$('#eme_prop_require_user_confirmation');
    if (userConfirmation) userConfirmation.addEventListener('change', updateShowHideRsvpRequireUserConfirmation);

    const cancelDisabled = EME.$('#eme_prop_cancel_rsvp_disabled');
    if (cancelDisabled) cancelDisabled.addEventListener('change', updateShowHideRsvpCancelDisabled);

    // Recurrence elements
    const recurrenceInterval = EME.$('#recurrence-interval');
    if (recurrenceInterval) recurrenceInterval.addEventListener('keyup', updateIntervalDescriptor);
    
    const recurrenceFrequency = EME.$('#recurrence-frequency');
    if (recurrenceFrequency) {
        recurrenceFrequency.addEventListener('change', updateIntervalDescriptor);
        recurrenceFrequency.addEventListener('change', updateIntervalSelectors);
        recurrenceFrequency.addEventListener('change', updateShowHideRecurrenceSpecificDays);
    }

    // Image handling
    const imageButton = EME.$('#event_image_button');
    const removeImageBtn = EME.$('#event_remove_image_button');
    const imageUrl = EME.$('#event_image_url');
    const imageExample = EME.$('#eme_event_image_example');
    const imageId = EME.$('#event_image_id');
    if (removeImageBtn) {
        removeImageBtn.addEventListener('click', (e) => {
            e.preventDefault();
            
            if (imageUrl) imageUrl.value = '';
            if (imageId) imageId.value = '';
            if (imageExample) {
                imageExample.src = '';
                eme_toggle(imageExample, false);
            }
            if (imageButton) eme_toggle(imageButton, true);
            eme_toggle(removeImageBtn, false);
        });
    }

    if (imageButton) {
        imageButton.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.wp && window.wp.media) {
                const customUploader = window.wp.media({
                    title: emeadmin.translate_selectfeaturedimg || 'Select Featured Image',
                    button: { text: emeadmin.translate_setfeaturedimg || 'Set Featured Image' },
                    library: { type: 'image' },
                    multiple: false
                }).on('select', function() {
                    const selection = customUploader.state().get('selection');
                    selection.map(function(attach) {
                        const attachment = attach.toJSON();
                        
                        if (imageUrl) imageUrl.value = attachment.url;
                        if (imageId) imageId.value = attachment.id;
                        if (imageExample) {
                            imageExample.src = attachment.url;
                            eme_toggle(imageExample, true);
                        }
                        eme_toggle(imageButton, false);
                        if (removeBtn) eme_toggle(removeImageBtn, true);
                    });
                }).open();
            }
        });
    }

    if (imageUrl) {
        if (imageUrl.value !== '') {
            if (imageButton) eme_toggle(imageButton, false);
            if (removeImageBtn) eme_toggle(removeImageBtn, true);
            if (imageExample) eme_toggle(imageExample, true);
        } else {
            if (imageButton) eme_toggle(imageButton, true);
            if (removeImageBtn) eme_toggle(removeImageBtn, false);
            if (imageExample) eme_toggle(imageExample, false);
        }
    }

    initSnapSelectRemote('#event_author.eme_snapselect_wpuser_class', {
        data: {
            action: 'eme_wpuser_snapselect',
            eme_admin_nonce: emeadmin.translate_adminnonce,
        }
    });
    initSnapSelectRemote('#event_contactperson_id.eme_snapselect_wpuser_class', {
        placeholder: emeadmin.translate_selectcontact,
        showClearButton: true,
        data: {
            action: 'eme_wpuser_snapselect',
            eme_admin_nonce: emeadmin.translate_adminnonce
        }
    });

    // --- Initialize Events Table ---
    if (EventsTableContainer) {
        let eventFields = {
            event_id: {
                key: true,
                title: emeadmin.translate_id,
                width: '1%',
                columnResizable: false,
                visibility: 'hidden'
            },
            event_name: {
                title: emeadmin.translate_name,
                visibility: 'fixed'
            },
            event_status: {
                title: emeadmin.translate_status,
                width: '5%'
            },
            copy: {
                title: emeadmin.translate_copy,
                sorting: false,
                width: '2%',
                columnResizable: false,
                listClass: 'eme-ftable-center',
            },
            rsvp: {
                title: emeadmin.translate_rsvp,
                sorting: false,
                width: '2%',
                columnResizable: false,
                listClass: 'eme-ftable-center'
            },
            eventprice: {
                title: emeadmin.translate_eventprice,
                sorting: false
            },
            location_name: {
                title: emeadmin.translate_location
            },
            event_start: {
                title: emeadmin.translate_eventstart,
                width: '5%'
            },
            creation_date: {
                title: emeadmin.translate_created_on,
                visibility: 'hidden',
                width: '5%'
            },
            modif_date: {
                title: emeadmin.translate_modified_on,
                visibility: 'hidden',
                width: '5%'
            },
            recinfo: {
                title: emeadmin.translate_recinfo,
                sorting: false
            }
        };

        // Add extra fields
        const extraFieldsAttr = EventsTableContainer.dataset.extrafields;
        const extraFieldNamesAttr = EventsTableContainer.dataset.extrafieldnames;
        const extraFieldSearchableAttr = EventsTableContainer.dataset.extrafieldsearchable;
        if (extraFieldsAttr && extraFieldNamesAttr) {
            const extraFields = extraFieldsAttr.split(',');
            const extraNames = extraFieldNamesAttr.split(',');
            const extraSearches = extraFieldSearchableAttr.split(',');
            extraFields.forEach((value, index) => {
                if (value == 'SEPARATOR') {
                    let fieldindex = 'SEPARATOR_'+index;
                    eventFields[fieldindex] = { title: extraNames[index], sorting: false, visibility: 'separator' };
                } else {
                    let fieldindex = 'FIELD_'+value;
                    eventFields[fieldindex] = { title: extraNames[index], sorting: extraSearches[index]=='1', visibility: 'hidden' };
                }
            });
        }

        EventsTable = new FTable('#EventsTableContainer', {
            title: emeadmin.translate_events,
            paging: true,
            sorting: true,
            sortingResetButton: true,
            multiSorting: true,
            defaultSorting: 'event_start ASC, event_name ASC',
            selecting: true,
            multiselect: true,
            selectingCheckboxes: true,
            csvExport: true,
            printTable: true,
            actions: { listAction: ajaxurl },
            listQueryParams: () => ({
                action: 'eme_events_list',
                eme_admin_nonce: emeadmin.translate_adminnonce,
                lang: emeadmin.translate_locale,
                trash: '',
                scope: EME.$('#events_scope')?.value || '',
                status: EME.$('#events_status')?.value || '',
                category: EME.$('#events_category')?.value || '',
                search_name: EME.$('#events_search_name')?.value || '',
                search_location: EME.$('#events_search_location')?.value || '',
                search_start_date: EME.$('[name=events_search_start_date]')?.value || '',
                search_end_date: EME.$('[name=events_search_end_date]')?.value || '',
                ...(() => {
                    const cf = eme_get_customfieldfilter_values('eme_cf_filters');
                    return {
                        search_customfieldids: cf.fieldids,
                        search_customfieldvalues: cf.values,
                        search_customfieldexact: cf.exacts
                    };
                })(),
                used_field_id: $_GET['used_field_id'] || ''
            }),
            fields: eventFields,
            bulkActions: {
                select: '#eme_admin_action_events',
                button: '#EventsActionsButton',
                idField: 'event_id',
                action: ajaxurl,
                confirmActions: ['trashEvents', 'deleteEvents'],
                confirmTitle: emeadmin.translate_confirmdelete,
                confirmMessage: emeadmin.translate_areyousuretodeleteselected,
                visibleWhen: {
                    'span#events_span_sendtrashmails': ['trashEvents'],
                    'span#events_span_addtocategory': ['addCategory']
                },
                extraData: () => ({
                    action: 'eme_manage_events',
                    lang: emeadmin.translate_locale,
                    send_trashmails: EME.$('#events_send_trashmails')?.value || 'no',
                    addtocategory: EME.$('#events_addtocategory')?.value || '',
                    eme_admin_nonce: emeadmin.translate_adminnonce
                })
            },
            bulkActionComplete: ({ data }) => {
                eme_show_ftable_bulk_result(EventsTable, data);
            },
            bulkActionError: ({ data }) => {
                EventsTable.showError(emeadmin.translate_problem);
            }
        });

        // Don't auto-load: the active tab handler will trigger the load
    }

    // --- Initialize Recurrences Table ---
    if (RecurrencesTableContainer) {
        RecurrencesTable = new FTable('#RecurrencesTableContainer', {
            title: emeadmin.translate_recurrences,
            paging: true,
            sorting: true,
            sortingResetButton: true,
            multiSorting: true,
            defaultSorting: 'event_name ASC',
            selecting: true,
            multiselect: true,
            selectingCheckboxes: true,
            actions: { listAction: ajaxurl },
            listQueryParams: () => ({
                action: 'eme_recurrences_list',
                eme_admin_nonce: emeadmin.translate_adminnonce,
                lang: emeadmin.translate_locale,
                scope: EME.$('#recurrences_scope')?.value || '',
                search_name: EME.$('#recurrences_search_name')?.value || '',
                search_start_date: EME.$('[name=recurrences_search_start_date]')?.value || '',
                search_end_date: EME.$('[name=recurrences_search_end_date]')?.value || ''
            }),
            fields: {
                recurrence_id: {
                    key: true,
                    title: emeadmin.translate_id,
                    width: '1%',
                    columnResizable: false
                },
                event_name: {
                    title: emeadmin.translate_name,
                    sorting: false,
                    visibility: 'fixed'
                },
                event_status: {
                    title: emeadmin.translate_status,
                    sorting: false,
                    width: '5%'
                },
                copy: {
                    title: emeadmin.translate_copy,
                    sorting: false,
                    width: '2%',
                    listClass: 'eme-ftable-center'
                },
                eventprice: {
                    title: emeadmin.translate_eventprice,
                    sorting: false
                },
                location_name: {
                    title: emeadmin.translate_location,
                    sorting: false,
                },
                creation_date: {
                    title: emeadmin.translate_created_on,
                    visibility: 'hidden',
                    width: '5%'
                },
                modif_date: {
                    title: emeadmin.translate_modified_on,
                    visibility: 'hidden',
                    width: '5%'
                },
                recinfo: {
                    title: emeadmin.translate_recinfo,
                    sorting: false
                },
                rec_singledur: {
                    title: emeadmin.translate_rec_singledur,
                    sorting: false
                }
            },
            bulkActions: {
                select: '#eme_admin_action_recurrences',
                button: '#RecurrencesActionsButton',
                idField: 'recurrence_id',
                action: ajaxurl,
                confirmActions: ['deleteRecurrences'],
                confirmTitle: emeadmin.translate_confirmdelete,
                confirmMessage: emeadmin.translate_areyousuretodeleteselected,
                visibleWhen: {
                    'span#recurrences_span_extendrecurrences': ['extendRecurrences']
                },
                extraData: () => ({
                    action: 'eme_manage_recurrences',
                    lang: emeadmin.translate_locale,
                    rec_new_start_date: EME.$('#rec_new_start_date')?.value || '',
                    rec_new_end_date: EME.$('#rec_new_end_date')?.value || '',
                    eme_admin_nonce: emeadmin.translate_adminnonce
                })
            },
            bulkActionComplete: ({ data }) => {
                eme_show_ftable_bulk_result(RecurrencesTable, data);
            },
            bulkActionError: ({ data }) => {
                RecurrencesTable.showError(emeadmin.translate_problem);
            }
        });

        // Don't auto-load: the active tab handler will trigger the load
    }

    // --- Initialize Trash Table ---
    const TrashTableContainer = EME.$('#TrashTableContainer');
    let TrashTable;
    if (TrashTableContainer) {
        const trashFields = {
            event_id: {
                key: true,
                title: emeadmin.translate_id,
                width: '1%',
                columnResizable: false,
                visibility: 'hidden'
            },
            event_name: {
                title: emeadmin.translate_name,
                visibility: 'fixed'
            },
            event_status: {
                title: emeadmin.translate_status,
                width: '5%'
            },
            location_name: {
                title: emeadmin.translate_location
            },
            event_start: {
                title: emeadmin.translate_eventstart,
                width: '5%'
            },
            recinfo: {
                title: emeadmin.translate_recinfo,
                sorting: false
            }
        };

        TrashTable = new FTable('#TrashTableContainer', {
            title: emeadmin.translate_events,
            paging: true,
            sorting: true,
            sortingResetButton: true,
            multiSorting: true,
            defaultSorting: 'event_start ASC, event_name ASC',
            selecting: true,
            multiselect: true,
            selectingCheckboxes: true,
            csvExport: true,
            printTable: true,
            actions: { listAction: ajaxurl },
            listQueryParams: () => ({
                action: 'eme_events_list',
                eme_admin_nonce: emeadmin.translate_adminnonce,
                lang: emeadmin.translate_locale,
                trash: '1',
                scope: EME.$('#trash_scope')?.value || '',
                status: '',
                category: '',
                search_name: EME.$('#trash_search_name')?.value || '',
                search_location: '',
                search_start_date: EME.$('[name=trash_search_start_date]')?.value || '',
                search_end_date: EME.$('[name=trash_search_end_date]')?.value || '',
                search_customfieldids: [],
                search_customfieldvalues: [],
                search_customfieldexact: [],
                used_field_id: $_GET['used_field_id'] || ''
            }),
            fields: trashFields,
            bulkActions: {
                select: '#eme_admin_action_trash',
                button: '#TrashActionsButton',
                idField: 'event_id',
                action: ajaxurl,
                confirmActions: ['deleteEvents'],
                confirmTitle: emeadmin.translate_confirmdelete,
                confirmMessage: emeadmin.translate_areyousuretodeleteselected,
                extraData: () => ({
                    action: 'eme_manage_events',
                    lang: emeadmin.translate_locale,
                    eme_admin_nonce: emeadmin.translate_adminnonce
                })
            },
            bulkActionComplete: ({ data }) => {
                eme_show_ftable_bulk_result(TrashTable, data);
            },
            bulkActionError: ({ data }) => {
                TrashTable.showError(emeadmin.translate_problem);
            }
        });

        // Don't auto-load: the active tab handler will trigger the load
    }

    // --- Reload Buttons ---
    EME.$('#EventsLoadRecordsButton')?.addEventListener('click', e => {
        e.preventDefault();
        EventsTable.load();
    });

    EME.$('#RecurrencesLoadRecordsButton')?.addEventListener('click', e => {
        e.preventDefault();
        RecurrencesTable.load();
    });

    EME.$('#TrashLoadRecordsButton')?.addEventListener('click', e => {
        e.preventDefault();
        TrashTable.load();
    });

    EME.$('#eventForm')?.addEventListener('submit', function(event) {
        const form = this.form;
        // Manually trigger HTML5 validation
        if (!form.checkValidity()) {
            event.preventDefault(); // Stop submission

            // Find the first invalid field
            const invalidField = form.querySelector(':invalid');
            if (invalidField) {
                eme_scrollToInvalidInput(invalidField); // this switches to the correct tab
            }
            return;
        }
    });

    // calc RSVP cutoff date
    const rsvpstartinputs = [
        'eme_prop_rsvp_start_target',
        'eme_prop_rsvp_start_number_days',
        'eme_prop_rsvp_start_number_hours'
    ];
    rsvpstartinputs.forEach(selector => {
        const el = document.getElementById(selector);
        if (el) {
            el.addEventListener('input', calculateRsvpStart);
        }
    });
    const rsvpendinputs = [
        'eme_prop_rsvp_end_target',
        'eme_prop_rsvp_end_number_days',
        'eme_prop_rsvp_end_number_hours'
    ];
    rsvpendinputs.forEach(selector => {
        const el = document.getElementById(selector);
        if (el) {
            el.addEventListener('input', calculateRsvpEnd);
        }
    });
    const rsvpcutoffinputs = [
        'eme_prop_cancel_rsvp_days'
    ];
    rsvpcutoffinputs.forEach(selector => {
        const el = document.getElementById(selector);
        if (el) {
            el.addEventListener('input', calculateRsvpCutoffDisplay);
        }
    });
    const rsvpstartendinputs = [
        'event_start_date',
        'event_end_date',
        'event_start_time',
        'event_end_time',
    ];
    rsvpstartendinputs.forEach(selector => {
        const el = EME.$('[name='+selector+']');
        if (el) {
            el.addEventListener('change', () => {
                calculateRsvpStart();
                calculateRsvpEnd();
                calculateRsvpCutoffDisplay();
            });
        }
    });

    setTimeout(() => {
        // Hide recurrence date div initially
        const recDateDiv = EME.$('#div_recurrence_date');
        if (recDateDiv) eme_toggle(recDateDiv, false);

        // Apply default focus/blur behavior
        applyDefaultOnFocusBlur();

        eme_event_location_autocomplete();

        // Initialize all show/hide functions
        updateShowHideRecurrence();
        updateShowHideRsvp();
        updateShowHideTasks();
        updateShowHideTodos();
        updateShowHideRsvpAutoApprove();
        updateShowHideRsvpRequireUserConfirmation();
        updateShowHideRsvpCancelDisabled();
        updateShowHideTime();
        updateShowHideMultiPriceDescription();
        updateShowHideLocMaxCapWarning();
        eme_init_seatlayout_editor();
        calculateRsvpStart();
        calculateRsvpEnd();

        if (EME.$('#recurrence-frequency')) {
            updateIntervalDescriptor();
            updateIntervalSelectors();
            updateShowHideRecurrenceSpecificDays();
        }

        // Event name title update
        const eventNameInput = EME.$('input[name=event_name]');
        if (eventNameInput) {
            changeEventAdminPageTitle();
            eventNameInput.addEventListener('keyup', changeEventAdminPageTitle);
        }

    }, 100);
});
