<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { useToast } from 'primevue/usetoast'
import { Camera, CircleAlert, KeyRound, Save, Trash2, UserRound } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import FormField from '@/components/common/FormField.vue'
import PasswordInput from '@/components/common/PasswordInput.vue'
import { updateAccount, updatePassword } from '@/services/profile.service'
import { useAuthStore } from '@/stores/auth'
import { MAX_IMAGE_BYTES, FARM_IMAGE_TYPES } from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import { formatDate, initials } from '@/utils/format'

const AVATAR_MAX_BYTES = 2 * 1024 * 1024

const auth = useAuthStore()
const toast = useToast()

const profileForm = reactive({
  name: auth.user?.name ?? '',
  mobile_number: auth.user?.mobile_number ?? '',
})

const profileErrors = ref({})
const profileGeneralError = ref('')
const savingProfile = ref(false)

const avatarFile = ref(null)
const avatarPreview = ref('')
const avatarInput = ref(null)
const removeAvatar = ref(false)
const avatarError = ref('')

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})
const passwordErrors = ref({})
const passwordGeneralError = ref('')
const savingPassword = ref(false)

const avatarUrl = computed(() => {
  if (avatarPreview.value) return avatarPreview.value
  if (removeAvatar.value) return ''
  return auth.user?.avatar_url ?? ''
})

watch(
  () => auth.user,
  (user) => {
    if (!user) return
    profileForm.name = user.name ?? ''
    profileForm.mobile_number = user.mobile_number ?? ''
  },
)

watch(
  () => profileForm.name,
  () => {
    if (profileErrors.value.name) profileErrors.value = { ...profileErrors.value, name: [] }
  },
)

watch(
  () => profileForm.mobile_number,
  () => {
    if (profileErrors.value.mobile_number) profileErrors.value = { ...profileErrors.value, mobile_number: [] }
  },
)

function clearPreview() {
  if (avatarPreview.value) {
    URL.revokeObjectURL(avatarPreview.value)
    avatarPreview.value = ''
  }
}

function onAvatarSelected(event) {
  avatarError.value = ''
  const file = event.target.files?.[0]
  if (!file) return

  if (!FARM_IMAGE_TYPES.includes(file.type)) {
    avatarError.value = 'Please choose a JPG, PNG or WebP image.'
    event.target.value = ''
    return
  }
  if (file.size > AVATAR_MAX_BYTES) {
    avatarError.value = 'The profile photo must be 2 MB or smaller.'
    event.target.value = ''
    return
  }

  clearPreview()
  avatarFile.value = file
  avatarPreview.value = URL.createObjectURL(file)
  removeAvatar.value = false
}

function onRemoveAvatar() {
  clearPreview()
  avatarFile.value = null
  removeAvatar.value = true
  avatarError.value = ''
  if (avatarInput.value) avatarInput.value.value = ''
}

function onCancelAvatar() {
  clearPreview()
  avatarFile.value = null
  removeAvatar.value = false
  avatarError.value = ''
  if (avatarInput.value) avatarInput.value.value = ''
}

async function saveProfile() {
  if (savingProfile.value) return
  profileErrors.value = {}
  profileGeneralError.value = ''
  avatarError.value = ''

  const data = new FormData()
  data.append('_method', 'PUT')
  data.append('name', profileForm.name.trim())
  data.append('mobile_number', profileForm.mobile_number.replace(/\D+/g, ''))
  if (avatarFile.value) data.append('avatar', avatarFile.value)
  if (removeAvatar.value) data.append('remove_avatar', '1')

  savingProfile.value = true
  try {
    const response = await updateAccount(data)
    auth.setUser(response.data.data)
    clearPreview()
    avatarFile.value = null
    removeAvatar.value = false
    if (avatarInput.value) avatarInput.value.value = ''
    toast.add({
      severity: 'success',
      summary: 'Account updated',
      detail: response.data.message ?? 'Your account details have been saved.',
      life: 3200,
    })
  } catch (error) {
    const apiError = getApiError(error, 'Unable to update your account right now. Please try again.')
    profileErrors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      profileGeneralError.value = apiError.message
    }
  } finally {
    savingProfile.value = false
  }
}

async function savePassword() {
  if (savingPassword.value) return
  passwordErrors.value = {}
  passwordGeneralError.value = ''

  if (!passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation) {
    passwordErrors.value = {
      current_password: passwordForm.current_password ? [] : ['Enter your current password.'],
      password: passwordForm.password ? [] : ['Enter a new password.'],
      password_confirmation: passwordForm.password_confirmation ? [] : ['Confirm your new password.'],
    }
    return
  }

  savingPassword.value = true
  try {
    const response = await updatePassword({
      current_password: passwordForm.current_password,
      password: passwordForm.password,
      password_confirmation: passwordForm.password_confirmation,
    })
    passwordForm.current_password = ''
    passwordForm.password = ''
    passwordForm.password_confirmation = ''
    toast.add({
      severity: 'success',
      summary: 'Password updated',
      detail: response.data.message ?? 'Your password has been changed.',
      life: 4000,
    })
  } catch (error) {
    const apiError = getApiError(error, 'Unable to update your password right now. Please try again.')
    passwordErrors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      passwordGeneralError.value = apiError.message
    }
  } finally {
    savingPassword.value = false
  }
}

onBeforeUnmount(clearPreview)
</script>

<template>
  <div class="space-y-6">
    <!-- Profile card -->
    <section class="surface-card p-5 sm:p-7">
      <div class="flex items-center gap-3">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
          <UserRound :size="19" aria-hidden="true" />
        </span>
        <div>
          <h2 class="text-base font-bold text-ink">Account details</h2>
          <p class="text-sm text-muted">Your name, contact number and profile photo.</p>
        </div>
      </div>

      <div
        v-if="profileGeneralError"
        class="mt-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
        role="alert"
      >
        <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>{{ profileGeneralError }}</span>
      </div>

      <form class="mt-6 space-y-6" novalidate @submit.prevent="saveProfile">
        <!-- Avatar -->
        <div class="flex flex-col gap-4 rounded-2xl bg-cream p-4 ring-1 ring-inset ring-brand-100/70 sm:flex-row sm:items-center">
          <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-100 text-xl font-extrabold text-brand-800 ring-2 ring-white">
            <img v-if="avatarUrl" :src="avatarUrl" alt="Profile photo preview" class="h-full w-full object-cover" />
            <template v-else>{{ initials(profileForm.name || auth.user?.name) }}</template>
          </span>

          <div class="min-w-0 flex-1">
            <p class="text-sm font-bold text-ink">Profile photo</p>
            <p class="mt-0.5 text-xs leading-relaxed text-muted">
              JPG, PNG or WebP, up to 2 MB. A square photo works best.
            </p>
            <p v-if="avatarError" class="field-error" role="alert">{{ avatarError }}</p>

            <div class="mt-3 flex flex-wrap gap-2">
              <input
                ref="avatarInput"
                id="account-avatar"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                @change="onAvatarSelected"
              />
              <label
                for="account-avatar"
                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-xs font-bold text-brand-800 transition hover:bg-brand-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-brand-600"
              >
                <Camera :size="14" aria-hidden="true" />
                {{ avatarUrl ? 'Change photo' : 'Upload photo' }}
              </label>

              <Button
                v-if="avatarFile || (auth.user?.avatar_url && !removeAvatar)"
                type="button"
                severity="danger"
                text
                size="small"
                @click="onRemoveAvatar"
              >
                <Trash2 :size="14" aria-hidden="true" />
                Remove
              </Button>

              <Button
                v-if="avatarFile || removeAvatar"
                type="button"
                severity="secondary"
                text
                size="small"
                @click="onCancelAvatar"
              >
                Undo
              </Button>
            </div>
            <p v-if="removeAvatar" class="mt-2 text-xs font-medium text-harvest-700">
              Your photo will be removed when you save.
            </p>
          </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
          <FormField label="Full name" for-id="account-name" :error="fieldError(profileErrors, 'name')" required>
            <InputText
              id="account-name"
              v-model="profileForm.name"
              type="text"
              autocomplete="name"
              :invalid="Boolean(fieldError(profileErrors, 'name'))"
            />
          </FormField>

          <FormField
            label="Mobile number"
            for-id="account-mobile"
            :error="fieldError(profileErrors, 'mobile_number')"
            hint="10-digit Indian mobile number."
            required
          >
            <div class="flex">
              <span class="inline-flex shrink-0 items-center rounded-l-[0.7rem] border border-r-0 border-[#d6cdb9] bg-cream px-3 text-sm font-semibold text-muted">
                +91
              </span>
              <InputText
                id="account-mobile"
                v-model="profileForm.mobile_number"
                type="tel"
                inputmode="numeric"
                autocomplete="tel-national"
                maxlength="10"
                class="rounded-l-none"
                :invalid="Boolean(fieldError(profileErrors, 'mobile_number'))"
              />
            </div>
          </FormField>

          <FormField label="Email address" for-id="account-email" hint="Email is used to sign in and cannot be changed here.">
            <InputText id="account-email" :model-value="auth.user?.email ?? ''" type="email" disabled />
          </FormField>

          <FormField label="Member since" for-id="account-joined">
            <InputText id="account-joined" :model-value="formatDate(auth.user?.created_at)" type="text" disabled />
          </FormField>
        </div>

        <div class="flex justify-end border-t border-brand-50 pt-5">
          <Button type="submit" :loading="savingProfile" :disabled="savingProfile">
            <Save v-if="!savingProfile" :size="16" aria-hidden="true" />
            {{ savingProfile ? 'Saving…' : 'Save changes' }}
          </Button>
        </div>
      </form>
    </section>

    <!-- Password card -->
    <section class="surface-card p-5 sm:p-7">
      <div class="flex items-center gap-3">
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
          <KeyRound :size="19" aria-hidden="true" />
        </span>
        <div>
          <h2 class="text-base font-bold text-ink">Change password</h2>
          <p class="text-sm text-muted">Choose a new password. Other devices will be signed out.</p>
        </div>
      </div>

      <div
        v-if="passwordGeneralError"
        class="mt-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
        role="alert"
      >
        <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>{{ passwordGeneralError }}</span>
      </div>

      <form class="mt-6 space-y-5" novalidate @submit.prevent="savePassword">
        <div class="grid gap-5 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <FormField
              label="Current password"
              for-id="account-current-password"
              :error="fieldError(passwordErrors, 'current_password')"
              required
            >
              <PasswordInput
                id="account-current-password"
                v-model="passwordForm.current_password"
                placeholder="Enter your current password"
                autocomplete="current-password"
                :invalid="Boolean(fieldError(passwordErrors, 'current_password'))"
              />
            </FormField>
          </div>

          <FormField
            label="New password"
            for-id="account-new-password"
            :error="fieldError(passwordErrors, 'password')"
            hint="At least 8 characters, including letters and numbers."
            required
          >
            <PasswordInput
              id="account-new-password"
              v-model="passwordForm.password"
              placeholder="Create a new password"
              autocomplete="new-password"
              :invalid="Boolean(fieldError(passwordErrors, 'password'))"
            />
          </FormField>

          <FormField
            label="Confirm new password"
            for-id="account-confirm-password"
            :error="fieldError(passwordErrors, 'password_confirmation')"
            required
          >
            <PasswordInput
              id="account-confirm-password"
              v-model="passwordForm.password_confirmation"
              placeholder="Repeat your new password"
              autocomplete="new-password"
              :invalid="Boolean(fieldError(passwordErrors, 'password_confirmation'))"
            />
          </FormField>
        </div>

        <div class="flex justify-end border-t border-brand-50 pt-5">
          <Button
            type="submit"
            severity="secondary"
            outlined
            :loading="savingPassword"
            :disabled="savingPassword"
          >
            <KeyRound v-if="!savingPassword" :size="16" aria-hidden="true" />
            {{ savingPassword ? 'Updating…' : 'Update password' }}
          </Button>
        </div>
      </form>
    </section>
  </div>
</template>
