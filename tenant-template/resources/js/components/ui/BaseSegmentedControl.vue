<template>
    <div :class="['ui-seg', `ui-seg--${size}`, { 'ui-seg--block': block }]" role="tablist">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="tab"
            :aria-selected="modelValue === option.value"
            :class="['ui-seg__item', { 'ui-seg__item--active': modelValue === option.value }]"
            @click="$emit('update:modelValue', option.value)"
        >
            <span>{{ option.label }}</span>
            <span v-if="option.count !== undefined" class="ui-seg__count tabular-nums">
                ({{ option.count }})
            </span>
        </button>
    </div>
</template>

<script setup>
defineProps({
    modelValue: {
        type: [String, Number],
        required: true,
    },
    options: {
        type: Array,
        required: true,
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md'].includes(v),
    },
    block: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);
</script>

<style scoped>
.ui-seg {
    display: inline-flex;
    align-items: center;
    padding: 4px;
    background-color: var(--bg-elevated);
    border: 1px solid var(--border-subtle);
    border-radius: 10px;
    gap: 4px;
}

.ui-seg--block {
    display: flex;
    width: 100%;
}

.ui-seg--block .ui-seg__item {
    flex: 1;
}

.ui-seg__item {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    font-family: inherit;
    font-weight: 500;
    border-radius: 7px;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
    white-space: nowrap;
}

.ui-seg--sm .ui-seg__item {
    padding: 5px 10px;
    font-size: 12px;
}

.ui-seg--md .ui-seg__item {
    padding: 8px 14px;
    font-size: 13px;
}

.ui-seg__item:hover:not(.ui-seg__item--active) {
    color: var(--text-primary);
}

.ui-seg__item--active {
    background-color: var(--bg-surface);
    color: var(--text-primary);
    font-weight: 600;
    border: 1px solid var(--border-subtle);
}

.ui-seg__count {
    font-size: 12px;
    opacity: 0.85;
}
</style>
