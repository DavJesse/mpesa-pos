<template>
    <span :class="['ui-badge', `ui-badge--${variant}`, `ui-badge--${size}`]">
        <span v-if="dot" class="ui-badge__dot" aria-hidden="true" />
        <slot name="icon" />
        <span><slot /></span>
    </span>
</template>

<script setup>
defineProps({
    variant: {
        type: String,
        default: 'neutral',
        validator: (v) => ['success', 'pending', 'failed', 'neutral', 'accent'].includes(v),
    },
    size: {
        type: String,
        default: 'sm',
        validator: (v) => ['sm', 'md'].includes(v),
    },
    dot: {
        type: Boolean,
        default: false,
    },
});
</script>

<style scoped>
.ui-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    font-weight: 600;
    line-height: 1;
    white-space: nowrap;
}

.ui-badge--sm {
    padding: 4px 10px;
    font-size: 12px;
}

.ui-badge--md {
    padding: 6px 12px;
    font-size: 13px;
}

.ui-badge__dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background-color: currentColor;
}

.ui-badge--success {
    color: var(--status-success-fg);
    background-color: var(--status-success-bg);
}

.ui-badge--pending {
    color: var(--status-pending-fg);
    background-color: var(--status-pending-bg);
}

.ui-badge--failed {
    color: var(--status-failed-fg);
    background-color: var(--status-failed-bg);
}

.ui-badge--neutral {
    color: var(--text-secondary);
    background-color: var(--bg-elevated);
}

.ui-badge--accent {
    color: var(--nav-active-fg);
    background-color: var(--nav-active-bg);
    border: 1px solid var(--nav-active-border);
}
</style>
