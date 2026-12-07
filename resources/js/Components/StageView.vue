<script setup>
import { onMounted, ref, watch } from 'vue';
import { createStage } from '../runtime/componentApi.js';

const props = defineProps({
    document: { type: Object, required: true },
    scene: { type: Object, required: true },
    time: { type: Number, default: 0 },
});

const canvas = ref(null);

function paint() {
    if (!canvas.value) {
        return;
    }
    const stage = createStage(canvas.value, props.document);
    if (!props.scene?.code) {
        if (props.scene?.status === 'error' || props.scene?.error) {
            stage.paintError(props.scene.error || 'This scene has no code.');
            return;
        }
        const g = canvas.value.getContext('2d');
        g.setTransform(1, 0, 0, 1, 0, 0);
        g.fillStyle = '#14110e';
        g.fillRect(0, 0, canvas.value.width, canvas.value.height);
        g.fillStyle = '#8a7d6e';
        g.font = '500 36px "Segoe UI", sans-serif';
        g.fillText('Not generated yet', 72, 140);
        return;
    }
    stage.render(props.scene, props.time || 0);
}

watch(() => [props.scene?.code, props.scene?.error, props.time, props.document], paint);
onMounted(paint);
</script>

<template>
    <canvas ref="canvas" width="1920" height="1080" class="aspect-video w-full bg-black"></canvas>
</template>
