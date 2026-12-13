<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, onBeforeRouteLeave } from 'vue-router'
import { Clock, ChevronLeft, ChevronRight, Send, CheckCircle2, XCircle, Trophy, RotateCcw, ArrowRight, Flag } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { useUi } from '@/stores/ui'
import ProgressRing from '@/components/ProgressRing.vue'
import { confetti } from '@/lib/confetti'
import { pick, passPhrases, failPhrases } from '@/lib/motivation'
const phrase = ref('')

const props = defineProps({ id: String })
const route = useRoute()
const ui = useUi()
const duel = Number(route.query.duel || 0)
const d = ref(null)
const error = ref('')
const answers = ref({})
const current = ref(0)
const left = ref(0)
const result = ref(null)
const busy = ref(false)
let timer

onMounted(async () => {
  try {
    d.value = await api.get(`/student/tests/${props.id}${duel ? '?duel=' + duel : ''}`)
    left.value = d.value.remaining
    timer = setInterval(() => {
      left.value--
      if (left.value <= 0) { clearInterval(timer); submit(true) }
    }, 1000)
  } catch (e) { error.value = e.message }
})
onBeforeUnmount(() => clearInterval(timer))
onBeforeRouteLeave(async () => {
  if (d.value && !result.value && Object.keys(answers.value).length) {
    return await ui.confirm({ title: 'Testdan chiqasizmi?', message: 'Javoblaringiz saqlanmaydi, lekin taymer davom etadi.', confirmText: 'Chiqish', danger: true })
  }
})

const q = computed(() => d.value?.questions[current.value])
const answered = computed(() => Object.keys(answers.value).length)
const time = computed(() => `${String(Math.floor(Math.max(0, left.value) / 60)).padStart(2, '0')}:${String(Math.max(0, left.value) % 60).padStart(2, '0')}`)
const urgent = computed(() => left.value <= 60)

async function submit(auto = false) {
  if (busy.value || result.value) return
  if (!auto && answered.value < d.value.questions.length) {
    const ok = await ui.confirm({ title: 'Testni yakunlaysizmi?', message: `${d.value.questions.length - answered.value} ta savolga javob bermadingiz. Javobsiz savollar ball olmaydi.`, confirmText: 'Yakunlash' })
    if (!ok) return
  }
  busy.value = true
  clearInterval(timer)
  try {
    result.value = await api.post(`/student/tests/${props.id}/submit`, { answers: answers.value, duel })
    phrase.value = pick(result.value.otdi ? passPhrases : failPhrases)
    if (result.value.otdi) setTimeout(() => confetti(), 250)
    if (auto) ui.toast('Vaqt tugadi — javoblaringiz avtomatik yuborildi.', 'info')
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } catch (e) { ui.error(e) } finally { busy.value = false }
}
const retry = () => location.reload()
</script>

<template>
  <div>
    <div v-if="error" class="card mx-auto max-w-lg p-10 text-center">
      <XCircle class="mx-auto h-10 w-10 text-rose-500" />
      <p class="mt-4 font-semibold">{{ error }}</p>
      <RouterLink to="/talaba/testlar" class="btn btn-primary mt-6">Testlar ro‘yxatiga</RouterLink>
    </div>

    <!-- Natija -->
    <div v-else-if="result" class="animate-fade-up">
      <div class="card overflow-hidden">
        <div class="relative p-8 text-center text-white" :class="result.otdi ? 'bg-gradient-to-br from-emerald-500 to-teal-600' : 'bg-gradient-to-br from-amber-500 to-orange-600'">
          <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(#fff 1.5px, transparent 1.5px); background-size: 20px 20px"></div>
          <span class="relative mx-auto grid h-20 w-20 place-items-center rounded-full bg-white/20 backdrop-blur" :class="result.otdi ? 'animate-float' : 'animate-wiggle'"><component :is="result.otdi ? Trophy : Flag" class="h-10 w-10" /></span>
          <h1 class="relative mt-4 text-3xl font-extrabold animate-pop">{{ phrase || (result.otdi ? 'Ajoyib natija!' : 'Yana bir oz harakat!') }}</h1>
          <p class="relative mt-2 text-white/85">{{ result.otdi ? (result.nextLesson ? 'Keyingi mavzu ochildi.' : 'Talab bajarildi.') : '90% ga yetmadi — testni qayta ishlab ko‘ring.' }}</p>
        </div>
        <div class="grid grid-cols-3 divide-x divide-line border-b border-line">
          <div class="p-5 text-center"><p class="font-display text-3xl font-extrabold">{{ result.foiz }}%</p><p class="text-xs text-ink-3">Natija</p></div>
          <div class="p-5 text-center"><p class="font-display text-3xl font-extrabold text-emerald-500">{{ result.togri }}</p><p class="text-xs text-ink-3">To‘g‘ri</p></div>
          <div class="p-5 text-center"><p class="font-display text-3xl font-extrabold">{{ result.ball }} <span class="text-lg text-ink-3">/ {{ result.max }}</span></p><p class="text-xs text-ink-3">Ball</p></div>
        </div>
        <div class="flex flex-wrap justify-center gap-3 p-6">
          <RouterLink v-if="duel" to="/talaba/bellashuvlar" class="btn btn-primary">Bellashuvlarga qaytish</RouterLink>
          <template v-else>
            <RouterLink v-if="result.otdi && result.nextLesson" :to="`/talaba/dars/${result.nextLesson.id}`" class="btn btn-primary">Keyingi mavzu <ArrowRight class="h-4 w-4" /></RouterLink>
            <button v-if="!result.otdi" class="btn btn-primary" @click="retry"><RotateCcw class="h-4 w-4" /> Qayta ishlash</button>
            <RouterLink :to="`/talaba/kurs/${result.kursId}`" class="btn btn-secondary">Kursga qaytish</RouterLink>
          </template>
        </div>
      </div>
      <h2 class="mb-4 mt-8 text-lg font-bold">Javoblar tahlili</h2>
      <div class="space-y-3">
        <div v-for="(qq, i) in d.questions" :key="qq.id" class="card p-5">
          <div class="flex gap-3">
            <component :is="result.review[qq.id]?.ok ? CheckCircle2 : XCircle" class="mt-0.5 h-5 w-5 shrink-0" :class="result.review[qq.id]?.ok ? 'text-emerald-500' : 'text-rose-500'" />
            <div class="flex-1">
              <p class="font-semibold">{{ i + 1 }}. {{ qq.matn }}</p>
              <div class="mt-3 grid gap-2 sm:grid-cols-2">
                <div v-for="o in qq.variantlar" :key="o.harf" class="rounded-lg border px-3 py-2 text-sm"
                  :class="o.harf === result.review[qq.id]?.togri ? 'border-emerald-500/50 bg-emerald-500/10 font-medium' : o.harf === result.review[qq.id]?.tanlangan ? 'border-rose-500/50 bg-rose-500/10' : 'border-line text-ink-2'">
                  <b>{{ o.harf }}.</b> {{ o.matn }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Test jarayoni -->
    <div v-else-if="d">
      <div class="sticky top-16 z-10 -mx-4 mb-6 border-b border-line bg-canvas/90 px-4 py-4 backdrop-blur-xl sm:mx-0 sm:rounded-2xl sm:border sm:px-5">
        <div class="flex items-center gap-4">
          <div class="min-w-0 flex-1">
            <p class="truncate text-xs text-ink-3">{{ d.test.kurs }}<span v-if="duel" class="badge badge-red ml-2">Bellashuv</span></p>
            <h1 class="truncate text-base font-bold">{{ d.test.nomi }}</h1>
          </div>
          <div class="flex items-center gap-2 rounded-xl px-3.5 py-2 font-mono text-lg font-bold tabular-nums transition"
            :class="urgent ? 'animate-pulse bg-rose-500/15 text-rose-500' : 'bg-surface-2'">
            <Clock class="h-4 w-4" /> {{ time }}
          </div>
        </div>
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-surface-3">
          <div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-cyan-400 transition-all" :style="{ width: (answered / d.questions.length) * 100 + '%' }"></div>
        </div>
      </div>

      <div v-if="!d.questions.length" class="card p-10 text-center text-ink-2">O‘qituvchi bu testga hali savol qo‘shmagan.</div>
      <div v-else class="grid gap-6 lg:grid-cols-[1fr_220px]">
        <div>
          <Transition mode="out-in" enter-from-class="opacity-0 translate-x-4" leave-to-class="opacity-0 -translate-x-4" enter-active-class="transition duration-200" leave-active-class="transition duration-150">
            <div :key="q.id" class="card p-6 sm:p-8">
              <p class="text-sm font-semibold text-brand-600 dark:text-brand-400">Savol {{ current + 1 }} / {{ d.questions.length }}</p>
              <h2 class="mt-3 text-xl font-bold leading-snug">{{ q.matn }}</h2>
              <div class="mt-6 space-y-3">
                <label v-for="o in q.variantlar" :key="o.harf" class="group flex cursor-pointer items-center gap-4 rounded-xl border-2 p-4 transition"
                  :class="answers[q.id] === o.harf ? 'border-brand-500 bg-brand-500/5' : 'border-line hover:border-line-strong hover:bg-surface-2'">
                  <input v-model="answers[q.id]" type="radio" :value="o.harf" :name="'q' + q.id" class="sr-only" />
                  <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-sm font-bold transition"
                    :class="answers[q.id] === o.harf ? 'bg-brand-600 text-white' : 'bg-surface-3 text-ink-2'">{{ o.harf }}</span>
                  <span class="text-[15px]">{{ o.matn }}</span>
                </label>
              </div>
              <div class="mt-8 flex justify-between gap-3">
                <button class="btn btn-secondary" :disabled="current === 0" @click="current--"><ChevronLeft class="h-4 w-4" /> Oldingi</button>
                <button v-if="current < d.questions.length - 1" class="btn btn-primary" @click="current++">Keyingi <ChevronRight class="h-4 w-4" /></button>
                <button v-else class="btn btn-success" :disabled="busy" @click="submit()"><Send class="h-4 w-4" /> Yakunlash</button>
              </div>
            </div>
          </Transition>
        </div>
        <div class="card h-fit p-4 lg:sticky lg:top-44">
          <div class="flex items-center gap-3">
            <ProgressRing :value="(answered / d.questions.length) * 100" :size="48" :stroke="5" />
            <div class="text-sm"><b>{{ answered }}</b> / {{ d.questions.length }}<p class="text-xs text-ink-3">javob berildi</p></div>
          </div>
          <div class="mt-4 grid grid-cols-10 gap-1.5 lg:grid-cols-5">
            <button v-for="(qq, i) in d.questions" :key="qq.id" class="aspect-square rounded-lg text-xs font-bold transition"
              :class="i === current ? 'bg-brand-600 text-white ring-2 ring-brand-500/40 ring-offset-2 ring-offset-surface' : answers[qq.id] ? 'bg-brand-500/15 text-brand-600 dark:text-brand-300' : 'bg-surface-3 text-ink-3 hover:text-ink'"
              @click="current = i">{{ i + 1 }}</button>
          </div>
          <button class="btn btn-success mt-4 w-full" :disabled="busy" @click="submit()"><Send class="h-4 w-4" /> Yuborish</button>
        </div>
      </div>
    </div>
    <div v-else class="card p-10"><div class="skeleton mx-auto h-6 w-1/2"></div><div class="skeleton mx-auto mt-4 h-40 w-full"></div></div>
  </div>
</template>
