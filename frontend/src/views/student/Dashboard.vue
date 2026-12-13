<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue'
import { quotes, roleQuotes, pick } from '@/lib/motivation'
import { ClipboardCheck, Target, FileText, Trophy, ArrowRight, Video, CalendarClock, BookOpen, Compass, Clock, Flame } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime, relative, colorFor } from '@/lib/format'
import { useAuth } from '@/stores/auth'
import StatCard from '@/components/StatCard.vue'
import ProgressRing from '@/components/ProgressRing.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'

const auth = useAuth()
const d = ref(null)
onMounted(async () => { d.value = await api.get('/student/dashboard') })
const greeting = computed(() => {
  const h = new Date().getHours()
  return h < 11 ? 'Xayrli tong' : h < 17 ? 'Xayrli kun' : 'Xayrli kech'
})
const call = pick(roleQuotes.student)
const qi = ref(Math.floor(Math.random() * quotes.length))
const quote = computed(() => quotes[qi.value % quotes.length])
let qt
onMounted(() => { qt = setInterval(() => qi.value++, 8000) })
onBeforeUnmount(() => clearInterval(qt))
</script>

<template>
  <div>
    <div class="relative mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 via-violet-600 to-indigo-700 p-7 text-white animate-gradient sm:p-9">
      <div class="absolute -right-10 -top-16 h-64 w-64 rounded-full bg-fuchsia-400/30 blur-3xl animate-float"></div>
      <div class="absolute -bottom-20 left-1/4 h-48 w-48 rounded-full bg-cyan-300/20 blur-3xl animate-float" style="animation-delay: -2.5s"></div>
      <div class="absolute bottom-0 right-0 hidden h-full w-1/3 opacity-20 md:block" style="background-image: radial-gradient(#fff 1.2px, transparent 1.2px); background-size: 18px 18px"></div>
      <p class="relative text-sm font-medium text-white/70">{{ greeting }},</p>
      <h1 class="relative mt-1 text-3xl font-extrabold">{{ auth.user?.ism }}! <span class="inline-block animate-wiggle">👋</span></h1>
      <p class="relative mt-2 max-w-xl text-white/90">{{ call }}</p>
      <Transition mode="out-in" enter-active-class="animate-quote" leave-active-class="transition duration-200" leave-to-class="opacity-0">
        <p :key="qi" class="relative mt-3 max-w-xl border-l-2 border-white/40 pl-3 text-sm italic text-white/75">“{{ quote.text }}” — {{ quote.author }}</p>
      </Transition>
      <RouterLink v-if="d?.courses[0]?.joriyDars" :to="`/talaba/dars/${d.courses[0].joriyDars.id}`" class="btn relative mt-6 bg-white text-brand-700 shine animate-glow hover:bg-white/90">
        <Flame class="h-4 w-4" /> Davom ettirish: {{ d.courses[0].joriyDars.nomi }}
      </RouterLink>
    </div>

    <template v-if="d">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Topshirilgan testlar" :value="d.stats.testlar" :icon="ClipboardCheck" />
        <StatCard label="O‘rtacha ball" :value="d.stats.ortacha" :icon="Target" tone="green" />
        <StatCard label="Yuborilgan vazifalar" :value="d.stats.topshiriqlar" :icon="FileText" tone="amber" />
        <StatCard label="Bellashuvdagi g‘alabalar" :value="d.stats.galabalar" :icon="Trophy" tone="pink" />
      </div>

      <div class="mt-8 grid gap-6 xl:grid-cols-[1fr_360px]">
        <div>
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-bold">Mening kurslarim</h2>
            <RouterLink to="/kurslar" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-400">Yangi kurs topish</RouterLink>
          </div>
          <div v-if="d.courses.length" class="space-y-4">
            <RouterLink v-for="c in d.courses" :key="c.id" :to="`/talaba/kurs/${c.id}`" class="card card-hover flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
              <span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl text-white shadow-lg" :style="{ background: `linear-gradient(135deg, ${colorFor(c.nomi)}, ${colorFor(c.nomi + 'z')})` }">
                <BookOpen class="h-7 w-7" />
              </span>
              <div class="min-w-0 flex-1">
                <p class="text-xs font-medium text-ink-3">{{ c.toifa }} · {{ c.oqituvchi }}</p>
                <h3 class="mt-1 truncate text-base font-bold">{{ c.nomi }}</h3>
                <p class="mt-1.5 text-sm text-ink-2">{{ c.progress.passed }} / {{ c.progress.total }} mavzu o‘zlashtirildi</p>
                <p v-if="c.joriyDars" class="mt-1 truncate text-xs text-brand-600 dark:text-brand-400">Joriy: {{ c.joriyDars.nomi }}</p>
              </div>
              <div class="flex items-center gap-4">
                <ProgressRing :value="c.progress.percent" :size="60" />
                <ArrowRight class="hidden h-5 w-5 text-ink-3 sm:block" />
              </div>
            </RouterLink>
          </div>
          <div v-else class="card">
            <EmptyState :icon="Compass" title="Hali kursga yozilmagansiz" text="Katalogdan o‘zingizga mos kursni tanlang.">
              <RouterLink to="/kurslar" class="btn btn-primary">Kurslarni ko‘rish</RouterLink>
            </EmptyState>
          </div>
          <div v-if="d.pending.length" class="mt-4 space-y-2">
            <div v-for="p in d.pending" :key="p.id" class="flex items-center gap-3 rounded-xl border border-dashed border-amber-500/40 bg-amber-500/5 px-4 py-3 text-sm">
              <Clock class="h-4 w-4 text-amber-500" /> <b>{{ p.nomi }}</b> — ariza administrator tomonidan ko‘rib chiqilmoqda
            </div>
          </div>
        </div>

        <div class="space-y-6">
          <div class="card p-5">
            <div class="mb-4 flex items-center justify-between">
              <h3 class="flex items-center gap-2 font-bold"><Video class="h-4 w-4 text-pink-500" /> Jonli darslar</h3>
              <RouterLink to="/talaba/jonli-darslar" class="text-xs font-semibold text-ink-3 hover:text-ink">Barchasi</RouterLink>
            </div>
            <div v-if="d.live.length" class="space-y-3">
              <a v-for="l in d.live" :key="l.id" :href="l.uchrashuv_manzili" target="_blank" rel="noopener" class="block rounded-xl border border-line p-3 transition hover:border-brand-500/50">
                <p class="text-sm font-semibold">{{ l.sarlavha }}</p>
                <p class="mt-1 text-xs text-ink-3">{{ dateTime(l.boshlanish_vaqti) }} · {{ relative(l.boshlanish_vaqti) }}</p>
              </a>
            </div>
            <p v-else class="py-4 text-center text-sm text-ink-3">Yaqin kunlarda jonli dars yo‘q</p>
          </div>
          <div class="card p-5">
            <h3 class="mb-4 flex items-center gap-2 font-bold"><CalendarClock class="h-4 w-4 text-amber-500" /> Yaqinlashayotgan muddatlar</h3>
            <div v-if="d.deadlines.length" class="space-y-3">
              <RouterLink v-for="v in d.deadlines" :key="v.id" to="/talaba/vazifalar" class="flex items-start gap-3">
                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-amber-500"></span>
                <div class="min-w-0"><p class="truncate text-sm font-medium">{{ v.nomi }}</p><p class="text-xs text-ink-3">{{ relative(v.topshirish_muddati) }}</p></div>
              </RouterLink>
            </div>
            <p v-else class="py-4 text-center text-sm text-ink-3">Muddati yaqin vazifa yo‘q 🎉</p>
          </div>
        </div>
      </div>
    </template>
    <Loader v-else :rows="4" />
  </div>
</template>
