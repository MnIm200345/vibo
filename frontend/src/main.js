import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'

import 'leaflet/dist/leaflet.css'
import './style.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

// Initialize user from saved token before mounting to prevent routing flashes
import { useUserStore } from './stores/userStore.js'
const userStore = useUserStore()
userStore.init().finally(() => {
  app.mount('#app')
})
