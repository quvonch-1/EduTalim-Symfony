<script setup>
import { ref, watch } from 'vue'
import Modal from '@/components/Modal.vue'
const props = defineProps({ open: Boolean, course: Object })
const emit = defineEmits(['close', 'save'])
const f = ref({})
watch(() => props.open, (o) => { if (o) f.value = { nomi: '', tavsif: '', toifa: '', narx: 0, ...(props.course || {}) } }, { immediate: true })
</script>

<template>
  <Modal :open="open" :title="course ? 'Kursni tahrirlash' : 'Yangi kurs'" :subtitle="course ? '' : 'Kurs administrator tasdiqidan so‘ng katalogda chiqadi'" @close="emit('close')">
    <form id="course-form" class="space-y-4" @submit.prevent="emit('save', { nomi: f.nomi, tavsif: f.tavsif, toifa: f.toifa, narx: f.narx })">
      <div><label class="label">Kurs nomi</label><input v-model="f.nomi" class="input" required maxlength="190" /></div>
      <div><label class="label">Tavsif</label><textarea v-model="f.tavsif" rows="5" class="input" required></textarea></div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="label">Toifa</label><input v-model="f.toifa" class="input" placeholder="Dasturlash" /></div>
        <div><label class="label">Narx (so‘m)</label><input v-model.number="f.narx" type="number" min="0" step="1000" class="input" /><p class="mt-1 text-xs text-ink-3">0 — bepul kurs</p></div>
      </div>
    </form>
    <template #footer>
      <button class="btn btn-secondary" @click="emit('close')">Bekor qilish</button>
      <button class="btn btn-primary" form="course-form">Saqlash</button>
    </template>
  </Modal>
</template>
