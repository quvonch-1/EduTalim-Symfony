<script setup>
// Sahifa tepasida har 6 soniyada almashadigan hikmatli so'z.
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Quote, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { wisdom } from '@/lib/motivation'

const i = ref(Math.floor(Math.random() * wisdom.length))
const q = computed(() => wisdom[((i.value % wisdom.length) + wisdom.length) % wisdom.length])
const paused = ref(false)
let timer
const go = (d) => { i.value += d }
onMounted(() => { timer = setInterval(() => { if (!paused.value) go(1) }, 6000) })
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div class="relative overflow-hidden bg-gradient-to-r from-brand-600 via-violet-600 to-cyan-600 text-white animate-gradient"
    @mouseenter="paused = true" @mouseleave="paused = false">
    <div class="mx-auto flex min-h-10 max-w-7xl items-center gap-2 px-3 py-1.5 sm:px-6">
      <Quote class="h-4 w-4 shrink-0 rotate-180 opacity-70" />
      <div class="min-w-0 flex-1 text-center">
        <Transition mode="out-in" enter-active-class="animate-quote" leave-active-class="transition duration-300" leave-to-class="opacity-0 -translate-y-1">
          <p :key="i" class="text-[13px] leading-snug sm:text-sm">
            <span class="font-medium">“{{ q.text }}”</span>
            <span class="ml-1.5 whitespace-nowrap text-white/75">— <b class="font-semibold text-white">{{ q.author }}</b><span class="hidden md:inline">, {{ q.role }}</span></span>
          </p>
        </Transition>
      </div>
      <button class="rounded p-1 opacity-70 transition hover:bg-white/15 hover:opacity-100" title="Oldingi" @click="go(-1)"><ChevronLeft class="h-4 w-4" /></button>
      <button class="rounded p-1 opacity-70 transition hover:bg-white/15 hover:opacity-100" title="Keyingi" @click="go(1)"><ChevronRight class="h-4 w-4" /></button>
    </div>
    <!-- Keyingi so'zgacha qolgan vaqt -->
    <div :key="i" class="absolute bottom-0 left-0 h-0.5 bg-white/50" :style="{ animation: paused ? 'none' : 'ticker-progress 6s linear forwards' }"></div>
  </div>
</template>

<style>
@keyframes ticker-progress { from { width: 0 } to { width: 100% } }
</style>
