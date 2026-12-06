
export function initRegistrationForm() {
    const form = document.querySelector('[data-registration-form]');
    if (!form) {
        return;
    }

    focusServerErrors();

    initCounters(form);
    initAttendancePanel(form);
    initLiveHints(form);
}

function focusServerErrors() {
    const summary = document.querySelector('[data-error-summary]');
    if (!summary) {
        return;
    }

    
    summary.focus();
    summary.scrollIntoView({ block: 'nearest' });
}

function initCounters(form) {
    form.querySelectorAll('[data-counter]').forEach((field) => {
        const output = form.querySelector(`[data-counter-output="${field.dataset.counter}"]`);
        if (!output) {
            return;
        }

        const max = Number(field.getAttribute('maxlength') || 0);
        const render = () => {
            output.textContent = max > 0 ? `${field.value.length} / ${max} characters` : `${field.value.length} characters`;
        };

        field.addEventListener('input', render);
        render();
    });
}

function initAttendancePanel(form) {
    const select = form.querySelector('[data-attendance-select]');
    if (!select) {
        return;
    }

    const panels = {
        physical: form.querySelector('[data-attendance-panel="physical"]'),
        online: form.querySelector('[data-attendance-panel="online"]'),
    };

    const render = () => {
        Object.entries(panels).forEach(([mode, panel]) => {
            if (panel) {
                panel.hidden = select.value !== mode;
            }
        });
    };

    select.addEventListener('change', render);
    render();
}

function initLiveHints(form) {
    const rules = {
        name: (value) => (value.trim().length < 2 ? 'Enter at least 2 characters.' : ''),
        email: (value) => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) ? '' : 'Use a valid address, for example name@example.test.'),
    };

    Object.entries(rules).forEach(([name, rule]) => {
        const field = form.querySelector(`[name="${name}"]`);
        const hint = form.querySelector(`[data-hint="${name}"]`);
        if (!field || !hint) {
            return;
        }

        const validate = () => {
            const message = field.value === '' ? '' : rule(field.value);
            hint.textContent = message;
            hint.classList.toggle('text-danger', message !== '');
            field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
        };

        field.addEventListener('blur', validate);
        field.addEventListener('input', () => {
            if (field.getAttribute('aria-invalid') === 'true') {
                validate();
            }
        });
    });
}
