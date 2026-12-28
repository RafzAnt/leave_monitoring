(() => {
    const dialog = document.querySelector('[data-locator-dialog]');
    const search = document.querySelector('[data-locator-search]');
    const suggestionList = document.querySelector('[data-locator-suggestions]');
    const employeeJson = document.querySelector('[data-locator-employees]');
    const form = document.querySelector('[data-record-form]');
    const calendarNavigation = document.querySelector('[data-locator-calendar-nav]');

    if (calendarNavigation) {
        const monthSelect = calendarNavigation.querySelector('[data-locator-month]');
        const yearInput = calendarNavigation.querySelector('[data-locator-year]');
        const submitPeriod = (year, month) => {
            yearInput.value = String(year);
            monthSelect.value = String(month);
            calendarNavigation.requestSubmit();
        };
        const movePeriod = (direction) => {
            const year = Number(yearInput.value);
            if (monthSelect.value === 'all') {
                submitPeriod(direction < 0 ? year - 1 : year, direction < 0 ? 12 : 1);
                return;
            }

            const nextDate = new Date(year, Number(monthSelect.value) - 1 + direction, 1);
            submitPeriod(nextDate.getFullYear(), nextDate.getMonth() + 1);
        };

        calendarNavigation.querySelector('[data-locator-previous]')?.addEventListener('click', () => movePeriod(-1));
        calendarNavigation.querySelector('[data-locator-next]')?.addEventListener('click', () => movePeriod(1));
    }

    const makeAvatar = (employee) => {
        const avatar = employee.photo_url ? document.createElement('img') : document.createElement('span');
        avatar.className = 'locator-avatar';
        if (employee.photo_url) {
            avatar.src = employee.photo_url;
            avatar.alt = `${employee.name} profile photo`;
        } else {
            avatar.textContent = (employee.name || '?').trim().charAt(0).toUpperCase();
        }
        return avatar;
    };

    if (search && suggestionList && employeeJson) {
        search.removeAttribute('list');

        const employees = JSON.parse(employeeJson.textContent || '[]');
        const employeeFilter = document.querySelector('[data-employee-filter]');
        let suggestionIndex = -1;
        let suggestions = [];

        const hideSuggestions = () => {
            suggestionList.hidden = true;
            suggestionList.replaceChildren();
            suggestionIndex = -1;
            suggestions = [];
        };

        const renderSuggestions = (term, showAll = false) => {
            const normalizedTerm = term.trim().toLocaleLowerCase();
            if (!normalizedTerm && !showAll) {
                hideSuggestions();
                return;
            }

            suggestions = employees.filter((employee) => [employee.name, employee.employee_id, employee.office, employee.position]
                .some((value) => !normalizedTerm || String(value || '').toLocaleLowerCase().includes(normalizedTerm)));
            suggestionList.replaceChildren();
            suggestionList.hidden = false;

            if (!suggestions.length) {
                const empty = document.createElement('div');
                empty.className = 'locator-suggestion-empty';
                empty.textContent = 'No employees match that name or ID.';
                suggestionList.append(empty);
                return;
            }

            suggestions.forEach((employee, index) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'locator-suggestion';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', index === suggestionIndex ? 'true' : 'false');
                option.append(makeAvatar(employee));

                const copy = document.createElement('span');
                copy.className = 'locator-suggestion-copy';
                const name = document.createElement('strong');
                name.textContent = employee.name;
                const detail = document.createElement('small');
                detail.textContent = [employee.employee_id, employee.position, employee.office].filter(Boolean).join(' · ');
                copy.append(name, detail);
                option.append(copy);
                option.addEventListener('click', () => selectEmployee(employee));
                suggestionList.append(option);
            });
        };

        const selectEmployee = (employee) => {
            search.value = employee.name;
            if (employeeFilter) {
                employeeFilter.value = String(employee.id);
                const monthSelect = calendarNavigation?.querySelector('[data-locator-month]');
                const yearInput = calendarNavigation?.querySelector('[data-locator-year]');
                if (monthSelect?.value === 'all') {
                    const today = new Date();
                    monthSelect.value = String(today.getMonth() + 1);
                    if (yearInput) {
                        yearInput.value = String(today.getFullYear());
                    }
                }
                employeeFilter.form?.requestSubmit();
            }
            hideSuggestions();
        };

        if (employeeFilter?.value) {
            const selectedEmployee = employees.find((employee) => String(employee.id) === employeeFilter.value);
            if (selectedEmployee) {
                search.value = selectedEmployee.name;
            }
        }

        search.addEventListener('focus', () => renderSuggestions(search.value, true));
        search.addEventListener('click', () => renderSuggestions(search.value, true));
        search.addEventListener('input', () => renderSuggestions(search.value, true));
        search.addEventListener('keydown', (event) => {
            if (suggestionList.hidden || !suggestions.length) {
                if (event.key === 'Escape') {
                    hideSuggestions();
                }
                return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                suggestionIndex = event.key === 'ArrowDown'
                    ? (suggestionIndex + 1) % suggestions.length
                    : (suggestionIndex <= 0 ? suggestions.length - 1 : suggestionIndex - 1);
                renderSuggestions(search.value, true);
                suggestionList.querySelectorAll('.locator-suggestion').forEach((item, index) => item.setAttribute('aria-selected', index === suggestionIndex ? 'true' : 'false'));
            } else if (event.key === 'Enter' && suggestionIndex >= 0) {
                event.preventDefault();
                selectEmployee(suggestions[suggestionIndex]);
            } else if (event.key === 'Escape') {
                hideSuggestions();
            }
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('.locator-search-wrap')) {
                hideSuggestions();
            }
        });

        document.querySelector('[data-clear-search]')?.addEventListener('click', () => {
            search.value = '';
            if (employeeFilter) {
                employeeFilter.value = '';
                const monthSelect = calendarNavigation?.querySelector('[data-locator-month]');
                if (monthSelect) {
                    monthSelect.value = 'all';
                }
                employeeFilter.form?.requestSubmit();
            }
            search.focus();
        });
    }

    if (!dialog || !form) {
        return;
    }

    const selectedEmployeeDetail = document.querySelector('[data-employee-detail]');
    const timeline = document.querySelector('[data-record-timeline]');
    const map = document.querySelector('[data-location-map]');
    const formEmployee = document.querySelector('[data-form-employee]');

    const setInput = (selector, value) => {
        const input = form.querySelector(selector);
        if (input) {
            input.value = value || '';
        }
    };

    formEmployee.addEventListener('change', () => {
        form.querySelector('[data-form-user]').value = formEmployee.value;
    });

    const openForm = (employee, date = '', record = null) => {
        timeline.hidden = true;
        form.hidden = false;
        form.action = record ? `${form.dataset.updateUrl}/${record.id}` : form.dataset.storeUrl;
        form.querySelector('[data-method-input]').value = record ? 'PUT' : 'POST';
        form.querySelector('[data-form-title]').textContent = record ? 'Edit location record' : 'Add location record';
        form.querySelector('[data-save-record]').textContent = record ? 'Save changes' : 'Save record';
        form.querySelector('[data-cancel-edit]').hidden = !record;
        form.querySelector('[data-form-user]').value = employee.id;
        formEmployee.value = String(employee.id);
        setInput('[data-form-recorded]', record?.recorded_at ? record.recorded_at.replace(' ', 'T') : `${date || new Date().toISOString().slice(0, 10)}T09:00`);
        setInput('[data-form-location-type]', record?.location_type || 'Office');
        setInput('[data-form-location]', record?.location_name || '');
        setInput('[data-form-activity-type]', record?.activity_type || 'Other');
        setInput('[data-form-title-input]', record?.activity_title || '');
        setInput('[data-form-start]', record?.started_at ? record.started_at.replace(' ', 'T') : '');
        setInput('[data-form-end]', record?.ended_at ? record.ended_at.replace(' ', 'T') : '');
        setInput('[data-form-address]', record?.address || '');
        setInput('[data-form-description]', record?.activity_description || '');
        setInput('[data-form-latitude]', record?.latitude || '');
        setInput('[data-form-longitude]', record?.longitude || '');
    };

    const openEmployee = (employee, records, date = '') => {
        document.querySelector('[data-detail-title]').textContent = records.length ? 'Location and activity history' : 'No location records';
        selectedEmployeeDetail.replaceChildren(makeAvatar(employee));
        const copy = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = employee.name;
        const subtitle = document.createElement('small');
        subtitle.textContent = [employee.employee_id, employee.position, employee.office].filter(Boolean).join(' · ');
        copy.append(title, subtitle);
        selectedEmployeeDetail.append(copy);
        timeline.replaceChildren();
        timeline.hidden = false;
        form.hidden = true;
        map.hidden = true;
        map.replaceChildren();

        if (!records.length) {
            const empty = document.createElement('p');
            empty.className = 'empty';
            empty.textContent = 'No activities have been recorded for this employee and date.';
            timeline.append(empty);
        }

        records.forEach((record) => {
            const card = document.createElement('article');
            card.className = 'locator-record-card';
            const time = document.createElement('small');
            time.textContent = `${record.recorded_at} · ${record.source === 'gps' ? 'GPS record' : 'Manual entry'}`;
            const title = document.createElement('h3');
            title.textContent = `${record.location_name} · ${record.activity_title}`;
            const kind = document.createElement('small');
            kind.textContent = `${record.location_type} · ${record.activity_type}${record.started_at ? ` · Started ${record.started_at}` : ''}${record.ended_at ? ` · Ended ${record.ended_at}` : ''}`;
            const description = document.createElement('p');
            description.textContent = [record.address, record.activity_description].filter(Boolean).join('\n\n') || 'No additional description.';
            card.append(time, title, kind, description);

            if (record.latitude && record.longitude) {
                const link = document.createElement('a');
                link.href = `https://www.openstreetmap.org/?mlat=${encodeURIComponent(record.latitude)}&mlon=${encodeURIComponent(record.longitude)}#map=16/${encodeURIComponent(record.latitude)}/${encodeURIComponent(record.longitude)}`;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.textContent = `View recorded coordinates (${record.latitude}, ${record.longitude}) on OpenStreetMap`;
                map.append(link);
                map.hidden = false;
            }

            const actions = document.createElement('div');
            actions.className = 'locator-record-actions';
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.textContent = 'Edit';
            edit.addEventListener('click', () => openForm(employee, record.date, record));
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'delete-action';
            remove.textContent = 'Delete';
            remove.addEventListener('click', () => {
                if (!window.confirm('Remove this location activity record?')) {
                    return;
                }
                const deleteForm = document.createElement('form');
                deleteForm.method = 'POST';
                deleteForm.action = `${form.dataset.updateUrl}/${record.id}`;
                const token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = form.querySelector('input[name="_token"]').value;
                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'DELETE';
                deleteForm.append(token, method);
                document.body.append(deleteForm);
                deleteForm.submit();
            });
            actions.append(edit, remove);
            card.append(actions);
            timeline.append(card);
        });

        dialog.showModal();
    };

    document.querySelectorAll('.locator-cell, .locator-history-entry, .locator-history-add, .locator-calendar-entry, .locator-calendar-add').forEach((cell) => {
        cell.addEventListener('click', () => {
            const employee = JSON.parse(cell.dataset.employee || '{}');
            const records = JSON.parse(cell.dataset.records || '[]');
            document.querySelectorAll('.locator-date-row.is-selected-date').forEach((row) => row.classList.remove('is-selected-date'));
            cell.closest('.locator-date-row')?.classList.add('is-selected-date');
            openEmployee(employee, records, cell.dataset.date || records[0]?.date || '');
            if (cell.matches('.locator-history-add, .locator-calendar-add, .empty-cell')) {
                openForm(employee, cell.dataset.date || '');
            }
        });
    });

    document.querySelector('[data-close-dialog]')?.addEventListener('click', () => dialog.close());
    document.querySelector('[data-cancel-edit]')?.addEventListener('click', () => {
        form.hidden = true;
        timeline.hidden = false;
    });
})();
