<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import {
  BadgeCheck,
  CircleAlert,
  Clock3,
  MapPin,
  Save,
  UserRound,
  Wheat,
  XCircle,
} from '@lucide/vue'
import Button from 'primevue/button'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import CropSelector from '@/components/common/CropSelector.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import LocationSelects from '@/components/common/LocationSelects.vue'
import { updateFarmerProfile } from '@/services/profile.service'
import { useAuthStore } from '@/stores/auth'
import { FARMING_TYPES } from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import { formatDate } from '@/utils/format'

const auth = useAuthStore()
const toast = useToast()

const profile = computed(() => auth.farmerProfile)
const status = computed(() => profile.value?.verification_status ?? 'pending')

const form = reactive({
  farming_type: null,
  primary_crops: [],
  state_id: null,
  district_id: null,
  taluka_id: null,
  village_id: null,
  address: '',
})

const errors = ref({})
const generalError = ref('')
const saving = ref(false)
const ready = ref(false)
const loadError = ref('')

function fillForm() {
  const source = profile.value
  if (!source) return
  form.farming_type = source.farming_type ?? null
  form.primary_crops = [...(source.primary_crops ?? [])]
  form.state_id = source.location?.state_id ?? null
  form.district_id = source.location?.district_id ?? null
  form.taluka_id = source.location?.taluka_id ?? null
  form.village_id = source.location?.village_id ?? null
  form.address = source.address ?? ''
}

async function loadProfile() {
  loadError.value = ''
  ready.value = false
  try {
    await auth.refreshUser()
    if (!profile.value) {
      loadError.value = 'Farmer profile details could not be found for this account.'
      return
    }
    fillForm()
    ready.value = true
  } catch (error) {
    loadError.value = getApiError(error, 'Unable to load your farmer profile right now.').message
  }
}

async function saveProfile() {
  if (saving.value) return
  errors.value = {}
  generalError.value = ''

  if (!form.farming_type || form.primary_crops.length === 0) {
    errors.value = {
      farming_type: form.farming_type ? [] : ['Select your farming type.'],
      primary_crops: form.primary_crops.length ? [] : ['Add at least one primary crop.'],
    }
    return
  }

  saving.value = true
  try {
    const response = await updateFarmerProfile({
      farming_type: form.farming_type,
      primary_crops: [...form.primary_crops],
      state_id: form.state_id,
      district_id: form.district_id,
      taluka_id: form.taluka_id,
      village_id: form.village_id,
      address: form.address.trim() || null,
    })
    auth.setUser(response.data.data)
    fillForm()
    toast.add({
      severity: 'success',
      summary: 'Farmer profile updated',
      detail: response.data.message ?? 'Your farmer profile has been saved.',
      life: 3500,
    })
  } catch (error) {
    const apiError = getApiError(error, 'Unable to update your profile right now. Please try again.')
    errors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      generalError.value = apiError.message
    }
  } finally {
    saving.value = false
  }
}

onMounted(loadProfile)
</script>

<template>
  <div class="space-y-6">
    <div v-if="loadError && !profile" class="surface-card">
      <ErrorState title="We couldn't load your farmer profile" :message="loadError" @retry="loadProfile" />
    </div>

    <template v-else>
      <!-- Verification summary -->
      <section v-if="profile" class="surface-card p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
          <div class="flex items-start gap-3.5">
            <span
              class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
              :class="{
                'bg-brand-50 text-brand-700 ring-brand-100': status === 'approved',
                'bg-harvest-50 text-harvest-700 ring-harvest-100': status === 'pending',
                'bg-red-50 text-red-700 ring-red-100': status === 'rejected',
              }"
            >
              <BadgeCheck v-if="status === 'approved'" :size="21" aria-hidden="true" />
              <Clock3 v-else-if="status === 'pending'" :size="21" aria-hidden="true" />
              <XCircle v-else :size="21" aria-hidden="true" />
            </span>
            <div>
              <h2 class="text-base font-bold text-ink">
                <template v-if="status === 'approved'">Verified farmer</template>
                <template v-else-if="status === 'pending'">Verification pending</template>
                <template v-else>Registration not approved</template>
              </h2>
              <p class="mt-0.5 text-sm leading-relaxed text-muted">
                <template v-if="status === 'approved'">
                  Your profile is live in the public directory
                  <template v-if="profile.verified_at"> since {{ formatDate(profile.verified_at) }}</template>.
                </template>
                <template v-else-if="status === 'pending'">
                  The admin team is reviewing your registration. You can keep your details current while you wait.
                </template>
                <template v-else>
                  Your registration was reviewed and not approved. Contact the AgriConnect administrator for next
                  steps.
                </template>
              </p>
              <p
                v-if="status === 'rejected' && profile.rejection_reason"
                class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 ring-1 ring-inset ring-red-100"
              >
                <span class="font-semibold">Reason shared by admin:</span> {{ profile.rejection_reason }}
              </p>
            </div>
          </div>

          <Button
            v-if="status === 'approved' && profile.id"
            as="router-link"
            :to="{ name: 'farmer-detail', params: { id: profile.id } }"
            severity="secondary"
            outlined
            size="small"
            class="shrink-0"
          >
            <MapPin :size="14" aria-hidden="true" />
            View public profile
          </Button>
        </div>
      </section>

      <div v-if="!ready" class="surface-card p-6">
        <div class="space-y-4">
          <Skeleton width="12rem" height="1.25rem" />
          <div class="grid gap-4 sm:grid-cols-2">
            <Skeleton height="2.9rem" />
            <Skeleton height="2.9rem" />
            <Skeleton height="2.9rem" />
            <Skeleton height="2.9rem" />
          </div>
          <Skeleton width="10rem" height="2.4rem" />
        </div>
      </div>

      <form v-else class="surface-card p-5 sm:p-7" novalidate @submit.prevent="saveProfile">
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
            <UserRound :size="19" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-base font-bold text-ink">Public profile details</h2>
            <p class="text-sm text-muted">Shown on your farmer profile in the verified directory.</p>
          </div>
        </div>

        <div
          v-if="generalError"
          class="mt-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ generalError }}</span>
        </div>

        <div class="mt-6 space-y-6">
          <div class="rounded-2xl bg-cream p-4 ring-1 ring-inset ring-brand-100/70">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Account holder</p>
            <div class="mt-2 grid gap-2 text-sm sm:grid-cols-3">
              <p><span class="text-muted">Name:</span> <span class="font-semibold text-ink">{{ auth.user?.name }}</span></p>
              <p class="break-all"><span class="text-muted">Email:</span> <span class="font-semibold text-ink">{{ auth.user?.email }}</span></p>
              <p><span class="text-muted">Mobile:</span> <span class="font-semibold text-ink">+91 {{ auth.user?.mobile_number }}</span></p>
            </div>
            <p class="mt-2 text-xs text-muted">
              Need to change these?
              <RouterLink :to="{ name: 'farmer-account' }" class="link-primary">Go to account settings</RouterLink>.
            </p>
          </div>

          <div class="grid gap-5 sm:grid-cols-2">
            <FormField label="Farming type" for-id="profile-farming-type" :error="fieldError(errors, 'farming_type')" required>
              <Select
                input-id="profile-farming-type"
                v-model="form.farming_type"
                :options="FARMING_TYPES"
                option-label="label"
                option-value="value"
                placeholder="Select farming type"
                :invalid="Boolean(fieldError(errors, 'farming_type'))"
              />
            </FormField>

            <div class="hidden sm:block"></div>

            <div class="sm:col-span-2">
              <FormField
                label="Primary crops"
                for-id="profile-crops"
                :error="fieldError(errors, 'primary_crops') || fieldError(errors, 'primary_crops.0')"
                required
              >
                <CropSelector
                  id="profile-crops"
                  v-model="form.primary_crops"
                  :invalid="Boolean(fieldError(errors, 'primary_crops'))"
                />
              </FormField>
            </div>
          </div>

          <div>
            <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
              <Wheat :size="16" class="text-brand-600" aria-hidden="true" />
              Location & address
            </h3>
            <div class="mt-3 space-y-5">
              <LocationSelects
                v-model:stateId="form.state_id"
                v-model:districtId="form.district_id"
                v-model:talukaId="form.taluka_id"
                v-model:villageId="form.village_id"
                :errors="errors"
                :disabled="saving"
                id-prefix="profile-location"
                required
              />

              <FormField label="Address" for-id="profile-address" :error="fieldError(errors, 'address')" optional>
                <Textarea
                  id="profile-address"
                  v-model="form.address"
                  rows="3"
                  auto-resize
                  placeholder="A short description of your farm or village address (optional)"
                  :invalid="Boolean(fieldError(errors, 'address'))"
                />
              </FormField>
            </div>
          </div>
        </div>

        <div class="mt-7 flex justify-end border-t border-brand-50 pt-5">
          <Button type="submit" :loading="saving" :disabled="saving">
            <Save v-if="!saving" :size="16" aria-hidden="true" />
            {{ saving ? 'Saving…' : 'Save farmer profile' }}
          </Button>
        </div>
      </form>
    </template>
  </div>
</template>
