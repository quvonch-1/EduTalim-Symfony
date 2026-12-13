<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { BookOpen, Users, ClipboardCheck, FileText, CheckCircle2, Clock, PlayCircle, ChevronLeft, CreditCard, ShieldCheck, Lock, Pencil } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { money, colorFor } from '@/lib/format'
import { useAuth } from '@/stores/auth'
import { useUi } from '@/stores/ui'
import Modal from '@/components/Modal.vue'
import Avatar from '@/components/Avatar.vue'

const props = defineProps({ id: String })
const auth = useAuth()
const ui = useUi()
const router = useRouter()
const data = ref(null)
const busy = ref(false)
const payment = ref(null)
const showAll = ref(false)

async function load() {
  try { data.value = await api.get('/public/courses/' + props.id) } catch (e) { ui.error(e); router.push('/kurslar') }
}
onMounted(load)

const lessons = computed(() => (showAll.value ? data.value?.lessons : data.value?.lessons.slice(0, 8)) || [])
const isStudent = computed(() => auth.user?.rol === 'student')
const enrolled = computed(() => ['active', 'completed'].includes(data.value?.enrollment))
const isOpen = (l) => data.value?.canManage || enrolled.value || l.preview

async function enroll() {
  if (!auth.user) return router.push({ name: 'login', query: { next: '/kurslar/' + props.id } })
  busy.value = true
  try {
    const r = await api.post(`/student/courses/${props.id}/enroll`)
    if (r.holat === 'payment') payment.value = r
    else { ui.toast(r.message || 'Muvaffaqiyatli'); await load() }
  } catch (e) { ui.error(e) } finally { busy.value = false }
}

const isClick = computed(() => payment.value?.provider === 'click')

async function pay() {
  busy.value = true
  try {
    if (isClick.value) {
      // Click to'lov sahifasiga o'tamiz; to'lovdan so'ng Click /talaba/tolov/:id ga qaytaradi.
      const r = await api.post(`/student/payments/${payment.value.paymentId}/checkout`)
      window.location.href = r.url
      return
    }
    await api.post(`/student/payments/${payment.value.paymentId}/confirm`)
    payment.value = null
    ui.toast('To‘lov qabul qilindi. Kurs ochildi!')
    router.push('/talaba/kurs/' + props.id)
  } catch (e) { ui.error(e) }
  busy.value = false
}
</script>

<template>
  <div v-if="data">
    <section class="relative overflow-hidden border-b border-line">
      <div class="absolute inset-0 opacity-[0.12]" :style="{ background: `linear-gradient(135deg, ${colorFor(data.course.nomi)}, ${colorFor(data.course.nomi + 'z')})` }"></div>
      <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_380px]">
        <div>
          <RouterLink to="/kurslar" class="inline-flex items-center gap-1 text-sm font-medium text-ink-2 hover:text-ink"><ChevronLeft class="h-4 w-4" /> Katalogga qaytish</RouterLink>
          <div v-if="data.course.toifa" class="mt-6"><span class="badge badge-brand">{{ data.course.toifa }}</span></div>
          <h1 class="mt-3 text-3xl font-extrabold leading-tight sm:text-[42px]">{{ data.course.nomi }}</h1>
          <p class="mt-5 max-w-3xl text-[15.5px] leading-relaxed text-ink-2">{{ data.course.tavsif }}</p>
          <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-ink-2">
            <span class="flex items-center gap-2"><Avatar :name="data.course.oqituvchi" :size="28" /> <b class="text-ink">{{ data.course.oqituvchi }}</b></span>
            <span class="flex items-center gap-1.5"><BookOpen class="h-4 w-4" /> {{ data.lessons.length }} mavzu</span>
            <span class="flex items-center gap-1.5"><Users class="h-4 w-4" /> {{ data.course.talabalar_soni }} talaba</span>
            <span class="flex items-center gap-1.5"><FileText class="h-4 w-4" /> {{ data.course.vazifalar_soni }} vazifa</span>
          </div>
        </div>

        <div class="card h-fit p-6 lg:sticky lg:top-24" style="box-shadow: 0 30px 70px -30px rgb(0 0 0 / .3)">
          <p class="text-sm text-ink-2">Kurs narxi</p>
          <p class="mt-1 font-display text-4xl font-extrabold">{{ money(data.course.narx) }}</p>
          <div class="mt-6">
            <RouterLink v-if="data.enrollment === 'active' || data.enrollment === 'completed'" :to="`/talaba/kurs/${id}`" class="btn btn-success btn-lg w-full">
              <PlayCircle class="h-5 w-5" /> O‘qishni davom ettirish
            </RouterLink>
            <button v-else-if="data.enrollment === 'pending'" class="btn btn-secondary btn-lg w-full" disabled><Clock class="h-5 w-5" /> Ariza ko‘rib chiqilmoqda</button>
            <RouterLink v-else-if="data.canManage" :to="`/oqituvchi/kurslar/${id}`" class="btn btn-primary btn-lg w-full shine"><Pencil class="h-5 w-5" /> Kursni tahrirlash</RouterLink>
            <div v-else-if="auth.user && !isStudent" class="rounded-xl bg-surface-2 p-4 text-sm text-ink-2">Kursga faqat talaba hisobi bilan yozilish mumkin.</div>
            <button v-else class="btn btn-primary btn-lg w-full shine animate-glow" :disabled="busy" @click="enroll">
              {{ Number(data.course.narx) > 0 ? 'Sotib olish' : 'Kursga yozilish' }}
            </button>
            <RouterLink v-if="!enrolled && !data.canManage && data.lessons[0]" :to="`/kurslar/${id}/sinov-dars/${data.lessons[0].id}`" class="btn btn-secondary mt-2 w-full">
              <PlayCircle class="h-4 w-4 text-emerald-500" /> 1-mavzuni bepul ko‘rish
            </RouterLink>
          </div>
          <ul class="mt-6 space-y-3 text-sm">
            <li v-for="t in ['Barcha video va matnli darslar', 'Har mavzu bo‘yicha test va tahlil', 'Amaliy vazifalar va o‘qituvchi bahosi', 'Jonli darslar va yangiliklar', 'Reyting va bellashuvlar']" :key="t" class="flex items-start gap-2.5">
              <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> {{ t }}
            </li>
          </ul>
        </div>
      </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
      <div class="lg:max-w-[calc(100%-420px)]">
        <h2 class="text-2xl font-bold" v-reveal>Kurs dasturi</h2>
        <p class="mt-1 text-sm text-ink-2">{{ data.lessons.length }} ta mavzu · <b class="text-emerald-600 dark:text-emerald-400">1-mavzu hamma uchun bepul</b> · keyingilari oldingi test 90% bilan topshirilgach ochiladi</p>

        <!-- Qanday ochiladi: aniq tushuntirish -->
        <div v-reveal="80" class="mt-5 grid gap-3 sm:grid-cols-3">
          <div v-for="(s, k) in [
            { e: '🎁', t: 'Bepul boshlang', d: '1-mavzuni ro‘yxatdan o‘tmasdan ham o‘qing.' },
            { e: '📝', t: 'Testni topshiring', d: 'Mavzu testidan kamida 90% oling.' },
            { e: '🔓', t: 'Keyingisi ochiladi', d: 'Har bir g‘alaba yangi mavzuni ochadi.' },
          ]" :key="k" class="card card-hover flex items-start gap-3 p-4">
            <span class="text-2xl animate-float" :style="{ animationDelay: `${-k}s` }">{{ s.e }}</span>
            <div><p class="text-sm font-bold">{{ s.t }}</p><p class="text-xs text-ink-3">{{ s.d }}</p></div>
          </div>
        </div>

        <div v-if="data.canManage" class="mt-5 flex flex-wrap items-center gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/5 p-4 text-sm">
          👑 <span class="flex-1 text-ink-2">Siz bu kursni boshqarasiz — barcha mavzular siz uchun ochiq.</span>
          <RouterLink :to="`/oqituvchi/kurslar/${id}`" class="btn btn-primary btn-sm shine"><Pencil class="h-3.5 w-3.5" /> Kursni tahrirlash</RouterLink>
        </div>

        <div class="card stagger mt-6 divide-y divide-line">
          <div v-for="(l, i) in lessons" :key="l.id" class="group flex items-center gap-4 px-5 py-4 transition hover:bg-surface-2/60">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm font-bold transition group-hover:scale-110"
              :class="isOpen(l) ? 'bg-gradient-to-br from-brand-500 to-violet-500 text-white shadow-lg shadow-brand-500/30' : 'bg-surface-2 text-ink-3'">{{ i + 1 }}</span>
            <span class="flex-1 text-sm font-medium" :class="!isOpen(l) && 'text-ink-2'">{{ l.nomi }}</span>
            <span v-if="l.testlar" class="badge badge-gray"><ClipboardCheck class="h-3 w-3" /> Test</span>
            <RouterLink v-if="data.canManage" :to="`/oqituvchi/kurslar/${id}`" class="btn btn-soft btn-sm">Tahrirlash</RouterLink>
            <RouterLink v-else-if="enrolled" :to="`/talaba/kurs/${id}`" class="btn btn-soft btn-sm"><PlayCircle class="h-3.5 w-3.5" /> Ochish</RouterLink>
            <RouterLink v-else-if="l.preview" :to="`/kurslar/${id}/sinov-dars/${l.id}`" class="btn btn-success btn-sm shine animate-glow"><PlayCircle class="h-3.5 w-3.5" /> Bepul ko‘rish</RouterLink>
            <span v-else class="flex items-center gap-1 text-xs text-ink-3" title="Kursga yozilgach, ketma-ket ochiladi"><Lock class="h-4 w-4" /> Yopiq</span>
          </div>
          <button v-if="data.lessons.length > 8" class="w-full px-5 py-3.5 text-sm font-semibold text-brand-600 hover:bg-surface-2 dark:text-brand-400" @click="showAll = !showAll">
            {{ showAll ? 'Qisqartirish' : `Yana ${data.lessons.length - 8} ta mavzuni ko‘rsatish` }}
          </button>
        </div>
        <div v-if="data.teachers.length" class="mt-10">
          <h2 class="text-2xl font-bold">O‘qituvchilar</h2>
          <div class="mt-5 flex flex-wrap gap-3">
            <div v-for="t in data.teachers" :key="t" class="card flex items-center gap-3 px-4 py-3"><Avatar :name="t" /><span class="text-sm font-semibold">{{ t }}</span></div>
          </div>
        </div>
      </div>
    </section>

    <Modal :open="!!payment" title="Kursni sotib olish" :subtitle="isClick ? 'Click orqali xavfsiz to‘lov' : 'Sinov to‘lov rejimi'" size="sm" @close="payment = null">
      <div class="rounded-2xl p-5 text-white" :class="isClick ? 'bg-gradient-to-br from-sky-500 to-blue-700' : 'bg-gradient-to-br from-slate-800 to-slate-950'">
        <div class="flex items-center justify-between">
          <CreditCard class="h-7 w-7 opacity-80" />
          <span v-if="isClick" class="rounded-lg bg-white px-2.5 py-1 text-sm font-extrabold tracking-tight text-sky-600">click</span>
          <span v-else class="text-xs font-semibold opacity-70">Sinov rejimi</span>
        </div>
        <p class="mt-8 text-sm opacity-80">{{ data.course.nomi }}</p>
        <p class="mt-1 font-display text-3xl font-extrabold">{{ money(payment?.summa) }}</p>
      </div>
      <ul v-if="isClick" class="mt-4 space-y-2 text-sm text-ink-2">
        <li class="flex items-start gap-2"><ShieldCheck class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Click sahifasida karta yoki Click hamyoni orqali to‘laysiz — karta ma’lumotlari bizga kelmaydi.</li>
        <li class="flex items-start gap-2"><CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Click to‘lovni tasdiqlashi bilan kurs avtomatik ochiladi.</li>
      </ul>
      <p v-else class="mt-4 flex items-start gap-2 text-sm text-ink-2"><ShieldCheck class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
        Click hali ulanmagan, shuning uchun bu sinov to‘lovi: haqiqiy pul yechilmaydi. Tasdiqlangach kurs darhol ochiladi.</p>
      <template #footer>
        <button class="btn btn-secondary" @click="payment = null">Bekor qilish</button>
        <button class="btn" :class="isClick ? 'bg-sky-500 text-white hover:bg-sky-600' : 'btn-primary'" :disabled="busy" @click="pay">
          <span v-if="busy" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
          {{ isClick ? 'Click orqali to‘lash' : money(payment?.summa) + ' to‘lash (sinov)' }}
        </button>
      </template>
    </Modal>
  </div>
  <div v-else class="mx-auto max-w-7xl space-y-4 px-4 py-12 sm:px-6"><div class="skeleton h-10 w-1/2"></div><div class="skeleton h-5 w-2/3"></div><div class="skeleton h-64 w-full"></div></div>
</template>
