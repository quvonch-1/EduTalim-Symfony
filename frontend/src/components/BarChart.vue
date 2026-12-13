<script setup>
import { computed } from 'vue'
// Yengil SVG ustunli diagramma (tashqi kutubxonasiz).
const props = defineProps({ data: { type: Array, default: () => [] }, height: { type: Number, default: 180 } })
const max = computed(() => Math.max(1, ...props.data.map((d) => d.value)))
</script>

<template>
  <div class="flex items-end gap-2 sm:gap-3" :style="{ height: height + 'px' }">
    <div v-for="(d, i) in data" :key="i" class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
      <span class="text-xs font-semibold text-ink-2 opacity-0 transition group-hover:opacity-100">{{ d.value }}</span>
      <div class="w-full max-w-[44px] rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400 transition-all duration-700 group-hover:from-violet-600 group-hover:to-fuchsia-400"
        :style="{ height: Math.max(4, (d.value / max) * (height - 44)) + 'px' }"></div>
      <span class="w-full truncate text-center text-[11px] text-ink-3">{{ d.label }}</span>
    </div>
  </div>
</template>
