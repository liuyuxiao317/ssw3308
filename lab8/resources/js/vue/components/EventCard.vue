<script setup>
defineProps({
    event: {
        type: Object,
        required: true,
    },
    selected: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['select', 'register']);
</script>

<template>
    <div class="col-12 col-md-6 col-lg-4">
        <article class="card event-card h-100" data-event-card :data-event-id="event.id"
                 :class="{ 'border-primary': selected }"
                 :aria-current="selected ? 'true' : null">
            <div class="card-body d-flex flex-column">
                <h3 class="card-title h5" data-testid="event-title">{{ event.title }}</h3>
                <p class="mb-2">
                    <span class="badge bg-primary">{{ event.category }}</span>
                    <span class="badge bg-secondary">{{ event.status }}</span>
                    <span v-if="event.full" class="badge bg-danger">Full</span>
                </p>
                <p class="card-text">{{ event.description }}</p>
                <p class="text-muted small mb-3" data-testid="event-seats">
                    {{ event.starts_at_label }} &middot; {{ event.venue }}<br>
                    {{ event.registered }} / {{ event.capacity }} registered
                    &middot; {{ event.seats_left }} seats left
                </p>

                <div class="mt-auto d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                            data-testid="details" @click="emit('select', event)">
                        Details
                    </button>
                    <button type="button" class="btn btn-primary btn-sm"
                            data-testid="register"
                            :disabled="event.full || event.status !== 'open'"
                            @click="emit('register', event)">
                        Register
                    </button>
                </div>
            </div>
        </article>
    </div>
</template>
