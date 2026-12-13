<script setup>
defineProps({ value: { type: Number, default: 0 }, tone: { type: String, default: 'brand' } })
</script>

<template>
  <div class="h-2 w-full overflow-hidden rounded-full bg-surface-3">
    <div class="h-full rounded-full transition-[width] duration-700"
      :class="tone === 'green' ? 'bg-gradient-to-r from-emerald-500 to-teal-400' : 'bg-gradient-to-r from-brand-500 to-cyan-400'"
      :style="{ width: Math.min(100, Math.max(0, value)) + '%' }"></div>
  </div>
</template>
