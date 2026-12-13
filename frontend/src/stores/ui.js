import { defineStore } from 'pinia'

let seq = 0
export const useUi = defineStore('ui', {
  state: () => ({
    toasts: [],
    confirmState: null,
    dark: document.documentElement.classList.contains('dark'),
    sidebar: false,
  }),
  actions: {
    toast(message, type = 'success') {
      const id = ++seq
      this.toasts.push({ id, message, type })
      setTimeout(() => this.dismiss(id), type === 'error' ? 5500 : 3500)
    },
    error(e) { this.toast(e?.message || String(e), 'error') },
    dismiss(id) { this.toasts = this.toasts.filter((t) => t.id !== id) },
    confirm({ title, message = '', confirmText = 'Tasdiqlash', danger = false }) {
      return new Promise((resolve) => {
        this.confirmState = { title, message, confirmText, danger, resolve }
      })
    },
    closeConfirm(result) {
      this.confirmState?.resolve(result)
      this.confirmState = null
    },
    toggleTheme() {
      this.dark = !this.dark
      document.documentElement.classList.toggle('dark', this.dark)
      localStorage.setItem('theme', this.dark ? 'dark' : 'light')
    },
  },
})
