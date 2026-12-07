<script setup>
import { useForm } from '@inertiajs/vue3';
import Shell from '../../Components/Shell.vue';

const form = useForm({
    title: '',
    script: '',
    audio: null,
});

function submit() {
    form.post('/projects', { forceFormData: true });
}
</script>

<template>
    <Shell>
        <p class="text-xs tracking-[0.2em] text-[#e4b15a]">NEW FILM</p>
        <h1 class="mt-2 text-3xl font-semibold">Paste a script</h1>
        <p class="mt-2 max-w-2xl text-[#b7aa9a]">The split is deterministic and does not call a model. Add narration audio if you have it. Without audio, durations are estimated at 150 words per minute and marked estimated.</p>
        <form class="mt-8 max-w-3xl space-y-5" @submit.prevent="submit">
            <label class="block">
                <span class="text-sm text-[#b7aa9a]">Title</span>
                <input v-model="form.title" class="mt-1 w-full rounded-xl border border-[#2a261f] bg-[#171410] px-3 py-2" required>
            </label>
            <label class="block">
                <span class="text-sm text-[#b7aa9a]">Script</span>
                <textarea v-model="form.script" rows="14" class="mt-1 w-full rounded-xl border border-[#2a261f] bg-[#171410] px-3 py-2" required></textarea>
            </label>
            <label class="block">
                <span class="text-sm text-[#b7aa9a]">Narration audio</span>
                <input type="file" accept="audio/*" class="mt-1 block text-sm" @input="form.audio = $event.target.files[0]">
            </label>
            <p v-if="form.errors.script || form.errors.audio || form.errors.title" class="text-sm text-[#e15b64]">
                {{ form.errors.title || form.errors.script || form.errors.audio }}
            </p>
            <button class="rounded-full bg-[#e4b15a] px-5 py-2 text-sm font-semibold text-[#1a140c]" :disabled="form.processing">Create project</button>
        </form>
    </Shell>
</template>
