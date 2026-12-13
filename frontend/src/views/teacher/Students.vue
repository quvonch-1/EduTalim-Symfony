<script setup>
import { ref, onMounted, computed } from 'vue'
import { Users, Search } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { date } from '@/lib/format'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'
import ProgressBar from '@/components/ProgressBar.vue'

const list = ref(null)
const q = ref('')
const course = ref('')
onMounted(async () => { list.value = (await api.get('/teacher/students')).students })
const courses = computed(() => [...new Map((list.value || []).map((s) => [s.kurs_id, s.kurs])).entries()])
const filtered = computed(() => (list.value || []).filter((s) => (!course.value || s.kurs_id === course.value) && (s.ism + s.elektron_pochta).toLowerCase().includes(q.value.toLowerCase())))
</script>

<template>
  <div>
    <PageHeader title="Talabalar" subtitle="Kurslaringizdagi talabalar va ularning o‘zlashtirishi" />
    <div class="mb-5 flex flex-col gap-3 sm:flex-row">
      <div class="relative sm:w-80"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" /><input v-model="q" class="input h-10 pl-9" placeholder="Ism yoki pochta..." /></div>
      <select v-model="course" class="input h-10 sm:w-72"><option value="">Barcha kurslar</option><option v-for="[id, n] in courses" :key="id" :value="id">{{ n }}</option></select>
    </div>
    <Loader v-if="!list" />
    <div v-else-if="filtered.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>Talaba</th><th>Kurs</th><th class="w-64">O‘zlashtirish</th><th>Yozilgan</th></tr></thead>
        <tbody>
          <tr v-for="s in filtered" :key="s.id + '-' + s.kurs_id">
            <td><div class="flex items-center gap-3"><Avatar :name="s.ism" :size="34" /><div><p class="font-semibold">{{ s.ism }}</p><p class="text-xs text-ink-3">{{ s.elektron_pochta }}</p></div></div></td>
            <td class="max-w-[220px] truncate text-ink-2">{{ s.kurs }}</td>
            <td><div class="flex items-center gap-3"><ProgressBar :value="s.progress.percent" :tone="s.progress.percent === 100 ? 'green' : 'brand'" /><span class="w-24 shrink-0 text-xs text-ink-2">{{ s.progress.passed }}/{{ s.progress.total }} · {{ s.progress.percent }}%</span></div></td>
            <td class="text-ink-2">{{ date(s.yozilgan_vaqt) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="Users" title="Talabalar topilmadi" /></div>
  </div>
</template>
