<script setup>
import { Sun, Moon } from 'lucide-vue-next'
import { useUi } from '@/stores/ui'
const ui = useUi()
</script>

<template>
  <button class="btn btn-ghost btn-icon" :aria-label="ui.dark ? 'Yorug‘ mavzu' : 'Qorong‘i mavzu'" @click="ui.toggleTheme()">
    <Transition mode="out-in" enter-from-class="opacity-0 rotate-90 scale-50" leave-to-class="opacity-0 -rotate-90 scale-50" enter-active-class="transition duration-200" leave-active-class="transition duration-150">
      <Sun v-if="ui.dark" class="h-[18px] w-[18px]" />
      <Moon v-else class="h-[18px] w-[18px]" />
    </Transition>
  </button>
</template>
