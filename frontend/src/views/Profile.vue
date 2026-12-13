<script setup>
import { ref } from 'vue'
import { Save, KeyRound, User } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { roleLabel, date } from '@/lib/format'
import { useAuth } from '@/stores/auth'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import Avatar from '@/components/Avatar.vue'
import PasswordInput from '@/components/PasswordInput.vue'

const auth = useAuth()
const ui = useUi()
const f = ref({ ism: auth.user.ism, familiya: auth.user.familiya, joriyParol: '', yangiParol: '' })
const busy = ref(false)
async function save() {
  busy.value = true
  try {
    auth.user = (await api.put('/profile', f.value)).user
    f.value.joriyParol = f.value.yangiParol = ''
    ui.toast('Profil saqlandi')
  } catch (e) { ui.error(e) } finally { busy.value = false }
}
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <PageHeader title="Profil sozlamalari" subtitle="Shaxsiy ma’lumotlar va xavfsizlik" />
    <div class="card overflow-hidden">
      <div class="h-28 bg-gradient-to-r from-brand-600 via-violet-600 to-fuchsia-500"></div>
      <div class="-mt-10 flex flex-wrap items-end gap-4 px-6">
        <Avatar :name="auth.user.fullName" :size="84" class="ring-4" />
        <div class="pb-1">
          <h2 class="text-xl font-bold">{{ auth.user.fullName }}</h2>
          <p class="text-sm text-ink-2">{{ auth.user.email }} · {{ roleLabel[auth.user.rol] }} · {{ date(auth.user.yaratilganVaqt) }} dan beri</p>
        </div>
      </div>
      <form class="space-y-8 p-6" @submit.prevent="save">
        <section>
          <h3 class="mb-4 flex items-center gap-2 font-bold"><User class="h-4 w-4" /> Shaxsiy ma’lumotlar</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Ism</label><input v-model="f.ism" class="input" required /></div>
            <div><label class="label">Familiya</label><input v-model="f.familiya" class="input" required /></div>
          </div>
        </section>
        <section class="border-t border-line pt-6">
          <h3 class="mb-1 flex items-center gap-2 font-bold"><KeyRound class="h-4 w-4" /> Parolni o‘zgartirish</h3>
          <p class="mb-4 text-sm text-ink-3">O‘zgartirmasangiz bo‘sh qoldiring.</p>
          <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Joriy parol</label><PasswordInput v-model="f.joriyParol" autocomplete="current-password" :required="false" /></div>
            <div><label class="label">Yangi parol</label><PasswordInput v-model="f.yangiParol" autocomplete="new-password" :required="false" /></div>
          </div>
        </section>
        <div class="flex justify-end"><button class="btn btn-primary" :disabled="busy"><Save class="h-4 w-4" /> Saqlash</button></div>
      </form>
    </div>
  </div>
</template>
