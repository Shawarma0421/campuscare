<script setup>
import { STATUS_CLASSES, STATUS_LABELS } from '../lib/format';

defineProps({
    status: { type: String, required: true },
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
        :class="STATUS_CLASSES[status] || 'bg-soft text-muted'"
    >
        {{ STATUS_LABELS[status] || status }}
    </span>
</template>
