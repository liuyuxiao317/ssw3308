import 'bootstrap';

import { initEventFilter } from './modules/event-filter.js';
import { initRegistrationForm } from './modules/registration-form.js';
import { initAvailability } from './modules/availability.js';
import { initConfirmForms } from './modules/confirm.js';

document.addEventListener('DOMContentLoaded', () => {
    initEventFilter();
    initRegistrationForm();
    initAvailability();
    initConfirmForms();
});
