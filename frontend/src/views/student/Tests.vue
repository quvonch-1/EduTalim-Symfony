<script setup>
import { ref, onMounted, computed } from 'vue'
import { ClipboardCheck, Lock, Clock, Hash, RotateCcw, Play, Search } from 'lucide-vue-next'
import { api } from '@/lib/api'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'

const tests = ref(null)
const filter = ref('all')
const q = ref('')
onMounted(async () => { tests.value = (await api.get('/student/tests')).tests })
const list = computed(() => (tests.value || []).filter((t) => {
  if (q.value && !t.nomi.toLowerCase().includes(q.value.toLowerCase())) return false
  if (filter.value === 'done') return t.foiz !== null && t.foiz >= 90
  if (filter.value === 'todo') return t.ochiq && (t.foiz === null || t.foiz < 90)
  return true
}))
const tabs = [{ k: 'all', l: 'Barchasi' }, { k: 'todo', l: 'Ishlash kerak' }, { k: 'done', l: 'Topshirilgan' }]
</script>

<template>
  <div>
    <PageHeader title="Testlar" subtitle="Mavzular bo‘yicha testlar va eng yaxshi natijalaringiz" />
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
      <div class="flex rounded-xl border border-line bg-surface p-1">
        <button v-for="t in tabs" :key="t.k" class="rounded-lg px-3.5 py-1.5 text-sm font-medium transition" :class="filter === t.k ? 'bg-brand-600 text-white' : 'text-ink-2 hover:text-ink'" @click="filter = t.k">{{ t.l }}</button>
      </div>
      <div class="relative sm:ml-auto sm:w-72"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" /><input v-model="q" class="input h-10 pl-9" placeholder="Test qidirish..." /></div>
    </div>
    <Loader v-if="!tests" />
    <div v-else-if="list.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <div v-for="t in list" :key="t.id" class="card flex flex-col p-5" :class="!t.ochiq && 'opacity-60'">
        <div class="flex items-start justify-between gap-3">
          <span class="grid h-11 w-11 place-items-center rounded-xl" :class="t.foiz >= 90 ? 'bg-emerald-500/15 text-emerald-500' : 'bg-brand-500/10 text-brand-500'"><ClipboardCheck class="h-5 w-5" /></span>
          <span v-if="t.foiz !== null" class="font-display text-2xl font-extrabold" :class="t.foiz >= 90 ? 'text-emerald-500' : 'text-amber-500'">{{ t.foiz }}%</span>
          <Lock v-else-if="!t.ochiq" class="h-5 w-5 text-ink-3" />
        </div>
        <h3 class="mt-4 line-clamp-2 text-[15px] font-bold leading-snug">{{ t.nomi }}</h3>
        <p class="mt-1 text-xs text-ink-3">{{ t.kurs }}</p>
        <div class="mt-4 flex flex-wrap gap-3 text-xs text-ink-2">
          <span class="flex items-center gap-1"><Hash class="h-3.5 w-3.5" />{{ t.savollar_soni }} savol</span>
          <span class="flex items-center gap-1"><Clock class="h-3.5 w-3.5" />{{ t.vaqt_chegarasi_daqiqa }} daqiqa</span>
          <span class="flex items-center gap-1"><RotateCcw class="h-3.5 w-3.5" />{{ t.urinishlar }} urinish</span>
        </div>
        <div class="mt-5 border-t border-line pt-4">
          <RouterLink v-if="t.ochiq" :to="`/talaba/test/${t.id}`" class="btn w-full" :class="t.foiz >= 90 ? 'btn-secondary' : 'btn-primary'">
            <Play class="h-4 w-4" /> {{ t.urinishlar ? 'Qayta ishlash' : 'Boshlash' }}
          </RouterLink>
          <p v-else class="text-center text-xs text-ink-3">Oldingi mavzu testidan 90% oling</p>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="ClipboardCheck" title="Testlar topilmadi" text="Kursga yozilganingizdan so‘ng testlar shu yerda paydo bo‘ladi." /></div>
  </div>
</template>
