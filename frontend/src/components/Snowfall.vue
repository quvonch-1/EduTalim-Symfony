<script setup>
// Butun sayt bo'ylab yog'adigan qor (canvas). Sichqoncha bosishlariga xalaqit bermaydi.
// Tugma orqali o'chirib qo'yish mumkin, tanlov brauzerda saqlanadi.
import { ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { Snowflake } from 'lucide-vue-next'
import { useUi } from '@/stores/ui'

const ui = useUi()
const on = ref(localStorage.getItem('snow') !== 'off' && !matchMedia('(prefers-reduced-motion: reduce)').matches)
const canvas = ref(null)
let ctx, flakes = [], raf, w = 0, h = 0, wind = 0, t = 0

function resize() {
  const dpr = Math.min(window.devicePixelRatio || 1, 2)
  w = window.innerWidth; h = window.innerHeight
  canvas.value.width = w * dpr; canvas.value.height = h * dpr
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
  const count = Math.round(Math.min(160, (w * h) / 9000))
  while (flakes.length < count) flakes.push(make(true))
  flakes.length = count
}
function make(anywhere) {
  const r = Math.random() * 2.6 + 0.8
  return { x: Math.random() * w, y: anywhere ? Math.random() * h : -10, r, vy: r * 0.35 + 0.3, sway: Math.random() * Math.PI * 2, o: Math.random() * 0.5 + 0.45 }
}
function frame() {
  t += 0.005
  wind = Math.sin(t) * 0.6
  ctx.clearRect(0, 0, w, h)
  // Yorug' mavzuda oq qor ko'rinmaydi, shuning uchun moviy tus beriladi.
  const color = ui.dark ? '255,255,255' : '125,160,220'
  for (const f of flakes) {
    f.sway += 0.01 + f.r * 0.003
    f.y += f.vy
    f.x += wind * (f.r / 3) + Math.sin(f.sway) * 0.35
    if (f.y > h + 5) Object.assign(f, make(false))
    if (f.x > w + 5) f.x = -5; else if (f.x < -5) f.x = w + 5
    ctx.beginPath()
    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2)
    ctx.fillStyle = `rgba(${color},${f.o})`
    ctx.fill()
  }
  raf = requestAnimationFrame(frame)
}
function start() {
  if (!canvas.value) return
  ctx = canvas.value.getContext('2d')
  resize()
  cancelAnimationFrame(raf)
  raf = requestAnimationFrame(frame)
}
function stop() { cancelAnimationFrame(raf); flakes = [] }

watch(on, (v) => {
  localStorage.setItem('snow', v ? 'on' : 'off')
  if (v) requestAnimationFrame(start); else stop()
})
const onVis = () => { if (document.hidden) cancelAnimationFrame(raf); else if (on.value) raf = requestAnimationFrame(frame) }
onMounted(() => {
  window.addEventListener('resize', resize)
  document.addEventListener('visibilitychange', onVis)
  if (on.value) start()
})
onBeforeUnmount(() => {
  stop()
  window.removeEventListener('resize', resize)
  document.removeEventListener('visibilitychange', onVis)
})
</script>

<template>
  <canvas v-if="on" ref="canvas" class="pointer-events-none fixed inset-0 z-30 h-full w-full" aria-hidden="true"></canvas>
  <button class="fixed bottom-4 left-4 z-40 grid h-10 w-10 place-items-center rounded-full border border-line bg-surface/80 shadow-lg backdrop-blur transition hover:scale-110"
    :class="on ? 'text-sky-500' : 'text-ink-3'" :title="on ? 'Qorni o‘chirish' : 'Qorni yoqish'" @click="on = !on">
    <Snowflake class="h-5 w-5" :class="on && 'animate-[spin_6s_linear_infinite]'" />
  </button>
</template>
