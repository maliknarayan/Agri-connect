<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  BadgeCheck,
  CircleAlert,
  CircleCheck,
  CircleX,
  ClipboardCheck,
  Hourglass,
  ImageOff,
  MapPin,
  Search,
  ShoppingBasket,
  Sprout,
  Tag,
  UserRound,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import {
  approveProduceListing,
  listProduceListings,
  rejectProduceListing,
} from '@/services/admin.service'
import { listCategories } from '@/services/produce.service'
import { getApiError, fieldError } from '@/utils/errors'
import { formatDate, formatPrice, formatQuantity, locationSummary } from '@/utils/format'

const PER_PAGE = 9
const STATUS_VALUES = ['pending', 'approved', 'rejected']

const TABS = [
  { value: 'pending', label: 'Pending review', icon: Hourglass },
  { value: 'approved', label: 'Approved', icon: CircleCheck },
  { value: 'rejected', label: 'Rejected', icon: CircleX },
]

const route = useRoute()
const router = useRouter()
const toast = useToast()
const confirm = useConfirm()

function toId(value) {
  const number = Number(value)
  return Number.isFinite(number) && number > 0 ? number : null
}

const status = ref(STATUS_VALUES.includes(String(route.query.status)) ? String(route.query.status) : 'pending')
const searchInput = ref(String(route.query.search ?? ''))
const search = ref(String(route.query.search ?? '').trim())
const categoryId = ref(toId(route.query.category_id))
const page = ref(Number(route.query.page) > 0 ? Number(route.query.page) : 1)

const listings = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const actionId = ref(null)

const categories = ref([])
const categoryOptions = computed(() =>
  categories.value.map((category) => ({
    label: category.listings_count ? `${category.name} (${category.listings_count})` : category.name,
    value: category.id,
  })),
)

const rejectDialogOpen = ref(false)
const rejectTarget = ref(null)
const rejectReason = ref('')
const rejectErrors = ref({})
const rejectGeneralError = ref('')
const rejecting = ref(false)

const hasFilters = computed(() => Boolean(search.value || categoryId.value))
const rejectTargetTitle = computed(() => rejectTarget.value?.title ?? 'this produce listing')

const emptyCopy = computed(() => {
  if (search.value || categoryId.value) {
    return {
      title: 'No produce listings match your filters',
      description:
        'Try a different title, crop, farm, farmer name or category, or clear the filters to see every listing in this tab.',
    }
  }
  switch (status.value) {
    case 'approved':
      return {
        title: 'No approved produce listings yet',
        description: 'Produce listings you approve will be listed here — including ones waiting on farmer verification or fresh stock.',
      }
    case 'rejected':
      return {
        title: 'No rejected produce listings',
        description: 'Listings you reject with a reason will be listed here until the farmer edits and resubmits them.',
      }
    default:
      return {
        title: 'No pending produce listings',
        description: 'New and resubmitted produce listings from farmers will appear here for review.',
      }
  }
})

function syncQuery() {
  const query = { status: status.value }
  if (search.value) query.search = search.value
  if (categoryId.value) query.category_id = String(categoryId.value)
  if (page.value > 1) query.page = String(page.value)
  router.replace({ query }).catch(() => {})
}

async function fetchListings(targetPage = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { status: status.value, page: targetPage, per_page: PER_PAGE }
    if (search.value) params.search = search.value
    if (categoryId.value) params.category_id = categoryId.value
    const { data } = await listProduceListings(params)
    listings.value = data.data ?? []
    meta.value = data.meta ?? null
    page.value = data.meta?.current_page ?? targetPage
    syncQuery()
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load produce listings right now.').message
    listings.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

async function fetchCategories() {
  try {
    const { data } = await listCategories()
    categories.value = data.data ?? []
  } catch {
    categories.value = []
  }
}

function setStatus(next) {
  if (next === status.value) return
  status.value = next
  fetchListings(1)
}

function applySearch() {
  search.value = searchInput.value.trim()
  fetchListings(1)
}

function setCategory(value) {
  categoryId.value = value ?? null
  fetchListings(1)
}

function clearSearch() {
  searchInput.value = ''
  search.value = ''
  fetchListings(1)
}

function clearFilters() {
  searchInput.value = ''
  search.value = ''
  categoryId.value = null
  fetchListings(1)
}

function changePage(nextPage) {
  fetchListings(nextPage)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function visibilityNote(listing) {
  if (listing.status !== 'approved' || listing.is_publicly_visible) return ''
  if (listing.farmer_profile?.verification_status !== 'approved') {
    return 'Approved, but hidden from the public marketplace until the farmer profile is verified.'
  }
  if (Number(listing.available_quantity) <= 0) {
    return 'Approved, but hidden from the public marketplace because available stock is zero.'
  }
  if (listing.category?.is_active === false) {
    return 'Approved, but hidden from the public marketplace because its category is inactive.'
  }
  return 'Approved, but not yet visible on the public marketplace.'
}

function confirmApprove(listing) {
  const wasRejected = listing.status === 'rejected'
  confirm.require({
    header: wasRejected ? 'Approve rejected listing' : 'Approve produce listing',
    message: wasRejected
      ? `Approve "${listing.title}" anyway? It was previously rejected and will now go live on the public marketplace if the farmer is verified and stock is available.`
      : `Approve "${listing.title}"? It will go live on the public marketplace if the farmer is verified and stock is above zero.`,
    acceptProps: { label: wasRejected ? 'Approve anyway' : 'Approve listing' },
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
    accept: () => performApprove(listing),
  })
}

async function performApprove(listing) {
  actionId.value = listing.id
  try {
    const response = await approveProduceListing(listing.id)
    toast.add({
      severity: 'success',
      summary: 'Produce listing approved',
      detail: response.data.message ?? 'The listing is now approved.',
      life: 4000,
    })
    await fetchListings(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to approve this produce listing right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not approve listing',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await fetchListings(page.value)
  } finally {
    actionId.value = null
  }
}

function openReject(listing) {
  rejectTarget.value = listing
  rejectReason.value = ''
  rejectErrors.value = {}
  rejectGeneralError.value = ''
  rejectDialogOpen.value = true
}

async function submitReject() {
  if (rejecting.value || !rejectTarget.value) return
  rejectErrors.value = {}
  rejectGeneralError.value = ''

  const reason = rejectReason.value.trim()
  if (reason.length < 5) {
    rejectErrors.value = { reason: ['Please share a clear reason (at least 5 characters).'] }
    return
  }

  rejecting.value = true
  try {
    const response = await rejectProduceListing(rejectTarget.value.id, reason)
    rejectDialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Produce listing rejected',
      detail: response.data.message ?? 'The listing was rejected and the farmer can see your reason.',
      life: 4000,
    })
    await fetchListings(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to reject this produce listing right now.')
    rejectErrors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      rejectGeneralError.value = apiError.message
    }
  } finally {
    rejecting.value = false
  }
}

function listingPlace(listing) {
  return locationSummary(listing.farm?.location) || 'Location not specified'
}

function farmerName(listing) {
  return listing.farmer_profile?.user?.name || 'Farmer'
}

onMounted(() => {
  fetchCategories()
  fetchListings(page.value)
})
</script>

<template>
  <div class="space-y-5">
    <!-- Tabs, search and category filter -->
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
      <div
        class="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-2xl border border-brand-100 bg-white p-1.5 shadow-soft"
        role="tablist"
        aria-label="Produce listing status"
      >
        <button
          v-for="tab in TABS"
          :key="tab.value"
          type="button"
          role="tab"
          :aria-selected="status === tab.value"
          class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          :class="
            status === tab.value
              ? 'bg-brand-700 text-white shadow-sm'
              : 'text-muted hover:bg-brand-50 hover:text-brand-900'
          "
          @click="setStatus(tab.value)"
        >
          <component :is="tab.icon" :size="15" aria-hidden="true" />
          {{ tab.label }}
        </button>
      </div>

      <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center xl:w-auto">
        <Select
          input-id="produce-admin-category"
          :model-value="categoryId"
          :options="categoryOptions"
          option-label="label"
          option-value="value"
          placeholder="All categories"
          show-clear
          filter
          filter-placeholder="Search categories"
          aria-label="Filter produce listings by category"
          class="w-full sm:w-56"
          @update:model-value="setCategory($event)"
        />

        <form class="flex w-full gap-2 sm:w-auto" role="search" @submit.prevent="applySearch">
          <div class="relative w-full sm:w-64 xl:w-72">
            <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
            <InputText
              id="produce-admin-search"
              v-model="searchInput"
              type="search"
              placeholder="Title, category, farm or farmer"
              aria-label="Search produce listings"
              class="w-full pl-9"
            />
          </div>
          <Button type="submit" class="shrink-0">
            <Search :size="15" aria-hidden="true" />
            <span class="hidden sm:inline">Search</span>
          </Button>
          <Button
            v-if="hasFilters"
            type="button"
            severity="secondary"
            text
            aria-label="Clear filters"
            class="shrink-0"
            @click="clearFilters"
          >
            <X :size="16" aria-hidden="true" />
          </Button>
        </form>
      </div>
    </div>

    <p v-if="!loading && !error && meta?.total" class="text-sm font-medium text-muted" aria-live="polite">
      Showing <span class="font-bold text-ink">{{ meta.from }}–{{ meta.to }}</span> of
      <span class="font-bold text-ink">{{ meta.total }}</span>
      {{ meta.total === 1 ? 'produce listing' : 'produce listings' }}
    </p>

    <!-- Loading -->
    <div v-if="loading" class="space-y-4">
      <div v-for="n in 2" :key="n" class="surface-card p-5 sm:p-6">
        <div class="flex items-start gap-4">
          <Skeleton width="6rem" height="6rem" border-radius="0.9rem" />
          <div class="flex-1 space-y-2">
            <Skeleton width="14rem" height="1.1rem" />
            <Skeleton width="20rem" height="0.85rem" />
            <Skeleton width="16rem" height="0.85rem" />
          </div>
        </div>
        <div class="mt-5 grid gap-4 border-t border-brand-50 pt-5 sm:grid-cols-3">
          <Skeleton width="100%" height="3.5rem" />
          <Skeleton width="100%" height="3.5rem" />
          <Skeleton width="100%" height="3.5rem" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load produce listings" :message="error" @retry="fetchListings(page)" />
    </div>

    <!-- Empty -->
    <div v-else-if="listings.length === 0" class="surface-card">
      <EmptyState :icon="ClipboardCheck" :title="emptyCopy.title" :description="emptyCopy.description">
        <Button v-if="hasFilters" severity="secondary" outlined @click="clearFilters">
          <X :size="15" aria-hidden="true" />
          Clear filters
        </Button>
      </EmptyState>
    </div>

    <!-- Listings -->
    <template v-else>
      <div class="space-y-4">
        <article
          v-for="listing in listings"
          :key="listing.id"
          class="surface-card overflow-hidden"
          :aria-label="`Produce listing: ${listing.title}`"
        >
          <!-- Header -->
          <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex min-w-0 items-start gap-4">
              <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-50 text-brand-500 ring-1 ring-inset ring-brand-100">
                <img
                  v-if="listing.images?.[0]?.url"
                  :src="listing.images[0].url"
                  :alt="`${listing.title} photograph`"
                  class="h-full w-full object-cover"
                  loading="lazy"
                />
                <ImageOff v-else :size="24" aria-hidden="true" />
              </span>

              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="text-lg font-bold text-ink">{{ listing.title }}</h2>
                  <StatusBadge :status="listing.status" :label="listing.status_label" />
                  <span
                    v-if="listing.status === 'approved' && listing.is_publicly_visible"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 ring-1 ring-inset ring-brand-100"
                  >
                    <BadgeCheck :size="12" aria-hidden="true" />
                    Live on marketplace
                  </span>
                </div>

                <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                  <p v-if="listing.category?.name" class="flex flex-wrap items-center gap-1.5">
                    <Tag :size="14" class="shrink-0 text-brand-600" aria-hidden="true" />
                    <span class="font-semibold text-brand-700">{{ listing.category.name }}</span>
                  </p>
                  <p class="flex items-start gap-1.5">
                    <UserRound :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                    <span>
                      {{ farmerName(listing) }}
                      <template v-if="listing.farmer_profile?.user?.email">
                        · {{ listing.farmer_profile.user.email }}
                      </template>
                      <template v-if="listing.farmer_profile?.verification_status">
                        · Farmer profile: {{ listing.farmer_profile.verification_status }}
                      </template>
                    </span>
                  </p>
                  <p class="flex items-start gap-1.5">
                    <Sprout :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                    <span>
                      {{ listing.farm?.farm_name || 'Farm not linked' }}
                      <template v-if="listing.farm?.farm_name"> · </template>
                      <MapPin :size="11" class="inline -mt-0.5" aria-hidden="true" />
                      {{ listingPlace(listing) }}
                    </span>
                  </p>
                  <p class="text-xs">
                    Submitted {{ formatDate(listing.created_at) }}
                    <template v-if="listing.status === 'approved' && listing.approved_at">
                      · Approved {{ formatDate(listing.approved_at) }}
                    </template>
                    <template v-if="listing.status === 'rejected' && listing.rejected_at">
                      · Rejected {{ formatDate(listing.rejected_at) }}
                    </template>
                  </p>
                </div>
              </div>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2.5 lg:flex-col xl:flex-row">
              <template v-if="listing.status === 'pending'">
                <Button
                  size="small"
                  :loading="actionId === listing.id"
                  :disabled="actionId === listing.id || rejecting"
                  @click="confirmApprove(listing)"
                >
                  <BadgeCheck v-if="actionId !== listing.id" :size="15" aria-hidden="true" />
                  Approve
                </Button>
                <Button
                  size="small"
                  severity="danger"
                  outlined
                  :disabled="actionId === listing.id || rejecting"
                  @click="openReject(listing)"
                >
                  <CircleX :size="15" aria-hidden="true" />
                  Reject
                </Button>
              </template>
              <template v-else-if="listing.status === 'approved'">
                <Button
                  size="small"
                  severity="danger"
                  outlined
                  :disabled="actionId === listing.id || rejecting"
                  @click="openReject(listing)"
                >
                  <CircleX :size="15" aria-hidden="true" />
                  Reject / take down
                </Button>
              </template>
              <template v-else>
                <Button
                  size="small"
                  :loading="actionId === listing.id"
                  :disabled="actionId === listing.id || rejecting"
                  @click="confirmApprove(listing)"
                >
                  <BadgeCheck v-if="actionId !== listing.id" :size="15" aria-hidden="true" />
                  Approve anyway
                </Button>
              </template>
            </div>
          </div>

          <!-- Rejection reason -->
          <div
            v-if="listing.status === 'rejected'"
            class="mx-5 mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-6 sm:mb-6"
          >
            <p class="font-semibold">Rejection reason shared with the farmer</p>
            <p class="mt-1 leading-relaxed">{{ listing.rejection_reason || 'No reason recorded.' }}</p>
            <p class="mt-1.5 text-xs text-red-700/90">
              The farmer can edit this listing to resubmit it for review.
            </p>
          </div>

          <!-- Visibility note -->
          <div
            v-if="visibilityNote(listing)"
            class="mx-5 mb-5 flex items-start gap-2.5 rounded-xl border border-harvest-200 bg-harvest-50 px-4 py-3 text-sm text-harvest-900 sm:mx-6 sm:mb-6"
            role="note"
          >
            <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
            <span>{{ visibilityNote(listing) }}</span>
          </div>

          <!-- Details -->
          <div class="grid gap-6 border-t border-brand-50 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <ShoppingBasket :size="16" class="text-brand-600" aria-hidden="true" />
                Listing details
              </h3>
              <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-muted">
                {{ listing.description }}
              </p>
              <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Price</dt>
                  <dd class="mt-0.5 text-sm font-bold text-ink">
                    {{ formatPrice(listing.price_per_unit) }}
                    <span class="text-xs font-semibold text-muted">/ {{ listing.unit }}</span>
                  </dd>
                </div>
                <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Available stock</dt>
                  <dd class="mt-0.5 text-sm font-bold text-ink">
                    {{ formatQuantity(listing.available_quantity) }} {{ listing.unit }}
                  </dd>
                </div>
                <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Unit</dt>
                  <dd class="mt-0.5 text-sm font-bold text-ink">{{ listing.unit_label }}</dd>
                </div>
              </dl>
            </div>

            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <Sprout :size="16" class="text-brand-600" aria-hidden="true" />
                Photographs
              </h3>
              <div v-if="(listing.images ?? []).length" class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-4">
                <a
                  v-for="image in listing.images"
                  :key="image.id"
                  :href="image.url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="relative aspect-square overflow-hidden rounded-xl border border-brand-100 bg-cream focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                  :aria-label="`Open ${image.original_name || listing.title + ' photograph'} in a new tab`"
                >
                  <img
                    :src="image.url"
                    :alt="image.original_name || `${listing.title} photograph`"
                    class="h-full w-full object-cover transition hover:scale-[1.03]"
                    loading="lazy"
                  />
                </a>
              </div>
              <p v-else class="mt-3 rounded-xl bg-cream px-3 py-2.5 text-sm text-muted ring-1 ring-inset ring-brand-100/70">
                No photographs uploaded for this listing.
              </p>

              <div v-if="listing.status === 'approved' && listing.is_publicly_visible" class="mt-4">
                <RouterLink
                  :to="{ name: 'produce-detail', params: { id: listing.id } }"
                  class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline-offset-2 transition hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                  View public listing
                </RouterLink>
              </div>
            </div>
          </div>
        </article>
      </div>

      <div class="surface-card overflow-hidden">
        <AppPagination :meta="meta" unit="produce listings" @change="changePage" />
      </div>
    </template>

    <!-- Reject dialog -->
    <Dialog
      v-model:visible="rejectDialogOpen"
      modal
      :draggable="false"
      :closable="!rejecting"
      header="Reject produce listing"
      :style="{ width: 'min(32rem, 94vw)' }"
    >
      <form id="reject-produce-form" class="space-y-4 py-1" novalidate @submit.prevent="submitReject">
        <p class="text-sm leading-relaxed text-muted">
          Tell the farmer why "<strong class="font-semibold text-ink">{{ rejectTargetTitle }}</strong>" was not
          approved. This reason is shown to the farmer on the listing and recorded in the activity log.
        </p>

        <div
          v-if="rejectGeneralError"
          class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ rejectGeneralError }}</span>
        </div>

        <div>
          <label for="reject-produce-reason" class="field-label">
            Reason for rejection <span class="text-red-600" aria-hidden="true">*</span>
          </label>
          <Textarea
            id="reject-produce-reason"
            v-model="rejectReason"
            rows="4"
            auto-resize
            maxlength="500"
            placeholder="e.g. Price per unit looks inconsistent with the listed unit. Please correct and resubmit."
            :invalid="Boolean(fieldError(rejectErrors, 'reason'))"
            :aria-invalid="Boolean(fieldError(rejectErrors, 'reason')) || undefined"
          />
          <div class="mt-1 flex items-start justify-between gap-3">
            <p v-if="fieldError(rejectErrors, 'reason')" class="field-error" role="alert">
              {{ fieldError(rejectErrors, 'reason') }}
            </p>
            <p v-else class="field-hint">At least 5 characters. The farmer will see this reason.</p>
            <span class="shrink-0 text-xs text-muted">{{ rejectReason.length }}/500</span>
          </div>
        </div>
      </form>

      <template #footer>
        <div class="flex justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="rejecting" @click="rejectDialogOpen = false">
            Cancel
          </Button>
          <Button type="submit" form="reject-produce-form" severity="danger" :loading="rejecting" :disabled="rejecting">
            {{ rejecting ? 'Rejecting…' : 'Reject listing' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
