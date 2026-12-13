import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from './lib/api'
import { useAuth } from './stores/auth'
import { reveal } from './lib/reveal'
import './style.css'

const app = createApp(App)
app.use(createPinia())
app.directive('reveal', reveal)

setUnauthorizedHandler(() => {
  const auth = useAuth()
  if (auth.user) {
    auth.user = null
    router.push({ name: 'login', query: { next: router.currentRoute.value.fullPath } })
  }
})

app.use(router)
app.mount('#app')
