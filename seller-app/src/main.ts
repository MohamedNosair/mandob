import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from '@/app/App.vue'
import { i18n } from '@/app/i18n'
import { createAppRouter } from '@/app/router'
import './style.css'

createApp(App).use(createPinia()).use(createAppRouter()).use(i18n).mount('#app')
