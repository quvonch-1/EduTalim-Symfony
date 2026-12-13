<script setup>
import { ref, watch, onMounted } from 'vue'

const props = defineProps({
  label: String,
  value: [String, Number],
  icon: [Object, Function],
  tone: { type: String, default: 'brand' },
  hint: String,
})
const tones = {
  brand: 'from-brand-500 to-violet-500 shadow-brand-500/30',
  green: 'from-emerald-500 to-teal-500 shadow-emerald-500/30',
  amber: 'from-amber-500 to-orange-500 shadow-amber-500/30',
  pink: 'from-pink-500 to-rose-500 shadow-pink-500/30',
  cyan: 'from-cyan-500 to-sky-500 shadow-cyan-500/30',
}

// Raqamli qiymat 0 dan sanab chiqadi (count-up animatsiyasi).
const shown = ref(props.value)
function run(to) {
  if (typeof to !== 'number' || !Number.isFinite(to)) { shown.value = to; return }
  const start = performance.now(), dur = 900
  const step = (now) => {
    const k = Math.min(1, (now - start) / dur)
    shown.value = Math.round(to * (1 - Math.pow(1 - k, 3)))
    if (k < 1) requestAnimationFrame(step)
  }
  requestAnimationFrame(step)
}
onMounted(() => run(props.value))
watch(() => props.value, run)
</script>

<template>
  <div class="card card-hover group p-5 animate-fade-up">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="text-[13px] font-medium text-ink-2">{{ label }}</p>
        <p class="mt-2 font-display text-[28px] font-bold leading-none tracking-tight tabular-nums">{{ shown }}</p>
        <p v-if="hint" class="mt-2 text-xs text-ink-3">{{ hint }}</p>
      </div>
      <span v-if="icon" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br text-white shadow-lg transition duration-300 group-hover:-rotate-6 group-hover:scale-110" :class="tones[tone]">
        <component :is="icon" class="h-5 w-5" />
      </span>
    </div>
  </div>
</template>
