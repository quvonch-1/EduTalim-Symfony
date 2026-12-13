<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { AlertCircle, Check } from 'lucide-vue-next'
import AuthShell from '@/components/AuthShell.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import { useAuth } from '@/stores/auth'
import { useUi } from '@/stores/ui'

const auth = useAuth()
const ui = useUi()
const router = useRouter()
const f = ref({ ism: '', familiya: '', email: '', password: '' })
const error = ref('')
const busy = ref(false)

const rules = computed(() => [
  { ok: f.value.password.length >= 8, t: 'Kamida 8 belgi' },
  { ok: /[A-Za-z]/.test(f.value.password), t: 'Harf' },
  { ok: /\d/.test(f.value.password), t: 'Raqam' },
])
const strength = computed(() => rules.value.filter((r) => r.ok).length)

async function submit() {
  error.value = ''
  busy.value = true
  try {
    await auth.register(f.value)
    ui.toast('Xush kelibsiz! Hisobingiz yaratildi.')
    router.push('/kurslar')
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <AuthShell title="Hisob yaratish" subtitle="Bir daqiqada ro‘yxatdan o‘ting — bu bepul.">
    <form class="space-y-5" @submit.prevent="submit">
      <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 dark:text-rose-300">
        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" /> {{ error }}
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Ism</label><input v-model="f.ism" class="input" autocomplete="given-name" required /></div>
        <div><label class="label">Familiya</label><input v-model="f.familiya" class="input" autocomplete="family-name" required /></div>
      </div>
      <div><label class="label">Elektron pochta</label><input v-model="f.email" type="email" class="input" placeholder="siz@misol.uz" autocomplete="email" required /></div>
      <div>
        <label class="label">Parol</label>
        <PasswordInput v-model="f.password" autocomplete="new-password" />
        <div class="mt-2.5 flex gap-1.5">
          <span v-for="i in 3" :key="i" class="h-1.5 flex-1 rounded-full transition"
            :class="i <= strength ? ['bg-rose-500', 'bg-amber-500', 'bg-emerald-500'][strength - 1] : 'bg-surface-3'"></span>
        </div>
        <div class="mt-2 flex flex-wrap gap-3">
          <span v-for="r in rules" :key="r.t" class="flex items-center gap-1 text-xs" :class="r.ok ? 'text-emerald-600 dark:text-emerald-400' : 'text-ink-3'">
            <Check class="h-3 w-3" /> {{ r.t }}
          </span>
        </div>
      </div>
      <button class="btn btn-primary btn-lg w-full" :disabled="busy || strength < 3">Ro‘yxatdan o‘tish</button>
    </form>
    <p class="mt-8 text-center text-sm text-ink-2">
      Hisobingiz bormi? <RouterLink to="/kirish" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Kirish</RouterLink>
    </p>
  </AuthShell>
</template>
