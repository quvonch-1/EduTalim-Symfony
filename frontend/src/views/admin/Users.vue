<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Search, Users } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { date, roleLabel } from '@/lib/format'
import { useAuth } from '@/stores/auth'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'

const auth = useAuth()
const ui = useUi()
const route = useRoute()
const list = ref(null)
const q = ref('')
const rol = ref(route.query.rol || '')
watch(() => route.query.rol, (r) => { rol.value = r || '' })
let t
const load = async () => { list.value = (await api.get(`/admin/users?q=${encodeURIComponent(q.value)}&rol=${rol.value}`)).users }
onMounted(load)
watch(q, () => { clearTimeout(t); t = setTimeout(load, 300) })
watch(rol, load)
const isSuper = auth.user?.rol === 'super_admin'
const editable = (u) => u.id !== auth.user.id && (isSuper || !['admin', 'super_admin'].includes(u.rol))
async function update(u, patch) {
  try { await api.put('/admin/users/' + u.id, { rol: u.rol, holat: u.holat, ...patch }); ui.toast('Saqlandi'); load() } catch (e) { ui.error(e); load() }
}
</script>

<template>
  <div>
    <PageHeader title="Foydalanuvchilar" :subtitle="list ? `${list.length} ta hisob` : ''" />
    <div class="mb-5 flex items-start gap-3 rounded-2xl border p-4 text-sm animate-fade-up" :class="isSuper ? 'border-amber-500/30 bg-amber-500/5' : 'border-brand-500/20 bg-brand-500/5'">
      <span class="text-xl">{{ isSuper ? '👑' : '🛡️' }}</span>
      <p class="text-ink-2" v-if="isSuper"><b class="text-ink">Super admin vakolati:</b> istalgan foydalanuvchiga rol bering — talaba, o‘qituvchi, <b>administrator</b> yoki <b>super admin</b>. Administratorlarni bloklash va ularning rolini o‘zgartirish faqat sizda.</p>
      <p class="text-ink-2" v-else><b class="text-ink">Administrator vakolati:</b> talaba va o‘qituvchi hisoblarini boshqarasiz (rol, faollashtirish, bloklash). Administratorlarni faqat super admin boshqaradi.</p>
    </div>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row">
      <div class="relative sm:w-80"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" /><input v-model="q" class="input h-10 pl-9" placeholder="Ism yoki pochta..." /></div>
      <div class="flex rounded-xl border border-line bg-surface p-1">
        <button v-for="r in ['', 'student', 'teacher', 'admin', 'super_admin']" :key="r" class="rounded-lg px-3 py-1.5 text-sm font-medium transition" :class="rol === r ? 'bg-brand-600 text-white' : 'text-ink-2 hover:text-ink'" @click="rol = r">{{ r ? roleLabel[r] : 'Barchasi' }}</button>
      </div>
    </div>
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>Foydalanuvchi</th><th>Rol</th><th>Holat</th><th>Ro‘yxatdan o‘tgan</th></tr></thead>
        <tbody>
          <tr v-for="u in list" :key="u.id">
            <td><div class="flex items-center gap-3"><Avatar :name="u.ism + ' ' + u.familiya" :size="34" /><div><p class="font-semibold">{{ u.ism }} {{ u.familiya }} <span v-if="u.id === auth.user.id" class="badge badge-brand ml-1">Siz</span></p><p class="text-xs text-ink-3">{{ u.elektron_pochta }}</p></div></div></td>
            <td>
              <select v-if="editable(u)" :value="u.rol" class="input h-9 w-40 text-[13px]" @change="update(u, { rol: $event.target.value })">
                <option value="student">Talaba</option><option value="teacher">O‘qituvchi</option>
                <option v-if="isSuper" value="admin">Administrator</option><option v-if="isSuper" value="super_admin">Super admin</option>
              </select>
              <span v-else class="badge badge-brand">{{ roleLabel[u.rol] }}</span>
            </td>
            <td>
              <select v-if="editable(u)" :value="u.holat" class="input h-9 w-36 text-[13px]" @change="update(u, { holat: $event.target.value })">
                <option value="active">Faol</option><option value="pending">Kutilmoqda</option><option value="blocked">Bloklangan</option>
              </select>
              <StatusBadge v-else :status="u.holat" />
            </td>
            <td class="text-ink-2">{{ date(u.yaratilgan_vaqt) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="Users" title="Foydalanuvchi topilmadi" /></div>
  </div>
</template>
