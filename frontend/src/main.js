import { createApp } from 'vue'
import { createPinia } from 'pinia'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import ConfirmationService from 'primevue/confirmationservice'
import Tooltip from 'primevue/tooltip'

import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Select from 'primevue/select'
import Checkbox from 'primevue/checkbox'
import Textarea from 'primevue/textarea'
import MultiSelect from 'primevue/multiselect'
import Dialog from 'primevue/dialog'
import Toast from 'primevue/toast'
import ConfirmDialog from 'primevue/confirmdialog'
import Drawer from 'primevue/drawer'
import ProgressSpinner from 'primevue/progressspinner'
import Skeleton from 'primevue/skeleton'
import Avatar from 'primevue/avatar'
import Tag from 'primevue/tag'
import Message from 'primevue/message'

import '@fontsource-variable/plus-jakarta-sans'
import './assets/styles/main.css'

import App from './App.vue'
import router from './router'
import { AgriPreset } from './theme'
import { useAuthStore } from './stores/auth'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(PrimeVue, {
  ripple: true,
  theme: {
    preset: AgriPreset,
    options: {
      darkModeSelector: '.app-dark',
      cssLayer: {
        name: 'primevue',
        order: 'theme, base, primevue',
      },
    },
  },
})
app.use(ToastService)
app.use(ConfirmationService)
app.directive('tooltip', Tooltip)

const globalComponents = {
  Button,
  InputText,
  InputNumber,
  Select,
  Checkbox,
  Textarea,
  MultiSelect,
  Dialog,
  Toast,
  ConfirmDialog,
  Drawer,
  ProgressSpinner,
  Skeleton,
  Avatar,
  Tag,
  Message,
}

for (const [name, component] of Object.entries(globalComponents)) {
  app.component(name, component)
}

/**
 * Central reaction to expired/revoked tokens or deactivated accounts:
 * clear the session and, when the visitor was inside a protected area,
 * send them to the sign-in page with a friendly explanation.
 */
window.addEventListener('agriconnect:unauthorized', () => {
  const auth = useAuthStore(pinia)
  const hadSession = Boolean(auth.token || auth.user)
  const current = router.currentRoute.value
  const insideProtectedArea = current.matched.some((record) => record.meta.requiresAuth)

  auth.clearSession()

  if (hadSession && insideProtectedArea) {
    router.replace({
      name: 'login',
      query: { reason: 'session', redirect: current.fullPath },
    })
  }
})

app.use(router)

router.isReady().then(() => {
  app.mount('#app')
})
