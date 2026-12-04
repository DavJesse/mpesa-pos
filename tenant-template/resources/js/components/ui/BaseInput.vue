<template>
    <div class="ui-field">
        <div v-if="label || $slots['label-right']" class="ui-field__header">
            <label v-if="label" :for="inputId" class="ui-field__label">{{ label }}</label>
            <slot name="label-right" />
        </div>

        <div
            :class="[
                'ui-input-wrap',
                {
                    'ui-input-wrap--error': !!error,
                    'ui-input-wrap--disabled': disabled,
                    'ui-input-wrap--lg': size === 'lg',
                },
            ]"
        >
            <span v-if="$slots['icon-left']" class="ui-input__icon">
                <slot name="icon-left" />
            </span>

            <span v-if="prefix" class="ui-input__affix ui-input__affix--prefix">{{ prefix }}</span>

            <input
                :id="inputId"
                ref="inputRef"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :disabled="disabled"
                :readonly="readonly"
                :autofocus="autofocus"
                :inputmode="inputmode"
                :autocomplete="autocomplete"
                :class="['ui-input', { 'tabular-nums': tabularNums }]"
                @input="$emit('update:modelValue', $event.target.value)"
                @keydown.enter="$emit('enter', $event)"
                @blur="$emit('blur', $event)"
                @focus="$emit('focus', $event)"
            />

            <span v-if="suffix" class="ui-input__affix ui-input__affix--suffix">{{ suffix }}</span>

            <div v-if="$slots.suffix" class="ui-input__slot-suffix">
                <slot name="suffix" />
            </div>
        </div>

        <p v-if="error" class="ui-field__error">{{ error }}</p>
        <p v-else-if="hint" class="ui-field__hint">{{ hint }}</p>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    type: {
        type: String,
        default: 'text',
    },
    label: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: '',
    },
    hint: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
    prefix: {
        type: String,
        default: '',
    },
    suffix: {
        type: String,
        default: '',
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['md', 'lg'].includes(v),
    },
    tabularNums: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    readonly: {
        type: Boolean,
        default: false,
    },
    autofocus: {
        type: Boolean,
        default: false,
    },
    inputmode: {
        type: String,
        default: undefined,
    },
    autocomplete: {
        type: String,
        default: 'off',
    },
});

defineEmits(['update:modelValue', 'enter', 'blur', 'focus']);

const inputRef = ref(null);
const inputId = `ui-input-${Math.random().toString(36).slice(2, 9)}`;

onMounted(() => {
    if (props.autofocus && inputRef.value) {
        inputRef.value.focus();
    }
});

defineExpose({
    focus: () => inputRef.value?.focus(),
    select: () => inputRef.value?.select(),
});
</script>

<style scoped>
.ui-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.ui-field__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.ui-field__label {
    font-size: 13px;
    font-weight: 500;
    color: var(--text-primary);
}

.ui-input-wrap {
    display: flex;
    align-items: center;
    min-height: 44px;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 8px;
    overflow: hidden;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ui-input-wrap--lg {
    min-height: 54px;
}

.ui-input-wrap:focus-within:not(.ui-input-wrap--disabled) {
    border-color: var(--cta-primary);
    box-shadow: 0 0 0 3px var(--ring-focus);
}

.ui-input-wrap--error {
    border-color: var(--status-failed-fg);
}

.ui-input-wrap--disabled {
    opacity: 0.6;
    background-color: var(--bg-elevated);
}

.ui-input__icon {
    display: inline-flex;
    align-items: center;
    padding-left: 12px;
    color: var(--text-secondary);
}

.ui-input__affix {
    display: inline-flex;
    align-items: center;
    align-self: stretch;
    padding: 0 12px;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-secondary);
    background-color: var(--bg-elevated);
}

.ui-input__affix--prefix {
    border-right: 1px solid var(--border-subtle);
}

.ui-input__affix--suffix {
    border-left: 1px solid var(--border-subtle);
}

.ui-input {
    flex: 1;
    width: 100%;
    min-width: 0;
    border: none;
    outline: none;
    background: transparent;
    color: var(--text-primary);
    font-family: inherit;
    font-size: 14px;
    padding: 10px 12px;
}

.ui-input-wrap--lg .ui-input {
    font-size: 20px;
    font-weight: 600;
}

.ui-input::placeholder {
    color: var(--text-secondary);
    opacity: 0.75;
}

.ui-input__slot-suffix {
    display: inline-flex;
    align-items: center;
    padding-right: 8px;
}

.ui-field__error {
    margin: 0;
    font-size: 12px;
    color: var(--status-failed-fg);
}

.ui-field__hint {
    margin: 0;
    font-size: 12px;
    color: var(--text-secondary);
}
</style>
