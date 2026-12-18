<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { CircleAlert, CircleCheck, KeyRound, TriangleAlert } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import FormField from '@/components/common/FormField.vue'
import PasswordInput from '@/components/common/PasswordInput.vue'
import { resetPassword } from '@/services/auth.service'
import { fieldError, getApiError } from '@/utils/errors'

const route = useRoute()

const form = reactive({
  email: typeof route.query.email === 'string' ? route.query.email : '',
  password: '',
  password_confirmation: '',
})

const errors = ref({})
const generalError = ref('')
const submitting = ref(false)
const successMessage = ref('')

const token = computed(() => (typeof route.query.token === 'string' ? route.query.token : ''))
const hasValidLink = computed(() => Boolean(token.value && form.email))

watch(
  () => form.password_confirmation,
  () => {
    if (errors.value.password_confirmation) {
      errors.value = { ...errors.value, password_confirmation: [] }
    }
  },
)

async function handleSubmit() {
  if (submitting.value) return
  generalError.value = ''
  errors.value = {}

  if (!form.email.trim() || !form.password || !form.password_confirmation) {
    errors.value = {
      email: form.email.trim() ? [] : ['Enter your email address.'],
      password: form.password ? [] : ['Choose a new password.'],
      password_confirmation: form.password_confirmation ? [] : ['Confirm your new password.'],
    }
    return
  }

  submitting.value = true
  try {
    const { data } = await resetPassword({
      token: token.value,
      email: form.email.trim(),
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    successMessage.value = data.message
  } catch (error) {
    const apiError = getApiError(error, 'Unable to reset your password right now. Please try again.')
    errors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      generalError.value = apiError.message
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div>
    <template v-if="successMessage">
      <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
        <CircleCheck :size="26" aria-hidden="true" />
      </span>
      <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-ink">Password updated</h1>
      <p class="mt-3 text-sm leading-relaxed text-muted">{{ successMessage }}</p>
      <p class="mt-2 text-sm leading-relaxed text-muted">
        For your security, any other devices that were signed in have been signed out.
      </p>
      <Button as="router-link" :to="{ name: 'login' }" class="mt-7" size="large">
        <KeyRound :size="17" aria-hidden="true" />
        Continue to sign in
      </Button>
    </template>

    <template v-else-if="!hasValidLink">
      <span class="grid h-14 w-14 place-items-center rounded-2xl bg-harvest-50 text-harvest-600 ring-1 ring-harvest-100">
        <TriangleAlert :size="26" aria-hidden="true" />
      </span>
      <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-ink">This reset link is incomplete</h1>
      <p class="mt-3 text-sm leading-relaxed text-muted">
        The password reset link is missing its secure token or email address. Please request a new link to
        continue.
      </p>
      <div class="mt-7 flex flex-wrap gap-3">
        <Button as="router-link" :to="{ name: 'forgot-password' }">Request a new link</Button>
        <Button as="router-link" :to="{ name: 'login' }" severity="secondary" outlined>Back to sign in</Button>
      </div>
    </template>

    <template v-else>
      <p class="eyebrow">Account recovery</p>
      <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-ink">Choose a new password</h1>
      <p class="mt-2 text-sm leading-relaxed text-muted">
        Pick a strong password you haven't used before. You'll be signed out of other devices once it's saved.
      </p>

      <div
        v-if="generalError"
        class="mt-6 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
        role="alert"
      >
        <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>{{ generalError }}</span>
      </div>

      <form class="mt-7 space-y-5" novalidate @submit.prevent="handleSubmit">
        <FormField label="Email address" for-id="reset-email" :error="fieldError(errors, 'email')" required>
          <InputText
            id="reset-email"
            v-model="form.email"
            type="email"
            autocomplete="email"
            placeholder="you@example.com"
            :invalid="Boolean(fieldError(errors, 'email'))"
            :aria-invalid="Boolean(fieldError(errors, 'email')) || undefined"
          />
        </FormField>

        <FormField
          label="New password"
          for-id="reset-password"
          :error="fieldError(errors, 'password')"
          hint="At least 8 characters, including letters and numbers."
          required
        >
          <PasswordInput
            id="reset-password"
            v-model="form.password"
            placeholder="Create a new password"
            autocomplete="new-password"
            :invalid="Boolean(fieldError(errors, 'password'))"
          />
        </FormField>

        <FormField
          label="Confirm new password"
          for-id="reset-password-confirmation"
          :error="fieldError(errors, 'password_confirmation')"
          required
        >
          <PasswordInput
            id="reset-password-confirmation"
            v-model="form.password_confirmation"
            placeholder="Repeat your new password"
            autocomplete="new-password"
            :invalid="Boolean(fieldError(errors, 'password_confirmation'))"
          />
        </FormField>

        <Button type="submit" class="w-full" size="large" :loading="submitting" :disabled="submitting">
          <KeyRound v-if="!submitting" :size="17" aria-hidden="true" />
          {{ submitting ? 'Saving password…' : 'Save new password' }}
        </Button>
      </form>

      <p class="mt-6 text-center text-sm text-muted">
        Link expired or invalid?
        <RouterLink
          :to="{ name: 'forgot-password' }"
          class="link-primary rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          Request a new one
        </RouterLink>
      </p>
    </template>
  </div>
</template>
