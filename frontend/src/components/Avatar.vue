<script setup>
import { computed } from 'vue'
import { initials, colorFor } from '@/lib/format'
const props = defineProps({ name: { type: String, default: '' }, size: { type: Number, default: 36 } })
const style = computed(() => ({
  width: props.size + 'px', height: props.size + 'px', fontSize: props.size * 0.38 + 'px',
  background: `linear-gradient(135deg, ${colorFor(props.name)}, ${colorFor(props.name + 'x')})`,
}))
</script>

<template>
  <span class="inline-grid shrink-0 place-items-center rounded-full font-semibold text-white ring-2 ring-surface" :style="style">
    {{ initials(name) || '?' }}
  </span>
</template>
