<script setup>
import { ref, onMounted, computed } from 'vue'
import { BarChart3, Search } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime } from '@/lib/format'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'

const list = ref(null)
const q = ref('')
onMounted(async () => { list.value = (await api.get('/teacher/results')).results })
const filtered = computed(() => (list.value || []).filter((r) => (r.talaba + r.test).toLowerCase().includes(q.value.toLowerCase())))
const pct = (r) => (r.max ? Math.round((r.ball / r.max) * 100) : 0)
</script>

<template>
  <div>
    <PageHeader title="Test natijalari" subtitle="Talabalarning so‘nggi urinishlari" />
    <div class="relative mb-5 sm:w-80"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" /><input v-model="q" class="input h-10 pl-9" placeholder="Talaba yoki test..." /></div>
    <Loader v-if="!list" />
    <div v-else-if="filtered.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>Talaba</th><th>Test</th><th>Ball</th><th>Natija</th><th>Vaqt</th></tr></thead>
        <tbody>
          <tr v-for="r in filtered" :key="r.id">
            <td><div class="flex items-center gap-3"><Avatar :name="r.talaba" :size="30" /><span class="font-medium">{{ r.talaba }}</span></div></td>
            <td class="max-w-xs"><p class="truncate">{{ r.test }}</p><p class="truncate text-xs text-ink-3">{{ r.kurs }}</p></td>
            <td class="font-semibold">{{ r.ball }} / {{ r.max }}</td>
            <td><span class="badge" :class="pct(r) >= 90 ? 'badge-green' : pct(r) >= 60 ? 'badge-amber' : 'badge-red'">{{ pct(r) }}%</span></td>
            <td class="whitespace-nowrap text-ink-2">{{ dateTime(r.yakunlangan_vaqt) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="BarChart3" title="Natijalar yo‘q" /></div>
  </div>
</template>
