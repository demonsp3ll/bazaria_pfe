
import { createApp } from 'vue'
import AdminApp from './AdminApp.vue'
import router from './router'
import '@/assets/main.css'
import { createPinia } from 'pinia'

createApp(AdminApp)
  .use(createPinia())
  .use(router)
  .mount('#admin-root')
