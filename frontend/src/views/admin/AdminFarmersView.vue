<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  BadgeCheck,
  CircleAlert,
  CircleCheck,
  CircleX,
  ClipboardCheck,
  Droplets,
  Hourglass,
  Mail,
  MapPin,
  Phone,
  Search,
  Sprout,
  Wheat,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { approveFarmer, listFarmers as listFarmerApplications, rejectFarmer } from '@/services/admin.service'
import { fieldError, getApiError } from '@/utils/errors'
import { formatArea, formatDate, initials, locationSummary, pluralize } from '@/utils/format'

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

const status = ref(STATUS_VALUES.includes(String(route.query.status)) ? String(route.query.status) : 'pending')
const searchInput = ref(String(route.query.search ?? ''))
const search = ref(String(route.query.search ?? '').trim())
const page = ref(Number(route.query.page) > 0 ? Number(route.query.page) : 1)

const farmers = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const actionId = ref(null)

const rejectDialogOpen = ref(false)
const rejectTarget = ref(null)
const rejectReason = ref('')
const rejectErrors = ref({})
const rejectGeneralError = ref('')
const rejecting = ref(false)

const emptyCopy = computed(() => {
  if (search.value) {
    return {
      title: 'No registrations match your search',
      description: 'Try a different name, email, mobile number or farm name, or clear the search to see all registrations in this tab.',
    }
  }
  switch (status.value) {
    case 'approved':
      return {
        title: 'No approved farmers yet',
        description: 'Approved farmer registrations will be listed here.',
      }
    case 'rejected':
      return {
        title: 'No rejected registrations',
        description: 'Registrations you reject with a reason will be listed here.',
      }
    default:
      return {
        title: 'No pending registrations',
        description: 'New farmer applications will appear here for review as soon as they register.',
      }
  }
})

function syncQuery() {
  const query = { status: status.value }
  if (search.value) query.search = search.value
  if (page.value > 1) query.page = String(page.value)
  router.replace({ query }).catch(() => {})
}

async function fetchFarmers(targetPage = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { status: status.value, page: targetPage, per_page: PER_PAGE }
    if (search.value) params.search = search.value
    const { data } = await listFarmerApplications(params)
    farmers.value = data.data ?? []
    meta.value = data.meta ?? null
    page.value = data.meta?.current_page ?? targetPage
    syncQuery()
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load farmer registrations right now.').message
    farmers.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

function setStatus(next) {
  if (next === status.value) return
  status.value = next
  fetchFarmers(1)
}

function applySearch() {
  search.value = searchInput.value.trim()
  fetchFarmers(1)
}

function clearSearch() {
  searchInput.value = ''
  search.value = ''
  fetchFarmers(1)
}

function changePage(nextPage) {
  fetchFarmers(nextPage)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function confirmApprove(farmer) {
  const name = farmer.user?.name ?? 'this farmer'
  confirm.require({
    header: 'Approve farmer registration',
    message: `Approve ${name}? Their profile and farms will be published in the verified public directory.`,
    acceptProps: { label: 'Approve farmer' },
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
    accept: () => performApprove(farmer),
  })
}

async function performApprove(farmer) {
  actionId.value = farmer.id
  try {
    const response = await approveFarmer(farmer.id)
    toast.add({
      severity: 'success',
      summary: 'Farmer approved',
      detail: response.data.message ?? 'The farmer is now verified.',
      life: 3500,
    })
    await fetchFarmers(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to approve this registration right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not approve farmer',
      detail: fieldError(apiError.errors, 'verification_status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404) await fetchFarmers(page.value)
  } finally {
    actionId.value = null
  }
}

function openReject(farmer) {
  rejectTarget.value = farmer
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
    const response = await rejectFarmer(rejectTarget.value.id, reason)
    rejectDialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Registration rejected',
      detail: response.data.message ?? 'The farmer registration was rejected.',
      life: 3500,
    })
    await fetchFarmers(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to reject this registration right now.')
    rejectErrors.value = apiError.errors
    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      rejectGeneralError.value = apiError.message
    }
  } finally {
    rejecting.value = false
  }
}

const rejectTargetName = computed(() => rejectTarget.value?.user?.name ?? 'this farmer')

onMounted(() => fetchFarmers(page.value))
</script>

<template>
  <div class="space-y-5">
    <!-- Tabs and search -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <div
        class="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-2xl border border-brand-100 bg-white p-1.5 shadow-soft"
        role="tablist"
        aria-label="Registration status"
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

      <form class="flex w-full gap-2 lg:w-auto" role="search" @submit.prevent="applySearch">
        <div class="relative w-full lg:w-72">
          <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
          <InputText
            id="farmer-admin-search"
            v-model="searchInput"
            type="search"
            placeholder="Name, email, mobile or farm"
            aria-label="Search farmer registrations"
            class="pl-9"
          />
        </div>
        <Button type="submit" class="shrink-0">
          <Search :size="15" aria-hidden="true" />
          <span class="hidden sm:inline">Search</span>
        </Button>
        <Button
          v-if="search"
          type="button"
          severity="secondary"
          text
          aria-label="Clear search"
          class="shrink-0"
          @click="clearSearch"
        >
          <X :size="16" aria-hidden="true" />
        </Button>
      </form>
    </div>

    <p v-if="!loading && !error && meta?.total" class="text-sm font-medium text-muted" aria-live="polite">
      Showing <span class="font-bold text-ink">{{ meta.from }}–{{ meta.to }}</span> of
      <span class="font-bold text-ink">{{ meta.total }}</span>
      {{ meta.total === 1 ? 'registration' : 'registrations' }}
    </p>

    <!-- Loading -->
    <div v-if="loading" class="space-y-4">
      <div v-for="n in 2" :key="n" class="surface-card p-5 sm:p-6">
        <div class="flex items-start gap-4">
          <Skeleton shape="circle" size="3.5rem" />
          <div class="flex-1 space-y-2">
            <Skeleton width="12rem" height="1.1rem" />
            <Skeleton width="18rem" height="0.85rem" />
            <Skeleton width="14rem" height="0.85rem" />
          </div>
        </div>
        <div class="mt-5 grid gap-4 border-t border-brand-50 pt-5 sm:grid-cols-2">
          <Skeleton width="100%" height="5rem" />
          <Skeleton width="100%" height="5rem" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load farmer registrations" :message="error" @retry="fetchFarmers(page)" />
    </div>

    <!-- Empty -->
    <div v-else-if="farmers.length === 0" class="surface-card">
      <EmptyState :icon="ClipboardCheck" :title="emptyCopy.title" :description="emptyCopy.description">
        <Button v-if="search" severity="secondary" outlined @click="clearSearch">
          <X :size="15" aria-hidden="true" />
          Clear search
        </Button>
      </EmptyState>
    </div>

    <!-- Applications -->
    <template v-else>
      <div class="space-y-4">
        <article
          v-for="farmer in farmers"
          :key="farmer.id"
          class="surface-card overflow-hidden"
          :aria-label="`Registration from ${farmer.user?.name}`"
        >
          <!-- Header -->
          <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex min-w-0 items-start gap-4">
              <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-harvest-100 text-base font-extrabold text-harvest-700 ring-1 ring-inset ring-harvest-400/30">
                <img
                  v-if="farmer.user?.avatar_url"
                  :src="farmer.user.avatar_url"
                  :alt="farmer.user?.name"
                  class="h-full w-full object-cover"
                />
                <template v-else>{{ initials(farmer.user?.name) }}</template>
              </span>

              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="text-lg font-bold text-ink">{{ farmer.user?.name }}</h2>
                  <StatusBadge :status="farmer.verification_status" :label="farmer.verification_status_label" />
                </div>

                <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                  <p class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span class="inline-flex items-center gap-1.5 break-all">
                      <Mail :size="14" class="shrink-0" aria-hidden="true" />
                      {{ farmer.user?.email }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                      <Phone :size="14" class="shrink-0" aria-hidden="true" />
                      +91 {{ farmer.user?.mobile_number }}
                    </span>
                  </p>
                  <p class="flex items-start gap-1.5">
                    <MapPin :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                    <span>
                      {{ locationSummary(farmer.location) || 'Location not specified' }}<template v-if="farmer.location?.state">, {{ farmer.location.state }}</template>
                    </span>
                  </p>
                  <p class="text-xs">
                    Submitted {{ formatDate(farmer.created_at) }}
                    <template v-if="farmer.verification_status === 'approved' && farmer.verified_at">
                      · Verified {{ formatDate(farmer.verified_at) }}
                    </template>
                  </p>
                </div>
              </div>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2.5 lg:flex-col xl:flex-row">
              <template v-if="farmer.verification_status === 'pending'">
                <Button
                  size="small"
                  :loading="actionId === farmer.id"
                  :disabled="actionId === farmer.id || rejecting"
                  @click="confirmApprove(farmer)"
                >
                  <BadgeCheck v-if="actionId !== farmer.id" :size="15" aria-hidden="true" />
                  Approve
                </Button>
                <Button
                  size="small"
                  severity="danger"
                  outlined
                  :disabled="actionId === farmer.id || rejecting"
                  @click="openReject(farmer)"
                >
                  <CircleX :size="15" aria-hidden="true" />
                  Reject
                </Button>
              </template>
              <template v-else-if="farmer.verification_status === 'rejected'">
                <Button
                  size="small"
                  :loading="actionId === farmer.id"
                  :disabled="actionId === farmer.id || rejecting"
                  @click="confirmApprove(farmer)"
                >
                  <BadgeCheck v-if="actionId !== farmer.id" :size="15" aria-hidden="true" />
                  Approve anyway
                </Button>
              </template>
              <span
                v-else
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700"
              >
                <CircleCheck :size="15" aria-hidden="true" />
                Published in the public directory
              </span>
            </div>
          </div>

          <!-- Rejection reason -->
          <div
            v-if="farmer.verification_status === 'rejected'"
            class="mx-5 mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-6 sm:mb-6"
          >
            <p class="font-semibold">Rejection reason shared with the farmer</p>
            <p class="mt-1 leading-relaxed">{{ farmer.rejection_reason || 'No reason recorded.' }}</p>
          </div>

          <!-- Details -->
          <div class="grid gap-6 border-t border-brand-50 p-5 sm:p-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <Wheat :size="16" class="text-brand-600" aria-hidden="true" />
                Farming details
              </h3>
              <dl class="mt-3 space-y-3 text-sm">
                <div class="flex flex-wrap items-baseline gap-x-2">
                  <dt class="text-muted">Farming type:</dt>
                  <dd class="font-semibold text-ink">{{ farmer.farming_type_label || 'Not specified' }}</dd>
                </div>
                <div>
                  <dt class="text-muted">Primary crops:</dt>
                  <dd class="mt-1.5 flex flex-wrap gap-1.5">
                    <span
                      v-for="crop in farmer.primary_crops ?? []"
                      :key="crop"
                      class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800 ring-1 ring-inset ring-brand-100"
                    >
                      {{ crop }}
                    </span>
                    <span v-if="!(farmer.primary_crops ?? []).length" class="text-muted">Not listed</span>
                  </dd>
                </div>
                <div v-if="farmer.address">
                  <dt class="text-muted">Address:</dt>
                  <dd class="mt-1 whitespace-pre-line leading-relaxed text-ink">{{ farmer.address }}</dd>
                </div>
              </dl>
            </div>

            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <Sprout :size="16" class="text-brand-600" aria-hidden="true" />
                Farms ({{ (farmer.farms ?? []).length }})
              </h3>
              <div v-if="(farmer.farms ?? []).length" class="mt-3 space-y-3">
                <div
                  v-for="farm in farmer.farms"
                  :key="farm.id"
                  class="flex items-start gap-3 rounded-xl bg-cream p-3 ring-1 ring-inset ring-brand-100/70"
                >
                  <span class="h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-brand-100 text-brand-700">
                    <img
                      v-if="farm.images?.[0]?.url"
                      :src="farm.images[0].url"
                      :alt="`${farm.farm_name} photograph`"
                      class="h-full w-full object-cover"
                      loading="lazy"
                    />
                    <span v-else class="grid h-full w-full place-items-center">
                      <Sprout :size="20" aria-hidden="true" />
                    </span>
                  </span>
                  <div class="min-w-0 flex-1 text-sm">
                    <p class="flex flex-wrap items-center gap-2 font-bold text-ink">
                      {{ farm.farm_name }}
                      <span
                        v-if="farm.is_primary"
                        class="rounded-full bg-harvest-500 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white"
                      >
                        Primary
                      </span>
                    </p>
                    <p class="mt-0.5 text-xs text-muted">
                      {{ formatArea(farm.total_land_area, farm.land_unit_label) }}
                      <template v-if="farm.irrigation_type_label">
                        · <Droplets :size="11" class="inline -mt-0.5" aria-hidden="true" />
                        {{ farm.irrigation_type_label }}
                      </template>
                    </p>
                    <p class="mt-0.5 text-xs text-muted">{{ locationSummary(farm.location) }}</p>
                  </div>
                </div>
              </div>
              <p v-else class="mt-3 rounded-xl bg-cream px-3 py-2.5 text-sm text-muted ring-1 ring-inset ring-brand-100/70">
                No farms listed for this registration yet.
              </p>
            </div>
          </div>
        </article>
      </div>

      <div class="surface-card overflow-hidden">
        <AppPagination :meta="meta" unit="registrations" @change="changePage" />
      </div>
    </template>

    <!-- Reject dialog -->
    <Dialog
      v-model:visible="rejectDialogOpen"
      modal
      :draggable="false"
      :closable="!rejecting"
      header="Reject farmer registration"
      :style="{ width: 'min(32rem, 94vw)' }"
    >
      <form id="reject-farmer-form" class="space-y-4 py-1" novalidate @submit.prevent="submitReject">
        <p class="text-sm leading-relaxed text-muted">
          Tell {{ rejectTargetName }} why their registration wasn't approved. This reason is shared with the
          farmer and recorded in the activity log.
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
          <label for="reject-reason" class="field-label">
            Reason for rejection <span class="text-red-600" aria-hidden="true">*</span>
          </label>
          <Textarea
            id="reject-reason"
            v-model="rejectReason"
            rows="4"
            auto-resize
            maxlength="500"
            placeholder="e.g. Farm details could not be verified. Please contact the admin office with land records."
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
          <Button type="submit" form="reject-farmer-form" severity="danger" :loading="rejecting" :disabled="rejecting">
            {{ rejecting ? 'Rejecting…' : 'Reject registration' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
