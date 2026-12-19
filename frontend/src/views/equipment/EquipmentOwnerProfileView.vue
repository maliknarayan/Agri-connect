<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { Building2, CircleAlert, MapPin, Save, Tractor } from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import InputText from 'primevue/inputtext'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import LocationSelects from '@/components/common/LocationSelects.vue'
import { updateEquipmentOwnerProfile } from '@/services/profile.service'
import { useAuthStore } from '@/stores/auth'
import { fieldError, getApiError } from '@/utils/errors'

const auth = useAuthStore()
const toast = useToast()

const profile = computed(() => auth.equipmentOwnerProfile)

const form = reactive({
  business_name: '',
  description: '',
  contact_number: '',
  state_id: null,
  district_id: null,
  taluka_id: null,
  village_id: null,
})

const errors = ref({})
const generalError = ref('')
const saving = ref(false)
const ready = ref(false)
const loadError = ref('')

function fillForm() {
  const source = profile.value
  if (!source) return
  form.business_name = source.business_name ?? ''
  form.description = source.description ?? ''
  form.contact_number = source.contact_number ?? ''
  form.state_id = source.location?.state_id ?? null
  form.district_id = source.location?.district_id ?? null
  form.taluka_id = source.location?.taluka_id ?? null
  form.village_id = source.location?.village_id ?? null
}

async function loadProfile() {
  loadError.value = ''
  ready.value = false
  try {
    await auth.refreshUser()
    if (!profile.value) {
      loadError.value = 'Equipment owner profile details could not be found for this account.'
      return
    }
    fillForm()
    ready.value = true
  } catch (error) {
    loadError.value = getApiError(error, 'Unable to load your equipment owner profile right now.').message
  }
}

async function saveProfile() {
  if (saving.value) return
  errors.value = {}
  generalError.value = ''

  if (form.business_name.trim().length < 2) {
    errors.value = { business_name: ['Enter your business or farm equipment name (at least 2 characters).'] }
    return
  }
  const contact = form.contact_number.replace(/\D+/g, '')
  if (!/^[6-9][0-9]{9}$/.test(contact)) {
    errors.value = { contact_number: ['Enter a valid 10-digit Indian mobile number starting with 6–9.'] }
    return
  }

  saving.value = true
  try {
    const response = await updateEquipmentOwnerProfile({
      business_name: form.business_name.trim(),
      description: form.description.trim() || null,
      contact_number: contact,
      state_id: form.state_id,
      district_id: form.district_id,
      taluka_id: form.taluka_id,
      village_id: form.village_id,
    })
    auth.setUser(response.data.data)
    fillForm()
    toast.add({
      severity: 'success',
      summary: 'Equipment owner profile updated',
      detail: response.data.message ?? 'Equipment owner profile updated.',
      life: 3500,
    })
  } catch (error) {
    const apiError = getApiError(error, 'Unable to update your equipment owner profile right now. Please try again.')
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
      <ErrorState title="We couldn't load your equipment owner profile" :message="loadError" @retry="loadProfile" />
    </div>

    <div v-else-if="!ready" class="surface-card p-6">
      <div class="space-y-4">
        <Skeleton width="12rem" height="1.25rem" />
        <Skeleton width="100%" height="2.75rem" />
        <Skeleton width="100%" height="5rem" />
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
          <Tractor :size="19" aria-hidden="true" />
        </span>
        <div>
          <h2 class="text-base font-bold text-ink">Equipment owner profile</h2>
          <p class="text-sm text-muted">
            Farmers see your business name, service location and contact number on every equipment listing.
          </p>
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
            <RouterLink :to="{ name: 'equipment-owner-account' }" class="link-primary">Go to account settings</RouterLink>.
          </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
          <FormField
            label="Business / equipment name"
            for-id="equipment-owner-business-name"
            :error="fieldError(errors, 'business_name')"
            required
          >
            <InputText
              id="equipment-owner-business-name"
              v-model="form.business_name"
              type="text"
              maxlength="120"
              placeholder="e.g. Shinde Krishi Seva"
              :invalid="Boolean(fieldError(errors, 'business_name'))"
            />
          </FormField>

          <FormField
            label="Contact number"
            for-id="equipment-owner-contact"
            :error="fieldError(errors, 'contact_number')"
            hint="10-digit Indian mobile number. Shown to farmers on your listings."
            required
          >
            <div class="flex">
              <span class="inline-flex shrink-0 items-center rounded-l-[0.7rem] border border-r-0 border-[#d6cdb9] bg-cream px-3 text-sm font-semibold text-muted">
                +91
              </span>
              <InputText
                id="equipment-owner-contact"
                v-model="form.contact_number"
                type="tel"
                inputmode="numeric"
                maxlength="10"
                placeholder="9876543210"
                class="rounded-l-none"
                :invalid="Boolean(fieldError(errors, 'contact_number'))"
              />
            </div>
          </FormField>

          <div class="sm:col-span-2">
            <FormField
              label="About your equipment business"
              for-id="equipment-owner-description"
              :error="fieldError(errors, 'description')"
              hint="Optional. Mention the machines you offer, service area or operator details."
              optional
            >
              <Textarea
                id="equipment-owner-description"
                v-model="form.description"
                rows="3"
                auto-resize
                maxlength="2000"
                placeholder="e.g. Family-run equipment rental in Haveli with tractor, harvester and rotavator available with operator."
                :invalid="Boolean(fieldError(errors, 'description'))"
              />
            </FormField>
          </div>
        </div>

        <div>
          <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
            <MapPin :size="16" class="text-brand-600" aria-hidden="true" />
            Service location
          </h3>
          <p class="mt-1 text-xs text-muted">Where your equipment business operates from.</p>
          <div class="mt-3">
            <LocationSelects
              v-model:stateId="form.state_id"
              v-model:districtId="form.district_id"
              v-model:talukaId="form.taluka_id"
              v-model:villageId="form.village_id"
              :errors="errors"
              :disabled="saving"
              id-prefix="equipment-owner-location"
              required
            />
          </div>
        </div>
      </div>

      <div class="mt-7 flex flex-wrap items-center justify-between gap-4 border-t border-brand-50 pt-5">
        <RouterLink
          :to="{ name: 'equipment-owner-equipment' }"
          class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-900"
        >
          <Building2 :size="15" aria-hidden="true" />
          Manage my equipment
        </RouterLink>
        <Button type="submit" :loading="saving" :disabled="saving">
          <Save v-if="!saving" :size="16" aria-hidden="true" />
          {{ saving ? 'Saving…' : 'Save business profile' }}
        </Button>
      </div>
    </form>
  </div>
</template>
