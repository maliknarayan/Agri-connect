<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Search, ShoppingBasket, SlidersHorizontal, X } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import ProduceCard from '@/components/produce/ProduceCard.vue'
import { listCategories, listProduce } from '@/services/produce.service'
import { useLocationStore } from '@/stores/location'
import { PRODUCE_UNITS } from '@/utils/constants'
import { getApiError } from '@/utils/errors'

const PER_PAGE = 9
const SORT_OPTIONS = [
  { value: 'newest', label: 'Newest first' },
  { value: 'price_asc', label: 'Price: low to high' },
  { value: 'price_desc', label: 'Price: high to low' },
]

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
  category_id: toId(route.query.category_id),
  district_id: toId(route.query.district_id),
  unit: PRODUCE_UNITS.some((item) => item.value === route.query.unit) ? String(route.query.unit) : null,
  sort: SORT_OPTIONS.some((item) => item.value === route.query.sort && item.value !== 'newest')
    ? String(route.query.sort)
    : 'newest',
})

const listings = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')

const categories = ref([])
const categoriesError = ref('')
const locationError = ref('')

const states = computed(() => locationStore.states)
const districtOptions = computed(() =>
  (stateId.value ? locationStore.districts[stateId.value] ?? [] : []).map((district) => ({
    label: district.name,
    value: district.id,
  })),
)
const districtsLoading = computed(() =>
  Boolean(stateId.value && locationStore.districtsLoading[stateId.value]),
)
const categoryOptions = computed(() =>
  categories.value.map((category) => ({
    label: category.listings_count ? `${category.name} (${category.listings_count})` : category.name,
    value: category.id,
  })),
)
const filterWarning = computed(() => categoriesError.value || locationError.value)
const hasActiveFilters = computed(
  () =>
    Boolean(
      filters.search ||
        filters.category_id ||
        filters.district_id ||
        filters.unit ||
        filters.sort !== 'newest',
    ),
)

function buildQuery(page = 1) {
  const query = {}
  if (filters.search) query.search = filters.search
  if (filters.category_id) query.category_id = String(filters.category_id)
  if (filters.district_id) query.district_id = String(filters.district_id)
  if (filters.unit) query.unit = filters.unit
  if (filters.sort !== 'newest') query.sort = filters.sort
  if (stateId.value && states.value.length > 1) query.state_id = String(stateId.value)
  if (page > 1) query.page = String(page)
  return query
}

async function fetchProduce(page = 1) {
  loading.value = true
  error.value = ''

  try {
    const params = { page, per_page: PER_PAGE }
    if (filters.search) params.search = filters.search
    if (filters.category_id) params.category_id = filters.category_id
    if (filters.district_id) params.district_id = filters.district_id
    if (filters.unit) params.unit = filters.unit
    if (filters.sort !== 'newest') params.sort = filters.sort

    const { data } = await listProduce(params)
    listings.value = data.data ?? []
    meta.value = data.meta ?? null
    router.replace({ query: buildQuery(page) }).catch(() => {})
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load the marketplace right now.').message
    listings.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

async function loadFilterOptions() {
  categoriesError.value = ''
  locationError.value = ''

  try {
    const { data } = await listCategories()
    categories.value = data.data ?? []
  } catch (requestError) {
    categoriesError.value = getApiError(requestError, 'Produce categories could not be loaded.').message
    categories.value = []
  }

  try {
    await locationStore.fetchStates()
    if (!stateId.value && locationStore.states.length > 0) {
      stateId.value = locationStore.states[0].id
    }
    if (stateId.value) {
      await locationStore.fetchDistricts(stateId.value)
    }
  } catch (requestError) {
    locationError.value = getApiError(requestError, 'Districts could not be loaded.').message
  }
}

async function onStateChange(value) {
  stateId.value = value ?? null
  filters.district_id = null
  if (stateId.value) {
    try {
      await locationStore.fetchDistricts(stateId.value)
    } catch (requestError) {
      locationError.value = getApiError(requestError, 'Districts could not be loaded.').message
    }
  }
  fetchProduce(1)
}

function setFilter(key, value) {
  filters[key] = value ?? null
  fetchProduce(1)
}

function applySearch() {
  filters.search = searchInput.value.trim()
  fetchProduce(1)
}

function clearFilters() {
  searchInput.value = ''
  filters.search = ''
  filters.category_id = null
  filters.district_id = null
  filters.unit = null
  filters.sort = 'newest'
  fetchProduce(1)
}

function changePage(page) {
  fetchProduce(page)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

onMounted(() => {
  loadFilterOptions()
  fetchProduce(toId(route.query.page) ?? 1)
})
</script>

<template>
  <div>
    <section class="border-b border-brand-100 bg-white/60">
      <div class="page-container py-12 sm:py-14">
        <p class="eyebrow">
          <ShoppingBasket :size="14" aria-hidden="true" />
          Fresh produce marketplace
        </p>
        <h1 class="mt-3 max-w-3xl text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
          Fresh produce, straight from verified farmers
        </h1>
        <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted">
          Every listing here has been approved by the AgriConnect admin team and comes from a verified
          Maharashtra farmer. Search by crop or farm, filter by category, district or unit, and see the
          latest farm-gate prices.
        </p>
      </div>
    </section>

    <section class="page-container py-8 sm:py-10">
      <div class="surface-card p-4 sm:p-5">
        <form
          class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 xl:items-end"
          role="search"
          @submit.prevent="applySearch"
        >
          <div class="sm:col-span-2 lg:col-span-1">
            <label for="produce-search" class="field-label">Search</label>
            <div class="relative">
              <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
              <InputText
                id="produce-search"
                v-model="searchInput"
                type="search"
                placeholder="Crop, farm or category"
                class="w-full pl-9"
              />
            </div>
          </div>

          <div>
            <label for="produce-category" class="field-label">Category</label>
            <Select
              input-id="produce-category"
              :model-value="filters.category_id"
              :options="categoryOptions"
              option-label="label"
              option-value="value"
              placeholder="All categories"
              show-clear
              class="w-full"
              @update:model-value="setFilter('category_id', $event)"
            />
          </div>

          <div v-if="states.length > 1">
            <label for="produce-state" class="field-label">State</label>
            <Select
              input-id="produce-state"
              :model-value="stateId"
              :options="states.map((state) => ({ label: state.name, value: state.id }))"
              option-label="label"
              option-value="value"
              placeholder="All states"
              class="w-full"
              @update:model-value="onStateChange"
            />
          </div>

          <div>
            <label for="produce-district" class="field-label">District</label>
            <Select
              input-id="produce-district"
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
              class="w-full"
              @update:model-value="setFilter('district_id', $event)"
            />
          </div>

          <div>
            <label for="produce-unit" class="field-label">Unit</label>
            <Select
              input-id="produce-unit"
              :model-value="filters.unit"
              :options="PRODUCE_UNITS"
              option-label="label"
              option-value="value"
              placeholder="All units"
              show-clear
              class="w-full"
              @update:model-value="setFilter('unit', $event)"
            />
          </div>

          <div>
            <label for="produce-sort" class="field-label">Sort by</label>
            <Select
              input-id="produce-sort"
              :model-value="filters.sort"
              :options="SORT_OPTIONS"
              option-label="label"
              option-value="value"
              class="w-full"
              @update:model-value="setFilter('sort', $event ?? 'newest')"
            />
          </div>

          <div class="flex gap-2 sm:col-span-2 lg:col-span-3 xl:col-span-6 xl:justify-end">
            <Button type="submit" class="flex-1 sm:flex-none">
              <Search :size="16" aria-hidden="true" />
              Search produce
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
              Clear filters
            </Button>
          </div>
        </form>

        <p v-if="filterWarning" class="mt-3 flex items-start gap-2 text-sm text-red-700" role="alert">
          <SlidersHorizontal :size="15" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ filterWarning }} You can still search the marketplace by crop or farm name.</span>
        </p>
      </div>

      <div class="mt-8 flex items-center justify-between gap-3">
        <p v-if="!loading && !error" class="text-sm font-medium text-muted" aria-live="polite">
          <template v-if="meta?.total">
            Showing <span class="font-bold text-ink">{{ meta.from }}–{{ meta.to }}</span> of
            <span class="font-bold text-ink">{{ meta.total }}</span>
            {{ meta.total === 1 ? 'produce listing' : 'produce listings' }}
          </template>
          <template v-else>No produce listings found</template>
        </p>
        <p v-else class="text-sm font-medium text-muted">Loading fresh produce…</p>
      </div>

      <div class="mt-5">
        <div v-if="loading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="n in 6" :key="n" class="surface-card overflow-hidden">
            <Skeleton height="12rem" border-radius="0" />
            <div class="space-y-3 p-5">
              <Skeleton width="35%" height="0.75rem" />
              <Skeleton width="75%" height="1.2rem" />
              <Skeleton width="100%" height="0.85rem" />
              <Skeleton width="55%" height="1.5rem" />
              <Skeleton width="100%" height="3rem" class="mt-4" />
            </div>
          </div>
        </div>

        <div v-else-if="error" class="surface-card">
          <ErrorState
            title="We couldn't load the produce marketplace"
            :message="error"
            @retry="fetchProduce(toId(route.query.page) ?? 1)"
          />
        </div>

        <div v-else-if="listings.length === 0" class="surface-card">
          <EmptyState
            :icon="ShoppingBasket"
            :title="hasActiveFilters ? 'No produce matches your filters' : 'No produce listings yet'"
            :description="
              hasActiveFilters
                ? 'Try a different crop, category, district or unit — or clear the filters to browse every approved listing.'
                : 'Approved produce listings from verified farmers will appear here as soon as they are available.'
            "
          >
            <Button v-if="hasActiveFilters" severity="secondary" outlined @click="clearFilters">
              <X :size="15" aria-hidden="true" />
              Clear all filters
            </Button>
          </EmptyState>
        </div>

        <template v-else>
          <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <ProduceCard v-for="listing in listings" :key="listing.id" :listing="listing" />
          </div>

          <div class="surface-card mt-8 overflow-hidden">
            <AppPagination :meta="meta" unit="produce listings" @change="changePage" />
          </div>
        </template>
      </div>
    </section>
  </div>
</template>
