(() => {
    const sidebar = document.querySelector('.sidebar');
    const menuToggle = document.querySelector('.menu-toggle');
    const backdrop = document.querySelector('.sidebar-backdrop');

    const closeMenu = () => {
        document.body.classList.remove('nav-open');
        menuToggle?.setAttribute('aria-expanded', 'false');
        menuToggle?.setAttribute('aria-label', 'Open navigation menu');
    };

    menuToggle?.addEventListener('click', () => {
        const isOpen = document.body.classList.toggle('nav-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
    });

    backdrop?.addEventListener('click', closeMenu);
    sidebar?.querySelectorAll('nav a').forEach((link) => link.addEventListener('click', closeMenu));

    // The head script shows the loader on arrival after a sidebar click; reveal the page after one painted frame.
    const hidePageLoader = () => document.documentElement.classList.remove('is-page-loading');
    requestAnimationFrame(() => requestAnimationFrame(hidePageLoader));

    // A page restored with the Back button still has the loader that was showing when it was left.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            hidePageLoader();
        }
    });

    sidebar?.querySelectorAll('nav a[href]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const opensElsewhere = event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target === '_blank';
            if (event.defaultPrevented || opensElsewhere) {
                return;
            }

            try {
                sessionStorage.setItem('dti-page-loading', '1');
            } catch (error) {}

            document.documentElement.classList.add('is-page-loading');
        });
    });

    document.querySelectorAll('[data-calendar-month-select]').forEach((monthSelect) => {
        monthSelect.addEventListener('change', () => {
            window.location.assign(monthSelect.value);
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const passwordInput = document.getElementById(toggle.dataset.passwordToggle);
            if (!passwordInput) {
                return;
            }

            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggle.textContent = isPassword ? 'HIDE' : 'SHOW';
            toggle.setAttribute('aria-label', `${isPassword ? 'Hide' : 'Show'} password`);
        });
    });

    sidebar?.querySelectorAll('[data-nav-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const navGroup = toggle.closest('.nav-group');
            const isOpen = navGroup?.classList.toggle('is-open') ?? false;

            toggle.setAttribute('aria-expanded', String(isOpen));
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !document.querySelector('dialog:modal')) {
            closeMenu();
        }
    });

    // Search only the row's own text, not the labels of its action buttons, dropdowns, forms, or dialogs.
    const searchableRowText = (row) => [...row.cells]
        .flatMap((cell) => [...cell.childNodes])
        .filter((node) => !(node instanceof Element && node.matches('dialog, button, select, form')))
        .map((node) => node.textContent)
        .join(' ')
        .toLocaleLowerCase();

    document.querySelectorAll('[data-table-search]').forEach((searchInput) => {
        searchInput.addEventListener('input', () => {
            const table = document.getElementById(searchInput.dataset.tableSearch);
            const query = searchInput.value.trim().toLocaleLowerCase();

            table?.querySelectorAll('tbody tr').forEach((row) => {
                row.hidden = !searchableRowText(row).includes(query);
            });
        });
    });
    
    document.querySelectorAll('[data-dialog-open]').forEach((openButton) => {
        openButton.addEventListener('click', () => {
            const dialog = document.getElementById(openButton.dataset.dialogOpen);
            if (dialog instanceof HTMLDialogElement && !dialog.open) {
                dialog.showModal();
                dialog.querySelector('input:not([type="hidden"])')?.focus();
            }
        });
    });

    document.querySelectorAll('dialog[data-row-dialog]').forEach((dialog) => {
        dialog.querySelectorAll('[data-dialog-close]').forEach((closeButton) => {
            closeButton.addEventListener('click', () => dialog.close());
        });
        let pressStartedOnBackdrop = false;
        dialog.addEventListener('pointerdown', (event) => {
            pressStartedOnBackdrop = event.target === dialog;
        });
        dialog.addEventListener('click', (event) => {
            if (pressStartedOnBackdrop && event.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', () => {
            dialog.querySelector('form')?.reset();
            document.querySelector(`[data-dialog-open="${dialog.id}"]`)?.focus();
        });
    });

    const setPasswordVisibility = (passwordInput, isVisible) => {
        passwordInput.type = isVisible ? 'text' : 'password';
        const toggle = document.querySelector(`[data-password-toggle="${passwordInput.id}"]`);
        if (toggle) {
            toggle.textContent = isVisible ? 'HIDE' : 'SHOW';
            toggle.setAttribute('aria-label', `${isVisible ? 'Hide' : 'Show'} password`);
        }
    };

    const loadAccountPassword = async (dialog) => {
        const status = dialog.querySelector('[data-show-password-status]');
        const passwordField = dialog.querySelector('[data-show-password-field]');
        const passwordInput = dialog.querySelector('[data-show-password-value]');

        status.hidden = false;
        status.textContent = 'Loading password…';
        passwordField.hidden = true;

        try {
            const response = await fetch(dialog.dataset.passwordUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error(`The password was not returned (HTTP ${response.status}).`);
            }

            const { password } = await response.json();
            if (!dialog.open) {
                return;
            }

            if (!password) {
                status.textContent = 'No viewable password is saved for this account yet. Choose Reset password once; after that, Show password will display it.';
                return;
            }

            passwordInput.value = password;
            setPasswordVisibility(passwordInput, true);
            status.hidden = true;
            passwordField.hidden = false;
        } catch (error) {
            status.textContent = 'The password could not be loaded. Refresh the page and try again.';
        }
    };

    document.querySelectorAll('[data-show-password-dialog]').forEach((dialog) => {
        // Keep the password out of the page once the dialog is closed.
        dialog.addEventListener('close', () => {
            const passwordInput = dialog.querySelector('[data-show-password-value]');
            passwordInput.value = '';
            setPasswordVisibility(passwordInput, false);
            dialog.querySelector('[data-show-password-field]').hidden = true;
        });
    });

    document.querySelectorAll('[data-account-action]').forEach((actionSelect) => {
        actionSelect.addEventListener('change', () => {
            const dialog = document.getElementById(actionSelect.value);
            actionSelect.value = '';
            if (!(dialog instanceof HTMLDialogElement) || dialog.open) {
                return;
            }

            dialog.addEventListener('close', () => actionSelect.focus(), { once: true });
            dialog.showModal();

            if (dialog.matches('[data-show-password-dialog]')) {
                loadAccountPassword(dialog);
            } else {
                dialog.querySelector('input:not([type="hidden"])')?.focus();
            }
        });
    });

    document.querySelectorAll('[data-copy-target]').forEach((copyButton) => {
        copyButton.addEventListener('click', async () => {
            const source = document.getElementById(copyButton.dataset.copyTarget);
            if (!source) {
                return;
            }

            try {
                await navigator.clipboard.writeText(source.value);
                copyButton.textContent = 'Copied';
            } catch (error) {
                // The Clipboard API needs HTTPS or localhost; otherwise select the text for manual copying.
                setPasswordVisibility(source, true);
                source.select();
                copyButton.textContent = 'Press Ctrl+C';
            }

            setTimeout(() => {
                copyButton.textContent = 'Copy';
            }, 2500);
        });
    });

    const applicationFormDialog = document.querySelector('[data-application-form-dialog]');
    if (applicationFormDialog instanceof HTMLDialogElement) {
        const dialogTitle = applicationFormDialog.querySelector('[data-application-form-dialog-title]');
        const dialogBody = applicationFormDialog.querySelector('[data-application-form-dialog-body]');
        let openedFromLink = null;
        let formRequest = null;

        const showDialogMessage = (message) => {
            const messageElement = document.createElement('p');
            messageElement.className = 'application-form-message';
            messageElement.textContent = message;
            dialogBody.replaceChildren(messageElement);
        };

        document.querySelectorAll('[data-application-form-link]').forEach((formLink) => {
            formLink.addEventListener('click', async (event) => {
                // Ctrl/Cmd/Shift-click still opens the read-only form page in a new tab or window.
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                event.preventDefault();
                openedFromLink = formLink;
                dialogTitle.textContent = formLink.dataset.applicationFormTitle;
                showDialogMessage('Loading the leave application form…');
                applicationFormDialog.showModal();
                applicationFormDialog.scrollTop = 0;

                formRequest?.abort();
                const request = new AbortController();
                formRequest = request;

                try {
                    const response = await fetch(formLink.href, { headers: { Accept: 'text/html' }, signal: request.signal });
                    const formPage = new DOMParser().parseFromString(await response.text(), 'text/html');
                    // An expired session redirects to the sign-in page, which has no leave form.
                    const leaveForm = response.ok ? formPage.querySelector('.leave-print-form') : null;
                    if (!leaveForm) {
                        throw new Error(`The leave form was not returned (HTTP ${response.status}).`);
                    }

                    dialogBody.replaceChildren(leaveForm);
                } catch (error) {
                    if (!request.signal.aborted) {
                        showDialogMessage('The leave application form could not be loaded. Refresh the page and try again.');
                    }
                }
            });
        });

        applicationFormDialog.addEventListener('close', () => {
            formRequest?.abort();
            openedFromLink?.focus();
        });
    }

    const accountModal = document.querySelector('[data-account-modal]');
    const accountForm = document.getElementById('create-employee-account');
    const accountFormToggle = document.querySelector('[data-account-form-toggle]');
    const closeAccountForm = document.querySelector('[data-account-form-close]');

    const setAccountModalVisibility = (isVisible) => {
        if (!accountModal || !accountFormToggle) {
            return;
        }

        accountModal.hidden = !isVisible;
        accountFormToggle.setAttribute('aria-expanded', String(isVisible));
        document.body.classList.toggle('modal-open', isVisible);

        if (isVisible) {
            accountForm.querySelector('input:not([type="hidden"])')?.focus();
        } else{
            accountFormToggle.focus();
        }
    };

    accountFormToggle?.addEventListener('click', () => {
        setAccountModalVisibility(true);
    });
    closeAccountForm?.addEventListener('click', () => setAccountModalVisibility(false));
    accountModal?.addEventListener('click', (event) => {
        if (event.target === accountModal) {
            setAccountModalVisibility(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && accountModal && !accountModal.hidden) {
            setAccountModalVisibility(false);
        }
    });

    if (accountModal && !accountModal.hidden) {
        document.body.classList.add('modal-open');
        accountFormToggle?.setAttribute('aria-expanded', 'true');
        accountForm?.querySelector('input:not([type="hidden"])')?.focus();
    }

    document.querySelectorAll('[data-decision-form]').forEach((form) => {
        const decisionActions = form.querySelector('[data-decision-actions]');
        const rejectPanel = form.querySelector('[data-reject-panel]');
        const rejectStartButton = form.querySelector('[data-reject-start]');
        const rejectComment = rejectPanel?.querySelector('textarea');
        if (!decisionActions || !rejectPanel || !rejectStartButton) {
            return;
        }

        const setRejecting = (isRejecting) => {
            decisionActions.hidden = isRejecting;
            rejectPanel.hidden = !isRejecting;
            rejectStartButton.setAttribute('aria-expanded', String(isRejecting));

            if (isRejecting) {
                rejectComment?.focus();
            } else {
                if (rejectComment) {
                    rejectComment.value = '';
                }
                rejectStartButton.focus();
            }
        };

        rejectStartButton.addEventListener('click', () => setRejecting(true));
        form.querySelector('[data-reject-cancel]')?.addEventListener('click', () => setRejecting(false));
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = event.submitter?.dataset.confirm || form.dataset.confirm;
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
    
    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const theme = button.dataset.themeChoice;
            document.body.dataset.theme = theme;
            localStorage.setItem('dti-theme', theme);
            updateThemeButtons(theme);
        });
    });

    function updateThemeButtons(theme) {
        document.querySelectorAll('[data-theme-choice]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
        });
    }

    const savedTheme = localStorage.getItem('dti-theme');
    if (savedTheme === 'dark' || savedTheme === 'light') {
        document.body.dataset.theme = savedTheme;
        updateThemeButtons(savedTheme);
    }

    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    document.querySelectorAll('[data-leave-form]').forEach((form) => {
        const leaveTypeSelect = form.querySelector('[name="leave_type"]');
        const leaveDetailFields = form.querySelector('[data-leave-detail-fields]');
        const leaveDetailSelect = form.querySelector('[data-leave-detail-select]');
        const leaveDetailSpecificationField = form.querySelector('[data-leave-detail-specification-field]');
        const leaveDetailSpecification = form.querySelector('[data-leave-detail-specification]');
        const datePicker = form.querySelector('[data-leave-date-picker]');
        const dateInputs = form.querySelector('[data-leave-date-inputs]');
        const selectedDatesList = form.querySelector('[data-selected-leave-dates]');
        const datesError = form.querySelector('[data-leave-dates-error]');
        const dayCount = form.querySelector('[data-working-days]');
        const holidays = new Set((form.dataset.holidays || '').split(',').filter(Boolean));
        const leaveDetails = JSON.parse(form.dataset.leaveDetails || '{}');
        const detailsRequiringSpecification = new Set(
            JSON.parse(form.dataset.leaveDetailsRequiringSpecification || '[]'),
        );

        const updateLeaveDetailSpecification = () => {
            if (!leaveDetailSelect || !leaveDetailSpecificationField || !leaveDetailSpecification) {
                return;
            }

            const requiresSpecification = detailsRequiringSpecification.has(leaveDetailSelect.value);
            leaveDetailSpecificationField.hidden = !requiresSpecification;
            leaveDetailSpecification.disabled = !requiresSpecification;
            leaveDetailSpecification.required = requiresSpecification;

            if (!requiresSpecification) {
                leaveDetailSpecification.value = '';
            }
        };

        const updateLeaveDetails = () => {
            if (!leaveTypeSelect || !leaveDetailFields || !leaveDetailSelect) {
                return;
            }

            const selectedDetail = leaveDetailSelect.value;
            const options = leaveDetails[leaveTypeSelect.value] || [];
            leaveDetailSelect.replaceChildren(new Option('Choose details of leave', ''));
            options.forEach((detail) => leaveDetailSelect.add(new Option(detail, detail)));
            leaveDetailSelect.value = options.includes(selectedDetail) ? selectedDetail : '';
            leaveDetailFields.hidden = options.length === 0;
            leaveDetailFields.classList.toggle('is-visible', options.length > 0);
            leaveDetailSelect.disabled = options.length === 0;
            leaveDetailSelect.required = options.length > 0;
            updateLeaveDetailSpecification();
        };

        leaveTypeSelect?.addEventListener('change', updateLeaveDetails);
        leaveDetailSelect?.addEventListener('change', updateLeaveDetailSpecification);
        updateLeaveDetails();

        if (!datePicker || !dateInputs || !selectedDatesList) {
            return;
        }

        const toDateKey = (date) => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        const fromDateKey = (dateKey) => new Date(`${dateKey}T12:00:00`);
        const minDateKey = datePicker.dataset.minDate || toDateKey(new Date());
        const todayKey = toDateKey(new Date());
        const monthLabel = datePicker.querySelector('[data-date-picker-month]');
        const dayGrid = datePicker.querySelector('[data-date-picker-grid]');
        const previousMonthButton = datePicker.querySelector('[data-date-picker-previous]');
        const nextMonthButton = datePicker.querySelector('[data-date-picker-next]');
        const fullDate = new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
        const chipDate = new Intl.DateTimeFormat('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
        const monthTitle = new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' });
        const selectedDates = new Set([...dateInputs.querySelectorAll('input')].map((input) => input.value).filter(Boolean));
        let lastClickedDateKey = null;

        const isWorkingDay = (dateKey) => {
            const weekday = fromDateKey(dateKey).getDay();
            return weekday !== 0 && weekday !== 6 && !holidays.has(dateKey);
        };
        const isSelectable = (dateKey) => dateKey >= minDateKey && isWorkingDay(dateKey);
        const startOfMonth = (date) => new Date(date.getFullYear(), date.getMonth(), 1, 12);
        const earliestMonth = startOfMonth(fromDateKey(minDateKey));
        let visibleMonth = startOfMonth(fromDateKey([...selectedDates].sort()[0] || minDateKey));

        const renderMonth = () => {
            monthLabel.textContent = monthTitle.format(visibleMonth);
            previousMonthButton.disabled = visibleMonth <= earliestMonth;

            const cells = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((weekday) => {
                const heading = document.createElement('span');
                heading.className = 'leave-date-weekday';
                heading.textContent = weekday;
                return heading;
            });

            for (let blank = 0; blank < visibleMonth.getDay(); blank++) {
                cells.push(document.createElement('span'));
            }

            const daysInMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 0).getDate();
            for (let day = 1; day <= daysInMonth; day++) {
                const dateKey = toDateKey(new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), day, 12));
                const isSelected = selectedDates.has(dateKey);
                const dayButton = document.createElement('button');
                dayButton.type = 'button';
                dayButton.className = 'leave-date-day';
                dayButton.textContent = String(day);
                dayButton.dataset.date = dateKey;
                dayButton.disabled = !isSelected && !isSelectable(dateKey);
                dayButton.classList.toggle('is-selected', isSelected);
                dayButton.classList.toggle('is-today', dateKey === todayKey);
                dayButton.classList.toggle('is-holiday', holidays.has(dateKey));
                dayButton.setAttribute('aria-pressed', String(isSelected));
                dayButton.setAttribute('aria-label', `${fullDate.format(fromDateKey(dateKey))}${holidays.has(dateKey) ? ', holiday' : ''}`);
                if (holidays.has(dateKey)) {
                    dayButton.title = 'Holiday';
                }
                cells.push(dayButton);
            }

            dayGrid.replaceChildren(...cells);
        };

        const syncSelection = () => {
            const sortedDates = [...selectedDates].sort();

            dateInputs.replaceChildren(...sortedDates.map((dateKey) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'leave_dates[]';
                input.value = dateKey;
                return input;
            }));

            if (sortedDates.length === 0) {
                const emptyNote = document.createElement('span');
                emptyNote.className = 'muted';
                emptyNote.textContent = 'No dates selected yet.';
                selectedDatesList.replaceChildren(emptyNote);
            } else {
                selectedDatesList.replaceChildren(...sortedDates.map((dateKey) => {
                    const chip = document.createElement('span');
                    chip.className = 'leave-date-chip';
                    chip.textContent = chipDate.format(fromDateKey(dateKey));

                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.dataset.removeDate = dateKey;
                    removeButton.setAttribute('aria-label', `Remove ${fullDate.format(fromDateKey(dateKey))}`);
                    removeButton.textContent = '×';
                    chip.append(removeButton);
                    return chip;
                }));
                datesError?.setAttribute('hidden', '');
            }

            if (dayCount) {
                dayCount.value = sortedDates.length === 0
                    ? 'Select leave dates'
                    : `${sortedDates.length} working day${sortedDates.length === 1 ? '' : 's'}`;
            }

            renderMonth();
        };

        dayGrid.addEventListener('click', (event) => {
            const dayButton = event.target.closest('[data-date]');
            if (!dayButton || dayButton.disabled) {
                return;
            }

            const dateKey = dayButton.dataset.date;
            if (event.shiftKey && lastClickedDateKey && lastClickedDateKey !== dateKey) {
                const [rangeStart, rangeEnd] = [lastClickedDateKey, dateKey].sort();
                for (const current = fromDateKey(rangeStart); toDateKey(current) <= rangeEnd; current.setDate(current.getDate() + 1)) {
                    if (isSelectable(toDateKey(current))) {
                        selectedDates.add(toDateKey(current));
                    }
                }
            } else if (selectedDates.has(dateKey)) {
                selectedDates.delete(dateKey);
            } else {
                selectedDates.add(dateKey);
            }

            lastClickedDateKey = dateKey;
            syncSelection();
            dayGrid.querySelector(`[data-date="${dateKey}"]`)?.focus();
        });

        selectedDatesList.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-date]');
            if (!removeButton) {
                return;
            }

            selectedDates.delete(removeButton.dataset.removeDate);
            syncSelection();
        });

        const showMonth = (monthOffset) => {
            visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + monthOffset, 1, 12);
            renderMonth();
        };
        previousMonthButton.addEventListener('click', () => showMonth(-1));
        nextMonthButton.addEventListener('click', () => showMonth(1));

        form.addEventListener('submit', (event) => {
            if (selectedDates.size > 0) {
                return;
            }

            event.preventDefault();
            datesError?.removeAttribute('hidden');
            dayGrid.querySelector('.leave-date-day:not(:disabled)')?.focus();
        });

        syncSelection();
    });
})();
