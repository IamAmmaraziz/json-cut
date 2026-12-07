<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import Shell from '../../Components/Shell.vue';
import StageView from '../../Components/StageView.vue';

const props = defineProps({
    project: { type: Object, required: true },
    version: { type: Object, default: null },
    versions: { type: Array, required: true },
    reports: { type: Array, required: true },
    cost: { type: Object, required: true },
    logs: { type: Array, required: true },
});

const page = usePage();
const selectedId = ref(props.version?.document?.scenes?.[0]?.id ?? null);
const time = ref(0);
const playing = ref(false);
const showCode = ref(false);
const proposal = ref(null);
let clock = null;

const scenes = computed(() => props.version?.document?.scenes ?? []);
const selected = computed(() => scenes.value.find((scene) => scene.id === selectedId.value) ?? null);
const previewScene = computed(() => {
    if (!selected.value) {
        return null;
    }
    if (proposal.value && proposal.value.scene_id === selected.value.id) {
        return { ...selected.value, code: proposal.value.code, error: null };
    }
    return selected.value;
});

const edit = useForm({
    narration: '',
    duration_s: 0,
    code: '',
    transition_in: 'crossfade',
});
const fix = useForm({ instruction: '' });
const audio = useForm({ audio: null });

watch(selected, (scene) => {
    if (!scene) {
        return;
    }
    edit.narration = scene.narration;
    edit.duration_s = scene.duration_s;
    edit.code = scene.code || '';
    edit.transition_in = scene.transition_in || 'crossfade';
    time.value = 0;
    playing.value = false;
}, { immediate: true });

watch(() => page.props.flash?.proposal, (value) => {
    if (value?.scene_id) {
        proposal.value = value;
    }
}, { immediate: true });

function stop() {
    playing.value = false;
    if (clock) {
        cancelAnimationFrame(clock);
        clock = null;
    }
}

function play() {
    if (!previewScene.value) {
        return;
    }
    stop();
    playing.value = true;
    let last = performance.now();
    const step = (now) => {
        if (!playing.value || !previewScene.value) {
            return;
        }
        time.value = Math.min(previewScene.value.duration_s, time.value + (now - last) / 1000);
        last = now;
        if (time.value >= previewScene.value.duration_s) {
            stop();
            return;
        }
        clock = requestAnimationFrame(step);
    };
    clock = requestAnimationFrame(step);
}

onBeforeUnmount(stop);

function saveScene() {
    edit.patch(`/projects/${props.project.id}/scenes/${selected.value.id}`, { preserveScroll: true });
}

function acceptProposal() {
    edit.code = proposal.value.code;
    proposal.value = null;
    saveScene();
}

function submitFix() {
    fix.post(`/projects/${props.project.id}/scenes/${selected.value.id}/fix`, { preserveScroll: true });
}

const statusClass = {
    ok: 'text-[#9dce96]',
    repaired: 'text-[#e4b15a]',
    error: 'text-[#e15b64]',
    pending: 'text-[#b7aa9a]',
};
</script>

<template>
    <Shell>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs tracking-[0.2em] text-[#e4b15a]">{{ project.style_preset }} · {{ project.timing_mode }}</p>
                <h1 class="mt-1 text-3xl font-semibold">{{ project.title }}</h1>
                <p class="mt-1 text-sm text-[#b7aa9a]">{{ project.status }}<span v-if="project.status_error"> — {{ project.status_error }}</span></p>
            </div>
            <div class="flex flex-wrap gap-2 text-sm">
                <button class="rounded-full border border-[#3a342c] px-4 py-2" @click="router.post(`/projects/${project.id}/generate`)">Generate</button>
                <button class="rounded-full border border-[#3a342c] px-4 py-2" @click="router.post(`/projects/${project.id}/approve`)">Approve storyboard</button>
                <button class="rounded-full border border-[#3a342c] px-4 py-2" @click="router.post(`/projects/${project.id}/render`, { profile: 'draft' })">Render draft</button>
                <button class="rounded-full bg-[#e4b15a] px-4 py-2 font-semibold text-[#1a140c]" @click="router.post(`/projects/${project.id}/render`, { profile: 'final' })">Render final</button>
            </div>
        </div>

        <p v-if="page.props.flash?.status" class="mt-4 text-sm text-[#9dce96]">{{ page.props.flash.status }}</p>
        <p v-if="page.props.flash?.error" class="mt-4 text-sm text-[#e15b64]">{{ page.props.flash.error }}</p>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            <section>
                <div class="grid grid-cols-2 gap-3 xl:grid-cols-3">
                    <button v-for="scene in scenes" :key="scene.id" type="button" class="overflow-hidden rounded-2xl border text-left" :class="scene.id === selectedId ? 'border-[#e4b15a]' : 'border-[#2a261f]'" @click="selectedId = scene.id">
                        <StageView v-if="version" :document="version.document" :scene="scene" :time="scene.duration_s / 2" />
                        <div class="space-y-1 px-3 py-3">
                            <div class="flex justify-between text-xs tracking-widest">
                                <span>{{ scene.id }}</span>
                                <span :class="statusClass[scene.status] || 'text-[#b7aa9a]'">{{ scene.status }}</span>
                            </div>
                            <p class="line-clamp-2 text-sm">{{ scene.narration }}</p>
                            <p class="text-xs text-[#b7aa9a]">{{ Number(scene.duration_s).toFixed(2) }}s · {{ scene.palette || 'no palette' }}</p>
                        </div>
                    </button>
                </div>
            </section>

            <aside v-if="selected && previewScene" class="space-y-4 rounded-2xl border border-[#2a261f] bg-[#171410] p-4">
                <StageView :document="version.document" :scene="previewScene" :time="time" />
                <div class="flex items-center gap-3">
                    <button class="rounded-full border border-[#3a342c] px-3 py-1 text-sm" @click="playing ? stop() : play()">{{ playing ? 'Pause' : 'Play' }}</button>
                    <input v-model.number="time" type="range" min="0" :max="previewScene.duration_s" step="0.01" class="w-full" @input="stop()">
                </div>
                <p v-if="selected.error" class="text-sm text-[#e15b64]">{{ selected.error }}</p>
                <div v-if="selected.repair_history?.length" class="text-xs text-[#b7aa9a]">
                    <p class="tracking-widest">REPAIR HISTORY</p>
                    <p v-for="(entry, index) in selected.repair_history" :key="index" class="mt-1">{{ index + 1 }}. {{ entry.error }}</p>
                </div>
                <label class="block text-sm">
                    <span class="text-[#b7aa9a]">Narration</span>
                    <textarea v-model="edit.narration" rows="3" class="mt-1 w-full rounded-xl border border-[#2a261f] bg-[#100e0c] px-3 py-2" :disabled="!version.editable"></textarea>
                </label>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <label>
                        <span class="text-[#b7aa9a]">Duration</span>
                        <input v-model.number="edit.duration_s" type="number" step="0.1" min="0.3" class="mt-1 w-full rounded-xl border border-[#2a261f] bg-[#100e0c] px-3 py-2" :disabled="!version.editable">
                    </label>
                    <label>
                        <span class="text-[#b7aa9a]">Transition in</span>
                        <select v-model="edit.transition_in" class="mt-1 w-full rounded-xl border border-[#2a261f] bg-[#100e0c] px-3 py-2" :disabled="!version.editable">
                            <option value="crossfade">crossfade</option>
                            <option value="cut">cut</option>
                        </select>
                    </label>
                </div>
                <button class="text-sm text-[#e4b15a]" @click="showCode = !showCode">{{ showCode ? 'Hide code' : 'Code view' }}</button>
                <textarea v-if="showCode" v-model="edit.code" rows="10" class="w-full rounded-xl border border-[#2a261f] bg-[#100e0c] px-3 py-2 font-mono text-xs" :disabled="!version.editable"></textarea>
                <div class="flex flex-wrap gap-2">
                    <button class="rounded-full bg-[#f4efe6] px-3 py-1 text-sm text-[#1a140c]" :disabled="!version.editable || edit.processing" @click="saveScene">Save scene</button>
                    <button class="rounded-full border border-[#3a342c] px-3 py-1 text-sm" :disabled="!version.editable" @click="router.post(`/projects/${project.id}/scenes/${selected.id}/regenerate`)">Regenerate scene</button>
                    <button class="rounded-full border border-[#3a342c] px-3 py-1 text-sm" :disabled="!version.editable || selected.chunk === null" @click="router.post(`/projects/${project.id}/chunks/${selected.chunk}/regenerate`)">Regenerate chunk</button>
                </div>
                <form class="space-y-2" @submit.prevent="submitFix">
                    <p class="text-xs tracking-widest text-[#b7aa9a]">FIX WITH AI</p>
                    <textarea v-model="fix.instruction" rows="2" placeholder="make the sunset sadder" class="w-full rounded-xl border border-[#2a261f] bg-[#100e0c] px-3 py-2 text-sm"></textarea>
                    <button class="rounded-full border border-[#e4b15a] px-3 py-1 text-sm text-[#e4b15a]" :disabled="fix.processing">Rewrite this scene</button>
                </form>
                <div v-if="proposal && proposal.scene_id === selected.id" class="rounded-xl border border-[#e4b15a] p-3 text-sm">
                    <p>Previewing a rewrite. Nothing is saved yet.</p>
                    <div class="mt-2 flex gap-2">
                        <button class="rounded-full bg-[#e4b15a] px-3 py-1 text-[#1a140c]" @click="acceptProposal">Accept</button>
                        <button class="rounded-full border border-[#3a342c] px-3 py-1" @click="proposal = null">Revert</button>
                    </div>
                </div>
            </aside>
        </div>

        <section class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-[#2a261f] p-4">
                <p class="text-xs tracking-widest text-[#b7aa9a]">VERSIONS</p>
                <Link v-for="item in versions" :key="item.id" :href="`/projects/${project.id}?version=${item.number}`" class="mt-2 block text-sm">
                    v{{ item.number }} {{ item.note || '' }} <span v-if="item.approved_at" class="text-[#9dce96]">approved</span>
                </Link>
            </div>
            <div class="rounded-2xl border border-[#2a261f] p-4">
                <p class="text-xs tracking-widest text-[#b7aa9a]">RENDERS</p>
                <p v-if="reports.length === 0" class="mt-2 text-sm text-[#b7aa9a]">None yet.</p>
                <a v-for="report in reports" :key="report.id" :href="`/projects/${project.id}/renders/${report.id}`" class="mt-2 block text-sm">
                    {{ report.profile }} · {{ report.status }}
                </a>
            </div>
            <div class="rounded-2xl border border-[#2a261f] p-4 text-sm">
                <p class="text-xs tracking-widest text-[#b7aa9a]">AI COST (ESTIMATE)</p>
                <p class="mt-2">{{ cost.calls }} calls · {{ cost.input_tokens }} in · {{ cost.output_tokens }} out</p>
                <p>${{ cost.estimated_usd }}</p>
                <form v-if="project.timing_mode === 'estimated'" class="mt-4" @submit.prevent="audio.post(`/projects/${project.id}/audio`, { forceFormData: true })">
                    <p class="text-xs tracking-widest text-[#b7aa9a]">ADD VOICEOVER</p>
                    <input type="file" accept="audio/*" class="mt-2 block text-xs" @input="audio.audio = $event.target.files[0]">
                    <button class="mt-2 rounded-full border border-[#3a342c] px-3 py-1">Retimed from this audio</button>
                </form>
            </div>
        </section>

        <section class="mt-6">
            <p class="text-xs tracking-widest text-[#b7aa9a]">GENERATION LOG</p>
            <Link v-for="log in logs" :key="log.id" :href="`/projects/${project.id}/logs/${log.id}`" class="mt-2 block text-sm text-[#d9cbb8]">
                {{ log.kind }} · {{ log.model }} · chunk {{ log.chunk_index ?? '—' }} · {{ log.scene_id || 'chunk' }} · ${{ log.estimated_usd }}
            </Link>
        </section>
    </Shell>
</template>
