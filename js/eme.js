// namespace EME variables
if (typeof window.EME === 'undefined') {
    window.EME = {
        $: (selector, context = document) => context.querySelector(selector),
        $$: (selector, context = document) => Array.from(context.querySelectorAll(selector))
    };
}

function eme_debounce(func, wait = 300) {
    let timeout;
    return function(...args) {
        const context = this;
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(context, args), wait);
    };
}

// Flattens a wp_send_json_success/error reply ({success, data}) into the
// {Result, Message, ...} shape, the same way ftable does for its own requests.
// Anything else (WARNING replies, plain arrays) is returned untouched.
function eme_normalize_response(res) {
    if (typeof res?.success !== 'boolean' || 'Result' in res) return res;
    const data = res.data && typeof res.data === 'object' && !Array.isArray(res.data) ? res.data : {};
    if (typeof res.data === 'string') data.Message = res.data;
    return { ...data, success: res.success, data: res.data, Result: res.success ? 'OK' : 'ERROR' };
}

function eme_getValue(element) {
    if (!element) return null;
    if (!element.multiple) return element.value;
    return Array.from(element.selectedOptions).map(option => option.value);
}

function eme_getQueryParams(qs) {
    qs = qs.split('+').join(' ');
    let params = {}, tokens, re = /[?&]?([^=]+)=([^&]*)/g;
    while ((tokens = re.exec(qs))) {
        params[decodeURIComponent(tokens[1])] = decodeURIComponent(tokens[2]);
    }
    return params;
}
const $_GET = eme_getQueryParams(document.location.search);

function eme_isFalsey(paramValue) {
    return paramValue === undefined || paramValue === null || paramValue === '0' || paramValue === '';
}

function eme_toggle(el, show) {
    if (el) el.classList.toggle('eme-hidden', !show);
    //if (el) el.style.display = show ? '' : 'none';
}

// --- generic, type aware form field helpers ---
// setting field.value is wrong for checkboxes/radios (they use checked) and for
// multi selects, so all EME code that fills or empties fields goes through here
const EME_CHECKABLE_TYPES = ['checkbox', 'radio'];

function eme_isCheckable(field) {
    return !!field && EME_CHECKABLE_TYPES.includes(field.type);
}

function eme_setFieldValue(field, value) {
    if (!field) return;
    if (eme_isCheckable(field)) {
        field.checked = (value === true || value === 1 || value === '1' || value === 'true');
    } else if (field.multiple && field.options) {
        const values = (Array.isArray(value) ? value : [value])
            .map(v => (v === undefined || v === null) ? '' : String(v));
        Array.from(field.options).forEach(option => {
            option.selected = values.includes(option.value);
        });
    } else {
        field.value = (value === undefined || value === null) ? '' : String(value);
    }
    eme_updateClearableIcon(field);
}

function eme_clearFieldValue(field) {
    eme_setFieldValue(field, '');
}

// --- clearable inputs, showing an x to empty them ---
// data-clearable marks the field. Its value picks the look: 'icon' only adds the x, the
// default also gets the border and padding of .clearable
function eme_clearableClassFor(field) {
    if (!field || !field.classList) return null;
    if (field.classList.contains('clearable')) return 'clearable';
    if (field.classList.contains('eme-clearable')) return 'eme-clearable';
    if (!field.dataset || !field.dataset.clearable) return null;
    return field.dataset.clearable === 'icon' ? 'eme-clearable' : 'clearable';
}

function eme_isClearableField(field) {
    return !!eme_clearableClassFor(field);
}

// filling a field from code (an autocomplete result for instance) fires no input event,
// so the x has to be updated there too, else a locked field has no way to be emptied
function eme_updateClearableIcon(field) {
    const clearableClass = eme_clearableClassFor(field);
    if (!clearableClass) return;
    field.classList.toggle('x', !!field.value);
}

function eme_initClearableInputs() {
    EME.$$('[data-clearable]').forEach(field => {
        const clearableClass = eme_clearableClassFor(field);
        if (clearableClass) field.classList.add(clearableClass);
        eme_updateClearableIcon(field);
    });
}

// The x only reacts after a mousemove over it, but a locked field can not be focused and a
// touch has no mousemove at all, so also accept a click that lands on the icon itself.
function eme_clearableHit(field, clientX) {
    if (!field || !eme_hasClass(field, 'x') || !field.value) return false;
    if (eme_hasClass(field, 'onX')) return true;
    if (typeof clientX !== 'number' || clientX === 0) return false;
    const rect = field.getBoundingClientRect();
    return field.offsetWidth - 18 < clientX - rect.left;
}

// emptying the field fires change, so whatever listens to that can clean up (all the other
// location fields for the location name for instance)
function eme_clearFieldByIcon(field) {
    if (!field || !field.value) return;
    field.value = '';
    eme_updateClearableIcon(field);
    eme_removeClass(field, 'onX');
    field.dispatchEvent(new Event('change'));
}

// Lock a field so the user can't change it, while the value is still submitted.
// readOnly does nothing on checkboxes and selects, and disabled would drop the
// value on submit, so checkables stay enabled and we just block the interaction
function eme_lockField(field, locked = true) {
    if (!field) return;
    field.classList.toggle('eme-readonly', !!locked);
    if (eme_isCheckable(field)) {
        field.classList.toggle('eme-locked', !!locked);
        if (locked && !field._emeLockGuard) {
            field._emeLockGuard = (e) => {
                e.preventDefault();
                e.stopPropagation();
            };
            field.addEventListener('click', field._emeLockGuard);
            field.addEventListener('keydown', field._emeLockGuard);
        } else if (!locked && field._emeLockGuard) {
            field.removeEventListener('click', field._emeLockGuard);
            field.removeEventListener('keydown', field._emeLockGuard);
            delete field._emeLockGuard;
        }
    } else {
        field.readOnly = !!locked;
    }
}

// the same, but for a list of element ids
function eme_lockFields(ids, locked = true) {
    ids.forEach(id => eme_lockField(EME.$('#' + id), locked));
}

function eme_clearFields(ids) {
    ids.forEach(id => eme_clearFieldValue(EME.$('#' + id)));
}

function eme_fillFields(map) {
    Object.entries(map).forEach(([id, value]) => eme_setFieldValue(EME.$('#' + id), value));
}

// --- location fields ---
// map of the location field element id => the key as returned by the
// eme_autocomplete_locations ajax call. Elements that are not present in the
// current form (a frontend form has no location properties for instance) are skipped
// these live on the EME object and not in a const, so every file can reach them
EME.locationFields = {
    location_id: 'location_id',
    location_name: 'name',
    location_address1: 'address1',
    location_address2: 'address2',
    location_city: 'city',
    location_state: 'state',
    location_zip: 'zip',
    location_country: 'country',
    location_latitude: 'latitude',
    location_longitude: 'longitude',
    location_url: 'location_url',
    eme_loc_prop_map_icon: 'map_icon',
    eme_loc_prop_max_capacity: 'max_capacity',
    eme_loc_prop_online_only: 'online_only'
};
EME.locationFieldIds = Object.keys(EME.locationFields);
// the plain address parts, changing one of them asks the map to geocode again
EME.locationAddressFields = [
    'location_address1', 'location_address2', 'location_city', 'location_state',
    'location_zip', 'location_country'
];
EME.locationCoordinateFields = ['location_latitude', 'location_longitude'];
// for an online-only location these make no sense and the map is not shown
EME.locationNoGeoFields = [
    ...EME.locationAddressFields,
    ...EME.locationCoordinateFields,
    'eme_loc_prop_map_icon'
];
// typing or a browser autofill burst should end in one geocode request, not one per keystroke
EME.locationGeocodeDelay = 500;

function eme_fillLocationFields(item) {
    eme_fillFields(Object.fromEntries(
        Object.entries(EME.locationFields).map(([id, key]) => [id, item[key]])
    ));
}

function eme_clearLocationFields() {
    eme_clearFields(EME.locationFieldIds);
}

function eme_lockLocationFields(locked) {
    eme_lockFields(EME.locationFieldIds, locked);
}

// Single place that decides which location fields are locked, so every caller
// agrees. lockExisting is for the event form, where the fields of an existing
// location are locked once one is picked; the location form itself keeps them
// editable, there only the online-only rule applies
function eme_updateLocationFieldState(opts = {}) {
    const lockExisting = !!opts.lockExisting;
    const idField = EME.$('#location_id');
    const onlineField = EME.$('#eme_loc_prop_online_only');
    const overrideField = EME.$('#eme_loc_prop_override_loc');
    const hasLocation = !!(idField && idField.value && idField.value !== '0');
    const onlineOnly = !!(onlineField && onlineField.checked);
    const overrideLoc = !!(overrideField && overrideField.checked);

    EME.locationFieldIds.forEach(id => {
        // an online-only location has no address and no coordinates
        const onlineLocked = onlineOnly && EME.locationNoGeoFields.includes(id);
        const pickedLocked = lockExisting && hasLocation;
        // the override coordinates checkbox wins from the lock of a picked
        // location, but not from the online-only one
        const overrideWins = lockExisting && overrideLoc && !onlineLocked && EME.locationCoordinateFields.includes(id);
        eme_lockField(EME.$('#' + id), (pickedLocked || onlineLocked) && !overrideWins);
    });

    return { hasLocation, onlineOnly, overrideLoc };
}

function eme_createSuggestion(title, details = '') {
    const el = document.createElement('div');
    el.className = 'eme-autocomplete-suggestion';
    const strong = document.createElement('strong');
    strong.textContent = title;
    el.appendChild(strong);
    if (details) {
        const small = document.createElement('small');
        small.textContent = details;
        el.append(document.createElement('br'), small);
    }
    return el;
}

// Autocomplete on the location name field, used by the admin event form and the
// frontend submission form. Only present if the form has a location name field,
// the admin event form can have a location dropdown instead
function eme_initLocationAutocomplete(opts = {}) {
    const input = EME.$('input#location_name');
    if (!input) return false;

    const fetchFn = opts.fetchFn || ((formData, callback) => fetch(opts.url, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(callback)
        .catch(() => console.warn('Location autocomplete request failed')));

    const removeSuggestions = () => EME.$$('.eme-autocomplete-suggestions').forEach(el => el.remove());

    let timeout;
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.eme-autocomplete-suggestions') && !e.target.closest('input#location_name')) {
            removeSuggestions();
        }
    });

    input.addEventListener('input', () => {
        clearTimeout(timeout);
        removeSuggestions();

        if (input.value.length < 2) return;
        timeout = setTimeout(() => {
            const formData = new FormData();
            if (opts.nonceField) formData.append(opts.nonceField, opts.nonceValue);
            formData.append('name', input.value);
            formData.append('action', 'eme_autocomplete_locations');

            fetchFn(formData, (data) => {
                if (!data) return;
                const suggestions = document.createElement('div');
                suggestions.className = 'eme-autocomplete-suggestions';

                if (!data.length) {
                    suggestions.appendChild(eme_createSuggestion(opts.nomatchText || ''));
                }

                data.forEach(item => {
                    const suggestion = eme_createSuggestion(item.name, `${item.address1} - ${item.city}`);
                    suggestion.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        eme_fillLocationFields(item);
                        eme_updateLocationFieldState({ lockExisting: true });
                        removeSuggestions();
                        if (typeof opts.afterSelect === 'function') opts.afterSelect(item);
                    });
                    suggestions.appendChild(suggestion);
                });

                removeSuggestions();
                input.insertAdjacentElement('afterend', suggestions);
            });
        }, 500);
    });

    input.addEventListener('change', () => {
        if (input.value === '') {
            eme_clearLocationFields();
            eme_updateLocationFieldState({ lockExisting: true });
            removeSuggestions();
            if (typeof opts.afterClear === 'function') opts.afterClear();
        }
    });

    eme_updateLocationFieldState({ lockExisting: true });

    // a prefilled name (a frontend form for an existing event) shows the suggestions
    if (opts.prefillSuggestions && input.value.length >= 2) {
        input.dispatchEvent(new Event('input'));
    }
    return true;
}

function initSnapSelect(selector, options = {}) {
    // Convert selector to elements array
    const elements = typeof selector === 'string'
        ? EME.$$(selector)
        : [selector];

    if (!elements.length) return [];

    return Array.from(elements).map(el => {
        // Guard: skip if already initialised
        if (el.snapselectInstance) return el.snapselectInstance;

        if (!el.id) {
            el.id = 'snap-select-' + Math.random().toString(36).slice(2, 11);
        }

        const config = {
            placeholder:    options.placeholder    || undefined,
            defaultText:    options.defaultText    || emebasic.translate_optionselect,
            liveSearch:     options.liveSearch     !== undefined ? options.liveSearch     : el.multiple ? true : undefined,
            closeOnSelect:  options.closeOnSelect  !== undefined ? options.closeOnSelect  : undefined,
            showClearButton:     options.showClearButton     !== undefined ? options.showClearButton     : undefined,
        };

        const instance = new SnapSelectClass(el, config);
        el.snapselectInstance = instance;
        return instance;
    });
}

function initSnapSelectRemote(selector, options = {}) {
    // Convert selector to elements array
    const elements = typeof selector === 'string'
        ? EME.$$(selector)
        : [selector];

    if (!elements.length) return [];

    return Array.from(elements).map(el => {
        // Guard: skip if already initialised
        if (el.snapselectInstance) return el.snapselectInstance;

        if (!el.id) {
            el.id = 'snap-select-' + Math.random().toString(36).slice(2, 11);
        }

        const pagesize = options.pagesize || 30;
        // Build the ajax.url function, incorporating any extra data
        const config = {
            placeholder:    options.placeholder    || undefined,
            defaultText:    options.defaultText    || emebasic.translate_optionselect,
            closeOnSelect:  !el.multiple,
            showClearButton:     options.showClearButton !== undefined ? options.showClearButton : undefined,
            onItemAdd:      typeof options.onItemAdd    === 'function' ? options.onItemAdd    : undefined,
            onItemDelete:   typeof options.onItemDelete === 'function' ? options.onItemDelete : undefined,
            ajax: {
                // Allow caller to pass a custom url function (e.g. for state→country cascade)
                url: options.url || emebasic.translate_ajax_url,
                cache: options.cache !== undefined ? options.cache : undefined,
                pagesize: pagesize,
                data: options.data || {},
                processResults: function(data, search, page) {
                    // EME backend returns { TotalRecordCount, Records:[{id,text},...] }
                    // or a plain array
                    const records = Array.isArray(data)
                        ? data
                        : (data.Records || []);
                    let hasMore;
                    if (data.hasMore !== undefined) {
                        hasMore = data.hasMore;
                    } else {
                        const total   = data.TotalRecordCount !== undefined
                            ? data.TotalRecordCount
                            : records.length;
                        hasMore = total > page * pagesize;
                        // the next if covers the case where all rows are returned in 1 go, not respecting paging
                        if (data.TotalRecordCount !== undefined && records.length >= data.TotalRecordCount)
                            hasMore = false;
                    }
                    return { results: records, hasMore };
                },
            }
        };
        const instance = new SnapSelectClass(el, config);

        // Expose a .snapselect property on the element
        el.snapselectInstance = instance;

        return instance;
    });
}

// Helper functions for class manipulation
function eme_addClass(el, className) {
    if (el.classList) {
        el.classList.add(className);
    } else {
        el.className += ' ' + className;
    }
}

function eme_removeClass(el, className) {
    if (el.classList) {
        el.classList.remove(className);
    } else {
        el.className = el.className.replace(new RegExp('(^|\\b)' + className.split(' ').join('|') + '(\\b|$)', 'gi'), ' ');
    }
}

function eme_hasClass(el, className) {
    return el.classList ? el.classList.contains(className) : new RegExp('(^| )' + className + '( |$)', 'gi').test(el.className);
}

function eme_lastname_clearable() {
    const ln = EME.$('input[name=lastname]');
    if (!ln) return;
    
    const fields = ['firstname', 'address1', 'address2', 'city', 'state', 'zip', 'country', 'email', 'phone','birthdate'];
    if (ln.value == '') {
        ln.readOnly = false;
        eme_removeClass(ln, 'clearable');
        eme_removeClass(ln, 'x');
        fields.forEach(f => {
            const field = EME.$(`input[name=${f}]`);
            if (field) {
                field.value = '';
                field.readOnly = false;
            }
        });
        const birthfield = EME.$('input#birthdate');
        if (birthfield) {
            birthfield.value = '';
        }
        const wpIdField = EME.$('input[name=wp_id]');
        const personIdField = EME.$('input[name=person_id]');
        if (wpIdField) wpIdField.value = '';
        if (personIdField) personIdField.value = '';
    }
    if (ln.value != '') {
        eme_addClass(ln, 'clearable');
        eme_addClass(ln, 'x');
    }
}

// --- Widget Initialization ---
function eme_init_widgets(dynamicOnly = false) {
    const dynamicSelector = dynamicOnly ? '.dynamicfield' : '';

    // Initialize fdatepicker for datetime fields
    EME.$$('.eme_formfield_fdatetime' + dynamicSelector).forEach(el => {
        if (typeof FDatepicker !== 'undefined') {
            new FDatepicker(el, {
                todayButton: true,
                clearButton: true,
                closeButton: true,
                timepicker: true,
                minutesStep: parseInt(el.dataset.minutesStep ?? emebasic.translate_minutesStep),
                firstDayOfWeek: parseInt(emebasic.translate_firstDayOfWeek),
                altFormat: 'Y-m-d H:i:00',
                multipleSeparator: ", ",
                format: emebasic.translate_fdatetimeformat,
            });
        } else {
            el.removeAttribute('readonly');
            el.type = 'datetime-local';
        }
    });

    // Initialize fdatepicker for date fields
    EME.$$('.eme_formfield_fdate' + dynamicSelector).forEach(el => {
        if (typeof FDatepicker !== 'undefined') {
            new FDatepicker(el, {
                todayButton: true,
                clearButton: true,
                closeButton: true,
                autoClose: true,
                firstDayOfWeek: parseInt(emebasic.translate_firstDayOfWeek),
                altFormat: 'Y-m-d',
                multipleSeparator: ", ",
                format: emebasic.translate_fdateformat
            });
        } else {
            el.removeAttribute('readonly');
            el.type = 'date';
        }
    });

    // Initialize fdatepicker for time fields
    EME.$$('.eme_formfield_ftime' + dynamicSelector).forEach(el => {
        if (typeof FDatepicker !== 'undefined') {
            new FDatepicker(el, {
                timepicker: true,
                timeOnly: true,
                clearButton: true,
                closeButton: true,
                minutesStep: parseInt(emebasic.translate_minutesStep),
                altFormat: 'H:i:00',
                format: emebasic.translate_ftimeformat
            });
        } else {
            el.removeAttribute('readonly');
            el.type = 'time';
        }
    });

    initSnapSelect('select.eme_snapselect' + dynamicSelector);
    initSnapSelect('select.eme_snapselect_allow_empty' + dynamicSelector, {
        showClearButton: true
    });
    initSnapSelectRemote('select.eme_snapselect_country_class' + dynamicSelector, {
        placeholder: emebasic.translate_selectcountry,
        data: {
            action: 'eme_select_country',
            eme_frontend_nonce: emebasic.translate_frontendnonce
        },
        cache: true,
        showClearButton: true,
        // When country changes, reset the state field in the same form
        onItemAdd: function(value, text) {
            const form       = this.closest('form');
            const stateField = form?.querySelector('.eme_snapselect_state_class');
            if (stateField && stateField.snapselectInstance) {
                stateField.snapselectInstance.clear();
                stateField.snapselectInstance.clearCache();
            }
        },
        onItemDelete: function(value, text) {
            const form       = this.closest('form');
            const stateField = form?.querySelector('.eme_snapselect_state_class');
            if (stateField && stateField.snapselectInstance) {
                stateField.snapselectInstance.clear();
                stateField.snapselectInstance.clearCache();
            }
        }
    });

    initSnapSelectRemote('select.eme_snapselect_state_class' + dynamicSelector, {
        placeholder: emebasic.translate_selectstate,
        showClearButton: true,
        // Dynamically include the currently selected country_code in every request
        data: function(search, page) { // since this is a function, no caching happens
            const stateEl     = document.querySelector('select.eme_snapselect_state_class');
            const form        = stateEl?.closest('form');
            const countryCode = form?.querySelector('[name=country_code]')?.value || '';
            return {
                action: 'eme_select_state',
                eme_frontend_nonce: emebasic.translate_frontendnonce,
                country_code: countryCode
            };
        },
        cache: true // we set the cache true and clear it in the country select if needed
    });
}

// function to execute the injected javascript via ajax to force payment button click
function eme_executeScriptsInElement(element) {
    const scripts = element.querySelectorAll('script');
    scripts.forEach(oldScript => {
        const newScript = document.createElement('script');

        // Copy all attributes from old script to new script
        Array.from(oldScript.attributes).forEach(attr => {
            newScript.setAttribute(attr.name, attr.value);
        });

        // Copy the script content
        newScript.textContent = oldScript.textContent;

        // Replace the old script with the new one to trigger execution
        oldScript.parentNode.replaceChild(newScript, oldScript);
    });
}

// --- Unified AJAX Handler for Booking/Member/Generic forms ---
function eme_ajax_form(form_id, action, okSel, errSel, submitBtn, extraParams = {}) {
    const form = document.getElementById(form_id);
    if (!form) return;
    const okEl = EME.$(okSel);
    const errEl = EME.$(errSel);

    const btn = submitBtn || form.querySelector('[type="submit"]');
    const spinner = document.createElement('span');
    spinner.className = 'spinner';
    spinner.setHTML('&#10231;');
    if (btn) {
        btn.dataset.emeOrigText = btn.value || btn.textContent;
        btn.disabled = true;
        if (btn.tagName === 'INPUT') {
            btn.value = emebasic.translate_pleasewait;
        } else {
            btn.textContent = emebasic.translate_pleasewait;
        }
        btn.parentNode.insertBefore(spinner, btn.nextSibling);
    }
    const restoreBtn = () => {
        if (btn) {
            btn.disabled = false;
            if (btn.tagName === 'INPUT') {
                btn.value = btn.dataset.emeOrigText;
            } else {
                btn.textContent = btn.dataset.emeOrigText;
            }
        }
        if (spinner && spinner.parentNode) spinner.parentNode.removeChild(spinner);
    };

    let alldata = new FormData(form);
    alldata.append('action', action);
    Object.entries(extraParams).forEach(([k, v]) => alldata.append(k, v));

    fetch(emebasic.translate_ajax_url, {
        method: 'POST',
        body: alldata
    })
        .then(response => response.json())
        .then(response => {
            const data = eme_normalize_response(response);
            restoreBtn();

            if (data.Result === "OK") {
                if (errSel) {
                    if (errEl) eme_toggle(errEl, false);
                }
                if (okSel) {
                    if (okEl && data.Message && (!data.redirect || ( data.redirect && parseInt(data.waitperiod)>0 ) ) ) {
                        okEl.innerHTML = data.Message;
                        eme_toggle(okEl, true);
                    }
                }
                if (parseInt(data.keep_form) == 1) {
                    form.reset();
                    eme_refresh_captcha(form_id);
                } else {
                    const parentDiv = form.closest('[id^=div_eme-]');
                    if (parentDiv) eme_toggle(parentDiv, false);
                }
                if (data.paymentform) {
                    const paymentDiv = EME.$(`#div_eme-payment-form-${form_id}`);
                    if (paymentDiv && data.paymentform) {
                        paymentDiv.innerHTML = data.paymentform;
                        eme_toggle(paymentDiv, true);
                        eme_executeScriptsInElement(paymentDiv);
                    }
                }
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, parseInt(data.waitperiod));
                }
                eme_scrollToEl(okEl);
            } else {
                if (errSel) {
                    if (errEl && data.Message) {
                        errEl.innerHTML = data.Message;
                        eme_toggle(errEl, true);
                    }
                }
                if (okSel) {
                    if (okEl) eme_toggle(okEl, false);
                }
                eme_scrollToEl(errEl);
            }
        })
        .catch(error => {
            restoreBtn();
            if (errSel) {
                if (errEl) {
                    errEl.setHTML(emebasic.translate_error + (error?.message ? '<br>' + error.message : ''));
                    eme_toggle(errEl, true);
                }
            }
            if (okSel) {
                if (okEl) eme_toggle(okEl, false);
            }
            eme_scrollToEl(errEl);
        });
}

function eme_refresh_captcha(form_id) {
    const form = document.getElementById(form_id);
    if (!form) return;

    const captcha = form.querySelector('.eme-captcha-img');
    if (captcha) {
        const src = captcha.src.replace(/&ts=[^&]*/, '');
        captcha.src = `${src}&ts=${Date.now()}`;
    }
}

function eme_scrollToEl(sel) {
    if (sel) {
        sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        //const rect = sel.getBoundingClientRect();
        //const scrollTop = window.scrollY + rect.top - (window.innerHeight / 2) + (rect.height / 2);
        //window.scrollTo({ top: scrollTop, behavior: 'smooth' });
    }
}

// --- Unified Dynamic Data/Price AJAX ---
function eme_dynamic_price_json(form_id, isBooking = true) {
    const form = document.getElementById(form_id);
    if (!form) return;

    let alldata = new FormData(form);

    const priceSpans = isBooking
        ? [{ sel: 'span#eme_calc_bookingprice', action: 'eme_calc_bookingprice' }, { sel: 'span#eme_calc_bookingprice_detail', action: 'eme_calc_bookingprice_detail' }]
        : [{ sel: 'span#eme_calc_memberprice', action: 'eme_calc_memberprice' }, { sel: 'span#eme_calc_memberprice_detail', action: 'eme_calc_memberprice_detail' }];

    let found = false;
    priceSpans.forEach(({ sel, action }) => {
        const span = form.querySelector(sel);
        if (span) {
            found = true;
            form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, false));
            span.setHTML('<span class="spinner">⟳</span>');
            alldata.set('action', action);
            alldata.set('eme_frontend_nonce', emebasic.translate_frontendnonce);

            fetch(emebasic.translate_ajax_url, {
                method: 'POST',
                body: alldata
            })
                .then(response => response.json())
                .then(data => {
                    form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
                    span.innerHTML = data.total;
                })
                .catch(() => {
                    form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
                    span.setHTML('Invalid reply');
                });
        }
    });
    // this is a just-in-case scenario ... should never be reached
    if (!found) {
        form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
    }
}

function eme_dynamic_data_json(form_id, isBooking = true) {
    const form = document.getElementById(form_id);
    if (!form) return;

    let alldata = new FormData(form);

    const dataDivSel = 'div#eme_dyndata';
    const action = isBooking ? 'eme_dyndata_rsvp' : 'eme_dyndata_member';
    const dataDiv = form.querySelector(dataDivSel);

    if (dataDiv) {
        form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, false));
        dataDiv.setHTML('<span class="spinner">⟳</span>');
        alldata.set('action', action);
        alldata.set('eme_frontend_nonce', emebasic.translate_frontendnonce);

        fetch(emebasic.translate_ajax_url, {
            method: 'POST',
            body: alldata
        })
            .then(response => response.json())
            .then(data => {
                form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
                dataDiv.innerHTML = data.data ?? '';
                eme_init_widgets(true);
                eme_dynamic_price_json(form_id, isBooking);
            })
            .catch(() => {
                form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
            });
    } else {
        eme_dynamic_price_json(form_id, isBooking);
    }
}

function eme_dynamic_familymemberdata_json(form_id) {
    const form = document.getElementById(form_id);
    if (!form) return;

    let alldata = new FormData(form);
    const dataDiv = form.querySelector('div#eme_dyndata_family');

    if (dataDiv) {
        form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, false));
        dataDiv.setHTML('<span class="spinner">⟳</span>');
        alldata.set('action', 'eme_dyndata_familymember');
        alldata.set('eme_frontend_nonce', emebasic.translate_frontendnonce);

        fetch(emebasic.translate_ajax_url, {
            method: 'POST',
            body: alldata
        })
            .then(response => response.json())
            .then(data => {
                form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
                dataDiv.innerHTML = data.data ?? '';
                eme_init_widgets(true);
            })
            .catch(() => {
                form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, true));
            });
    }
}

// Calendar navigation
function loadCalendar(
    tableDiv, fullcalendar = 0, htmltable, htmldiv, showlong_events = 0, month = 0,
    year = 0, cat_chosen = '', author_chosen = '', contact_person_chosen = '',
    location_chosen = '', not_cat_chosen = '', template_chosen = 0, holiday_chosen = 0,
    weekdays = ''
) {
    const formData = new FormData();
    formData.append('eme_frontend_nonce', emebasic.translate_frontendnonce);
    formData.append('action', 'eme_calendar');
    formData.append('calmonth', parseInt(month, 10));
    formData.append('calyear', parseInt(year, 10));
    formData.append('full', fullcalendar);
    formData.append('long_events', showlong_events);
    formData.append('htmltable', htmltable);
    formData.append('htmldiv', htmldiv);
    formData.append('category', cat_chosen);
    formData.append('notcategory', not_cat_chosen);
    formData.append('author', author_chosen);
    formData.append('contact_person', contact_person_chosen);
    formData.append('location_id', location_chosen);
    formData.append('template_id', template_chosen);
    formData.append('holiday_id', holiday_chosen);
    formData.append('weekdays', weekdays);

    fetch(emebasic.translate_ajax_url, {
        method: 'POST',
        body: formData
    })
        .then(response => response.text())
        .then(data => {
            const tableEl = document.getElementById(tableDiv);
            if (tableEl) {
                tableEl.outerHTML = data;
                // Re-attach event handlers after DOM replacement
                attachCalendarHandlers();
            }
        });
}

function attachCalendarHandlers() {
    EME.$$('a.eme-cal-prev-month, a.eme-cal-next-month').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            this.setHTML('<span class="spinner">⟳</span>');
            loadCalendar(
                this.dataset.calendar_divid,
                this.dataset.full,
                this.dataset.htmltable,
                this.dataset.htmldiv,
                this.dataset.long_events,
                this.dataset.month,
                this.dataset.year,
                this.dataset.category,
                this.dataset.author,
                this.dataset.contact_person,
                this.dataset.location_id,
                this.dataset.notcategory,
                this.dataset.template_id,
                this.dataset.holiday_id,
                this.dataset.weekdays
            );
        });
    });
}

// --- Booking/Member form handlers with confirmation ---
function eme_handle_massmail(form_id, callback) {
    const form = document.getElementById(form_id);
    const massmailField = form.querySelector('#massmail');
    const massmailDialog = EME.$('#MassMailDialog');

    if (massmailField && massmailField.value != 1 && massmailDialog) {
        massmailDialog.showModal();

        const confirmBtn = EME.$('#dialog-confirm');
        const cancelBtn = EME.$('#dialog-cancel');

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function(e) {
                e.preventDefault();
                massmailDialog.close();
                callback(form_id);
            }, { once: true });
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function(e) {
                e.preventDefault();
                massmailDialog.close();
            }, { once: true });
        }
    } else {
        callback(form_id);
    }
}

// --- Dynamic fields AJAX debounce handlers ---
function eme_attach_dynamic_handlers(selector, isBooking) {
    EME.$$(selector).forEach(form => {
        const form_id = form.id;
        const priceSel = isBooking
            ? 'span#eme_calc_bookingprice, span#eme_calc_bookingprice_detail'
            : 'span#eme_calc_memberprice, span#eme_calc_memberprice_detail';
        const disableSubmits = (sel) => {
            if (form.querySelector(sel)) {
                form.querySelectorAll('[type="submit"]').forEach(btn => eme_toggle(btn, false));
            }
        };
        const debounced_data = eme_debounce(() => eme_dynamic_data_json(form_id, isBooking), 500);
        const debounced_price = eme_debounce(() => eme_dynamic_price_json(form_id, isBooking), 500);
        const debounced_family = !isBooking ? eme_debounce(() => eme_dynamic_familymemberdata_json(form_id), 500) : null;

        form.addEventListener('input', function(event) {
            // Ignore events from hidden fields (e.g. FDatepicker auto-created altField);
            // those are internal implementation details and should not trigger a dynamic refresh.
            if (event.target.type === 'hidden') {
                return;
            }
            if (debounced_family && event.target.id === 'familycount') {
                disableSubmits('div#eme_dyndata_family'); // this disables the submit only when the dynamic family selector is present
                debounced_family();
            }
            if (eme_hasClass(event.target, 'nodynamicupdates') || event.target.closest('fieldset.nodynamicupdates')) {
                if (eme_hasClass(event.target, 'dynamicprice')) {
                    disableSubmits(priceSel); // this disables the submit only when the dynamic price selector is present
                    debounced_price();
                }
                return;
            }
            disableSubmits(priceSel + ', div#eme_dyndata'); // this disables the submit only when the dynamic price or data selector is present
            debounced_data();
        });

        if (debounced_family) debounced_family();
        debounced_data();
    });
}
    
function eme_scrollToInvalidInput(el) { 
    // open details if closed
    const detailsParent = el.closest('.eme_accordion');
    if (detailsParent && !detailsParent.hasAttribute('open')) {
        // Open it
        detailsParent.setAttribute('open', 'true');
        // Find the content div after summary
        const summary = detailsParent.querySelector('summary');
        if (summary) {
            const contentDiv = detailsParent.querySelector('summary + div');
            if (contentDiv) {
                eme_toggle(contentDiv, true);
                contentDiv.style.height = ''; // reset height
            }
        }
    }

    // First check if field is in a tab
    const tabPane = el.closest('.eme-tab-content');
    if (tabPane) {
        const tabId = tabPane.id;
        const isVisible = tabPane.classList.contains('active') ||
            window.getComputedStyle(tabPane).display !== 'none';

        if (!isVisible && typeof eme_activateTab === 'function') {
            // Activate the tab containing the invalid field
            eme_activateTab(tabId);
            // Small delay to ensure tab is visible before scrolling
            setTimeout(() => {
                if (typeof el.reportValidity === 'function') {
                    if (el.reportValidity()) {
                        eme_addClass(el, 'eme_required');
                        eme_scrollToEl(el);
                    }
                } else {
                    eme_addClass(el, 'eme_required');
                    eme_scrollToEl(el);
                }
            }, 300);
            return; // Exit, scrolling happens after timeout
        }
    }

    // If not in tab or tab is already active, scroll normally
    if (typeof el.reportValidity === 'function') {
        if (el.reportValidity()) {
            // the browser considers it valid, but we don't (like just spaces in a required text field)
            // so then we add the class and scroll to it ourselves
            eme_addClass(el, 'eme_required');
            eme_scrollToEl(el);
        }
    } else {
        eme_addClass(el, 'eme_required');
        eme_scrollToEl(el);
    }
}

// seatmap: when the maximum number of seats is reached, the other free seats cannot be selected anymore
function eme_init_seatmaps() {
    EME.$$('.eme-seatmap').forEach(map => {
        const max = parseInt(map.dataset.maxSeats, 10) || 0;
        if (!max) {
            return;
        }
        const update = () => {
            const checked = map.querySelectorAll('input.eme-seat-checkbox:checked').length;
            map.querySelectorAll('input.eme-seat-checkbox').forEach(box => {
                box.disabled = !box.checked && checked >= max;
                box.closest('.eme-seat').classList.toggle('eme-seat-limit', box.disabled);
            });
        };
        map.addEventListener('change', update);
        update();
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Show elements that should be visible with JS
    EME.$$('.eme-showifjs').forEach(el => {
        eme_toggle(el, true);
    });

    
    // Initial calendar handler attachment
    attachCalendarHandlers();

    // Clearable input with 'x'
    eme_initClearableInputs();

    document.addEventListener('input', function(e) {
        if (eme_isClearableField(e.target)) {
            eme_updateClearableIcon(e.target);
        }
    });

    document.addEventListener('mousemove', function(e) {
        if (eme_hasClass(e.target, 'x')) {
            const rect = e.target.getBoundingClientRect();
            if (e.target.offsetWidth - 18 < e.clientX - rect.left) {
                eme_addClass(e.target, 'onX');
            } else {
                eme_removeClass(e.target, 'onX');
            }
        }
    });

    document.addEventListener('click', function(e) {
        if (eme_clearableHit(e.target, e.clientX)) {
            e.preventDefault();
            eme_clearFieldByIcon(e.target);
        }
    });

    document.addEventListener('touchstart', function(e) {
        if (eme_clearableHit(e.target, e.clientX)) {
            e.preventDefault();
            eme_clearFieldByIcon(e.target);
        }
    });

    // Lastname clearable
    const lastnameField = EME.$("input[name=lastname]");
    if (lastnameField && lastnameField.dataset.clearable) {
        lastnameField.addEventListener('change', eme_lastname_clearable);
        eme_lastname_clearable();
    }

    // --- Generic forms ---
    const genericForms = [
        { sel: '[name=eme-cancel-payment-form]', action: 'eme_cancel_payment', ok: 'div#eme-cancel-payment-message-ok-', err: 'div#eme-cancel-payment-message-error-' },
        { sel: '[name=eme-cancel-bookings-form]', action: 'eme_cancel_bookings', ok: 'div#eme-cancel-bookings-message-ok-', err: 'div#eme-cancel-bookings-message-error-' },
        { sel: '[name=eme-subscribe-form]', action: 'eme_subscribe', ok: 'div#eme-subscribe-message-ok-', err: 'div#eme-subscribe-message-error-' },
        { sel: '[name=eme-unsubscribe-form]', action: 'eme_unsubscribe', ok: 'div#eme-unsubscribe-message-ok-', err: 'div#eme-unsubscribe-message-error-' },
        { sel: '[name=eme-rpi-form]', action: 'eme_rpi', ok: 'div#eme-rpi-message-ok-', err: 'div#eme-rpi-message-error-' },
        { sel: '[name=eme-gdpr-approve-form]', action: 'eme_gdpr_approve', ok: 'div#eme-gdpr-approve-message-ok-', err: 'div#eme-gdpr-approve-message-error-' },
        { sel: '[name=eme-cpi-request-form]', action: 'eme_cpi_request', ok: 'div#eme-cpi-request-message-ok-', err: 'div#eme-cpi-request-message-error-' },
        { sel: '[name=eme-cpi-form]', action: 'eme_cpi', ok: 'div#eme-cpi-message-ok-', err: 'div#eme-cpi-message-error-' },
        { sel: '[name=eme-tasks-form]', action: 'eme_tasks', ok: 'div#eme-tasks-message-ok-', err: 'div#eme-tasks-message-error-' },
        { sel: '[name=eme-fs-form]', action: 'eme_frontend_submit', ok: 'div#eme-fs-message-ok-', err: 'div#eme-fs-message-error-', isFS: true }
    ];
    
    genericForms.forEach(({ sel, action, ok, err, isFS }) => {
        EME.$$(sel).forEach(form => {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                const form_id = this.id;
                if (isFS && emebasic.translate_htmleditor === "tinemce" && emebasic.translate_fs_wysiwyg === "true") {
                    if (typeof tinymce !== "undefined") {
                        const eventNotesEditor = tinymce.get('event_notes');
                        const locationDescEditor = tinymce.get('location_description');
                        if (eventNotesEditor) eventNotesEditor.save();
                        if (locationDescEditor) locationDescEditor.save();
                    }
                }
                eme_ajax_form(form_id, action, ok + form_id, err + form_id, event.submitter);
            });
        });
    });

    EME.$$('[name=eme-rsvp-form]').forEach(form => {
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            eme_handle_massmail(this.id, function(form_id) {
                let extra = {};
                ['eme_invite', 'eme_email', 'eme_ln', 'eme_fn'].forEach(k => { 
                    if ($_GET[k]) extra[k] = $_GET[k]; 
                });
                eme_ajax_form(form_id, 'eme_add_bookings', 'div#eme-rsvp-addmessage-ok-' + form_id, 'div#eme-rsvp-addmessage-error-' + form_id, event.submitter, extra);
                eme_dynamic_data_json(form_id, true);
            });
        });
    });

    EME.$$('[name=eme-member-form]').forEach(form => {
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            eme_handle_massmail(this.id, function(form_id) {
                eme_ajax_form(form_id, 'eme_add_member', 'div#eme-member-addmessage-ok-' + form_id, 'div#eme-member-addmessage-error-' + form_id, event.submitter);
                eme_dynamic_data_json(form_id, false);
            });
        });
    });

    // --- Validation for submit buttons ---
    EME.$$('.eme_submit_button').forEach(btn => {
        btn.addEventListener('click', function(event) {
            let valid = true;
            const parent_form_id = this.form.id;
            
            // Check required text inputs and date fields
            EME.$$('input[type="text"]:not(:disabled):not([readonly])[required], input:not([type]):not(:disabled):not([readonly])[required], .eme_formfield_fdatetime:not(:disabled)[required], .eme_formfield_fdate:not(:disabled)[required]').forEach(input => {
                if (valid && input.closest("form").id === parent_form_id) {
                    const val = input.value;
                    if (val.match(/^\s*$/)) {
                        eme_scrollToInvalidInput(input);
                        valid = false;
                    } else {
                        eme_removeClass(input, 'eme_required');
                    }
                }
            });
            
            // Check required checkbox groups
            EME.$$('.eme-checkbox-group-required').forEach(group => {
                if (valid && group.closest("form").id === parent_form_id) {
                    const checked = group.querySelectorAll('input[type="checkbox"]:checked').length;
                    if (!checked) {
                        eme_scrollToInvalidInput(group);
                        valid = false;
                    } else {
                        eme_removeClass(group, 'eme_required');
                    }
                }
            });
            
            if (!valid) {
                event.preventDefault();
                event.stopPropagation(); // optional, prevent fire of other click-listeners
            }

        });
    });

    eme_attach_dynamic_handlers('[name=eme-rsvp-form]', true);
    eme_attach_dynamic_handlers('#eme-rsvp-adminform', true);
    eme_attach_dynamic_handlers('[name=eme-member-form]', false);
    eme_attach_dynamic_handlers('#eme-member-adminform', false);

    // Remember-me functionality: only active if a form contains the #_REMEMBERME checkbox
    const rememberMeForms = EME.$$('form').filter(form => form.querySelector('input#eme_rememberme'));
    if (rememberMeForms.length) {
        rememberMeForms.forEach(form => {
            if (localStorage.getItem('eme_rememberme') == 1) {
                const checkbox = form.querySelector('input#eme_rememberme');
                if (checkbox) {
                    checkbox.checked = true;
                }
            }
            ['lastname', 'firstname', 'email', 'phone', 'task_lastname', 'task_firstname', 'task_email', 'task_phone'].forEach(fieldName => {
                const field = form.querySelector(`input[name=${fieldName}]`);
                if (field && field.value === '') {
                    field.value = localStorage.getItem('eme_' + fieldName.replace('task_', '')) || '';
                }
            });
            form.addEventListener('submit', function() {
                const rememberCheckbox = this.querySelector('input#eme_rememberme');
                if (rememberCheckbox && rememberCheckbox.checked) {
                    localStorage.setItem('eme_rememberme', 1);
                    ['lastname', 'firstname', 'email', 'phone', 'task_lastname', 'task_firstname', 'task_email', 'task_phone'].forEach(fieldName => {
                        const field = this.querySelector(`input[name=${fieldName}]`);
                        if (field) {
                            localStorage.setItem('eme_' + fieldName.replace('task_', ''), field.value);
                        }
                    });
                } else {
                    ['eme_lastname', 'eme_firstname', 'eme_email', 'eme_phone', 'eme_rememberme'].forEach(storageKey => {
                        localStorage.removeItem(storageKey);
                    });
                }
            });
        });
    }

    // Person image upload widget
    const personImageButton = document.getElementById('eme_person_image_button');
    if (personImageButton) {
        const removeButton = document.getElementById('eme_person_remove_old_image');
        const imageIdField = document.getElementById('eme_person_image_id');
        const imageExample = document.getElementById('eme_person_image_example');
        const currentImageDiv = document.getElementById('eme_person_current_image');
        const noImageDiv = document.getElementById('eme_person_no_image');
        
        if (removeButton) {
            removeButton.addEventListener('click', function() {
                imageIdField.value = '';
                imageExample.src = '';
                eme_toggle(currentImageDiv, false);
                eme_toggle(noImageDiv, true);
                eme_toggle(removeButton, false);
                personImageButton.value = emebasic.translate_chooseimg;
            });
        }
        
        personImageButton.addEventListener('click', function(e) {
            e.preventDefault();
            if (typeof wp !== 'undefined' && wp.media) {
                const custom_uploader = wp.media({
                    title: emebasic.translate_selectimg,
                    button: { text: emebasic.translate_setimg },
                    library: { type: 'image' },
                    multiple: false
                }).on('select', function() {
                    const attachment = custom_uploader.state().get('selection').first().toJSON();
                    imageIdField.value = attachment.id;
                    imageExample.src = attachment.url;
                    eme_toggle(currentImageDiv, true);
                    eme_toggle(noImageDiv, false);
                    eme_toggle(removeButton, true);
                    personImageButton.value = emebasic.translate_replaceimg;
                }).open();
            }
        });
        
        // Initialize display state
        if (parseInt(imageIdField.value) > 0) {
            eme_toggle(noImageDiv, false);
            eme_toggle(currentImageDiv, true);
            eme_toggle(removeButton, true);
            personImageButton.value = emebasic.translate_replaceimg;
        } else {
            eme_toggle(noImageDiv, true);
            eme_toggle(currentImageDiv, false);
            eme_toggle(removeButton, false);
            personImageButton.value = emebasic.translate_chooseimg;
        }
    }
    
    // Scroll to payment form if present
    const paymentForm = document.getElementById('eme-payment-form');
    if (paymentForm) {
        eme_scrollToEl(paymentForm);
    }

    // Initialize widgets
    eme_init_widgets();
    eme_init_seatmaps();
});
