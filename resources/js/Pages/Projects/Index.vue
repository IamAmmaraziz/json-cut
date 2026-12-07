<script setup>
import { Link } from '@inertiajs/vue3';
import Shell from '../../Components/Shell.vue';

defineProps({
    projects: { type: Array, required: true },
});
</script>

<template>
    <Shell>
        <div class="mb-8 flex items-end justify-between">
            <div>
                <p class="text-xs tracking-[0.2em] text-[#e4b15a]">STUDIO</p>
                <h1 class="mt-2 text-3xl font-semibold">Projects</h1>
            </div>
            <Link href="/projects/new" class="rounded-full bg-[#e4b15a] px-4 py-2 text-sm font-semibold text-[#1a140c]">New project</Link>
        </div>
        <div v-if="projects.length === 0" class="rounded-2xl border border-dashed border-[#3a342c] px-6 py-16 text-[#b7aa9a]">
            No films yet. Paste a script to split it into scenes.
        </div>
        <div v-else class="grid gap-3">
            <Link v-for="project in projects" :key="project.id" :href="`/projects/${project.id}`" class="flex items-center justify-between rounded-2xl border border-[#2a261f] bg-[#171410] px-5 py-4 hover:border-[#e4b15a]">
                <div>
                    <p class="text-lg">{{ project.title }}</p>
                    <p class="text-sm text-[#b7aa9a]">{{ project.timing_mode === 'estimated' ? 'Estimated timing' : 'Timed to audio' }}</p>
                </div>
                <span class="text-xs tracking-widest text-[#e4b15a]">{{ project.status }}</span>
            </Link>
        </div>
    </Shell>
</template>
