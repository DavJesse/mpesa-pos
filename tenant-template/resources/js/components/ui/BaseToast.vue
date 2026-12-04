<template>
    <Teleport to="body">
        <div class="ui-toast-stack" aria-live="polite">
            <TransitionGroup name="ui-toast">
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    :class="['ui-toast', `ui-toast--${toast.type}`]"
                >
                    <div class="ui-toast__content">
                        <p class="ui-toast__title">{{ toast.title }}</p>
                        <p v-if="toast.message" class="ui-toast__message">{{ toast.message }}</p>
                    </div>
                    <button
                        type="button"
                        class="ui-toast__close"
                        aria-label="Dismiss notification"
                        @click="dismiss(toast.id)"
                    >
                        <X :size="15" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<script setup>
import { X } from 'lucide-vue-next';
import { useToast } from '../../composables/useToast';

const { toasts, dismiss } = useToast();
</script>

<style scoped>
.ui-toast-stack {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 80;
    display: flex;
    flex-direction: column;
    gap: 10px;
    width: min(360px, calc(100vw - 32px));
}

.ui-toast {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-left-width: 4px;
    border-radius: 10px;
}

.ui-toast--success {
    border-left-color: var(--status-success-fg);
}
.ui-toast--error {
    border-left-color: var(--status-failed-fg);
}
.ui-toast--warning {
    border-left-color: var(--status-pending-fg);
}
.ui-toast--info {
    border-left-color: var(--cta-primary);
}

.ui-toast__title {
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-primary);
}

.ui-toast__message {
    margin: 3px 0 0;
    font-size: 12px;
    color: var(--text-secondary);
}

.ui-toast__close {
    border: none;
    background: transparent;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 2px;
}

.ui-toast-enter-active,
.ui-toast-leave-active {
    transition: all 0.2s ease;
}
.ui-toast-enter-from,
.ui-toast-leave-to {
    opacity: 0;
    transform: translateY(8px);
}
</style>
