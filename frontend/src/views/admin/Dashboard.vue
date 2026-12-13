<script setup>
import { ref, onMounted, computed } from 'vue'
import { Users, GraduationCap, BookOpen, Wallet, UserCheck, Clock, ClipboardCheck, ArrowRight, ShieldCheck, Crown, CheckCircle2 } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { soum, roleLabel } from '@/lib/format'
import { useAuth } from '@/stores/auth'
import StatCard from '@/components/StatCard.vue'
import MotivationCard from '@/components/MotivationCard.vue'
import BarChart from '@/components/BarChart.vue'
import PageHeader from '@/components/PageHeader.vue'
import Loader from '@/components/Loader.vue'

const auth = useAuth()
const isSuper = computed(() => auth.user?.rol === 'super_admin')
const powers = computed(() => [
  {
    title: 'Administrator', subtitle: 'Platformaning kundalik boshqaruvi', icon: ShieldCheck, tone: 'from-brand-500 to-violet-500', active: !isSuper.value,
    items: [
      { l: 'Kurslarni tasdiqlash / yopish', to: '/admin/kurslar' },
      { l: 'Istalgan kursni tahrirlash', to: '/oqituvchi/kurslar' },
      { l: 'Dars matnini tahrirlash', to: '/oqituvchi/kurslar' },
      { l: 'Testlar va vazifalar', to: '/oqituvchi/testlar' },
      { l: 'Talaba va o‘qituvchilarni boshqarish', to: '/admin/foydalanuvchilar' },
      { l: 'Kursga yozilish arizalari', to: '/admin/yozilishlar' },
      { l: 'O‘qituvchi arizalari', to: '/admin/arizalar' },
      { l: 'To‘lovlar va fanlar', to: '/admin/tolovlar' },
    ],
  },
  {
    title: 'Super admin', subtitle: 'Administratorning barcha huquqlari + yuqori vakolat', icon: Crown, tone: 'from-amber-500 to-pink-500', active: isSuper.value,
    items: [
      { l: 'Administrator tayinlash', to: '/admin/foydalanuvchilar' },
      { l: 'Administratorni bloklash', to: '/admin/foydalanuvchilar?rol=admin' },
      { l: 'Super admin tayinlash', to: '/admin/foydalanuvchilar' },
      { l: 'Barcha administrator ishlari', to: '/admin' },
    ],
  },
])
const d = ref(null)
onMounted(async () => { d.value = await api.get('/admin/dashboard') })
const growth = computed(() => (d.value?.growth || []).map((g) => ({ label: g.oy.slice(5) + '.' + g.oy.slice(2, 4), value: Number(g.soni) })))
const roleColors = { student: '#6366f1', teacher: '#10b981', admin: '#f59e0b', super_admin: '#ec4899' }
const donut = computed(() => {
  const total = (d.value?.roles || []).reduce((a, r) => a + Number(r.soni), 0) || 1
  let acc = 0
  return (d.value?.roles || []).map((r) => {
    const part = Number(r.soni) / total
    const seg = { ...r, start: acc, part, color: roleColors[r.rol] }
    acc += part
    return seg
  })
})
const C = 2 * Math.PI * 52
</script>

<template>
  <div>
    <PageHeader title="Boshqaruv paneli" subtitle="Platformaning umumiy holati" />
    <MotivationCard class="mb-6" :name="auth.user?.ism" :role="auth.user?.rol" />
    <template v-if="d">
      <!-- Vakolatlar: admin va super admin nima qila oladi -->
      <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <div v-for="(p, idx) in powers" :key="p.title" v-reveal="idx * 80" class="card relative overflow-hidden p-5" :class="p.active ? 'ring-2 ring-brand-500/40' : 'opacity-80'">
          <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br text-white shadow-lg" :class="p.tone"><component :is="p.icon" class="h-5 w-5" /></span>
            <div class="flex-1"><h3 class="font-bold">{{ p.title }}</h3><p class="text-xs text-ink-3">{{ p.subtitle }}</p></div>
            <span v-if="p.active" class="badge badge-green animate-glow">Sizning rolingiz</span>
          </div>
          <ul class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
            <li v-for="it in p.items" :key="it.l">
              <RouterLink :to="it.to" class="group flex items-center gap-2 rounded-lg px-2 py-1.5 text-ink-2 transition hover:bg-surface-2 hover:text-ink">
                <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-500 transition group-hover:scale-125" /> {{ it.l }}
              </RouterLink>
            </li>
          </ul>
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Foydalanuvchilar" :value="d.stats.foydalanuvchilar" :icon="Users" :hint="`${d.stats.talabalar} talaba · ${d.stats.oqituvchilar} o‘qituvchi`" />
        <StatCard label="Kurslar" :value="d.stats.kurslar" :icon="BookOpen" tone="cyan" :hint="`${d.stats.kutilayotgan_kurslar} ta tasdiq kutmoqda`" />
        <StatCard label="Test urinishlari" :value="d.stats.test_urinishlari" :icon="ClipboardCheck" tone="green" />
        <StatCard label="Umumiy tushum" :value="soum(d.stats.tushum)" :icon="Wallet" tone="pink" :hint="`Platforma ulushi: ${soum(d.stats.platforma_ulushi)}`" />
      </div>

      <div class="mt-6 grid gap-4 md:grid-cols-3">
        <RouterLink v-for="a in [
          { to: '/admin/kurslar', n: d.stats.kutilayotgan_kurslar, l: 'Kurs tasdiqlash', i: BookOpen },
          { to: '/admin/yozilishlar', n: d.stats.yozilish_arizalari, l: 'Kursga yozilish arizalari', i: GraduationCap },
          { to: '/admin/arizalar', n: d.stats.arizalar, l: 'O‘qituvchi arizalari', i: UserCheck },
        ]" :key="a.to" :to="a.to" class="card card-hover flex items-center gap-4 p-5" :class="a.n && 'border-amber-500/40'">
          <span class="grid h-11 w-11 place-items-center rounded-xl" :class="a.n ? 'bg-amber-500/15 text-amber-500' : 'bg-surface-3 text-ink-3'"><component :is="a.i" class="h-5 w-5" /></span>
          <div class="flex-1"><p class="text-sm font-semibold">{{ a.l }}</p><p class="flex items-center gap-1 text-xs text-ink-3"><Clock class="h-3 w-3" /> {{ a.n }} ta kutilmoqda</p></div>
          <ArrowRight class="h-4 w-4 text-ink-3" />
        </RouterLink>
      </div>

      <div class="mt-6 grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <div class="card p-6">
          <h3 class="font-bold">Ro‘yxatdan o‘tishlar</h3>
          <p class="mb-6 text-xs text-ink-3">Oylar kesimida yangi foydalanuvchilar</p>
          <BarChart :data="growth" :height="220" />
        </div>
        <div class="card p-6">
          <h3 class="mb-6 font-bold">Rollar bo‘yicha taqsimot</h3>
          <div class="flex items-center gap-8">
            <svg viewBox="0 0 120 120" class="h-40 w-40 shrink-0 -rotate-90">
              <circle cx="60" cy="60" r="52" fill="none" stroke="var(--surface-3)" stroke-width="14" />
              <circle v-for="s in donut" :key="s.rol" cx="60" cy="60" r="52" fill="none" :stroke="s.color" stroke-width="14"
                :stroke-dasharray="`${s.part * C} ${C}`" :stroke-dashoffset="-s.start * C" />
            </svg>
            <ul class="space-y-3">
              <li v-for="s in donut" :key="s.rol" class="flex items-center gap-2.5 text-sm">
                <span class="h-3 w-3 rounded-full" :style="{ background: s.color }"></span>
                <span class="text-ink-2">{{ roleLabel[s.rol] }}</span><b class="ml-auto pl-3">{{ s.soni }}</b>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </template>
    <Loader v-else :rows="4" />
  </div>
</template>
