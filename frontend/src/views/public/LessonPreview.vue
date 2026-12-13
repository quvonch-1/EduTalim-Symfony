<script setup>
// Kursning birinchi mavzusi — ro'yxatdan o'tmasdan bepul ko'rish.
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { ChevronLeft, Gift, Lock, Rocket, PlayCircle } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { useUi } from '@/stores/ui'
import { pick, quotes } from '@/lib/motivation'

const props = defineProps({ id: String, lessonId: String })
const ui = useUi()
const router = useRouter()
const d = ref(null)
const q = pick(quotes)

onMounted(async () => {
  try { d.value = (await api.get(`/public/lessons/${props.lessonId}/preview`)).lesson }
  catch (e) { ui.error(e); router.replace('/kurslar/' + props.id) }
})

const youtube = computed(() => {
  const m = d.value?.video?.match(/(?:youtu\.be\/|v=|embed\/)([\w-]{11})/)
  return m ? `https://www.youtube-nocookie.com/embed/${m[1]}` : null
})
</script>

<template>
  <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <RouterLink :to="`/kurslar/${id}`" class="inline-flex items-center gap-1 text-sm font-medium text-ink-2 hover:text-ink"><ChevronLeft class="h-4 w-4" /> Kurs sahifasi</RouterLink>
    <template v-if="d">
      <div class="mt-5 flex items-center gap-2 animate-fade-up">
        <span class="badge badge-green"><Gift class="h-3 w-3" /> Bepul mavzu</span>
        <span class="text-sm text-ink-3">{{ d.kurs }}</span>
      </div>
      <h1 class="mt-3 text-3xl font-extrabold leading-tight animate-fade-up sm:text-4xl">{{ d.nomi }}</h1>
      <p v-if="d.tavsif" class="mt-3 text-ink-2 animate-fade-up">{{ d.tavsif }}</p>

      <div v-if="youtube" class="card mt-6 overflow-hidden animate-pop">
        <iframe :src="youtube" class="aspect-video w-full" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen title="Video dars"></iframe>
      </div>

      <article v-if="d.html" class="card mt-6 p-6 animate-fade-up sm:p-9"><div class="prose-lesson" v-html="d.html"></div></article>
      <div v-else class="card mt-6 p-8 text-center text-ink-2"><PlayCircle class="mx-auto h-8 w-8 text-ink-3" /><p class="mt-2">Bu mavzuning matni hali qo‘shilmagan.</p></div>

      <!-- Davom ettirishga chaqiriq -->
      <div v-reveal class="relative mt-10 overflow-hidden rounded-3xl bg-gradient-to-r from-brand-600 via-violet-600 to-cyan-500 p-8 text-white animate-gradient">
        <div class="pointer-events-none absolute -right-8 -top-8 h-40 w-40 rounded-full bg-white/15 blur-2xl animate-float"></div>
        <Rocket class="h-9 w-9 animate-float" />
        <h2 class="mt-4 text-2xl font-extrabold">Yoqdimi? Davom eting! 🚀</h2>
        <p class="mt-2 max-w-xl text-white/85">Kursga yozilib, mavzu testini topshiring — keyingi mavzular birin-ketin ochiladi. “{{ q.text }}”</p>
        <div class="mt-6 flex flex-wrap gap-3">
          <RouterLink :to="`/kurslar/${id}`" class="btn btn-lg bg-white text-brand-700 shine hover:bg-white/90">Kursga yozilish</RouterLink>
          <span class="flex items-center gap-2 text-sm text-white/80"><Lock class="h-4 w-4" /> Keyingi mavzular yozilgandan so‘ng ochiladi</span>
        </div>
      </div>
    </template>
    <div v-else class="mt-6 space-y-4"><div class="skeleton h-10 w-2/3"></div><div class="skeleton h-5 w-1/2"></div><div class="skeleton h-80 w-full"></div></div>
  </div>
</template>
