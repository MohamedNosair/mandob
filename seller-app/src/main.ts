import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from '@/app/App.vue'
import { i18n } from '@/app/i18n'
import { createAppRouter } from '@/app/router'
import { useSessionStore } from '@/features/auth/sessionStore'
import { restoreLanguage } from '@/shared/composables/useLanguage'
import './style.css'

const app = createApp(App).use(createPinia()).use(i18n)

// The router guard needs the saved session, so it is read before the first navigation.
await Promise.all([useSessionStore().restore(), restoreLanguage()])

app.use(createAppRouter()).mount('#app')
