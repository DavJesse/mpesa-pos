<template>
    <section :class="['ui-card', { 'ui-card--elevated': elevated }]">
        <header v-if="title || subtitle || $slots['header-right']" class="ui-card__header">
            <div class="ui-card__titles">
                <h2 v-if="title" class="ui-card__title">{{ title }}</h2>
                <p v-if="subtitle" class="ui-card__subtitle">{{ subtitle }}</p>
            </div>
            <div v-if="$slots['header-right']" class="ui-card__header-right">
                <slot name="header-right" />
            </div>
        </header>

        <div :class="['ui-card__body', `ui-card__body--pad-${padding}`]">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="ui-card__footer">
            <slot name="footer" />
        </footer>
    </section>
</template>

<script setup>
defineProps({
    title: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    padding: {
        type: String,
        default: 'md',
        validator: (v) => ['none', 'sm', 'md', 'lg'].includes(v),
    },
    elevated: {
        type: Boolean,
        default: false,
    },
});
</script>

<style scoped>
.ui-card {
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
    overflow: hidden;
}

.ui-card--elevated {
    background-color: var(--bg-elevated);
}

.ui-card__header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 18px 20px 0;
}

.ui-card__title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: var(--text-primary);
}

.ui-card__subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.ui-card__body--pad-none {
    padding: 0;
}

.ui-card__body--pad-sm {
    padding: 12px 16px;
}

.ui-card__body--pad-md {
    padding: 18px 20px;
}

.ui-card__body--pad-lg {
    padding: 24px;
}

.ui-card__footer {
    padding: 14px 20px;
    border-top: 1px solid var(--border-subtle);
    background-color: var(--bg-surface);
}
</style>
