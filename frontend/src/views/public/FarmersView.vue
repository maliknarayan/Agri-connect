<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Search, SlidersHorizontal, Sprout, X } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FarmerCard from '@/components/farmers/FarmerCard.vue'
import { listFarmers } from '@/services/farmer.service'
import { useLocationStore } from '@/stores/location'
import { FARMING_TYPES } from '@/utils/constants'
import { getApiError } from '@/utils/errors'

const PER_PAGE = 9

const route = useRoute()
const router = useRouter()
const locationStore = useLocationStore()

function toId(value) {
  const number = Number(value)
  return Number.isFinite(number) && number > 0 ? number : null
}

const stateId = ref(toId(route.query.state_id))
const searchInput = ref(String(route.query.search ?? ''))
const filters = reactive({
  search: String(route.query.search ?? '').trim(),
  district_id: toId(route.query.district_id),
  farming_type: FARMING_TYPES.some((item) => item.value === route.query.farming_type)
    ? String(route.query.farming_type)
    : null,
})

const farmers = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const locationError = ref('')
const districtsLoading = computed(() =>
  Boolean(stateId.value && locationStore.districtsLoading[stateId.value]),
)

const states = computed(() => locationStore.states)
const districtOptions = computed(() =>
  (stateId.value ? locationStore.districts[stateId.value] ?? [] : []).map((district) => ({
    label: district.name,
    value: district.id,
  })),
)

const hasActiveFilters = computed(
  () => Boolean(filters.search || filters.district_id || filters.farming_type),
)

function buildQuery(page = 1) {
  const query = {}
  if (filters.search) query.search = filters.search
  if (filters.district_id) query.district_id = String(filters.district_id)
  if (filters.farming_type) query.farming_type = filters.farming_type
  if (stateId.value && states.value.length > 1) query.state_id = String(stateId.value)
  if (page > 1) query.page = String(page)
  return query
}

async function fetchFarmers(page = 1) {
  loading.value = true
  error.value = ''

  try {
    const params = { page, per_page: PER_PAGE }
    if (filters.search) params.search = filters.search
    if (filters.district_id) params.district_id = filters.district_id
    if (filters.farming_type) params.farming_type = filters.farming_type

    const { data } = await listFarmers(params)
    farmers.value = data.data ?? []
    meta.value = data.meta ?? null
    router.replace({ query: buildQuery(page) }).catch(() => {})
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load farmers right now.').message
    farmers.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

async function loadLocations() {
  locationError.value = ''
  try {
    await locationStore.fetchStates()
    if (!stateId.value && locationStore.states.length > 0) {
      stateId.value = locationStore.states[0].id
    }
    if (stateId.value) {
      await locationStore.fetchDistricts(stateId.value)
    }
  } catch (requestError) {
    locationError.value = getApiError(requestError, 'Unable to load districts.').message
  }
}

async function onStateChange(value) {
  stateId.value = value ?? null
  filters.district_id = null
  if (stateId.value) {
    try {
      await locationStore.fetchDistricts(stateId.value)
    } catch (requestError) {
      locationError.value = getApiError(requestError, 'Unable to load districts.').message
    }
  }
  fetchFarmers(1)
}

function onDistrictChange(value) {
  filters.district_id = value ?? null
  fetchFarmers(1)
}

function onFarmingTypeChange(value) {
  filters.farming_type = value ?? null
  fetchFarmers(1)
}

function applySearch() {
  filters.search = searchInput.value.trim()
  fetchFarmers(1)
}

function clearFilters() {
  searchInput.value = ''
  filters.search = ''
  filters.district_id = null
  filters.farming_type = null
  fetchFarmers(1)
}

function changePage(page) {
  fetchFarmers(page)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

onMounted(() => {
  loadLocations()
  fetchFarmers(toId(route.query.page) ?? 1)
})
</script>

<template>
  <div>
    <section class="border-b border-brand-100 bg-white/60">
      <div class="page-container py-12 sm:py-14">
        <p class="eyebrow">
          <Sprout :size="14" aria-hidden="true" />
          Verified farmer directory
        </p>
        <h1 class="mt-3 max-w-3xl text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
          Meet the farmers behind your food
        </h1>
        <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted">
          Every profile here belongs to a farmer verified by the AgriConnect admin team. Search by name, farm
          or crop, or narrow down by district and farming type.
        </p>
      </div>
    </section>

    <section class="page-container py-8 sm:py-10">
      <div class="surface-card p-4 sm:p-5">
        <form class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end" @submit.prevent="applySearch">
          <div>
            <label for="farmer-search" class="field-label">Search</label>
            <div class="relative">
              <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
              <InputText
                id="farmer-search"
                v-model="searchInput"
                placeholder="Name, farm or crop"
                class="pl-9"
              />
            </div>
          </div>

          <div v-if="states.length > 1">
            <label for="farmer-state" class="field-label">State</label>
            <Select
              input-id="farmer-state"
              :model-value="stateId"
              :options="states.map((state) => ({ label: state.name, value: state.id }))"
              option-label="label"
              option-value="value"
              placeholder="All states"
              @update:model-value="onStateChange"
            />
          </div>

          <div>
            <label for="farmer-district" class="field-label">District</label>
            <Select
              input-id="farmer-district"
              :model-value="filters.district_id"
              :options="districtOptions"
              option-label="label"
              option-value="value"
              placeholder="All districts"
              show-clear
              filter
              filter-placeholder="Search districts"
              :loading="districtsLoading"
              :disabled="!stateId && states.length > 1"
              @update:model-value="onDistrictChange"
            />
          </div>

          <div>
            <label for="farmer-farming-type" class="field-label">Farming type</label>
            <Select
              input-id="farmer-farming-type"
              :model-value="filters.farming_type"
              :options="FARMING_TYPES"
              option-label="label"
              option-value="value"
              placeholder="All farming types"
              show-clear
              @update:model-value="onFarmingTypeChange"
            />
          </div>

          <div class="flex gap-2 lg:justify-end">
            <Button type="submit" class="flex-1 lg:flex-none">
              <Search :size="16" aria-hidden="true" />
              Search
            </Button>
            <Button
              v-if="hasActiveFilters"
              type="button"
              severity="secondary"
              text
              aria-label="Clear all filters"
              @click="clearFilters"
            >
              <X :size="16" aria-hidden="true" />
              <span class="hidden sm:inline">Clear</span>
            </Button>
          </div>
        </form>

        <p v-if="locationError" class="mt-3 flex items-center gap-2 text-sm text-red-700" role="alert">
          <SlidersHorizontal :size="15" aria-hidden="true" />
          {{ locationError }} You can still search by name or crop.
        </p>
      </div>

      <div class="mt-8 flex items-center justify-between gap-3">
        <p v-if="!loading && !error" class="text-sm font-medium text-muted" aria-live="polite">
          <template v-if="meta?.total">
            Showing <span class="font-bold text-ink">{{ meta.from }}–{{ meta.to }}</span> of
            <span class="font-bold text-ink">{{ meta.total }}</span> verified
            {{ meta.total === 1 ? 'farmer' : 'farmers' }}
          </template>
          <template v-else>No verified farmers found</template>
        </p>
        <p v-else class="text-sm font-medium text-muted">Loading verified farmers…</p>
      </div>

      <div class="mt-5">
        <div v-if="loading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="n in 6" :key="n" class="surface-card overflow-hidden">
            <Skeleton height="6rem" border-radius="0" />
            <div class="px-5 pb-5">
              <Skeleton shape="circle" size="4rem" class="-mt-8 mb-3" />
              <Skeleton width="60%" height="1rem" />
              <Skeleton width="45%" height="0.8rem" class="mt-2" />
              <Skeleton width="100%" height="0.8rem" class="mt-5" />
              <Skeleton width="80%" height="0.8rem" class="mt-2" />
            </div>
          </div>
        </div>

        <div v-else-if="error" class="surface-card">
          <ErrorState title="We couldn't load the farmer directory" :message="error" @retry="fetchFarmers(toId(route.query.page) ?? 1)" />
        </div>

        <div v-else-if="farmers.length === 0" class="surface-card">
          <EmptyState
            :icon="Search"
            title="No farmers match your filters"
            description="Try a different name, crop, district or farming type — or clear the filters to see every verified farmer."
          >
            <Button v-if="hasActiveFilters" severity="secondary" outlined @click="clearFilters">
              <X :size="15" aria-hidden="true" />
              Clear all filters
            </Button>
          </EmptyState>
        </div>

        <template v-else>
          <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <FarmerCard v-for="farmer in farmers" :key="farmer.id" :farmer="farmer" />
          </div>

          <div class="surface-card mt-8 overflow-hidden">
            <AppPagination :meta="meta" unit="farmers" @change="changePage" />
          </div>
        </template>
      </div>
    </section>
  </div>
</template>
