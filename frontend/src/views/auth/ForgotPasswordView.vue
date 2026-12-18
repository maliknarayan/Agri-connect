<script setup>
import { reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowLeft, CircleAlert, MailCheck, Send } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import FormField from '@/components/common/FormField.vue'
import { forgotPassword } from '@/services/auth.service'
import { fieldError, getApiError } from '@/utils/errors'

const form = reactive({ email: '' })
const errors = ref({})
const generalError = ref('')
const submitting = ref(false)
const sentMessage = ref('')

async function handleSubmit() {
  if (submitting.value) return
  generalError.value = ''
  errors.value = {}

  if (!form.email.trim()) {
    errors.value = { email: ['Enter the email address linked to your account.'] }
    return
  }

  submitting.value = true
  try {
    const { data } = await forgotPassword(form.email.trim())
    sentMessage.value = data.message
  } catch (error) {
    const apiError = getApiError(error, 'Unable to send the reset link right now. Please try again.')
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
    <template v-if="sentMessage">
      <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
        <MailCheck :size="26" aria-hidden="true" />
      </span>
      <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-ink">Check your inbox</h1>
      <p class="mt-3 text-sm leading-relaxed text-muted">{{ sentMessage }}</p>
      <p class="mt-2 text-sm leading-relaxed text-muted">
        The link is valid for a limited time. If you don't see the email, check your spam folder or try again
        in a few minutes.
      </p>

      <div class="mt-7 flex flex-wrap gap-3">
        <Button as="router-link" :to="{ name: 'login' }">
          <ArrowLeft :size="16" aria-hidden="true" />
          Back to sign in
        </Button>
        <Button severity="secondary" text @click="sentMessage = ''">Use a different email</Button>
      </div>
    </template>

    <template v-else>
      <p class="eyebrow">Account recovery</p>
      <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-ink">Forgot your password?</h1>
      <p class="mt-2 text-sm leading-relaxed text-muted">
        Enter the email address linked to your AgriConnect account and we'll send you a secure link to choose
        a new password.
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
        <FormField label="Email address" for-id="forgot-email" :error="fieldError(errors, 'email')" required>
          <InputText
            id="forgot-email"
            v-model="form.email"
            type="email"
            autocomplete="email"
            placeholder="you@example.com"
            :invalid="Boolean(fieldError(errors, 'email'))"
            :aria-invalid="Boolean(fieldError(errors, 'email')) || undefined"
            autofocus
          />
        </FormField>

        <Button type="submit" class="w-full" size="large" :loading="submitting" :disabled="submitting">
          <Send v-if="!submitting" :size="16" aria-hidden="true" />
          {{ submitting ? 'Sending link…' : 'Send reset link' }}
        </Button>
      </form>

      <p class="mt-6 text-center text-sm text-muted">
        Remembered it?
        <RouterLink
          :to="{ name: 'login' }"
          class="link-primary rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          Back to sign in
        </RouterLink>
      </p>
    </template>
  </div>
</template>
