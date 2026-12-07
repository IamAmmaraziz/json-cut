<script setup>
import { Link } from '@inertiajs/vue3';
import Shell from '../../Components/Shell.vue';

defineProps({
    project: { type: Object, required: true },
    log: { type: Object, required: true },
});
</script>

<template>
    <Shell>
        <Link :href="`/projects/${project.id}`" class="text-sm text-[#e4b15a]">Back to {{ project.title }}</Link>
        <h1 class="mt-3 text-2xl">{{ log.kind }} · {{ log.model }}</h1>
        <p class="mt-1 text-sm text-[#b7aa9a]">{{ log.input_tokens }} in · {{ log.output_tokens }} out · ${{ log.estimated_usd }}</p>
        <h2 class="mt-6 text-sm tracking-widest text-[#b7aa9a]">REQUEST</h2>
        <pre class="mt-2 max-h-[40vh] overflow-auto rounded-xl bg-[#171410] p-4 text-xs whitespace-pre-wrap">{{ log.request }}</pre>
        <h2 class="mt-6 text-sm tracking-widest text-[#b7aa9a]">RESPONSE</h2>
        <pre class="mt-2 max-h-[40vh] overflow-auto rounded-xl bg-[#171410] p-4 text-xs whitespace-pre-wrap">{{ log.response }}</pre>
    </Shell>
</template>
