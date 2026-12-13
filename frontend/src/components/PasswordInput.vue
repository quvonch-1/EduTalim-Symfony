<script setup>
import { ref } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'
const model = defineModel()
defineProps({ placeholder: String, autocomplete: String, required: { type: Boolean, default: true } })
const show = ref(false)
</script>

<template>
  <div class="relative">
    <input v-model="model" :type="show ? 'text' : 'password'" class="input pr-11" :placeholder="placeholder" :autocomplete="autocomplete" :required="required" />
    <button type="button" class="absolute right-2 top-1/2 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-lg text-ink-3 hover:bg-surface-2 hover:text-ink"
      :aria-label="show ? 'Parolni yashirish' : 'Parolni ko‘rsatish'" @click="show = !show">
      <component :is="show ? EyeOff : Eye" class="h-4 w-4" />
    </button>
  </div>
</template>
