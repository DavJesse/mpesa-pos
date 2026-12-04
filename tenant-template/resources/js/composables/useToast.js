import { ref } from 'vue';

const toasts = ref([]);
let nextId = 1;

export function useToast() {
    function push({ title, message = '', type = 'info', duration = 3500 }) {
        const id = nextId++;
        toasts.value.push({ id, title, message, type });

        if (duration > 0) {
            setTimeout(() => dismiss(id), duration);
        }

        return id;
    }

    function dismiss(id) {
        toasts.value = toasts.value.filter((item) => item.id !== id);
    }

    return {
        toasts,
        push,
        dismiss,
        success: (title, message = '') => push({ title, message, type: 'success' }),
        error: (title, message = '') => push({ title, message, type: 'error', duration: 5000 }),
        warning: (title, message = '') => push({ title, message, type: 'warning' }),
        info: (title, message = '') => push({ title, message, type: 'info' }),
    };
}
