<script setup>
import { ref, onMounted } from 'vue'
import { Check, X, BookOpen, UserPlus, Lock, Users, ExternalLink, Pencil } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { money, date } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Loader from '@/components/Loader.vue'
import Modal from '@/components/Modal.vue'
import Avatar from '@/components/Avatar.vue'

const ui = useUi()
const d = ref(null)
const assign = ref(null)
const teacher = ref('')
const load = async () => { d.value = await api.get('/admin/courses') }
onMounted(load)
async function setStatus(c, holat) { try { await api.post(`/admin/courses/${c.id}/status`, { holat }); ui.toast('Kurs holati yangilandi'); load() } catch (e) { ui.error(e) } }
async function addTeacher() {
  try { await api.post(`/admin/courses/${assign.value.id}/teachers`, { oqituvchiId: teacher.value }); ui.toast('O‘qituvchi biriktirildi'); teacher.value = ''; await load(); assign.value = d.value.courses.find((c) => c.id === assign.value.id) } catch (e) { ui.error(e) }
}
async function removeTeacher(t) {
  await api.del(`/admin/courses/${assign.value.id}/teachers/${t.id}`); await load(); assign.value = d.value.courses.find((c) => c.id === assign.value.id)
}
</script>

<template>
  <div>
    <PageHeader title="Kurslar" subtitle="Moderatsiya va o‘qituvchilarni biriktirish" />
    <Loader v-if="!d" />
    <div v-else class="space-y-3">
      <div v-for="c in d.courses" :key="c.id" class="card flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-500/10 text-brand-500"><BookOpen class="h-5 w-5" /></span>
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold">{{ c.nomi }}</h3><StatusBadge :status="c.holat" /></div>
          <p class="mt-1 line-clamp-1 text-sm text-ink-2">{{ c.tavsif }}</p>
          <p class="mt-1.5 text-xs text-ink-3">Muallif: {{ c.muallif }} · {{ c.darslar }} dars · {{ c.talabalar }} talaba · {{ money(c.narx) }} · {{ date(c.yaratilgan_vaqt) }}</p>
          <div v-if="c.oqituvchilar.length" class="mt-2 flex flex-wrap gap-1.5"><span v-for="t in c.oqituvchilar" :key="t.id" class="badge badge-gray">{{ t.ism }}</span></div>
        </div>
        <div class="flex flex-wrap gap-2">
          <a v-if="c.holat === 'approved'" :href="`/kurslar/${c.id}`" target="_blank" class="btn btn-ghost btn-sm" title="Saytda ko‘rish"><ExternalLink class="h-3.5 w-3.5" /></a>
          <RouterLink :to="`/oqituvchi/kurslar/${c.id}`" class="btn btn-primary btn-sm shine"><Pencil class="h-3.5 w-3.5" /> Tahrirlash</RouterLink>
          <button class="btn btn-secondary btn-sm" @click="assign = c"><UserPlus class="h-3.5 w-3.5" /> O‘qituvchilar</button>
          <template v-if="c.holat === 'pending' || c.holat === 'draft' || c.holat === 'rejected'">
            <button class="btn btn-success btn-sm" @click="setStatus(c, 'approved')"><Check class="h-3.5 w-3.5" /> Tasdiqlash</button>
            <button v-if="c.holat !== 'rejected'" class="btn btn-secondary btn-sm hover:!text-rose-500" @click="setStatus(c, 'rejected')"><X class="h-3.5 w-3.5" /> Rad etish</button>
          </template>
          <button v-else-if="c.holat === 'approved'" class="btn btn-secondary btn-sm" @click="setStatus(c, 'closed')"><Lock class="h-3.5 w-3.5" /> Yopish</button>
          <button v-else-if="c.holat === 'closed'" class="btn btn-soft btn-sm" @click="setStatus(c, 'approved')">Qayta ochish</button>
        </div>
      </div>
    </div>

    <Modal :open="!!assign" :title="assign?.nomi" subtitle="Kursga o‘qituvchi biriktirish" size="sm" @close="assign = null">
      <div class="space-y-2">
        <div v-for="t in assign?.oqituvchilar" :key="t.id" class="flex items-center gap-3 rounded-xl border border-line p-2.5">
          <Avatar :name="t.ism" :size="30" /><span class="flex-1 text-sm font-medium">{{ t.ism }}</span>
          <button class="btn btn-ghost btn-icon hover:!text-rose-500" @click="removeTeacher(t)"><X class="h-4 w-4" /></button>
        </div>
        <p v-if="!assign?.oqituvchilar.length" class="flex items-center gap-2 py-2 text-sm text-ink-3"><Users class="h-4 w-4" /> Hali biriktirilmagan</p>
      </div>
      <div class="mt-4 flex gap-2">
        <select v-model="teacher" class="input"><option value="" disabled>O‘qituvchini tanlang</option><option v-for="t in d?.teachers" :key="t.id" :value="t.id">{{ t.ism }}</option></select>
        <button class="btn btn-primary" :disabled="!teacher" @click="addTeacher">Qo‘shish</button>
      </div>
    </Modal>
  </div>
</template>
