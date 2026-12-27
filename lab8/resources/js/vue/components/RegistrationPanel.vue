<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
    message: {
        type: String,
        default: '',
    },
    success: {
        type: String,
        default: '',
    },
    submitting: {
        type: Boolean,
        default: false,
    },
    user: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['submit', 'close']);

const summary = ref(null);

const form = reactive({
    name: '',
    email: '',
    attendance_mode: '',
    terms: false,
});

const fieldError = (field) => props.errors[field]?.[0] ?? '';

const hints = computed(() => ({
    name: form.name !== '' && form.name.trim().length < 2 ? 'Use at least 2 characters.' : '',
    email: form.email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email) ? 'Use a valid address, for example name@example.test.' : '',
}));

const errorsPresent = computed(() => Object.keys(props.errors).length > 0);

watch(errorsPresent, async (present) => {
    if (!present) {
        return;
    }

    await nextTick();
    summary.value?.focus();
}, { flush: 'post' });

const submit = () => {
    emit('submit', {
        name: form.name,
        email: form.email,
        attendance_mode: form.attendance_mode,
        terms: form.terms ? '1' : '',
    });
};
</script>

<template>
    <section class="card mt-4" aria-labelledby="registration-heading" tabindex="-1"
             data-testid="registration-panel">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <h2 id="registration-heading" class="h5">Register for {{ event.title }}</h2>
                <button type="button" class="btn btn-sm btn-link" data-testid="registration-close" @click="emit('close')">
                    Close
                </button>
            </div>

            <p class="text-muted small mb-3" data-testid="registration-seats">
                {{ event.registered }} / {{ event.capacity }} registered &middot; {{ event.seats_left }} seats left
            </p>

            <p v-if="user" class="small text-muted mb-3" data-testid="registration-identity">
                Registering as <strong>{{ user.name }}</strong> ({{ user.email }})
            </p>

            <div v-if="success" class="alert alert-success" role="status" data-testid="registration-success">
                {{ success }}
            </div>

            <div v-if="message" ref="summary" class="alert alert-danger" role="alert" tabindex="-1"
                 data-testid="registration-error-summary">
                {{ message }}
                <ul class="mb-0 mt-1">
                    <li v-for="(messages, field) in errors" :key="field">{{ messages[0] }}</li>
                </ul>
            </div>

            <form novalidate @submit.prevent="submit">
                <div class="row g-3">
                    <!-- Lab 7: a signed-in student registers themselves, so the
                         identity fields only exist for the anonymous legacy flow. -->
                    <template v-if="!user">
                        <div class="col-md-6">
                            <label for="vue-name" class="form-label">Name</label>
                            <input id="vue-name" v-model="form.name" type="text" maxlength="100"
                                   class="form-control" :class="{ 'is-invalid': fieldError('name') }"
                                   data-testid="registration-name" :disabled="submitting">
                            <small v-if="hints.name" class="form-text text-danger">{{ hints.name }}</small>
                            <div v-if="fieldError('name')" class="invalid-feedback">{{ fieldError('name') }}</div>
                        </div>

                        <div class="col-md-6">
                            <label for="vue-email" class="form-label">Email</label>
                            <input id="vue-email" v-model="form.email" type="email" maxlength="150"
                                   class="form-control" :class="{ 'is-invalid': fieldError('email') }"
                                   data-testid="registration-email" :disabled="submitting">
                            <small v-if="hints.email" class="form-text text-danger">{{ hints.email }}</small>
                            <div v-if="fieldError('email')" class="invalid-feedback">{{ fieldError('email') }}</div>
                        </div>
                    </template>

                    <div class="col-md-6">
                        <label for="vue-attendance" class="form-label">Attendance</label>
                        <select id="vue-attendance" v-model="form.attendance_mode" class="form-select"
                                :class="{ 'is-invalid': fieldError('attendance_mode') }"
                                data-testid="registration-attendance" :disabled="submitting">
                            <option value="" disabled>Choose an option</option>
                            <option value="physical">On campus</option>
                            <option value="online">Online</option>
                        </select>
                        <div v-if="fieldError('attendance_mode')" class="invalid-feedback">{{ fieldError('attendance_mode') }}</div>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input id="vue-terms" v-model="form.terms" type="checkbox"
                                   class="form-check-input" :class="{ 'is-invalid': fieldError('terms') }"
                                   data-testid="registration-terms" :disabled="submitting">
                            <label for="vue-terms" class="form-check-label">I accept the registration terms.</label>
                            <div v-if="fieldError('terms')" class="invalid-feedback">{{ fieldError('terms') }}</div>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary" data-testid="registration-submit"
                                :disabled="submitting">
                            {{ submitting ? 'Submitting…' : 'Submit registration' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>
</template>
