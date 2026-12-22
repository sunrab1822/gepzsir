<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const page = usePage<SharedData>();
const visible = ref(true);

const success = computed(() => page.props.flash?.success);
const error = computed(() => page.props.flash?.error);

watch([success, error], () => {
    visible.value = true;
    if (success.value || error.value) {
        setTimeout(() => (visible.value = false), 5000);
    }
});
</script>

<template>
    <div v-if="visible && (success || error)" class="pointer-events-none fixed right-4 top-4 z-50 flex flex-col gap-2">
        <div
            v-if="success"
            class="pointer-events-auto rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 shadow-lg dark:border-green-800 dark:bg-green-950 dark:text-green-200"
        >
            {{ success }}
        </div>
        <div
            v-if="error"
            class="pointer-events-auto rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-lg dark:border-red-800 dark:bg-red-950 dark:text-red-200"
        >
            {{ error }}
        </div>
    </div>
</template>
