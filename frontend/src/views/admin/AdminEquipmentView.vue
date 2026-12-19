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
  Tractor,
  Tag,
  UserRound,
  Wrench,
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
  approveEquipmentListing,
  listEquipmentListings,
  rejectEquipmentListing,
} from '@/services/admin.service'
import { listEquipmentCategories } from '@/services/equipment.service'
import { fieldError, getApiError } from '@/utils/errors'
import { formatDate, formatPrice, locationSummary } from '@/utils/format'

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
const rejectTargetTitle = computed(() => rejectTarget.value?.title ?? 'this equipment listing')

const emptyCopy = computed(() => {
  if (search.value || categoryId.value) {
    return {
      title: 'No equipment listings match your filters',
      description:
        'Try a different title, brand, model, category or owner name, or clear the filters to see every listing in this tab.',
    }
  }
  switch (status.value) {
    case 'approved':
      return {
        title: 'No approved equipment listings yet',
        description:
          'Equipment listings you approve will be listed here — including ones waiting on owner account status or availability.',
      }
    case 'rejected':
      return {
        title: 'No rejected equipment listings',
        description:
          'Listings you reject with a reason will be listed here until the equipment owner edits and resubmits them.',
      }
    default:
      return {
        title: 'No pending equipment listings',
        description: 'New and resubmitted equipment listings from equipment owners will appear here for review.',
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
    const { data } = await listEquipmentListings(params)
    listings.value = data.data ?? []
    meta.value = data.meta ?? null
    page.value = data.meta?.current_page ?? targetPage
    syncQuery()
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load equipment listings right now.').message
    listings.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

async function fetchCategories() {
  try {
    const { data } = await listEquipmentCategories()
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
  if (listing.equipment_owner_profile?.user?.is_active === false) {
    return "Approved, but hidden from the public equipment rental catalog until the owner's account is active."
  }
  if (listing.is_available === false) {
    return 'Approved, but hidden from the public equipment rental catalog because the equipment is marked unavailable for booking.'
  }
  if (listing.category?.is_active === false) {
    return 'Approved, but hidden from the public equipment rental catalog because its category is inactive.'
  }
  return 'Approved, but not yet visible on the public equipment rental catalog.'
}

function ownerName(listing) {
  return listing.equipment_owner_profile?.business_name || 'Equipment owner'
}

function ownerPerson(listing) {
  return listing.equipment_owner_profile?.user?.name || '—'
}

function listingPlace(listing) {
  return locationSummary(listing.location) || 'Location not specified'
}

function ownerPlace(listing) {
  return locationSummary(listing.equipment_owner_profile?.location) || 'Location not specified'
}

function makeModel(listing) {
  return [listing.brand, listing.model].filter(Boolean).join(' ')
}

function confirmApprove(listing) {
  const wasRejected = listing.status === 'rejected'
  confirm.require({
    header: wasRejected ? 'Approve rejected equipment listing' : 'Approve equipment listing',
    message: wasRejected
      ? `Approve "${listing.title}" anyway? It was previously rejected and will now go live on the equipment rental catalog if the owner's account is active, the equipment is available and its category is active.`
      : `Approve "${listing.title}"? It will go live on the equipment rental catalog if the owner's account is active, the equipment is available and its category is active.`,
    acceptProps: { label: wasRejected ? 'Approve anyway' : 'Approve listing' },
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
    accept: () => performApprove(listing),
  })
}

async function performApprove(listing) {
  actionId.value = listing.id
  try {
    const response = await approveEquipmentListing(listing.id)
    toast.add({
      severity: 'success',
      summary: 'Equipment listing approved',
      detail: response.data.message ?? 'The equipment listing is now approved.',
      life: 4500,
    })
    await fetchListings(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to approve this equipment listing right now.')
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
    const response = await rejectEquipmentListing(rejectTarget.value.id, reason)
    rejectDialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Equipment listing rejected',
      detail: response.data.message ?? 'The equipment listing was rejected and the owner can see your reason.',
      life: 4000,
    })
    await fetchListings(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to reject this equipment listing right now.')
    rejectErrors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      rejectGeneralError.value = apiError.message
    }
  } finally {
    rejecting.value = false
  }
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
        aria-label="Equipment listing status"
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
          input-id="equipment-admin-category"
          :model-value="categoryId"
          :options="categoryOptions"
          option-label="label"
          option-value="value"
          placeholder="All categories"
          show-clear
          filter
          filter-placeholder="Search categories"
          aria-label="Filter equipment listings by category"
          class="w-full sm:w-56"
          @update:model-value="setCategory($event)"
        />

        <form class="flex w-full gap-2 sm:w-auto" role="search" @submit.prevent="applySearch">
          <div class="relative w-full sm:w-64 xl:w-72">
            <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
            <InputText
              id="equipment-admin-search"
              v-model="searchInput"
              type="search"
              placeholder="Title, brand, category or owner"
              aria-label="Search equipment listings"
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
      {{ meta.total === 1 ? 'equipment listing' : 'equipment listings' }}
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
      <ErrorState title="We couldn't load equipment listings" :message="error" @retry="fetchListings(page)" />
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
          :aria-label="`Equipment listing: ${listing.title}`"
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
                    Live on equipment rental
                  </span>
                </div>

                <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                  <p v-if="listing.category?.name" class="flex flex-wrap items-center gap-1.5">
                    <Tag :size="14" class="shrink-0 text-brand-600" aria-hidden="true" />
                    <span class="font-semibold text-brand-700">{{ listing.category.name }}</span>
                    <span v-if="makeModel(listing)" class="text-xs">· {{ makeModel(listing) }}</span>
                  </p>
                  <p class="flex items-start gap-1.5">
                    <UserRound :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                    <span>
                      {{ ownerName(listing) }}
                      <template v-if="listing.equipment_owner_profile?.user?.name">
                        · {{ ownerPerson(listing) }}
                      </template>
                      <template v-if="listing.equipment_owner_profile?.user?.email">
                        · {{ listing.equipment_owner_profile.user.email }}
                      </template>
                    </span>
                  </p>
                  <p class="flex items-start gap-1.5">
                    <MapPin :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                    <span>{{ listingPlace(listing) }} · Owner based at {{ ownerPlace(listing) }}</span>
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
            <p class="font-semibold">Rejection reason shared with the equipment owner</p>
            <p class="mt-1 leading-relaxed">{{ listing.rejection_reason || 'No reason recorded.' }}</p>
            <p class="mt-1.5 text-xs text-red-700/90">
              The equipment owner can edit this listing to resubmit it for review.
            </p>
          </div>

          <!-- Visibility note -->
          <div
            v-if="visibilityNote(listing)"
            class="mx-5 mb-5 flex items-start gap-2.5 rounded-xl border border-harvest-100 bg-harvest-50 px-4 py-3 text-sm text-harvest-700 sm:mx-6 sm:mb-6"
            role="note"
          >
            <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
            <span>{{ visibilityNote(listing) }}</span>
          </div>

          <!-- Details -->
          <div class="grid gap-6 border-t border-brand-50 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <Tractor :size="16" class="text-brand-600" aria-hidden="true" />
                Equipment details
              </h3>
              <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-muted">
                {{ listing.description }}
              </p>
              <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Rent per day</dt>
                  <dd class="mt-0.5 text-sm font-bold text-ink">
                    {{ formatPrice(listing.price_per_day) }}
                    <span class="text-xs font-semibold text-muted">/ day</span>
                  </dd>
                </div>
                <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Availability</dt>
                  <dd class="mt-0.5 text-sm font-bold text-ink">
                    {{ listing.is_available ? 'Available for booking' : 'Paused by owner' }}
                  </dd>
                </div>
                <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Make / model</dt>
                  <dd class="mt-0.5 text-sm font-bold text-ink">{{ makeModel(listing) || 'Not specified' }}</dd>
                </div>
              </dl>

              <div class="mt-4 rounded-xl bg-cream px-4 py-3 text-sm ring-1 ring-inset ring-brand-100/70">
                <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                  <Wrench :size="12" aria-hidden="true" /> Equipment owner contact
                </p>
                <p class="mt-1 font-semibold text-ink">
                  {{ ownerName(listing) }}
                  <template v-if="listing.equipment_owner_profile?.contact_number">
                    · +91 {{ listing.equipment_owner_profile.contact_number }}
                  </template>
                </p>
                <p class="mt-0.5 text-xs text-muted">
                  {{ ownerPerson(listing) }}
                  <template v-if="listing.equipment_owner_profile?.user?.mobile_number">
                    · +91 {{ listing.equipment_owner_profile.user.mobile_number }}
                  </template>
                </p>
                <p v-if="listing.equipment_owner_profile?.description" class="mt-2 text-xs leading-relaxed text-muted">
                  {{ listing.equipment_owner_profile.description }}
                </p>
              </div>
            </div>

            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <Tractor :size="16" class="text-brand-600" aria-hidden="true" />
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
                No photographs uploaded for this equipment listing.
              </p>

              <div v-if="listing.status === 'approved' && listing.is_publicly_visible" class="mt-4">
                <RouterLink
                  :to="{ name: 'equipment-detail', params: { id: listing.id } }"
                  class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline-offset-2 transition hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                  View public equipment listing
                </RouterLink>
              </div>
            </div>
          </div>
        </article>
      </div>

      <div class="surface-card overflow-hidden">
        <AppPagination :meta="meta" unit="equipment listings" @change="changePage" />
      </div>
    </template>

    <!-- Reject dialog -->
    <Dialog
      v-model:visible="rejectDialogOpen"
      modal
      :draggable="false"
      :closable="!rejecting"
      header="Reject equipment listing"
      :style="{ width: 'min(32rem, 94vw)' }"
    >
      <form id="reject-equipment-form" class="space-y-4 py-1" novalidate @submit.prevent="submitReject">
        <p class="text-sm leading-relaxed text-muted">
          Tell the equipment owner why "<strong class="font-semibold text-ink">{{ rejectTargetTitle }}</strong>"
          was not approved. This reason is shown to the owner on their listing and recorded in the activity log.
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
          <label for="reject-equipment-reason" class="field-label">
            Reason for rejection <span class="text-red-600" aria-hidden="true">*</span>
          </label>
          <Textarea
            id="reject-equipment-reason"
            v-model="rejectReason"
            rows="4"
            auto-resize
            maxlength="500"
            placeholder="e.g. The rental price and photos don't match this model. Please correct the details and resubmit."
            :invalid="Boolean(fieldError(rejectErrors, 'reason'))"
            :aria-invalid="Boolean(fieldError(rejectErrors, 'reason')) || undefined"
          />
          <div class="mt-1 flex items-start justify-between gap-3">
            <p v-if="fieldError(rejectErrors, 'reason')" class="field-error" role="alert">
              {{ fieldError(rejectErrors, 'reason') }}
            </p>
            <p v-else class="field-hint">At least 5 characters. The equipment owner will see this reason.</p>
            <span class="shrink-0 text-xs text-muted">{{ rejectReason.length }}/500</span>
          </div>
        </div>
      </form>

      <template #footer>
        <div class="flex justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="rejecting" @click="rejectDialogOpen = false">
            Cancel
          </Button>
          <Button type="submit" form="reject-equipment-form" severity="danger" :loading="rejecting" :disabled="rejecting">
            {{ rejecting ? 'Rejecting…' : 'Reject listing' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
