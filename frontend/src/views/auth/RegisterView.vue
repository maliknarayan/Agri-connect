<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import {
  CircleAlert,
  Droplets,
  Handshake,
  MapPin,
  Sprout,
  Tractor,
  UserPlus,
  UserRound,
  Wheat,
} from '@lucide/vue'
import Button from 'primevue/button'
import Checkbox from 'primevue/checkbox'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'
import CropSelector from '@/components/common/CropSelector.vue'
import FormField from '@/components/common/FormField.vue'
import LocationSelects from '@/components/common/LocationSelects.vue'
import PasswordInput from '@/components/common/PasswordInput.vue'
import { useAuthStore } from '@/stores/auth'
import { BUYER_TYPES, FARMING_TYPES, IRRIGATION_TYPES, LAND_UNITS } from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const ROLES = ['farmer', 'buyer', 'equipment_owner']
const role = ref(ROLES.includes(String(route.query.role)) ? String(route.query.role) : 'farmer')

const form = reactive({
  name: '',
  email: '',
  mobile_number: '',
  password: '',
  password_confirmation: '',
  state_id: null,
  district_id: null,
  taluka_id: null,
  village_id: null,
  address: '',
  terms: false,
  farming_type: null,
  primary_crops: [],
  farm_name: '',
  total_land_area: null,
  land_unit: 'acre',
  irrigation_type: null,
  farm_address: '',
  buyer_type: null,
  business_name: '',
  business_description: '',
  contact_number: '',
})

const errors = ref({})
const generalError = ref('')
const submitting = ref(false)
const formCard = ref(null)

const isFarmer = computed(() => role.value === 'farmer')
const isBuyer = computed(() => role.value === 'buyer')
const isEquipmentOwner = computed(() => role.value === 'equipment_owner')
const submitLabel = computed(() => {
  if (submitting.value) return isFarmer.value ? 'Submitting registration…' : 'Creating account…'
  if (isFarmer.value) return 'Create farmer account'
  return isEquipmentOwner.value ? 'Create equipment owner account' : 'Create buyer account'
})

const accountFieldNames = [
  'name',
  'email',
  'mobile_number',
  'password',
  'password_confirmation',
  'state_id',
  'district_id',
  'taluka_id',
  'village_id',
  'address',
  'terms',
]

watch(role, (next, previous) => {
  if (next === previous) return
  errors.value = {}
  generalError.value = ''
  router.replace({ query: { ...route.query, role: next } }).catch(() => {})
})

watch(
  () => form.terms,
  (value) => {
    if (value && errors.value.terms) {
      errors.value = { ...errors.value, terms: [] }
    }
  },
)

watch(
  () => form.password_confirmation,
  () => {
    if (errors.value.password_confirmation) {
      errors.value = { ...errors.value, password_confirmation: [] }
    }
  },
)

function scrollToFormTop() {
  formCard.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  formCard.value?.focus({ preventScroll: true })
}

async function handleSubmit() {
  if (submitting.value) return
  generalError.value = ''
  errors.value = {}

  if (!form.terms) {
    errors.value = { terms: ['Please confirm the declaration before continuing.'] }
    return
  }

  const payload = {
    role: role.value,
    name: form.name.trim(),
    email: form.email.trim(),
    mobile_number: form.mobile_number.replace(/\D+/g, ''),
    password: form.password,
    password_confirmation: form.password_confirmation,
    terms: true,
    state_id: form.state_id,
    district_id: form.district_id,
    taluka_id: form.taluka_id,
    village_id: form.village_id,
    address: form.address.trim() || null,
  }

  if (isFarmer.value) {
    payload.farming_type = form.farming_type
    payload.primary_crops = [...form.primary_crops]
    payload.farm_name = form.farm_name.trim()
    payload.total_land_area = form.total_land_area
    payload.land_unit = form.land_unit
    payload.irrigation_type = form.irrigation_type || null
    payload.farm_address = form.farm_address.trim() || null
  } else if (isEquipmentOwner.value) {
    payload.business_name = form.business_name.trim()
    payload.business_description = form.business_description.trim() || null
    payload.contact_number = form.contact_number.replace(/\D+/g, '')
  } else {
    payload.buyer_type = form.buyer_type
  }

  submitting.value = true
  try {
    const response = await auth.register(payload)
    const message =
      response?.message ||
      (isFarmer.value
        ? 'Farmer registration submitted. Your profile is pending admin verification.'
        : isEquipmentOwner.value
          ? 'Equipment owner account created successfully. Add your equipment to start receiving rental requests.'
          : 'Buyer account created successfully. Welcome to AgriConnect!')

    toast.add({
      severity: 'success',
      summary: isFarmer.value
        ? 'Registration submitted'
        : isEquipmentOwner.value
          ? 'Equipment owner account created'
          : 'Welcome to AgriConnect!',
      detail: message,
      life: 4500,
    })
    await router.push(auth.dashboardPath)
  } catch (error) {
    const apiError = getApiError(error, 'Unable to create your account right now. Please try again.')
    errors.value = apiError.errors

    if (apiError.status === 422 && Object.keys(apiError.errors).length > 0) {
      // Surface role-specific errors even if the user switched tabs.
      const hasFarmerErrors = Object.keys(apiError.errors).some((key) =>
        ['farming_type', 'primary_crops', 'farm_name', 'total_land_area', 'land_unit', 'irrigation_type', 'farm_address'].some(
          (field) => key === field || key.startsWith(`${field}.`),
        ),
      )
      const hasBuyerErrors = Boolean(apiError.errors.buyer_type)
      const hasEquipmentErrors = Object.keys(apiError.errors).some((key) =>
        ['business_name', 'business_description', 'contact_number'].some(
          (field) => key === field || key.startsWith(`${field}.`),
        ),
      )
      if (hasFarmerErrors && !isFarmer.value) role.value = 'farmer'
      else if (hasBuyerErrors && !isBuyer.value) role.value = 'buyer'
      else if (hasEquipmentErrors && !isEquipmentOwner.value) role.value = 'equipment_owner'
      scrollToFormTop()
    } else {
      generalError.value = apiError.message
      scrollToFormTop()
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div ref="formCard" tabindex="-1" class="scroll-mt-6 outline-none">
    <p class="eyebrow">Join AgriConnect</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-ink">Create your account</h1>
    <p class="mt-2 text-sm leading-relaxed text-muted">
      Choose how you'd like to use AgriConnect. It takes just a few minutes to get started.
    </p>

    <!-- Role picker -->
    <div class="mt-6 grid gap-3 sm:grid-cols-3" role="tablist" aria-label="Account type">
      <button
        type="button"
        role="tab"
        :aria-selected="isFarmer"
        class="flex items-start gap-3 rounded-2xl border-2 p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        :class="
          isFarmer
            ? 'border-brand-600 bg-brand-50/70 shadow-sm'
            : 'border-brand-100 bg-white hover:border-brand-300'
        "
        @click="role = 'farmer'"
      >
        <span
          class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"
          :class="isFarmer ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-700'"
        >
          <Sprout :size="19" aria-hidden="true" />
        </span>
        <span>
          <span class="block text-sm font-bold text-ink">I'm a farmer</span>
          <span class="mt-0.5 block text-xs leading-relaxed text-muted">
            Register your profile and first farm for admin verification.
          </span>
        </span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="isBuyer"
        class="flex items-start gap-3 rounded-2xl border-2 p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        :class="
          isBuyer
            ? 'border-harvest-500 bg-harvest-50/70 shadow-sm'
            : 'border-brand-100 bg-white hover:border-harvest-400/70'
        "
        @click="role = 'buyer'"
      >
        <span
          class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"
          :class="isBuyer ? 'bg-harvest-500 text-white' : 'bg-harvest-50 text-harvest-700'"
        >
          <Handshake :size="19" aria-hidden="true" />
        </span>
        <span>
          <span class="block text-sm font-bold text-ink">I'm a buyer</span>
          <span class="mt-0.5 block text-xs leading-relaxed text-muted">
            Create a buyer profile and discover verified farmers.
          </span>
        </span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="isEquipmentOwner"
        class="flex items-start gap-3 rounded-2xl border-2 p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        :class="
          isEquipmentOwner
            ? 'border-brand-800 bg-sand/70 shadow-sm'
            : 'border-brand-100 bg-white hover:border-brand-300'
        "
        @click="role = 'equipment_owner'"
      >
        <span
          class="grid h-10 w-10 shrink-0 place-items-center rounded-xl"
          :class="isEquipmentOwner ? 'bg-brand-900 text-white' : 'bg-sand text-brand-800'"
        >
          <Tractor :size="19" aria-hidden="true" />
        </span>
        <span>
          <span class="block text-sm font-bold text-ink">I'm an equipment owner</span>
          <span class="mt-0.5 block text-xs leading-relaxed text-muted">
            List tractors, harvesters and farm machinery for rent.
          </span>
        </span>
      </button>
    </div>

    <div
      v-if="generalError"
      class="mt-6 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
      role="alert"
    >
      <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
      <span>{{ generalError }}</span>
    </div>

    <form class="mt-7 space-y-8" novalidate @submit.prevent="handleSubmit">
      <!-- Account details -->
      <section class="surface-card p-5 sm:p-7">
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
            <UserRound :size="19" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-base font-bold text-ink">Account details</h2>
            <p class="text-sm text-muted">How you sign in and how our team can reach you.</p>
          </div>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <FormField label="Full name" for-id="register-name" :error="fieldError(errors, 'name')" required>
              <InputText
                id="register-name"
                v-model="form.name"
                type="text"
                autocomplete="name"
                placeholder="e.g. Ramesh Patil"
                :invalid="Boolean(fieldError(errors, 'name'))"
                :aria-invalid="Boolean(fieldError(errors, 'name')) || undefined"
              />
            </FormField>
          </div>

          <FormField label="Email address" for-id="register-email" :error="fieldError(errors, 'email')" required>
            <InputText
              id="register-email"
              v-model="form.email"
              type="email"
              autocomplete="email"
              placeholder="you@example.com"
              :invalid="Boolean(fieldError(errors, 'email'))"
              :aria-invalid="Boolean(fieldError(errors, 'email')) || undefined"
            />
          </FormField>

          <FormField
            label="Mobile number"
            for-id="register-mobile"
            :error="fieldError(errors, 'mobile_number')"
            hint="10-digit Indian mobile number."
            required
          >
            <div class="flex">
              <span class="inline-flex shrink-0 items-center rounded-l-[0.7rem] border border-r-0 border-[#d6cdb9] bg-cream px-3 text-sm font-semibold text-muted">
                +91
              </span>
              <InputText
                id="register-mobile"
                v-model="form.mobile_number"
                type="tel"
                inputmode="numeric"
                autocomplete="tel-national"
                maxlength="10"
                placeholder="9876543210"
                class="rounded-l-none"
                :invalid="Boolean(fieldError(errors, 'mobile_number'))"
                :aria-invalid="Boolean(fieldError(errors, 'mobile_number')) || undefined"
              />
            </div>
          </FormField>

          <FormField
            label="Password"
            for-id="register-password"
            :error="fieldError(errors, 'password')"
            hint="At least 8 characters, including letters and numbers."
            required
          >
            <PasswordInput
              id="register-password"
              v-model="form.password"
              placeholder="Create a password"
              autocomplete="new-password"
              :invalid="Boolean(fieldError(errors, 'password'))"
            />
          </FormField>

          <FormField
            label="Confirm password"
            for-id="register-password-confirmation"
            :error="fieldError(errors, 'password_confirmation')"
            required
          >
            <PasswordInput
              id="register-password-confirmation"
              v-model="form.password_confirmation"
              placeholder="Repeat your password"
              autocomplete="new-password"
              :invalid="Boolean(fieldError(errors, 'password_confirmation'))"
            />
          </FormField>
        </div>
      </section>

      <!-- Location -->
      <section class="surface-card p-5 sm:p-7">
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
            <MapPin :size="19" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-base font-bold text-ink">Where are you based?</h2>
            <p class="text-sm text-muted">Select your state, district, taluka and village.</p>
          </div>
        </div>

        <div class="mt-6 space-y-5">
          <LocationSelects
            v-model:stateId="form.state_id"
            v-model:districtId="form.district_id"
            v-model:talukaId="form.taluka_id"
            v-model:villageId="form.village_id"
            :errors="errors"
            id-prefix="register-location"
            required
          />

          <FormField label="Address" for-id="register-address" :error="fieldError(errors, 'address')" optional>
            <Textarea
              id="register-address"
              v-model="form.address"
              rows="2"
              auto-resize
              placeholder="House, street, landmark (optional)"
              :invalid="Boolean(fieldError(errors, 'address'))"
            />
          </FormField>
        </div>
      </section>

      <!-- Farmer: first farm -->
      <section v-if="isFarmer" class="surface-card p-5 sm:p-7">
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-harvest-50 text-harvest-700 ring-1 ring-inset ring-harvest-100">
            <Wheat :size="19" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-base font-bold text-ink">Your farming & first farm</h2>
            <p class="text-sm text-muted">
              This creates your first farm record. You can add more farms after signing in.
            </p>
          </div>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">
          <FormField label="Farming type" for-id="register-farming-type" :error="fieldError(errors, 'farming_type')" required>
            <Select
              input-id="register-farming-type"
              v-model="form.farming_type"
              :options="FARMING_TYPES"
              option-label="label"
              option-value="value"
              placeholder="Select farming type"
              :invalid="Boolean(fieldError(errors, 'farming_type'))"
            />
          </FormField>

          <FormField
            label="Irrigation type"
            for-id="register-irrigation"
            :error="fieldError(errors, 'irrigation_type')"
            optional
          >
            <Select
              input-id="register-irrigation"
              v-model="form.irrigation_type"
              :options="IRRIGATION_TYPES"
              option-label="label"
              option-value="value"
              placeholder="Select irrigation type"
              show-clear
              :invalid="Boolean(fieldError(errors, 'irrigation_type'))"
            >
              <template #option="slotProps">
                <span class="inline-flex items-center gap-2">
                  <Droplets :size="14" class="text-brand-500" aria-hidden="true" />
                  {{ slotProps.option.label }}
                </span>
              </template>
            </Select>
          </FormField>

          <div class="sm:col-span-2">
            <FormField
              label="Primary crops"
              for-id="register-crops"
              :error="fieldError(errors, 'primary_crops') || fieldError(errors, 'primary_crops.0')"
              required
            >
              <CropSelector
                id="register-crops"
                v-model="form.primary_crops"
                :invalid="Boolean(fieldError(errors, 'primary_crops'))"
              />
            </FormField>
          </div>

          <div class="sm:col-span-2">
            <FormField
              label="Farm name"
              for-id="register-farm-name"
              :error="fieldError(errors, 'farm_name')"
              hint="A recognisable name, for example “Patil Family Farm”."
              required
            >
              <InputText
                id="register-farm-name"
                v-model="form.farm_name"
                type="text"
                placeholder="Your farm's name"
                :invalid="Boolean(fieldError(errors, 'farm_name'))"
              />
            </FormField>
          </div>

          <FormField
            label="Total land area"
            for-id="register-land-area"
            :error="fieldError(errors, 'total_land_area')"
            required
          >
            <InputNumber
              input-id="register-land-area"
              v-model="form.total_land_area"
              mode="decimal"
              :min="0"
              :max="100000"
              :min-fraction-digits="0"
              :max-fraction-digits="2"
              :use-grouping="false"
              placeholder="e.g. 2.5"
              :invalid="Boolean(fieldError(errors, 'total_land_area'))"
            />
          </FormField>

          <FormField label="Land unit" for-id="register-land-unit" :error="fieldError(errors, 'land_unit')" required>
            <Select
              input-id="register-land-unit"
              v-model="form.land_unit"
              :options="LAND_UNITS"
              option-label="label"
              option-value="value"
              placeholder="Select unit"
              :invalid="Boolean(fieldError(errors, 'land_unit'))"
            />
          </FormField>

          <div class="sm:col-span-2">
            <FormField
              label="Farm address"
              for-id="register-farm-address"
              :error="fieldError(errors, 'farm_address')"
              optional
            >
              <Textarea
                id="register-farm-address"
                v-model="form.farm_address"
                rows="2"
                auto-resize
                placeholder="Directions or landmark for your farm (optional)"
                :invalid="Boolean(fieldError(errors, 'farm_address'))"
              />
            </FormField>
          </div>
        </div>
      </section>

      <!-- Buyer details -->
      <section v-else-if="isBuyer" class="surface-card p-5 sm:p-7">
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-harvest-50 text-harvest-700 ring-1 ring-inset ring-harvest-100">
            <Handshake :size="19" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-base font-bold text-ink">Buyer details</h2>
            <p class="text-sm text-muted">Tell us what kind of buyer you are so farmers can understand your needs.</p>
          </div>
        </div>

        <div class="mt-6">
          <FormField label="Buyer type" for-id="register-buyer-type" :error="fieldError(errors, 'buyer_type')" required>
            <Select
              input-id="register-buyer-type"
              v-model="form.buyer_type"
              :options="BUYER_TYPES"
              option-label="label"
              option-value="value"
              placeholder="Select buyer type"
              :invalid="Boolean(fieldError(errors, 'buyer_type'))"
            />
          </FormField>
        </div>
      </section>

      <!-- Equipment owner details -->
      <section v-else class="surface-card p-5 sm:p-7">
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-sand text-brand-800 ring-1 ring-inset ring-brand-100">
            <Tractor :size="19" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-base font-bold text-ink">Equipment business details</h2>
            <p class="text-sm text-muted">
              Farmers see this on your equipment listings. You can start listing equipment right after registering.
            </p>
          </div>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2">
          <FormField
            label="Business / equipment name"
            for-id="register-business-name"
            :error="fieldError(errors, 'business_name')"
            hint="For example “Shinde Krishi Seva” or your farm name."
            required
          >
            <InputText
              id="register-business-name"
              v-model="form.business_name"
              type="text"
              maxlength="120"
              autocomplete="organization"
              placeholder="Your equipment business name"
              :invalid="Boolean(fieldError(errors, 'business_name'))"
            />
          </FormField>

          <FormField
            label="Business contact number"
            for-id="register-contact-number"
            :error="fieldError(errors, 'contact_number')"
            hint="10-digit Indian mobile number. Farmers will call this number."
            required
          >
            <div class="flex">
              <span class="inline-flex shrink-0 items-center rounded-l-[0.7rem] border border-r-0 border-[#d6cdb9] bg-cream px-3 text-sm font-semibold text-muted">
                +91
              </span>
              <InputText
                id="register-contact-number"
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
              label="Business description"
              for-id="register-business-description"
              :error="fieldError(errors, 'business_description')"
              hint="Optional. Mention the machines you offer, service area or operator details."
              optional
            >
              <Textarea
                id="register-business-description"
                v-model="form.business_description"
                rows="3"
                auto-resize
                maxlength="2000"
                placeholder="e.g. Family-run equipment rental offering tractors, harvesters and rotavators with operator."
                :invalid="Boolean(fieldError(errors, 'business_description'))"
              />
            </FormField>
          </div>
        </div>
      </section>

      <!-- Declaration -->
      <section class="surface-card p-5 sm:p-7">
        <div class="flex items-start gap-3">
          <Checkbox
            v-model="form.terms"
            input-id="register-terms"
            binary
            :invalid="Boolean(fieldError(errors, 'terms'))"
            class="mt-0.5"
          />
          <div>
            <label for="register-terms" class="text-sm font-medium leading-relaxed text-ink">
              I confirm that the information provided is accurate and complete, and I understand that farmer
              profiles and equipment listings are reviewed by the AgriConnect admin team before appearing in the
              public directory and equipment rental catalog.
            </label>
            <p v-if="fieldError(errors, 'terms')" class="field-error" role="alert">
              {{ fieldError(errors, 'terms') }}
            </p>
          </div>
        </div>

        <Button type="submit" class="mt-6 w-full" size="large" :loading="submitting" :disabled="submitting">
          <UserPlus v-if="!submitting" :size="17" aria-hidden="true" />
          {{ submitLabel }}
        </Button>

        <p class="mt-4 text-center text-sm text-muted">
          Already have an account?
          <RouterLink
            :to="{ name: 'login' }"
            class="link-primary rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          >
            Sign in
          </RouterLink>
        </p>
      </section>
    </form>
  </div>
</template>
