<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import {
  Activity,
  BadgeCheck,
  CalendarDays,
  CircleX,
  Handshake,
  KeyRound,
  Pencil,
  Search,
  ShieldCheck,
  ShoppingBasket,
  Sprout,
  Tractor,
  Trash2,
  UserCheck,
  UserX,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { listActivityLogs } from '@/services/admin.service'
import { ACTION_LABELS, ACTIVITY_ACTIONS } from '@/utils/constants'
import { getApiError } from '@/utils/errors'
import { formatDateTime } from '@/utils/format'

const PER_PAGE = 15

const ACTION_META = {
  'admin.login': { icon: ShieldCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'farmer.registered': { icon: Sprout, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'buyer.registered': { icon: Handshake, tone: 'bg-harvest-50 text-harvest-700 ring-harvest-100' },
  'admin.farmer_approved': { icon: BadgeCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'admin.farmer_rejected': { icon: CircleX, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'admin.user_activated': { icon: UserCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'admin.user_deactivated': { icon: UserX, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'farm.created': { icon: Sprout, tone: 'bg-harvest-50 text-harvest-700 ring-harvest-100' },
  'farm.updated': { icon: Pencil, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'farm.deleted': { icon: Trash2, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'produce.created': { icon: ShoppingBasket, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'produce.updated': { icon: Pencil, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'produce.resubmitted': { icon: ShoppingBasket, tone: 'bg-harvest-50 text-harvest-700 ring-harvest-100' },
  'produce.deleted': { icon: Trash2, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'admin.produce_approved': { icon: BadgeCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'admin.produce_rejected': { icon: CircleX, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'equipment_owner.registered': { icon: Tractor, tone: 'bg-harvest-50 text-harvest-700 ring-harvest-100' },
  'equipment.created': { icon: Tractor, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'equipment.updated': { icon: Pencil, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'equipment.resubmitted': { icon: Tractor, tone: 'bg-harvest-50 text-harvest-700 ring-harvest-100' },
  'equipment.deleted': { icon: Trash2, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'rental.requested': { icon: CalendarDays, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'rental.approved': { icon: BadgeCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'rental.rejected': { icon: CircleX, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'rental.completed': { icon: ShieldCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'rental.cancelled': { icon: CircleX, tone: 'bg-sand text-muted ring-brand-200/70' },
  'admin.equipment_approved': { icon: BadgeCheck, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
  'admin.equipment_rejected': { icon: CircleX, tone: 'bg-red-50 text-red-700 ring-red-100' },
  'auth.password_reset': { icon: KeyRound, tone: 'bg-brand-50 text-brand-700 ring-brand-100' },
}

const fallbackMeta = { icon: Activity, tone: 'bg-sand text-muted ring-brand-200/70' }

const searchInput = ref('')
const filters = reactive({ search: '', action: null })

const logs = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')

const actionOptions = computed(() =>
  ACTIVITY_ACTIONS.map((item) => ({ label: item.label, value: item.value })),
)

const hasActiveFilters = computed(() => Boolean(filters.search || filters.action))

function metaFor(action) {
  return ACTION_META[action] ?? fallbackMeta
}

function actionLabel(action) {
  return ACTION_LABELS[action] ?? action
}

async function fetchLogs(targetPage = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page: targetPage, per_page: PER_PAGE }
    if (filters.search) params.search = filters.search
    if (filters.action) params.action = filters.action
    const { data } = await listActivityLogs(params)
    logs.value = data.data ?? []
    meta.value = data.meta ?? null
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load activity logs right now. Please try again.').message
    logs.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

function applySearch() {
  filters.search = searchInput.value.trim()
  fetchLogs(1)
}

function onActionChange(value) {
  filters.action = value ?? null
  fetchLogs(1)
}

function clearFilters() {
  searchInput.value = ''
  filters.search = ''
  filters.action = null
  fetchLogs(1)
}

function changePage(nextPage) {
  fetchLogs(nextPage)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

onMounted(() => fetchLogs(1))
</script>

<template>
  <div class="space-y-5">
    <p class="text-sm leading-relaxed text-muted">
      A chronological trail of important actions — sign-ins, registrations, approvals and account changes —
      newest first.
    </p>

    <!-- Filters -->
    <form class="surface-card p-4 sm:p-5" @submit.prevent="applySearch">
      <div class="grid gap-3 md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_auto] md:items-end">
        <div>
          <label for="logs-search" class="field-label">Search</label>
          <div class="relative">
            <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
            <InputText
              id="logs-search"
              v-model="searchInput"
              type="search"
              placeholder="Description, action, user name or email"
              class="pl-9"
            />
          </div>
        </div>

        <div>
          <label for="logs-action" class="field-label">Action</label>
          <Select
            input-id="logs-action"
            :model-value="filters.action"
            :options="actionOptions"
            option-label="label"
            option-value="value"
            placeholder="All actions"
            show-clear
            filter
            filter-placeholder="Search actions"
            @update:model-value="onActionChange"
          />
        </div>

        <div class="flex gap-2">
          <Button type="submit" class="flex-1 md:flex-none">
            <Search :size="15" aria-hidden="true" />
            Search
          </Button>
          <Button
            v-if="hasActiveFilters"
            type="button"
            severity="secondary"
            text
            aria-label="Clear filters"
            @click="clearFilters"
          >
            <X :size="16" aria-hidden="true" />
            <span class="hidden sm:inline">Clear</span>
          </Button>
        </div>
      </div>
    </form>

    <!-- Loading -->
    <div v-if="loading" class="surface-card p-5" role="status" aria-live="polite">
      <div class="space-y-5">
        <div v-for="n in 5" :key="n" class="flex items-start gap-4">
          <Skeleton shape="circle" size="2.5rem" />
          <div class="flex-1 space-y-2">
            <Skeleton width="60%" height="0.9rem" />
            <Skeleton width="40%" height="0.75rem" />
          </div>
        </div>
      </div>
      <p class="sr-only">Loading activity logs…</p>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load activity logs" :message="error" @retry="fetchLogs(meta?.current_page ?? 1)" />
    </div>

    <!-- Empty -->
    <div v-else-if="logs.length === 0" class="surface-card">
      <EmptyState
        :icon="Activity"
        :title="hasActiveFilters ? 'No activity matches your filters' : 'No activity recorded yet'"
        :description="
          hasActiveFilters
            ? 'Try a different search term or action — or clear the filters to see the full trail.'
            : 'Actions like sign-ins, registrations and approvals will appear here as they happen.'
        "
      >
        <Button v-if="hasActiveFilters" severity="secondary" outlined @click="clearFilters">
          <X :size="15" aria-hidden="true" />
          Clear filters
        </Button>
      </EmptyState>
    </div>

    <!-- Log list -->
    <div v-else class="surface-card overflow-hidden">
      <ul class="divide-y divide-brand-50">
        <li v-for="log in logs" :key="log.id" class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-start sm:gap-4 sm:px-6">
          <span
            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
            :class="metaFor(log.action).tone"
            aria-hidden="true"
          >
            <component :is="metaFor(log.action).icon" :size="18" />
          </span>

          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold leading-relaxed text-ink">{{ log.description }}</p>
            <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
              <span class="font-semibold text-brand-800">
                {{ log.user ? log.user.name : 'System' }}
              </span>
              <span v-if="log.user?.email" class="break-all">{{ log.user.email }}</span>
              <span class="inline-flex items-center gap-1">
                <span class="h-1 w-1 rounded-full bg-muted" aria-hidden="true"></span>
                {{ formatDateTime(log.created_at) }}
              </span>
              <span v-if="log.ip_address">IP {{ log.ip_address }}</span>
              <span v-if="log.subject_type && log.subject_id">
                {{ log.subject_type }} #{{ log.subject_id }}
              </span>
            </p>
          </div>

          <span
            class="w-fit shrink-0 rounded-full bg-cream px-2.5 py-0.5 text-[11px] font-semibold text-brand-800 ring-1 ring-inset ring-brand-100"
          >
            {{ actionLabel(log.action) }}
          </span>
        </li>
      </ul>

      <AppPagination :meta="meta" unit="log entries" @change="changePage" />
    </div>
  </div>
</template>
