<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { CircleAlert, Info, LogIn, ShieldCheck } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import FormField from '@/components/common/FormField.vue'
import PasswordInput from '@/components/common/PasswordInput.vue'
import { useAuthStore } from '@/stores/auth'
import { fieldError, getApiError } from '@/utils/errors'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const form = reactive({
  login: '',
  password: '',
})

const errors = ref({})
const generalError = ref('')
const submitting = ref(false)

const sessionEnded = computed(() => route.query.reason === 'session')

watch(
  () => form.login,
  () => {
    if (errors.value.login) errors.value = { ...errors.value, login: [] }
  },
)

watch(
  () => form.password,
  () => {
    if (errors.value.password) errors.value = { ...errors.value, password: [] }
  },
)

function safeRedirect(target) {
  if (typeof target !== 'string') return null
  if (!target.startsWith('/') || target.startsWith('//')) return null
  if (target.startsWith('/login') || target.startsWith('/register')) return null
  return target
}

async function handleSubmit() {
  if (submitting.value) return
  generalError.value = ''
  errors.value = {}

  if (!form.login.trim() || !form.password) {
    errors.value = {
      login: form.login.trim() ? [] : ['Enter your email address or mobile number.'],
      password: form.password ? [] : ['Enter your password.'],
    }
    return
  }

  submitting.value = true
  try {
    await auth.login({
      login: form.login.trim(),
      password: form.password,
    })
    const user = auth.user
    toast.add({
      severity: 'success',
      summary: `Welcome back, ${user?.name?.split(' ')[0] ?? 'there'}!`,
      detail: 'You are signed in to AgriConnect.',
      life: 3200,
    })
    await router.push(safeRedirect(route.query.redirect) ?? auth.dashboardPath)
  } catch (error) {
    const apiError = getApiError(error, 'Unable to sign in right now. Please try again.')
    errors.value = apiError.errors

    if (apiError.status === 422 && Object.keys(apiError.errors).length === 0) {
      generalError.value = apiError.message
    } else if (apiError.status !== 422) {
      generalError.value = apiError.message
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div>
    <p class="eyebrow">Welcome back</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-ink">Sign in to AgriConnect</h1>
    <p class="mt-2 text-sm leading-relaxed text-muted">
      Use the email address or mobile number you registered with.
    </p>

    <div
      v-if="sessionEnded && !generalError"
      class="mt-6 flex items-start gap-2.5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800"
      role="status"
    >
      <Info :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
      <span>Your session has ended. Please sign in again to continue where you left off.</span>
    </div>

    <div
      v-if="generalError"
      class="mt-6 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
      role="alert"
    >
      <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
      <span>{{ generalError }}</span>
    </div>

    <form class="mt-7 space-y-5" novalidate @submit.prevent="handleSubmit">
      <FormField label="Email or mobile number" for-id="login-identifier" :error="fieldError(errors, 'login')" required>
        <InputText
          id="login-identifier"
          v-model="form.login"
          type="text"
          autocomplete="username"
          placeholder="you@example.com or 9876543210"
          :invalid="Boolean(fieldError(errors, 'login'))"
          :aria-invalid="Boolean(fieldError(errors, 'login')) || undefined"
          autofocus
        />
      </FormField>

      <FormField label="Password" for-id="login-password" :error="fieldError(errors, 'password')" required>
        <PasswordInput
          id="login-password"
          v-model="form.password"
          placeholder="Enter your password"
          autocomplete="current-password"
          :invalid="Boolean(fieldError(errors, 'password'))"
        />
      </FormField>

      <div class="flex items-center justify-end">
        <RouterLink
          :to="{ name: 'forgot-password' }"
          class="link-primary rounded text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          Forgot your password?
        </RouterLink>
      </div>

      <Button type="submit" class="w-full" size="large" :loading="submitting" :disabled="submitting">
        <LogIn v-if="!submitting" :size="17" aria-hidden="true" />
        {{ submitting ? 'Signing in…' : 'Sign in' }}
      </Button>
    </form>

    <div class="mt-6 rounded-xl bg-brand-50/70 px-4 py-3 text-sm text-muted ring-1 ring-inset ring-brand-100">
      <p class="flex items-start gap-2">
        <ShieldCheck :size="16" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
        <span>
          New to AgriConnect?
          <RouterLink
            :to="{ name: 'register' }"
            class="link-primary rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          >
            Create a farmer or buyer account
          </RouterLink>
          in a few minutes.
        </span>
      </p>
    </div>
  </div>
</template>
