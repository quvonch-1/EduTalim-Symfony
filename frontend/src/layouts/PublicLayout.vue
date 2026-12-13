<script setup>
import { ref } from 'vue'
import { Menu, X, ArrowRight, LayoutDashboard } from 'lucide-vue-next'
import Logo from '@/components/Logo.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import WisdomTicker from '@/components/WisdomTicker.vue'
import { useAuth } from '@/stores/auth'
const auth = useAuth()
const open = ref(false)
const links = [
  { to: '/', label: 'Bosh sahifa' },
  { to: '/kurslar', label: 'Kurslar' },
  { to: '/#imkoniyatlar', label: 'Imkoniyatlar' },
  { to: '/oqituvchi-bolish', label: 'O‘qituvchilar uchun' },
]
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <WisdomTicker />
    <header class="sticky top-0 z-40 border-b border-line/70 bg-canvas/75 backdrop-blur-xl">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6">
        <Logo />
        <nav class="hidden items-center gap-1 lg:flex">
          <RouterLink v-for="l in links" :key="l.to" :to="l.to" class="whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-medium text-ink-2 transition hover:bg-surface-2 hover:text-ink"
            :exact-active-class="l.to.includes('#') ? '' : '!text-ink bg-surface-2'">{{ l.label }}</RouterLink>
        </nav>
        <div class="flex items-center gap-2">
          <ThemeToggle />
          <template v-if="auth.user">
            <RouterLink :to="auth.home" class="btn btn-primary hidden sm:inline-flex"><LayoutDashboard class="h-4 w-4" /> Kabinet</RouterLink>
          </template>
          <template v-else>
            <RouterLink to="/kirish" class="btn btn-ghost hidden sm:inline-flex">Kirish</RouterLink>
            <RouterLink to="/royxatdan-otish" class="btn btn-primary hidden sm:inline-flex">Boshlash <ArrowRight class="h-4 w-4" /></RouterLink>
          </template>
          <button class="btn btn-ghost btn-icon lg:hidden" @click="open = !open"><component :is="open ? X : Menu" class="h-5 w-5" /></button>
        </div>
      </div>
      <Transition enter-from-class="opacity-0 -translate-y-2" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
        <div v-if="open" class="border-t border-line bg-surface px-4 py-3 lg:hidden">
          <RouterLink v-for="l in links" :key="l.to" :to="l.to" class="block rounded-lg px-3 py-2.5 text-sm font-medium" @click="open = false">{{ l.label }}</RouterLink>
          <div class="mt-2 grid grid-cols-2 gap-2">
            <template v-if="auth.user"><RouterLink :to="auth.home" class="btn btn-primary col-span-2">Kabinetga o‘tish</RouterLink></template>
            <template v-else>
              <RouterLink to="/kirish" class="btn btn-secondary">Kirish</RouterLink>
              <RouterLink to="/royxatdan-otish" class="btn btn-primary">Ro‘yxatdan o‘tish</RouterLink>
            </template>
          </div>
        </div>
      </Transition>
    </header>

    <main class="flex-1">
      <RouterView v-slot="{ Component }">
        <Transition name="page" mode="out-in"><component :is="Component" /></Transition>
      </RouterView>
    </main>

    <footer class="border-t border-line bg-surface">
      <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-4">
        <div class="md:col-span-2">
          <Logo />
          <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-2">
            Masofaviy ta’lim platformasi: video darslar, interaktiv testlar, amaliy topshiriqlar va jonli mashg‘ulotlar — barchasi bir joyda.
          </p>
        </div>
        <div>
          <h4 class="text-sm font-semibold">Platforma</h4>
          <ul class="mt-3 space-y-2 text-sm text-ink-2">
            <li><RouterLink to="/kurslar" class="hover:text-ink">Kurslar katalogi</RouterLink></li>
            <li><RouterLink to="/royxatdan-otish" class="hover:text-ink">Ro‘yxatdan o‘tish</RouterLink></li>
            <li><RouterLink to="/oqituvchi-bolish" class="hover:text-ink">O‘qituvchi bo‘lish</RouterLink></li>
          </ul>
        </div>
        <div>
          <h4 class="text-sm font-semibold">Texnologiyalar</h4>
          <ul class="mt-3 space-y-2 text-sm text-ink-2">
            <li>Symfony 8 · REST API</li>
            <li>Vue 3 · Pinia · Vue Router</li>
            <li>MySQL / MariaDB</li>
          </ul>
        </div>
      </div>
      <div class="border-t border-line py-5 text-center text-xs text-ink-3">© {{ new Date().getFullYear() }} EduTalim. Barcha huquqlar himoyalangan.</div>
    </footer>
  </div>
</template>
