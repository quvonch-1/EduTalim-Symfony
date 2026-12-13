<script setup>
import { onMounted, ref } from 'vue'
import {
  ArrowRight, PlayCircle, Lock, Unlock, ClipboardCheck, Video, Swords, Trophy, FileText, ShieldCheck, Sparkles,
  CheckCircle2, GraduationCap, BookOpen, Users, Star,
} from 'lucide-vue-next'
import { api } from '@/lib/api'
import { num } from '@/lib/format'
import CourseCard from '@/components/CourseCard.vue'
import { useAuth } from '@/stores/auth'

const auth = useAuth()
const stats = ref(null)
const courses = ref([])
onMounted(async () => {
  try {
    const [s, c] = await Promise.all([api.get('/public/stats'), api.get('/public/courses')])
    stats.value = s
    courses.value = c.courses.slice(0, 3)
  } catch {}
})

const features = [
  { icon: Unlock, title: 'Bosqichma-bosqich o‘qish', text: 'Har mavzu testidan 90% olgandagina keyingisi ochiladi — bilim mustahkam bo‘ladi.', tone: 'from-brand-500 to-violet-500' },
  { icon: ClipboardCheck, title: 'Taymerli testlar', text: 'Vaqt serverda hisoblanadi, natija va xatolar tahlili darhol ko‘rsatiladi.', tone: 'from-emerald-500 to-teal-500' },
  { icon: FileText, title: 'Amaliy vazifalar', text: 'Fayl yuklang, o‘qituvchidan ball va izoh oling. Muddatlar nazoratda.', tone: 'from-amber-500 to-orange-500' },
  { icon: Video, title: 'Jonli darslar', text: 'Zoom va Google Meet orqali onlayn mashg‘ulotlar jadvali bir joyda.', tone: 'from-pink-500 to-rose-500' },
  { icon: Swords, title: 'Bellashuvlar', text: 'Kursdoshingizni test bo‘yicha bellashuvga chorlang va reytingda ko‘tariling.', tone: 'from-cyan-500 to-sky-500' },
  { icon: ShieldCheck, title: 'Xavfsiz platforma', text: 'Rollarga asoslangan kirish, himoyalangan fayllar va shifrlangan parollar.', tone: 'from-slate-600 to-slate-800' },
]

const steps = [
  { n: '01', title: 'Ro‘yxatdan o‘ting', text: 'Bir daqiqada hisob yarating — bepul.' },
  { n: '02', title: 'Kursni tanlang', text: 'Katalogdan yo‘nalishingizni tanlab, yoziling.' },
  { n: '03', title: 'O‘qing va sinang', text: 'Darslar, testlar va vazifalar bilan bilimingizni oshiring.' },
  { n: '04', title: 'Natijaga erishing', text: 'Barcha mavzular va loyihalarni yakunlab kursni tamomlang.' },
]
</script>

<template>
  <div>
    <!-- Hero -->
    <section class="relative overflow-hidden">
      <div class="bg-grid absolute inset-0 opacity-70"></div>
      <div class="absolute -top-40 left-1/2 h-[520px] w-[900px] -translate-x-1/2 rounded-full bg-gradient-to-r from-brand-500/25 via-violet-500/20 to-cyan-400/20 blur-3xl"></div>
      <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-20 pt-16 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:pt-24">
        <div class="animate-fade-up">
          <span class="inline-flex items-center gap-2 rounded-full border border-line bg-surface/80 px-3.5 py-1.5 text-xs font-semibold text-ink-2 backdrop-blur">
            <Sparkles class="h-3.5 w-3.5 text-brand-500" /> Yangi avlod masofaviy ta’lim platformasi
          </span>
          <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] sm:text-5xl lg:text-[64px]">
            Bilimni <span class="text-gradient">istalgan joydan</span> oling, natijani kafolatlang
          </h1>
          <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink-2">
            Video darslar, interaktiv testlar, amaliy topshiriqlar va jonli mashg‘ulotlar. O‘qituvchilar uchun qulay boshqaruv, talabalar uchun aniq o‘sish yo‘li.
          </p>
          <div class="mt-9 flex flex-wrap gap-3">
            <RouterLink :to="auth.user ? auth.home : '/royxatdan-otish'" class="btn btn-primary btn-lg">
              {{ auth.user ? 'Kabinetga o‘tish' : 'Bepul boshlash' }} <ArrowRight class="h-4 w-4" />
            </RouterLink>
            <RouterLink to="/kurslar" class="btn btn-secondary btn-lg"><PlayCircle class="h-4 w-4" /> Kurslarni ko‘rish</RouterLink>
          </div>
          <div class="mt-10 flex items-center gap-4">
            <div class="flex -space-x-2">
              <span v-for="c in ['#6366f1','#ec4899','#f59e0b','#10b981']" :key="c" class="h-9 w-9 rounded-full ring-2 ring-canvas" :style="{ background: c }"></span>
            </div>
            <div class="text-sm">
              <div class="flex text-amber-400"><Star v-for="i in 5" :key="i" class="h-4 w-4 fill-current" /></div>
              <p class="text-ink-2"><b class="text-ink">{{ num(stats?.talabalar) }}+</b> talaba allaqachon o‘qimoqda</p>
            </div>
          </div>
        </div>

        <!-- Hero vizual: dars kartasi mockup -->
        <div class="relative hidden lg:block animate-fade-up" style="animation-delay: .1s">
          <div class="card relative p-5" style="box-shadow: 0 40px 100px -30px rgb(79 70 229 / .45)">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-600 text-white"><GraduationCap class="h-5 w-5" /></span>
                <div><p class="text-sm font-bold">Full Stack Web Developer</p><p class="text-xs text-ink-3">37 mavzu · 37 test</p></div>
              </div>
              <span class="badge badge-green">Faol</span>
            </div>
            <div class="mt-5 space-y-2.5">
              <div v-for="(l, i) in ['HTML bilan tanishuv', 'HTML form tegi', 'CSS asoslari', 'Flexbox va Grid']" :key="l"
                class="flex items-center gap-3 rounded-xl border border-line p-3" :class="i < 2 ? 'bg-emerald-500/5' : i === 2 ? 'border-brand-500/40 bg-brand-500/5' : 'opacity-60'">
                <span class="grid h-8 w-8 place-items-center rounded-lg text-xs font-bold"
                  :class="i < 2 ? 'bg-emerald-500 text-white' : i === 2 ? 'bg-brand-600 text-white' : 'bg-surface-3 text-ink-3'">
                  <CheckCircle2 v-if="i < 2" class="h-4 w-4" /><Lock v-else-if="i > 2" class="h-3.5 w-3.5" /><span v-else>{{ i + 1 }}</span>
                </span>
                <span class="flex-1 text-sm font-medium">{{ l }}</span>
                <span v-if="i < 2" class="text-xs font-bold text-emerald-600">{{ i === 0 ? '100%' : '90%' }}</span>
                <span v-else-if="i === 2" class="badge badge-brand">Joriy</span>
              </div>
            </div>
            <div class="mt-5">
              <div class="mb-2 flex justify-between text-xs"><span class="text-ink-2">Kurs bo‘yicha o‘zlashtirish</span><b>54%</b></div>
              <div class="h-2 rounded-full bg-surface-3"><div class="h-full w-[54%] rounded-full bg-gradient-to-r from-brand-500 to-cyan-400"></div></div>
            </div>
          </div>
          <div class="card absolute -left-10 top-1/2 flex items-center gap-3 p-3.5 animate-pop" style="box-shadow: 0 20px 50px -15px rgb(0 0 0 / .25); animation-delay: .5s">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-amber-500/15 text-amber-500"><Trophy class="h-5 w-5" /></span>
            <div><p class="text-xs text-ink-3">Reyting</p><p class="text-sm font-bold">1-o‘rin · 248 ball</p></div>
          </div>
          <div class="card absolute -right-6 -top-6 flex items-center gap-3 p-3.5 animate-pop" style="box-shadow: 0 20px 50px -15px rgb(0 0 0 / .25); animation-delay: .7s">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-500/15 text-emerald-500"><ClipboardCheck class="h-5 w-5" /></span>
            <div><p class="text-xs text-ink-3">Test natijasi</p><p class="text-sm font-bold">10 / 10 · A’lo!</p></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Statistika -->
    <section class="mx-auto max-w-7xl px-4 sm:px-6">
      <div class="card grid grid-cols-2 divide-line md:grid-cols-4 md:divide-x">
        <div v-for="s in [
          { v: stats?.kurslar, l: 'Faol kurslar', i: BookOpen },
          { v: stats?.darslar, l: 'Video va matnli darslar', i: PlayCircle },
          { v: stats?.savollar, l: 'Test savollari', i: ClipboardCheck },
          { v: stats?.talabalar, l: 'Talabalar', i: Users },
        ]" :key="s.l" class="flex items-center gap-4 p-6">
          <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300"><component :is="s.i" class="h-5 w-5" /></span>
          <div>
            <p class="font-display text-2xl font-extrabold">{{ stats ? num(s.v) : '—' }}</p>
            <p class="text-xs text-ink-2">{{ s.l }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Imkoniyatlar -->
    <section id="imkoniyatlar" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-24 sm:px-6">
      <div class="mx-auto max-w-2xl text-center">
        <p class="text-sm font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Imkoniyatlar</p>
        <h2 class="mt-3 text-3xl font-extrabold sm:text-4xl">O‘qish jarayonining har bir bosqichi uchun</h2>
        <p class="mt-4 text-ink-2">Talaba, o‘qituvchi va administrator uchun alohida, qulay ish maydoni.</p>
      </div>
      <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <div v-for="(f, i) in features" :key="f.title" class="card card-hover p-6 animate-fade-up" :style="{ animationDelay: i * 0.05 + 's' }">
          <span class="grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg" :class="f.tone"><component :is="f.icon" class="h-5 w-5" /></span>
          <h3 class="mt-5 text-lg font-bold">{{ f.title }}</h3>
          <p class="mt-2 text-sm leading-relaxed text-ink-2">{{ f.text }}</p>
        </div>
      </div>
    </section>

    <!-- Kurslar -->
    <section v-if="courses.length" class="border-y border-line bg-surface py-24">
      <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
          <div>
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Kurslar</p>
            <h2 class="mt-3 text-3xl font-extrabold sm:text-4xl">Mashhur kurslar</h2>
          </div>
          <RouterLink to="/kurslar" class="btn btn-secondary">Barchasi <ArrowRight class="h-4 w-4" /></RouterLink>
        </div>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <CourseCard v-for="c in courses" :key="c.id" :course="c" />
        </div>
      </div>
    </section>

    <!-- Qanday ishlaydi -->
    <section class="mx-auto max-w-7xl px-4 py-24 sm:px-6">
      <h2 class="text-center text-3xl font-extrabold sm:text-4xl">To‘rt qadamda boshlang</h2>
      <div class="mt-14 grid gap-6 md:grid-cols-4">
        <div v-for="s in steps" :key="s.n" class="relative">
          <span class="font-display text-5xl font-extrabold text-gradient opacity-90">{{ s.n }}</span>
          <h3 class="mt-3 text-lg font-bold">{{ s.title }}</h3>
          <p class="mt-1.5 text-sm text-ink-2">{{ s.text }}</p>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="mx-auto max-w-7xl px-4 pb-24 sm:px-6">
      <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 via-violet-600 to-fuchsia-600 px-8 py-14 text-center text-white sm:px-16">
        <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 15% 20%, #fff 0, transparent 30%), radial-gradient(circle at 85% 80%, #fff 0, transparent 30%)"></div>
        <h2 class="relative text-3xl font-extrabold sm:text-4xl">Bilim sari yo‘lingizni bugun boshlang</h2>
        <p class="relative mx-auto mt-4 max-w-xl text-white/80">Ro‘yxatdan o‘ting va kurslarga yoziling. O‘qituvchimisiz? O‘z kursingizni yarating.</p>
        <div class="relative mt-8 flex flex-wrap justify-center gap-3">
          <RouterLink to="/royxatdan-otish" class="btn btn-lg bg-white text-brand-700 hover:bg-white/90">Talaba sifatida boshlash</RouterLink>
          <RouterLink to="/oqituvchi-bolish" class="btn btn-lg border border-white/30 bg-white/10 text-white hover:bg-white/20">O‘qituvchi bo‘lish</RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
