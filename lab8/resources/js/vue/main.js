import { createApp } from 'vue';
import EventExplorer from './EventExplorer.vue';

const mountPoint = document.querySelector('#event-explorer');

if (mountPoint) {
    createApp(EventExplorer, {
        apiBase: mountPoint.dataset.apiBase,
        csrfToken: mountPoint.dataset.csrfToken,
        loginUrl: mountPoint.dataset.loginUrl,
        initialUser: mountPoint.dataset.user ? JSON.parse(mountPoint.dataset.user) : null,
    }).mount(mountPoint);
}
