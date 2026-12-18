<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { CircleAlert, Handshake, MapPin, Save } from '@lucide/vue'
import Button from 'primevue/button'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import LocationSelects from '@/components/common/LocationSelects.vue'
import { updateBuyerProfile } from '@/services/profile.service'
import { useAuthStore } from '@/stores/auth'
import { BUYER_TYPES } from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'

const auth = useAuthStore()
const toast = useToast()

const profile = computed(() => auth.buyerProfile)

const form = reactive({
  buyer_type: null,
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
  form.buyer_type = source.buyer_type ?? null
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
      loadError.value = 'Buyer profile details could not be found for this account.'
      return
    }
    fillForm()
    ready.value = true
  } catch (error) {
    loadError.value = getApiError(error, 'Unable to load your buyer profile right now.').message
  }
}

async function saveProfile() {
  if (saving.value) return
  errors.value = {}
  generalError.value = ''

  if (!form.buyer_type) {
    errors.value = { buyer_type: ['Select the type of buyer you are.'] }
    return
  }

  saving.value = true
  try {
    const response = await updateBuyerProfile({
      buyer_type: form.buyer_type,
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
      summary: 'Buyer profile updated',
      detail: response.data.message ?? 'Your buyer profile has been saved.',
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
      <ErrorState title="We couldn't load your buyer profile" :message="loadError" @retry="loadProfile" />
    </div>

    <div v-else-if="!ready" class="surface-card p-6">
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
        <span class="grid h-10 w-10 place-items-center rounded-xl bg-harvest-50 text-harvest-700 ring-1 ring-inset ring-harvest-100">
          <Handshake :size="19" aria-hidden="true" />
        </span>
        <div>
          <h2 class="text-base font-bold text-ink">Buyer profile</h2>
          <p class="text-sm text-muted">Help farmers understand who you are and where you source from.</p>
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
            <RouterLink :to="{ name: 'buyer-account' }" class="link-primary">Go to account settings</RouterLink>.
          </p>
        </div>

        <FormField label="Buyer type" for-id="buyer-type" :error="fieldError(errors, 'buyer_type')" required>
          <Select
            input-id="buyer-type"
            v-model="form.buyer_type"
            :options="BUYER_TYPES"
            option-label="label"
            option-value="value"
            placeholder="Select buyer type"
            :invalid="Boolean(fieldError(errors, 'buyer_type'))"
          />
        </FormField>

        <div>
          <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
            <MapPin :size="16" class="text-brand-600" aria-hidden="true" />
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
              id-prefix="buyer-location"
              required
            />

            <FormField label="Address" for-id="buyer-address" :error="fieldError(errors, 'address')" optional>
              <Textarea
                id="buyer-address"
                v-model="form.address"
                rows="3"
                auto-resize
                placeholder="Business or delivery address (optional)"
                :invalid="Boolean(fieldError(errors, 'address'))"
              />
            </FormField>
          </div>
        </div>
      </div>

      <div class="mt-7 flex justify-end border-t border-brand-50 pt-5">
        <Button type="submit" :loading="saving" :disabled="saving">
          <Save v-if="!saving" :size="16" aria-hidden="true" />
          {{ saving ? 'Saving…' : 'Save buyer profile' }}
        </Button>
      </div>
    </form>
  </div>
</template>
