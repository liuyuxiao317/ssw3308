<script setup>
const props = defineProps({
    modelValue: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const update = (patch) => {
    // A fresh object keeps the parent's filter state the single source of truth.
    emit('update:modelValue', { ...props.modelValue, ...patch });
};

const reset = () => update({ q: '', category: '', availability: '' });
</script>

<template>
    <form class="row g-2 align-items-end mb-3" data-testid="filter-panel" @submit.prevent>
        <div class="col-12 col-md-4">
            <label for="vue-q" class="form-label">Search</label>
            <input id="vue-q" type="search" class="form-control" data-testid="filter-q"
                   placeholder="Title or venue" :value="modelValue.q" :disabled="disabled"
                   @input="update({ q: $event.target.value })">
        </div>

        <div class="col-6 col-md-3">
            <label for="vue-category" class="form-label">Category</label>
            <select id="vue-category" class="form-select" data-testid="filter-category"
                    :value="modelValue.category" :disabled="disabled"
                    @change="update({ category: $event.target.value })">
                <option value="">Any category</option>
                <option v-for="category in categories" :key="category" :value="category">
                    {{ category }}
                </option>
            </select>
        </div>

        <div class="col-6 col-md-3">
            <label for="vue-availability" class="form-label">Availability</label>
            <select id="vue-availability" class="form-select" data-testid="filter-availability"
                    :value="modelValue.availability" :disabled="disabled"
                    @change="update({ availability: $event.target.value })">
                <option value="">Any</option>
                <option value="available">Seats left</option>
                <option value="full">Full</option>
            </select>
        </div>

        <div class="col-12 col-md-2">
            <button type="button" class="btn btn-outline-secondary w-100"
                    data-testid="filter-reset" :disabled="disabled" @click="reset">
                Reset
            </button>
        </div>
    </form>
</template>
