<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        :class="[
            'ui-btn',
            `ui-btn--${variant}`,
            `ui-btn--${size}`,
            { 'ui-btn--block': block, 'ui-btn--loading': loading },
        ]"
    >
        <span v-if="loading" class="ui-btn__spinner" aria-hidden="true" />
        <slot v-else name="icon-left" />
        <span class="ui-btn__label">
            <slot />
        </span>
        <slot v-if="!loading" name="icon-right" />
    </button>
</template>

<script setup>
defineProps({
    variant: {
        type: String,
        default: 'primary',
        validator: (v) => ['primary', 'secondary', 'outline', 'ghost', 'danger'].includes(v),
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg'].includes(v),
    },
    type: {
        type: String,
        default: 'button',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    block: {
        type: Boolean,
        default: false,
    },
});
</script>

<style scoped>
.ui-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 8px;
    border: 1px solid transparent;
    font-family: inherit;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    white-space: nowrap;
    user-select: none;
}

.ui-btn:focus-visible {
    outline: none;
    box-shadow: 0 0 0 3px var(--ring-focus);
}

.ui-btn:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

/* Sizes (POS touch-friendly targets) */
.ui-btn--sm {
    height: 34px;
    padding: 0 12px;
    font-size: 13px;
}

.ui-btn--md {
    height: 42px;
    padding: 0 16px;
    font-size: 14px;
}

.ui-btn--lg {
    height: 50px;
    padding: 0 22px;
    font-size: 15px;
}

.ui-btn--block {
    width: 100%;
}

/* Variants */
.ui-btn--primary {
    background-color: var(--cta-primary);
    color: var(--cta-text);
}
.ui-btn--primary:hover:not(:disabled) {
    background-color: var(--cta-hover);
}

.ui-btn--secondary {
    background-color: var(--accent-secondary);
    color: var(--accent-secondary-text);
}
.ui-btn--secondary:hover:not(:disabled) {
    opacity: 0.92;
}

.ui-btn--outline {
    background-color: var(--bg-surface);
    border-color: var(--border-subtle);
    color: var(--text-primary);
}
.ui-btn--outline:hover:not(:disabled) {
    background-color: var(--bg-elevated);
}

.ui-btn--ghost {
    background-color: transparent;
    color: var(--text-secondary);
}
.ui-btn--ghost:hover:not(:disabled) {
    background-color: var(--bg-elevated);
    color: var(--text-primary);
}

.ui-btn--danger {
    background-color: var(--status-failed-bg);
    border-color: var(--status-failed-fg);
    color: var(--status-failed-fg);
}
.ui-btn--danger:hover:not(:disabled) {
    opacity: 0.9;
}

.ui-btn__spinner {
    width: 15px;
    height: 15px;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    animation: ui-spin 0.65s linear infinite;
}

@keyframes ui-spin {
    to {
        transform: rotate(360deg);
    }
}
</style>
