<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  LayoutDashboard, BookOpen, ClipboardCheck, FileText, Video, Newspaper, Trophy, Swords, Users, BarChart3,
  GraduationCap, UserCheck, CreditCard, Library, Menu, LogOut, UserCircle, ChevronDown, Globe, ShieldCheck, FilePen, Crown,
} from 'lucide-vue-next'
import Logo from '@/components/Logo.vue'
import MotivationCard from '@/components/MotivationCard.vue'
import WisdomTicker from '@/components/WisdomTicker.vue'
import Avatar from '@/components/Avatar.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import { useAuth } from '@/stores/auth'
import { useUi } from '@/stores/ui'
import { roleLabel } from '@/lib/format'

const auth = useAuth()
const ui = useUi()
const route = useRoute()
const router = useRouter()
const menu = ref(false)

const navs = {
  student: [
    { group: 'O‘qish', items: [
      { to: '/talaba', label: 'Bosh sahifa', icon: LayoutDashboard, exact: true },
      { to: '/talaba/testlar', label: 'Testlar', icon: ClipboardCheck },
      { to: '/talaba/vazifalar', label: 'Vazifalar', icon: FileText },
      { to: '/talaba/jonli-darslar', label: 'Jonli darslar', icon: Video },
      { to: '/talaba/yangiliklar', label: 'Yangiliklar', icon: Newspaper },
    ] },
    { group: 'Musobaqa', items: [
      { to: '/talaba/reyting', label: 'Reyting', icon: Trophy },
      { to: '/talaba/bellashuvlar', label: 'Bellashuvlar', icon: Swords },
    ] },
    { group: 'Katalog', items: [{ to: '/kurslar', label: 'Barcha kurslar', icon: Globe }] },
  ],
  teacher: [
    { group: 'Boshqaruv', items: [
      { to: '/oqituvchi', label: 'Bosh sahifa', icon: LayoutDashboard, exact: true },
      { to: '/oqituvchi/kurslar', label: 'Kurslarim', icon: BookOpen },
      { to: '/oqituvchi/testlar', label: 'Testlar', icon: ClipboardCheck },
      { to: '/oqituvchi/vazifalar', label: 'Vazifalar', icon: FileText },
    ] },
    { group: 'Talabalar', items: [
      { to: '/oqituvchi/talabalar', label: 'Talabalar', icon: Users },
      { to: '/oqituvchi/natijalar', label: 'Natijalar', icon: BarChart3 },
      { to: '/oqituvchi/jonli-darslar', label: 'Jonli darslar', icon: Video },
      { to: '/oqituvchi/yangiliklar', label: 'Yangiliklar', icon: Newspaper },
    ] },
  ],
  admin: [
    { group: 'Umumiy', items: [
      { to: '/admin', label: 'Boshqaruv paneli', icon: LayoutDashboard, exact: true },
      { to: '/admin/foydalanuvchilar', label: 'Foydalanuvchilar', icon: Users },
      { to: '/admin/kurslar', label: 'Kurslar', icon: BookOpen },
    ] },
    { group: 'Arizalar', items: [
      { to: '/admin/yozilishlar', label: 'Kursga yozilishlar', icon: GraduationCap },
      { to: '/admin/arizalar', label: 'O‘qituvchi arizalari', icon: UserCheck },
    ] },
    { group: 'Kurs kontentini tahrirlash', items: [
      { to: '/oqituvchi/kurslar', label: 'Darslar va matn', icon: FilePen },
      { to: '/oqituvchi/testlar', label: 'Testlar', icon: ClipboardCheck },
      { to: '/oqituvchi/vazifalar', label: 'Vazifalar', icon: FileText },
      { to: '/oqituvchi/jonli-darslar', label: 'Jonli darslar', icon: Video },
      { to: '/oqituvchi/yangiliklar', label: 'Yangiliklar', icon: Newspaper },
    ] },
    { group: 'Moliya va o‘quv', items: [
      { to: '/admin/tolovlar', label: 'To‘lovlar', icon: CreditCard },
      { to: '/admin/fanlar', label: 'Universitet fanlari', icon: Library },
    ] },
  ],
}
const superNav = { group: 'Super admin', items: [
  { to: '/admin/foydalanuvchilar?rol=admin', label: 'Administratorlar', icon: Crown },
] }

const nav = computed(() => {
  const rol = auth.user?.rol
  if (rol === 'super_admin') return [superNav, ...navs.admin]
  return navs[rol] || []
})
const isActive = (item) => {
  const [path, query] = item.to.split('?')
  if (query) return route.path === path && route.fullPath.includes(query)
  return item.exact ? route.path === path : route.path.startsWith(path) && !route.query.rol
}
const focus = computed(() => route.meta.focus)

watch(() => route.fullPath, () => { ui.sidebar = false; menu.value = false })

async function logout() {
  await auth.logout()
  router.push('/kirish')
}
</script>

<template>
  <div class="min-h-screen">
    <!-- Yon panel -->
    <aside v-if="!focus"
      class="fixed inset-y-0 left-0 z-40 flex w-[264px] flex-col border-r border-line bg-surface transition-transform duration-300 lg:translate-x-0"
      :class="ui.sidebar ? 'translate-x-0 shadow-2xl' : '-translate-x-full'">
      <div class="flex h-16 items-center px-5"><Logo small /></div>
      <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
        <div v-for="g in nav" :key="g.group">
          <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-3">{{ g.group }}</p>
          <RouterLink v-for="item in g.items" :key="item.to" :to="item.to"
            class="group relative mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
            :class="isActive(item) ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-ink-2 hover:bg-surface-2 hover:text-ink'">
            <span v-if="isActive(item)" class="absolute -left-3 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-brand-600"></span>
            <component :is="item.icon" class="h-[18px] w-[18px] shrink-0" />
            {{ item.label }}
          </RouterLink>
        </div>
      </nav>
      <div class="m-3 space-y-2.5 rounded-2xl bg-gradient-to-br from-brand-600 via-violet-600 to-fuchsia-600 p-4 text-white animate-gradient">
        <div class="flex items-center gap-2 text-sm font-semibold"><component :is="auth.user?.rol === 'super_admin' ? Crown : ShieldCheck" class="h-4 w-4" /> {{ roleLabel[auth.user?.rol] }}</div>
        <p class="truncate text-xs text-white/75">{{ auth.user?.email }}</p>
        <MotivationCard compact />
      </div>
    </aside>
    <div v-if="ui.sidebar" class="fixed inset-0 z-30 bg-slate-950/40 backdrop-blur-sm lg:hidden" @click="ui.sidebar = false"></div>

    <div :class="focus ? '' : 'lg:pl-[264px]'">
      <!-- Yuqori panel -->
      <WisdomTicker v-if="!focus" />
      <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-canvas/80 px-4 backdrop-blur-xl sm:px-6">
        <button v-if="!focus" class="btn btn-ghost btn-icon lg:hidden" @click="ui.sidebar = true"><Menu class="h-5 w-5" /></button>
        <Logo v-if="focus" small />
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-semibold text-ink">{{ route.meta.title }}</p>
        </div>
        <ThemeToggle />
        <div class="relative">
          <button class="flex items-center gap-2.5 rounded-xl py-1.5 pl-1.5 pr-2.5 transition hover:bg-surface-2" @click="menu = !menu">
            <Avatar :name="auth.user?.fullName" :size="32" />
            <span class="hidden text-left sm:block">
              <span class="block text-sm font-semibold leading-tight">{{ auth.user?.fullName }}</span>
              <span class="block text-xs text-ink-3">{{ roleLabel[auth.user?.rol] }}</span>
            </span>
            <ChevronDown class="h-4 w-4 text-ink-3" />
          </button>
          <Transition enter-from-class="opacity-0 scale-95 -translate-y-1" leave-to-class="opacity-0 scale-95" enter-active-class="transition duration-150" leave-active-class="transition duration-100">
            <div v-if="menu" class="card absolute right-0 mt-2 w-56 origin-top-right p-1.5" style="box-shadow: 0 20px 50px -15px rgb(0 0 0 / .3)">
              <RouterLink to="/profil" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-surface-2"><UserCircle class="h-4 w-4" /> Profil sozlamalari</RouterLink>
              <RouterLink :to="auth.home" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-surface-2"><LayoutDashboard class="h-4 w-4" /> Bosh sahifa</RouterLink>
              <div class="my-1 border-t border-line"></div>
              <button class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-600 hover:bg-rose-500/10" @click="logout"><LogOut class="h-4 w-4" /> Chiqish</button>
            </div>
          </Transition>
          <div v-if="menu" class="fixed inset-0 -z-10" @click="menu = false"></div>
        </div>
      </header>

      <main class="mx-auto px-4 py-7 sm:px-6 lg:px-8" :class="focus ? 'max-w-4xl' : 'max-w-[1400px]'">
        <RouterView v-slot="{ Component, route: r }">
          <Transition name="page" mode="out-in"><component :is="Component" :key="r.fullPath" /></Transition>
        </RouterView>
      </main>
    </div>
  </div>
</template>
