import { defineStore } from 'pinia'
import { api } from '@/lib/api'

export const homeFor = (rol) =>
  ({ student: '/talaba', teacher: '/oqituvchi', admin: '/admin', super_admin: '/admin' })[rol] || '/'

export const useAuth = defineStore('auth', {
  state: () => ({ user: null, loaded: false }),
  getters: {
    isLoggedIn: (s) => !!s.user,
    home: (s) => homeFor(s.user?.rol),
  },
  actions: {
    async fetch() {
      try {
        this.user = (await api.get('/public/me')).user
      } catch {
        this.user = null
      }
      this.loaded = true
    },
    async login(email, password) {
      this.user = (await api.post('/login', { email, password })).user
    },
    async register(payload) {
      this.user = (await api.post('/register', payload)).user
    },
    async logout() {
      try { await api.post('/logout') } catch {}
      this.user = null
    },
  },
})
