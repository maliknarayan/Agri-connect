<script setup>
import { computed, onMounted, reactive, watch } from 'vue'
import Select from 'primevue/select'
import FormField from './FormField.vue'
import { useLocationStore } from '@/stores/location'
import { fieldError, getApiError } from '@/utils/errors'

const props = defineProps({
  stateId: { type: [Number, String, null], default: null },
  districtId: { type: [Number, String, null], default: null },
  talukaId: { type: [Number, String, null], default: null },
  villageId: { type: [Number, String, null], default: null },
  errors: { type: Object, default: () => ({}) },
  disabled: { type: Boolean, default: false },
  required: { type: Boolean, default: false },
  idPrefix: { type: String, default: 'location' },
})

const emit = defineEmits([
  'update:stateId',
  'update:districtId',
  'update:talukaId',
  'update:villageId',
])

const store = useLocationStore()
const loadErrors = reactive({ states: '', districts: '', talukas: '', villages: '' })

const toOptions = (items) => (items ?? []).map((item) => ({ label: item.name, value: item.id }))

const stateOptions = computed(() => toOptions(store.states))
const districtOptions = computed(() => toOptions(props.stateId ? store.districts[props.stateId] : []))
const talukaOptions = computed(() => toOptions(props.districtId ? store.talukas[props.districtId] : []))
const villageOptions = computed(() => toOptions(props.talukaId ? store.villages[props.talukaId] : []))

const districtsLoading = computed(() => Boolean(props.stateId && store.districtsLoading[props.stateId]))
const talukasLoading = computed(() => Boolean(props.districtId && store.talukasLoading[props.districtId]))
const villagesLoading = computed(() => Boolean(props.talukaId && store.villagesLoading[props.talukaId]))

async function loadStates() {
  loadErrors.states = ''
  try {
    await store.fetchStates()
  } catch (error) {
    loadErrors.states = getApiError(error, 'Unable to load states.').message
  }
}

async function loadDistricts(stateId) {
  if (!stateId) return
  loadErrors.districts = ''
  try {
    await store.fetchDistricts(stateId)
  } catch (error) {
    loadErrors.districts = getApiError(error, 'Unable to load districts.').message
  }
}

async function loadTalukas(districtId) {
  if (!districtId) return
  loadErrors.talukas = ''
  try {
    await store.fetchTalukas(districtId)
  } catch (error) {
    loadErrors.talukas = getApiError(error, 'Unable to load talukas.').message
  }
}

async function loadVillages(talukaId) {
  if (!talukaId) return
  loadErrors.villages = ''
  try {
    await store.fetchVillages(talukaId)
  } catch (error) {
    loadErrors.villages = getApiError(error, 'Unable to load villages.').message
  }
}

onMounted(loadStates)

watch(
  () => props.stateId,
  (value) => {
    loadDistricts(value)
  },
  { immediate: true },
)

watch(
  () => props.districtId,
  (value) => {
    loadTalukas(value)
  },
  { immediate: true },
)

watch(
  () => props.talukaId,
  (value) => {
    loadVillages(value)
  },
  { immediate: true },
)

function onStateChange(value) {
  emit('update:stateId', value ?? null)
  emit('update:districtId', null)
  emit('update:talukaId', null)
  emit('update:villageId', null)
}

function onDistrictChange(value) {
  emit('update:districtId', value ?? null)
  emit('update:talukaId', null)
  emit('update:villageId', null)
}

function onTalukaChange(value) {
  emit('update:talukaId', value ?? null)
  emit('update:villageId', null)
}

function onVillageChange(value) {
  emit('update:villageId', value ?? null)
}
</script>

<template>
  <div class="grid gap-4 sm:grid-cols-2">
    <FormField
      label="State"
      :for-id="`${idPrefix}-state`"
      :error="fieldError(errors, 'state_id') || loadErrors.states"
      :required="required"
    >
      <Select
        :input-id="`${idPrefix}-state`"
        :model-value="stateId"
        :options="stateOptions"
        option-label="label"
        option-value="value"
        placeholder="Select state"
        :loading="store.statesLoading"
        :disabled="disabled"
        :invalid="Boolean(fieldError(errors, 'state_id'))"
        filter
        filter-placeholder="Search states"
        @update:model-value="onStateChange"
      >
        <template v-if="loadErrors.states" #footer>
          <button type="button" class="w-full px-3 py-2 text-left text-sm font-semibold text-brand-700" @click="loadStates">
            Retry loading states
          </button>
        </template>
      </Select>
    </FormField>

    <FormField
      label="District"
      :for-id="`${idPrefix}-district`"
      :error="fieldError(errors, 'district_id') || loadErrors.districts"
      :required="required"
    >
      <Select
        :input-id="`${idPrefix}-district`"
        :model-value="districtId"
        :options="districtOptions"
        option-label="label"
        option-value="value"
        :placeholder="!stateId ? 'Select state first' : districtOptions.length === 0 && !districtsLoading ? 'No districts found' : 'Select district'"
        :loading="districtsLoading"
        :disabled="disabled || !stateId"
        :invalid="Boolean(fieldError(errors, 'district_id'))"
        filter
        filter-placeholder="Search districts"
        @update:model-value="onDistrictChange"
      />
    </FormField>

    <FormField
      label="Taluka"
      :for-id="`${idPrefix}-taluka`"
      :error="fieldError(errors, 'taluka_id') || loadErrors.talukas"
      :required="required"
    >
      <Select
        :input-id="`${idPrefix}-taluka`"
        :model-value="talukaId"
        :options="talukaOptions"
        option-label="label"
        option-value="value"
        :placeholder="!districtId ? 'Select district first' : talukaOptions.length === 0 && !talukasLoading ? 'No talukas found' : 'Select taluka'"
        :loading="talukasLoading"
        :disabled="disabled || !districtId || (talukaOptions.length === 0 && !talukasLoading)"
        :invalid="Boolean(fieldError(errors, 'taluka_id'))"
        filter
        filter-placeholder="Search talukas"
        @update:model-value="onTalukaChange"
      />
    </FormField>

    <FormField
      label="Village"
      :for-id="`${idPrefix}-village`"
      :error="fieldError(errors, 'village_id') || loadErrors.villages"
      :required="required"
    >
      <Select
        :input-id="`${idPrefix}-village`"
        :model-value="villageId"
        :options="villageOptions"
        option-label="label"
        option-value="value"
        :placeholder="!talukaId ? 'Select taluka first' : villageOptions.length === 0 && !villagesLoading ? 'No villages found' : 'Select village'"
        :loading="villagesLoading"
        :disabled="disabled || !talukaId || (villageOptions.length === 0 && !villagesLoading)"
        :invalid="Boolean(fieldError(errors, 'village_id'))"
        filter
        filter-placeholder="Search villages"
        @update:model-value="onVillageChange"
      />
    </FormField>
  </div>
</template>
