<script setup>
import { computed } from 'vue'
const props = defineProps({ value: { type: Number, default: 0 }, size: { type: Number, default: 56 }, stroke: { type: Number, default: 6 } })
const r = computed(() => (props.size - props.stroke) / 2)
const c = computed(() => 2 * Math.PI * r.value)
</script>

<template>
  <div class="relative inline-grid place-items-center" :style="{ width: size + 'px', height: size + 'px' }">
    <svg :width="size" :height="size" class="-rotate-90">
      <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" stroke="var(--surface-3)" :stroke-width="stroke" />
      <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" stroke="url(#pr-grad)" stroke-linecap="round" :stroke-width="stroke"
        :stroke-dasharray="c" :stroke-dashoffset="c - (c * Math.min(100, value)) / 100" class="transition-[stroke-dashoffset] duration-700" />
      <defs><linearGradient id="pr-grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6366f1" /><stop offset="1" stop-color="#06b6d4" /></linearGradient></defs>
    </svg>
    <span class="absolute text-xs font-bold">{{ Math.round(value) }}%</span>
  </div>
</template>
