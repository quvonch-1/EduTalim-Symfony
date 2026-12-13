<script setup>
// Har 7 soniyada almashadigan motivatsion iqtibos + rolga mos chaqiriq.
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Sparkles, Quote, RefreshCw } from 'lucide-vue-next'
import { quotes, roleQuotes, greeting, pick } from '@/lib/motivation'

const props = defineProps({
  name: { type: String, default: '' },
  role: { type: String, default: 'student' },
  compact: { type: Boolean, default: false },
})

const i = ref(Math.floor(Math.random() * quotes.length))
const q = computed(() => quotes[i.value % quotes.length])
const call = ref(pick(roleQuotes[props.role === 'super_admin' ? 'admin' : props.role] || roleQuotes.student))
let t
const next = () => { i.value++ }
onMounted(() => { t = setInterval(next, 7000) })
onBeforeUnmount(() => clearInterval(t))
</script>

<template>
  <div v-if="compact" class="rounded-2xl border border-white/10 bg-white/10 p-3 text-xs leading-relaxed text-white/90">
    <Quote class="mb-1 h-3.5 w-3.5 opacity-70" />
    <p :key="i" class="animate-quote">{{ q.text }}</p>
  </div>
  <div v-else class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-brand-600 via-violet-600 to-cyan-500 p-6 text-white animate-gradient sm:p-8" style="box-shadow: 0 25px 60px -25px rgb(79 70 229 / .7)">
    <div class="pointer-events-none absolute -right-10 -top-10 h-48 w-48 rounded-full bg-white/15 blur-2xl animate-float"></div>
    <div class="pointer-events-none absolute -bottom-16 left-1/3 h-40 w-40 rounded-full bg-cyan-300/25 blur-2xl animate-float" style="animation-delay: -2s"></div>
    <div class="relative flex flex-col gap-5 md:flex-row md:items-center">
      <div class="flex-1">
        <p class="flex items-center gap-2 text-sm font-semibold text-white/85"><Sparkles class="h-4 w-4 animate-wiggle" /> {{ greeting(name) }}</p>
        <h2 class="mt-2 text-xl font-extrabold leading-snug sm:text-2xl">{{ call }}</h2>
      </div>
      <div class="relative max-w-md rounded-2xl border border-white/20 bg-white/10 p-4 backdrop-blur md:w-[380px]">
        <Quote class="absolute -left-2 -top-2 h-6 w-6 rotate-180 text-white/40" />
        <Transition mode="out-in" enter-active-class="animate-quote" leave-active-class="transition duration-200" leave-to-class="opacity-0">
          <div :key="i">
            <p class="text-[15px] font-medium leading-relaxed">“{{ q.text }}”</p>
            <p class="mt-2 text-xs text-white/70">— {{ q.author }}</p>
          </div>
        </Transition>
        <button class="absolute bottom-2 right-2 rounded-lg p-1.5 text-white/70 transition hover:rotate-180 hover:bg-white/15 hover:text-white" title="Boshqa iqtibos" @click="next"><RefreshCw class="h-3.5 w-3.5" /></button>
      </div>
    </div>
  </div>
</template>
