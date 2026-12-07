<script setup>
import Shell from '../../Components/Shell.vue';

defineProps({
    checks: { type: Array, required: true },
});
</script>

<template>
    <Shell>
        <p class="text-xs tracking-[0.2em] text-[#e4b15a]">FOUNDATION</p>
        <h1 class="mt-2 text-3xl font-semibold">System check</h1>
        <ul class="mt-6 space-y-3">
            <li v-for="check in checks" :key="check.name" class="rounded-2xl border border-[#2a261f] px-4 py-3">
                <p class="text-sm" :class="check.ok ? 'text-[#9dce96]' : 'text-[#e15b64]'">{{ check.ok ? 'OK' : 'FAIL' }} · {{ check.name }}</p>
                <p class="mt-1 text-sm text-[#d9cbb8] whitespace-pre-wrap">{{ check.detail }}</p>
            </li>
        </ul>
    </Shell>
</template>
