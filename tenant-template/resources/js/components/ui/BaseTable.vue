<template>
    <div class="ui-table-card">
        <div class="ui-table-scroll">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            :class="[
                                'ui-table__th',
                                `ui-table__align--${col.align || 'left'}`,
                            ]"
                        >
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>

                <tbody v-if="loading">
                    <tr v-for="n in 4" :key="n" class="ui-table__row">
                        <td :colspan="columns.length" class="ui-table__td">
                            <div class="ui-table__skeleton" />
                        </td>
                    </tr>
                </tbody>

                <tbody v-else-if="!rows || rows.length === 0">
                    <tr>
                        <td :colspan="columns.length" class="ui-table__empty">
                            <slot name="empty">
                                <p class="ui-table__empty-title">{{ emptyTitle }}</p>
                                <p v-if="emptyDescription" class="ui-table__empty-desc">
                                    {{ emptyDescription }}
                                </p>
                            </slot>
                        </td>
                    </tr>
                </tbody>

                <tbody v-else>
                    <tr
                        v-for="(row, index) in rows"
                        :key="row.id ?? index"
                        :class="['ui-table__row', { 'ui-table__row--clickable': clickable }]"
                        @click="clickable && $emit('row-click', row)"
                    >
                        <td
                            v-for="col in columns"
                            :key="col.key"
                            :class="[
                                'ui-table__td',
                                `ui-table__align--${col.align || 'left'}`,
                                { 'tabular-nums': col.tabular },
                            ]"
                        >
                            <slot
                                :name="`cell-${col.key}`"
                                :row="row"
                                :value="row[col.key]"
                            >
                                {{ row[col.key] }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <footer v-if="pagination || $slots.footer" class="ui-table__footer">
            <slot name="footer">
                <span class="ui-table__page-info tabular-nums">
                    Showing {{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total || 0 }}
                </span>
                <div class="ui-table__page-actions">
                    <BaseButton
                        variant="outline"
                        size="sm"
                        :disabled="pagination.current_page <= 1"
                        @click="$emit('page-change', pagination.current_page - 1)"
                    >
                        Prev
                    </BaseButton>
                    <BaseButton
                        variant="outline"
                        size="sm"
                        :disabled="pagination.current_page >= pagination.last_page"
                        @click="$emit('page-change', pagination.current_page + 1)"
                    >
                        Next
                    </BaseButton>
                </div>
            </slot>
        </footer>
    </div>
</template>

<script setup>
import BaseButton from './BaseButton.vue';

defineProps({
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
    clickable: {
        type: Boolean,
        default: false,
    },
    emptyTitle: {
        type: String,
        default: 'No records found',
    },
    emptyDescription: {
        type: String,
        default: '',
    },
    pagination: {
        type: Object,
        default: null,
    },
});

defineEmits(['page-change', 'row-click']);
</script>

<style scoped>
.ui-table-card {
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 12px;
    overflow: hidden;
}

.ui-table-scroll {
    width: 100%;
    overflow-x: auto;
}

.ui-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.ui-table__th {
    padding: 12px 16px;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-secondary);
    background-color: var(--bg-elevated);
    border-bottom: 1px solid var(--border-subtle);
    white-space: nowrap;
}

.ui-table__row {
    border-bottom: 1px solid var(--border-subtle);
    transition: background-color 0.12s ease;
}

.ui-table__row:last-child {
    border-bottom: none;
}

.ui-table__row:hover {
    background-color: var(--bg-elevated);
}

.ui-table__row--clickable {
    cursor: pointer;
}

.ui-table__td {
    padding: 14px 16px;
    font-size: 14px;
    color: var(--text-primary);
    vertical-align: middle;
}

.ui-table__align--left {
    text-align: left;
}
.ui-table__align--right {
    text-align: right;
}
.ui-table__align--center {
    text-align: center;
}

.ui-table__empty {
    padding: 40px 16px;
    text-align: center;
}

.ui-table__empty-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-primary);
}

.ui-table__empty-desc {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.ui-table__skeleton {
    height: 16px;
    border-radius: 4px;
    background-color: var(--bg-elevated);
    opacity: 0.7;
}

.ui-table__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
    border-top: 1px solid var(--border-subtle);
}

.ui-table__page-info {
    font-size: 13px;
    color: var(--text-secondary);
}

.ui-table__page-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>
