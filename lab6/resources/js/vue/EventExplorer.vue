<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import EventCard from './components/EventCard.vue';
import FilterPanel from './components/FilterPanel.vue';
import RegistrationPanel from './components/RegistrationPanel.vue';
import { ApiError, ValidationError, createEventsApi } from './services/events-api.js';

const props = defineProps({
    apiBase: {
        type: String,
        required: true,
    },
    csrfToken: {
        type: String,
        required: true,
    },
});

const categories = ['Sports', 'Technology', 'Academic', 'Culture'];

const api = createEventsApi({ baseUrl: props.apiBase, csrfToken: props.csrfToken });

const filters = reactive({ q: '', category: '', availability: '' });
const page = ref(1);
const events = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0, per_page: 9 });
const status = ref('loading'); 
const errorMessage = ref('');
const selected = ref(null);
const panelRef = ref(null);

const registration = reactive({
    errors: {},
    message: '',
    success: '',
    submitting: false,
});

let controller = null;
let debounceTimer = null;

const liveMessage = computed(() => {
    if (status.value === 'loading') {
        return 'Loading events.';
    }

    if (status.value === 'error') {
        return 'The event list could not be loaded.';
    }

    if (status.value === 'empty') {
        return 'No events match these filters.';
    }

    return `${meta.value.total} events found. Page ${meta.value.current_page} of ${meta.value.last_page}.`;
});

const paramsFor = (pageNumber) => {
    const params = {
        q: filters.q,
        category: filters.category,
        availability: filters.availability,
    };

    if (pageNumber > 1) {
        params.page = pageNumber;
    }

    return Object.fromEntries(Object.entries(params).filter(([, value]) => value !== ''));
};

const syncUrl = (pageNumber) => {
    const url = new URL(window.location.href);
    url.search = '';
    Object.entries(paramsFor(pageNumber)).forEach(([key, value]) => {
        url.searchParams.set(key, String(value));
    });
    window.history.pushState({}, '', url);
};

const applyUrlState = () => {
    const params = new URLSearchParams(window.location.search);
    filters.q = params.get('q') ?? '';
    filters.category = params.get('category') ?? '';
    filters.availability = params.get('availability') ?? '';
    page.value = Math.max(1, Number(params.get('page') ?? 1) || 1);
};

const load = async (pageNumber = page.value, { push = false } = {}) => {
    if (controller) {
        controller.abort();
    }

    controller = new AbortController();
    status.value = 'loading';
    errorMessage.value = '';
    page.value = pageNumber;

    if (push) {
        syncUrl(pageNumber);
    }

    try {
        const payload = await api.list(paramsFor(pageNumber), { signal: controller.signal });

        events.value = payload?.data ?? [];
        meta.value = payload?.meta ?? meta.value;
        status.value = events.value.length === 0 ? 'empty' : 'ready';
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        errorMessage.value = error instanceof ApiError
            ? 'The event service is unavailable right now.'
            : 'Something went wrong while loading events.';
        events.value = [];
        status.value = 'error';
    }
};

const onFiltersChanged = (next) => {
    filters.q = next.q;
    filters.category = next.category;
    filters.availability = next.availability;
    selected.value = null;

    window.clearTimeout(debounceTimer);
    debounceTimer = window.setTimeout(() => load(1, { push: true }), 300);
};

const retry = () => load(page.value);

const goToPage = (target) => {
    if (target < 1 || target > meta.value.last_page || target === page.value) {
        return;
    }

    load(target, { push: true });
};

const selectEvent = async (event) => {
    selected.value = event;
    registration.errors = {};
    registration.message = '';
    registration.success = '';


    await nextTick();
    const panel = panelRef.value?.$el;

    if (panel) {
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        panel.focus({ preventScroll: true });
    }
};

const openRegistration = (event) => {
    selectEvent(event);
};

const closeRegistration = () => {
    selected.value = null;
};

const submitRegistration = async (payload) => {
    if (!selected.value) {
        return;
    }

    registration.submitting = true;
    registration.errors = {};
    registration.message = '';
    registration.success = '';

    try {
        const result = await api.register({ ...payload, event_id: selected.value.id });
        const updated = result.event;

        // Update capacity in place: no page reload, no re-fetch of the list.
        const index = events.value.findIndex((item) => item.id === updated.id);

        if (index !== -1) {
            events.value[index] = updated;
        }

        selected.value = updated;
        registration.success = `Registration received for ${updated.title}. ${updated.seats_left} seats left.`;
    } catch (error) {
        if (error instanceof ValidationError) {
            registration.errors = error.errors;
            registration.message = error.message;
        } else {
            registration.message = 'The registration could not be submitted. Please try again.';
        }
    } finally {
        registration.submitting = false;
    }
};

const onPopState = () => {
    applyUrlState();
    load(page.value);
};

onMounted(() => {
    applyUrlState();
    load(page.value);
    window.addEventListener('popstate', onPopState);
});

onBeforeUnmount(() => {
    window.removeEventListener('popstate', onPopState);
    window.clearTimeout(debounceTimer);

    if (controller) {
        controller.abort();
    }
});
</script>

<template>
    <div class="event-explorer">
        <FilterPanel
            :model-value="filters"
            :categories="categories"
            :disabled="status === 'loading'"
            @update:model-value="onFiltersChanged"
        />

        <p class="visually-hidden" role="status" aria-live="polite" data-testid="live-status">
            {{ liveMessage }}
        </p>

        <div v-if="status === 'loading'" class="alert alert-secondary" role="status" data-testid="state-loading">
            Loading events…
        </div>

        <div v-else-if="status === 'error'" class="alert alert-danger" role="alert" data-testid="state-error">
            <p class="mb-2">{{ errorMessage }}</p>
            <button type="button" class="btn btn-sm btn-outline-danger" data-testid="retry" @click="retry">
                Retry
            </button>
        </div>

        <div v-else-if="status === 'empty'" class="alert alert-info" role="status" data-testid="state-empty">
            No events match these filters.
        </div>

        <template v-else>
            <div class="row g-4" data-testid="event-grid">
                <EventCard
                    v-for="event in events"
                    :key="event.id"
                    :event="event"
                    :selected="selected?.id === event.id"
                    @select="selectEvent"
                    @register="openRegistration"
                />
            </div>

            <nav class="d-flex justify-content-between align-items-center mt-4" aria-label="Event pages">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-testid="page-prev"
                        :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)">
                    Previous
                </button>

                <span class="text-muted small" data-testid="page-status">
                    Page {{ meta.current_page }} of {{ meta.last_page }}
                    &middot; {{ meta.total }} {{ meta.total === 1 ? 'event' : 'events' }}
                </span>

                <button type="button" class="btn btn-outline-secondary btn-sm" data-testid="page-next"
                        :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)">
                    Next
                </button>
            </nav>
        </template>

        <RegistrationPanel
            v-if="selected"
            ref="panelRef"
            :event="selected"
            :errors="registration.errors"
            :message="registration.message"
            :success="registration.success"
            :submitting="registration.submitting"
            @submit="submitRegistration"
            @close="closeRegistration"
        />
    </div>
</template>
