import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import './assets/main.css'
import { useAuthStore } from '@/store/auth'
import reveal from '@/directives/reveal.js'

const app = createApp(App)

app.directive('reveal', reveal)
const pinia = createPinia()
app.use(pinia).use(router)

const auth = useAuthStore()
auth.initFromStorage()

Promise.resolve(auth.fetchUser?.())
  .catch(() => {})
  .finally(() => app.mount('#app'))





