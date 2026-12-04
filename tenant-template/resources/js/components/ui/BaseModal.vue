<template>
    <Teleport to="body">
        <Transition name="ui-modal-fade">
            <div
                v-if="open"
                class="ui-modal-backdrop"
                role="dialog"
                aria-modal="true"
                @click.self="closeOnBackdrop && $emit('close')"
            >
                <div :class="['ui-modal', `ui-modal--${size}`]">
                    <header class="ui-modal__header">
                        <div>
                            <h3 class="ui-modal__title">{{ title }}</h3>
                            <p v-if="subtitle" class="ui-modal__subtitle">{{ subtitle }}</p>
                        </div>
                        <button
                            type="button"
                            class="ui-modal__close"
                            aria-label="Close modal"
                            @click="$emit('close')"
                        >
                            <X :size="18" />
                        </button>
                    </header>

                    <div class="ui-modal__body">
                        <slot />
                    </div>

                    <footer v-if="$slots.footer" class="ui-modal__footer">
                        <slot name="footer" />
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { watch, onBeforeUnmount } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    open: {
        type: Boolean,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['sm', 'md', 'lg'].includes(v),
    },
    closeOnBackdrop: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);

function onKeydown(event) {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (typeof document === 'undefined') return;
        document.body.style.overflow = isOpen ? 'hidden' : '';
        if (isOpen) {
            window.addEventListener('keydown', onKeydown);
        } else {
            window.removeEventListener('keydown', onKeydown);
        }
    },
    { immediate: true }
);

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', onKeydown);
    }
});
</script>

<style scoped>
.ui-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 60;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background-color: var(--overlay-backdrop);
}

.ui-modal {
    width: 100%;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 14px;
    overflow: hidden;
}

.ui-modal--sm {
    max-width: 400px;
}
.ui-modal--md {
    max-width: 500px;
}
.ui-modal--lg {
    max-width: 680px;
}

.ui-modal__header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 22px 12px;
}

.ui-modal__title {
    margin: 0;
    font-size: 17px;
    font-weight: 600;
    color: var(--text-primary);
}

.ui-modal__subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.ui-modal__close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: var(--text-secondary);
    cursor: pointer;
}

.ui-modal__close:hover {
    background-color: var(--bg-elevated);
    color: var(--text-primary);
}

.ui-modal__body {
    padding: 8px 22px 20px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.ui-modal__footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 22px;
    border-top: 1px solid var(--border-subtle);
}

.ui-modal-fade-enter-active,
.ui-modal-fade-leave-active {
    transition: opacity 0.15s ease;
}

.ui-modal-fade-enter-from,
.ui-modal-fade-leave-to {
    opacity: 0;
}
</style>
