<script setup>
import { ref, onMounted, computed } from 'vue'
import { CreditCard, Wallet, Percent, TrendingUp } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { money, soum, dateTime } from '@/lib/format'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import StatCard from '@/components/StatCard.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'

const list = ref(null)
onMounted(async () => { list.value = (await api.get('/admin/payments')).payments })
const paid = computed(() => (list.value || []).filter((p) => p.holat === 'paid'))
const sum = (k) => paid.value.reduce((a, p) => a + (p[k] || 0), 0)
</script>

<template>
  <div>
    <PageHeader title="To‘lovlar" subtitle="Pullik kurslar bo‘yicha tranzaksiyalar" />
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
      <StatCard label="Umumiy tushum" :value="soum(sum('summa'))" :icon="TrendingUp" />
      <StatCard label="O‘qituvchilar ulushi (60%)" :value="soum(sum('oqituvchi_ulushi'))" :icon="Wallet" tone="green" />
      <StatCard label="Platforma ulushi (40%)" :value="soum(sum('platforma_ulushi'))" :icon="Percent" tone="amber" />
    </div>
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>ID</th><th>Talaba</th><th>Kurs</th><th>Summa</th><th>Xizmat</th><th>Holat</th><th>Sana</th></tr></thead>
        <tbody>
          <tr v-for="p in list" :key="p.id">
            <td class="font-mono text-xs text-ink-3">{{ p.tashqi_tolov_id || '#' + p.id }}</td>
            <td class="font-medium">{{ p.talaba }}</td>
            <td class="max-w-[220px] truncate text-ink-2">{{ p.kurs }}</td>
            <td class="font-semibold">{{ money(p.summa) }}</td>
            <td class="text-ink-2">{{ p.tolov_xizmati || '—' }}</td>
            <td><StatusBadge :status="p.holat" /></td>
            <td class="whitespace-nowrap text-ink-2">{{ dateTime(p.tolangan_vaqt || p.yaratilgan_vaqt) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="CreditCard" title="To‘lovlar yo‘q" text="Pullik kurs sotib olinganda shu yerda ko‘rinadi." /></div>
  </div>
</template>
