<script setup>
import { CheckCircle2, Quote } from 'lucide-vue-next'
import Logo from './Logo.vue'
import ThemeToggle from './ThemeToggle.vue'
defineProps({ title: String, subtitle: String })
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-[1fr_1.05fr]">
    <div class="flex flex-col px-6 py-6 sm:px-12">
      <div class="flex items-center justify-between"><Logo /><ThemeToggle /></div>
      <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10 animate-fade-up">
        <h1 class="text-3xl font-extrabold">{{ title }}</h1>
        <p class="mt-2 text-ink-2">{{ subtitle }}</p>
        <div class="mt-8"><slot /></div>
      </div>
      <p class="text-center text-xs text-ink-3">© {{ new Date().getFullYear() }} EduTalim</p>
    </div>
    <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-violet-700 to-indigo-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
      <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-fuchsia-500/30 blur-3xl"></div>
      <div class="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-cyan-400/25 blur-3xl"></div>
      <div class="absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 40px 40px"></div>
      <div class="relative">
        <span class="badge bg-white/15 text-white backdrop-blur">Masofaviy ta’lim platformasi</span>
        <h2 class="mt-6 max-w-md text-4xl font-extrabold leading-tight">O‘qing, sinang va o‘sib boring — o‘z sur’atingizda.</h2>
        <ul class="mt-8 space-y-3.5 text-white/85">
          <li v-for="t in ['Bosqichma-bosqich ochiladigan mavzular', 'Taymerli testlar va natijalar tahlili', 'Amaliy topshiriqlar va o‘qituvchi bahosi', 'Reyting va do‘stona bellashuvlar']" :key="t" class="flex items-center gap-3">
            <CheckCircle2 class="h-5 w-5 text-emerald-300" /> {{ t }}
          </li>
        </ul>
      </div>
      <div class="relative rounded-2xl border border-white/15 bg-white/10 p-6 backdrop-blur-md">
        <Quote class="h-7 w-7 text-white/40" />
        <p class="mt-3 leading-relaxed">“Bilim — bu xazina, uning kaliti esa savol berishdir.”</p>
        <p class="mt-3 text-sm text-white/60">— Abu Rayhon Beruniy</p>
      </div>
    </div>
  </div>
</template>
