<template>
    <div class="ui-field">
        <label v-if="label" :for="selectId" class="ui-field__label">{{ label }}</label>
        <div :class="['ui-select-wrap', { 'ui-select-wrap--error': !!error }]">
            <select
                :id="selectId"
                :value="modelValue"
                :disabled="disabled"
                class="ui-select"
                @change="$emit('update:modelValue', $event.target.value)"
            >
                <option v-if="placeholder" value="">{{ placeholder }}</option>
                <option
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <ChevronDown class="ui-select__chevron" :size="16" />
        </div>
        <p v-if="error" class="ui-field__error">{{ error }}</p>
    </div>
</template>

<script setup>
import { ChevronDown } from 'lucide-vue-next';

defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    options: {
        type: Array,
        required: true,
    },
    placeholder: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);

const selectId = `ui-select-${Math.random().toString(36).slice(2, 9)}`;
</script>

<style scoped>
.ui-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.ui-field__label {
    font-size: 13px;
    font-weight: 500;
    color: var(--text-primary);
}

.ui-select-wrap {
    position: relative;
    display: flex;
    align-items: center;
    min-height: 44px;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 8px;
}

.ui-select-wrap:focus-within {
    border-color: var(--cta-primary);
    box-shadow: 0 0 0 3px var(--ring-focus);
}

.ui-select-wrap--error {
    border-color: var(--status-failed-fg);
}

.ui-select {
    width: 100%;
    appearance: none;
    background: transparent;
    border: none;
    outline: none;
    color: var(--text-primary);
    font-family: inherit;
    font-size: 14px;
    padding: 10px 36px 10px 12px;
    cursor: pointer;
}

.ui-select option {
    background-color: var(--bg-surface);
    color: var(--text-primary);
}

.ui-select__chevron {
    position: absolute;
    right: 12px;
    pointer-events: none;
    color: var(--text-secondary);
}

.ui-field__error {
    margin: 0;
    font-size: 12px;
    color: var(--status-failed-fg);
}
</style>
