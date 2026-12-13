<script setup>
import { ref } from 'vue'
import { AlertCircle, CheckCircle2 } from 'lucide-vue-next'
import AuthShell from '@/components/AuthShell.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import { api } from '@/lib/api'

const f = ref({ ism: '', familiya: '', email: '', password: '', izoh: '' })
const error = ref('')
const done = ref('')
const busy = ref(false)

async function submit() {
  error.value = ''
  busy.value = true
  try {
    done.value = (await api.post('/teacher-application', f.value)).message
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <AuthShell title="O‘qituvchi bo‘lish" subtitle="Ariza qoldiring — administrator tasdiqlagach o‘z kurslaringizni yaratasiz.">
    <div v-if="done" class="card p-8 text-center animate-pop">
      <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-500/15 text-emerald-500"><CheckCircle2 class="h-7 w-7" /></span>
      <h3 class="mt-4 text-lg font-bold">Ariza yuborildi</h3>
      <p class="mt-2 text-sm text-ink-2">{{ done }}</p>
      <RouterLink to="/" class="btn btn-secondary mt-6">Bosh sahifaga</RouterLink>
    </div>
    <form v-else class="space-y-5" @submit.prevent="submit">
      <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 dark:text-rose-300">
        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" /> {{ error }}
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Ism</label><input v-model="f.ism" class="input" required /></div>
        <div><label class="label">Familiya</label><input v-model="f.familiya" class="input" required /></div>
      </div>
      <div><label class="label">Elektron pochta</label><input v-model="f.email" type="email" class="input" required /></div>
      <div><label class="label">Parol</label><PasswordInput v-model="f.password" autocomplete="new-password" /><p class="mt-1.5 text-xs text-ink-3">Kamida 8 belgi, harf va raqam.</p></div>
      <div><label class="label">Tajribangiz va o‘qitmoqchi bo‘lgan fanlar</label><textarea v-model="f.izoh" rows="4" class="input" placeholder="Masalan: 5 yillik veb-dasturlash tajribasi, PHP va JavaScript bo‘yicha..." required></textarea></div>
      <button class="btn btn-primary btn-lg w-full" :disabled="busy">Ariza yuborish</button>
    </form>
  </AuthShell>
</template>
