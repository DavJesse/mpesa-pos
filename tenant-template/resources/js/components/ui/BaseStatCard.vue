<template>
    <div class="ui-stat">
        <span class="ui-stat__label">{{ label }}</span>
        <span :class="['ui-stat__value', `ui-stat__value--${tone}`, { 'tabular-nums': tabularNums }]">
            {{ value }}
        </span>
    </div>
</template>

<script setup>
defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    tone: {
        type: String,
        default: 'default',
        validator: (v) => ['default', 'success', 'pending', 'failed'].includes(v),
    },
    tabularNums: {
        type: Boolean,
        default: true,
    },
});
</script>

<style scoped>
.ui-stat {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 16px 18px;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
}

.ui-stat__label {
    font-size: 12px;
    font-weight: 500;
    color: var(--text-secondary);
}

.ui-stat__value {
    font-size: 22px;
    font-weight: 700;
    line-height: 1.2;
}

.ui-stat__value--default {
    color: var(--text-primary);
}
.ui-stat__value--success {
    color: var(--status-success-fg);
}
.ui-stat__value--pending {
    color: var(--status-pending-fg);
}
.ui-stat__value--failed {
    color: var(--status-failed-fg);
}
</style>
