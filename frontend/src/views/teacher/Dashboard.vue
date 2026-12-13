<script setup>
import { ref, onMounted, computed } from 'vue'
import { Users, BookOpen, ClipboardCheck, Inbox, Wallet, ArrowRight, Plus } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { relative, soum, colorFor } from '@/lib/format'
import { useAuth } from '@/stores/auth'
import StatCard from '@/components/StatCard.vue'
import BarChart from '@/components/BarChart.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Avatar from '@/components/Avatar.vue'
import Loader from '@/components/Loader.vue'
import MotivationCard from '@/components/MotivationCard.vue'

const auth = useAuth()
const d = ref(null)
onMounted(async () => { d.value = await api.get('/teacher/dashboard') })
const chart = computed(() => {
  const map = Object.fromEntries((d.value?.activity || []).map((a) => [a.kun, Number(a.soni)]))
  return Array.from({ length: 14 }, (_, i) => {
    const dt = new Date(Date.now() - (13 - i) * 864e5)
    const key = `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`
    return { label: String(dt.getDate()), value: map[key] || 0 }
  })
})
</script>

<template>
  <div>
    <PageHeader :title="`Salom, ${auth.user?.ism}!`" subtitle="Kurslaringiz bo‘yicha qisqacha ma’lumot">
      <RouterLink to="/oqituvchi/kurslar" class="btn btn-primary"><Plus class="h-4 w-4" /> Yangi kurs</RouterLink>
    </PageHeader>
    <MotivationCard class="mb-6" :name="auth.user?.ism" role="teacher" />
    <template v-if="d">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <StatCard label="Talabalar" :value="d.stats.talabalar" :icon="Users" />
        <StatCard label="Darslar" :value="d.stats.darslar" :icon="BookOpen" tone="cyan" />
        <StatCard label="Testlar" :value="d.stats.testlar" :icon="ClipboardCheck" tone="green" />
        <StatCard label="Tekshirilmagan" :value="d.stats.tekshirilmagan" :icon="Inbox" tone="amber" />
        <StatCard label="Daromad" :value="soum(d.stats.daromad)" :icon="Wallet" tone="pink" />
      </div>
      <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <div class="card p-6">
          <div class="mb-6 flex items-center justify-between">
            <div><h3 class="font-bold">Test faolligi</h3><p class="text-xs text-ink-3">Oxirgi 14 kun ichida topshirilgan testlar</p></div>
            <span class="badge badge-brand">{{ chart.reduce((a, b) => a + b.value, 0) }} ta urinish</span>
          </div>
          <BarChart :data="chart" :height="200" />
        </div>
        <div class="card p-6">
          <div class="mb-4 flex items-center justify-between">
            <h3 class="font-bold">Tekshirilishi kerak</h3>
            <RouterLink to="/oqituvchi/vazifalar" class="text-xs font-semibold text-ink-3 hover:text-ink">Barchasi</RouterLink>
          </div>
          <div v-if="d.recent.length" class="space-y-3">
            <div v-for="r in d.recent" :key="r.id" class="flex items-center gap-3">
              <Avatar :name="r.talaba" :size="34" />
              <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ r.talaba }}</p><p class="truncate text-xs text-ink-3">{{ r.vazifa }} · {{ relative(r.yuborilgan_vaqt) }}</p></div>
              <StatusBadge :status="r.holat" />
            </div>
          </div>
          <p v-else class="py-10 text-center text-sm text-ink-3">Hammasi tekshirilgan ✨</p>
        </div>
      </div>
      <h2 class="mb-4 mt-8 text-lg font-bold">Kurslarim</h2>
      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <RouterLink v-for="c in d.courses" :key="c.id" :to="`/oqituvchi/kurslar/${c.id}`" class="card card-hover p-5">
          <div class="flex items-start justify-between">
            <span class="grid h-11 w-11 place-items-center rounded-xl text-white" :style="{ background: colorFor(c.nomi) }"><BookOpen class="h-5 w-5" /></span>
            <StatusBadge :status="c.holat" />
          </div>
          <h3 class="mt-4 line-clamp-1 font-bold">{{ c.nomi }}</h3>
          <div class="mt-3 flex gap-4 text-xs text-ink-2"><span>{{ c.darslar }} dars</span><span>{{ c.testlar }} test</span><span>{{ c.talabalar }} talaba</span></div>
          <p class="mt-4 flex items-center gap-1 text-sm font-semibold text-brand-600 dark:text-brand-400">Boshqarish <ArrowRight class="h-4 w-4" /></p>
        </RouterLink>
      </div>
    </template>
    <Loader v-else :rows="4" />
  </div>
</template>
