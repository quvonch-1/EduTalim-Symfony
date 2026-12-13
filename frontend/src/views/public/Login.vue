<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Mail, AlertCircle, ArrowRight } from 'lucide-vue-next'
import AuthShell from '@/components/AuthShell.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import { useAuth } from '@/stores/auth'

const auth = useAuth()
const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const error = ref('')
const busy = ref(false)

async function submit() {
  error.value = ''
  busy.value = true
  try {
    await auth.login(email.value, password.value)
    const next = String(route.query.next || '')
    router.push(next.startsWith('/') && !next.startsWith('//') ? next : auth.home)
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <AuthShell title="Xush kelibsiz!" subtitle="Hisobingizga kiring va o‘qishni davom ettiring.">
    <form class="space-y-5" @submit.prevent="submit">
      <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 dark:text-rose-300">
        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" /> {{ error }}
      </div>
      <div>
        <label class="label" for="email">Elektron pochta</label>
        <div class="relative">
          <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" />
          <input id="email" v-model="email" type="email" class="input pl-10" placeholder="siz@misol.uz" autocomplete="email" required />
        </div>
      </div>
      <div>
        <label class="label">Parol</label>
        <PasswordInput v-model="password" placeholder="••••••••" autocomplete="current-password" />
      </div>
      <button class="btn btn-primary btn-lg w-full" :disabled="busy">
        <span v-if="busy" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
        Kirish <ArrowRight v-if="!busy" class="h-4 w-4" />
      </button>
    </form>
    <p class="mt-8 text-center text-sm text-ink-2">
      Hisobingiz yo‘qmi? <RouterLink to="/royxatdan-otish" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Ro‘yxatdan o‘ting</RouterLink>
    </p>
    <p class="mt-2 text-center text-sm text-ink-2">
      O‘qituvchimisiz? <RouterLink to="/oqituvchi-bolish" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Ariza qoldiring</RouterLink>
    </p>
  </AuthShell>
</template>
