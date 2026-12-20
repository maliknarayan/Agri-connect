<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  CircleCheck,
  CircleX,
  ClipboardCheck,
  Handshake,
  Hourglass,
  Package,
  ShoppingBasket,
  Sprout,
  Tractor,
  Users,
  Wheat,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import ErrorState from '@/components/common/ErrorState.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import MonthlyRegistrationsChart from '@/components/charts/MonthlyRegistrationsChart.vue'
import RoleDistributionChart from '@/components/charts/RoleDistributionChart.vue'
import { getDashboard } from '@/services/admin.service'
import { getApiError } from '@/utils/errors'
import { formatDate, formatPrice, initials } from '@/utils/format'

const data = ref(null)
const loading = ref(true)
const error = ref('')

const stats = computed(() => data.value?.stats ?? {})
const monthly = computed(() => data.value?.monthly_registrations ?? [])
const recent = computed(() => data.value?.recent_registrations ?? [])

const roleDistribution = computed(() => {
  const s = stats.value
  const items = [
    { label: 'Farmers', value: s.total_farmers ?? 0, color: '#2c6e48' },
    { label: 'Buyers', value: s.total_buyers ?? 0, color: '#d98e2b' },
    { label: 'Equipment owners', value: s.total_equipment_owners ?? 0, color: '#66a87a' },
  ]
  const other = Math.max(0, (s.total_users ?? 0) - (s.total_farmers ?? 0) - (s.total_buyers ?? 0) - (s.total_equipment_owners ?? 0))
  if (other > 0) items.push({ label: 'Admins / other', value: other, color: '#b3a892' })
  return items
})

const totalUsers = computed(() => stats.value.total_users ?? 0)

async function fetchDashboard() {
  loading.value = true
  error.value = ''
  try {
    const response = await getDashboard()
    data.value = response.data.data
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load the admin dashboard right now.').message
    data.value = null
  } finally {
    loading.value = false
  }
}

onMounted(fetchDashboard)
</script>

<template>
  <div class="space-y-6">
    <div v-if="loading" class="space-y-6">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="n in 4" :key="n" class="surface-card p-5">
          <Skeleton width="50%" height="0.8rem" />
          <Skeleton width="35%" height="2rem" class="mt-4" />
          <Skeleton width="80%" height="0.8rem" class="mt-3" />
        </div>
      </div>
      <div class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
        <div class="surface-card p-6"><Skeleton width="40%" height="1.1rem" /><Skeleton width="100%" height="15rem" class="mt-5" /></div>
        <div class="surface-card p-6"><Skeleton width="50%" height="1.1rem" /><Skeleton width="100%" height="15rem" class="mt-5" /></div>
      </div>
      <div class="surface-card p-6"><Skeleton width="30%" height="1.1rem" /><Skeleton width="100%" height="9rem" class="mt-4" /></div>
    </div>

    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load the admin dashboard" :message="error" @retry="fetchDashboard" />
    </div>

    <template v-else>
      <!-- Primary stats -->
      <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Platform statistics">
        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Total users</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
              <Users :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ stats.total_users }}</p>
          <p class="mt-1 text-sm text-muted">
            <span class="font-semibold text-brand-700">{{ stats.active_users }} active</span> ·
            {{ stats.inactive_users }} inactive
          </p>
        </article>

        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Farmers</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
              <Sprout :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ stats.total_farmers }}</p>
          <p class="mt-1 text-sm text-muted">
            <span class="font-semibold text-brand-700">{{ stats.approved_farmers }} verified</span> ·
            <span :class="stats.pending_farmers > 0 ? 'font-semibold text-harvest-700' : ''">
              {{ stats.pending_farmers }} pending
            </span>
          </p>
        </article>

        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Buyers</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
              <Handshake :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ stats.total_buyers }}</p>
          <p class="mt-1 text-sm text-muted">Registered buyer accounts</p>
        </article>

        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Equipment owners</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
              <Tractor :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ stats.total_equipment_owners }}</p>
          <p class="mt-1 text-sm text-muted">Registered equipment owner accounts</p>
        </article>
      </section>

      <!-- Charts -->
      <section class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
        <article class="surface-card p-5 sm:p-6">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
              <h2 class="text-base font-bold text-ink">New registrations</h2>
              <p class="mt-0.5 text-sm text-muted">Accounts created over the last six months</p>
            </div>
          </div>
          <div class="mt-5">
            <MonthlyRegistrationsChart :items="monthly" />
          </div>
        </article>

        <article class="surface-card p-5 sm:p-6">
          <div>
            <h2 class="text-base font-bold text-ink">Users by role</h2>
            <p class="mt-0.5 text-sm text-muted">Distribution across {{ totalUsers }} accounts</p>
          </div>
          <div class="mt-5">
            <RoleDistributionChart v-if="totalUsers > 0" :items="roleDistribution" />
            <EmptyState v-else :icon="Users" title="No accounts yet" description="Role distribution appears once users register." />
          </div>
        </article>
      </section>

      <!-- Produce moderation -->
      <section class="surface-card p-5 sm:p-6" aria-labelledby="produce-moderation-heading">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="flex items-start gap-3">
            <span
              class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
              :class="
                stats.pending_produce_listings > 0
                  ? 'bg-harvest-50 text-harvest-700 ring-harvest-100'
                  : 'bg-brand-50 text-brand-700 ring-brand-100'
              "
            >
              <ShoppingBasket :size="21" aria-hidden="true" />
            </span>
            <div>
              <h2 id="produce-moderation-heading" class="text-base font-bold text-ink">Produce listing moderation</h2>
              <p class="mt-0.5 text-sm text-muted">
                <template v-if="stats.pending_produce_listings > 0">
                  {{ stats.pending_produce_listings }} listing{{ stats.pending_produce_listings === 1 ? '' : 's' }}
                  waiting for review before going live on the marketplace.
                </template>
                <template v-else>No produce listings are waiting for review right now.</template>
              </p>
            </div>
          </div>

          <Button
            v-if="stats.pending_produce_listings > 0"
            as="router-link"
            :to="{ name: 'admin-produce', query: { status: 'pending' } }"
          >
            Review pending listings
            <ArrowRight :size="16" aria-hidden="true" />
          </Button>
          <Button
            v-else
            as="router-link"
            :to="{ name: 'admin-produce', query: { status: 'pending' } }"
            severity="secondary"
            outlined
          >
            Open produce moderation
            <ArrowRight :size="16" aria-hidden="true" />
          </Button>
        </div>

        <dl class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <div class="rounded-xl bg-harvest-50 px-3.5 py-3 ring-1 ring-inset ring-harvest-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-harvest-700">
              <Hourglass :size="12" aria-hidden="true" /> Pending
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.pending_produce_listings ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-brand-50 px-3.5 py-3 ring-1 ring-inset ring-brand-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-brand-700">
              <CircleCheck :size="12" aria-hidden="true" /> Approved
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.approved_produce_listings ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-red-50 px-3.5 py-3 ring-1 ring-inset ring-red-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-red-700">
              <CircleX :size="12" aria-hidden="true" /> Rejected
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.rejected_produce_listings ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-cream px-3.5 py-3 ring-1 ring-inset ring-brand-100/70">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-muted">
              <ShoppingBasket :size="12" aria-hidden="true" /> Total listings
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.total_produce_listings ?? 0 }}</dd>
          </div>
        </dl>
      </section>

      <!-- Equipment moderation -->
      <section class="surface-card p-5 sm:p-6" aria-labelledby="equipment-moderation-heading">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="flex items-start gap-3">
            <span
              class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
              :class="
                (stats.pending_equipment_listings ?? 0) > 0
                  ? 'bg-harvest-50 text-harvest-700 ring-harvest-100'
                  : 'bg-brand-50 text-brand-700 ring-brand-100'
              "
            >
              <Tractor :size="21" aria-hidden="true" />
            </span>
            <div>
              <h2 id="equipment-moderation-heading" class="text-base font-bold text-ink">Equipment listing moderation</h2>
              <p class="mt-0.5 text-sm text-muted">
                <template v-if="(stats.pending_equipment_listings ?? 0) > 0">
                  {{ stats.pending_equipment_listings }} listing{{ stats.pending_equipment_listings === 1 ? '' : 's' }}
                  waiting for review before going live on the equipment rental catalog.
                </template>
                <template v-else>No equipment listings are waiting for review right now.</template>
              </p>
            </div>
          </div>

          <Button
            v-if="(stats.pending_equipment_listings ?? 0) > 0"
            as="router-link"
            :to="{ name: 'admin-equipment', query: { status: 'pending' } }"
          >
            Review pending equipment
            <ArrowRight :size="16" aria-hidden="true" />
          </Button>
          <Button
            v-else
            as="router-link"
            :to="{ name: 'admin-equipment', query: { status: 'pending' } }"
            severity="secondary"
            outlined
          >
            Open equipment moderation
            <ArrowRight :size="16" aria-hidden="true" />
          </Button>
        </div>

        <dl class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <div class="rounded-xl bg-harvest-50 px-3.5 py-3 ring-1 ring-inset ring-harvest-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-harvest-700">
              <Hourglass :size="12" aria-hidden="true" /> Pending
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.pending_equipment_listings ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-brand-50 px-3.5 py-3 ring-1 ring-inset ring-brand-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-brand-700">
              <CircleCheck :size="12" aria-hidden="true" /> Approved
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.approved_equipment_listings ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-red-50 px-3.5 py-3 ring-1 ring-inset ring-red-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-red-700">
              <CircleX :size="12" aria-hidden="true" /> Rejected
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.rejected_equipment_listings ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-cream px-3.5 py-3 ring-1 ring-inset ring-brand-100/70">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-muted">
              <Tractor :size="12" aria-hidden="true" /> Total equipment
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.total_equipment_listings ?? 0 }}</dd>
          </div>
        </dl>
      </section>

      <!-- Produce orders -->
      <section class="surface-card p-5 sm:p-6" aria-labelledby="orders-oversight-heading">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="flex items-start gap-3">
            <span
              class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
              :class="
                (stats.pending_orders ?? 0) > 0
                  ? 'bg-harvest-50 text-harvest-700 ring-harvest-100'
                  : 'bg-brand-50 text-brand-700 ring-brand-100'
              "
            >
              <Package :size="21" aria-hidden="true" />
            </span>
            <div>
              <h2 id="orders-oversight-heading" class="text-base font-bold text-ink">Produce orders oversight</h2>
              <p class="mt-0.5 text-sm text-muted">
                <template v-if="(stats.pending_orders ?? 0) > 0">
                  {{ stats.pending_orders }} order{{ stats.pending_orders === 1 ? '' : 's' }} awaiting farmer
                  confirmation. Deliveries are settled offline between buyer and farmer.
                </template>
                <template v-else>
                  No orders are waiting for farmer confirmation right now. Deliveries are settled offline.
                </template>
              </p>
            </div>
          </div>

          <Button
            as="router-link"
            :to="{ name: 'admin-orders', query: (stats.pending_orders ?? 0) > 0 ? { status: 'pending' } : {} }"
            :severity="(stats.pending_orders ?? 0) > 0 ? undefined : 'secondary'"
            :outlined="(stats.pending_orders ?? 0) === 0"
          >
            {{ (stats.pending_orders ?? 0) > 0 ? 'Review pending orders' : 'Open produce orders' }}
            <ArrowRight :size="16" aria-hidden="true" />
          </Button>
        </div>

        <dl class="mt-5 grid gap-3 grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
          <div class="rounded-xl bg-harvest-50 px-3.5 py-3 ring-1 ring-inset ring-harvest-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-harvest-700">
              <Hourglass :size="12" aria-hidden="true" /> Pending
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.pending_orders ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-sky-50 px-3.5 py-3 ring-1 ring-inset ring-sky-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-sky-700">
              <CircleCheck :size="12" aria-hidden="true" /> Confirmed
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.confirmed_orders ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-brand-50 px-3.5 py-3 ring-1 ring-inset ring-brand-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-brand-700">
              <CircleCheck :size="12" aria-hidden="true" /> Delivered
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.delivered_orders ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-red-50 px-3.5 py-3 ring-1 ring-inset ring-red-100">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-red-700">
              <CircleX :size="12" aria-hidden="true" /> Rejected
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.rejected_orders ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-cream px-3.5 py-3 ring-1 ring-inset ring-brand-100/70">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-muted">
              <CircleX :size="12" aria-hidden="true" /> Cancelled
            </dt>
            <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.cancelled_orders ?? 0 }}</dd>
          </div>
          <div class="rounded-xl bg-cream px-3.5 py-3 ring-1 ring-inset ring-brand-100/70">
            <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-muted">
              <ShoppingBasket :size="12" aria-hidden="true" /> Order value
            </dt>
            <dd class="mt-1 text-lg font-extrabold leading-tight text-ink sm:text-xl">
              {{ formatPrice(stats.total_order_value ?? 0) }}
            </dd>
          </div>
        </dl>
        <p class="mt-3 text-xs text-muted">
          {{ stats.total_orders ?? 0 }} total order{{ (stats.total_orders ?? 0) === 1 ? '' : 's' }} placed.
          Order value excludes rejected and cancelled orders.
        </p>
      </section>

      <!-- Approvals + recent registrations -->
      <section class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
        <article class="surface-card flex flex-col p-5 sm:p-6">
          <div class="flex items-start gap-3">
            <span
              class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
              :class="
                stats.pending_farmers > 0
                  ? 'bg-harvest-50 text-harvest-700 ring-harvest-100'
                  : 'bg-brand-50 text-brand-700 ring-brand-100'
              "
            >
              <ClipboardCheck :size="21" aria-hidden="true" />
            </span>
            <div>
              <h2 class="text-base font-bold text-ink">Farmer verification queue</h2>
              <p class="mt-0.5 text-sm text-muted">
                <template v-if="stats.pending_farmers > 0">
                  {{ stats.pending_farmers }} registration{{ stats.pending_farmers === 1 ? '' : 's' }} waiting for review.
                </template>
                <template v-else>All caught up — nothing is waiting for review.</template>
              </p>
            </div>
          </div>

          <dl class="mt-5 grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl bg-harvest-50 px-2 py-3 ring-1 ring-inset ring-harvest-100">
              <dt class="flex items-center justify-center gap-1 text-[11px] font-bold uppercase tracking-wider text-harvest-700">
                <Hourglass :size="12" aria-hidden="true" /> Pending
              </dt>
              <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.pending_farmers }}</dd>
            </div>
            <div class="rounded-xl bg-brand-50 px-2 py-3 ring-1 ring-inset ring-brand-100">
              <dt class="flex items-center justify-center gap-1 text-[11px] font-bold uppercase tracking-wider text-brand-700">
                <CircleCheck :size="12" aria-hidden="true" /> Approved
              </dt>
              <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.approved_farmers }}</dd>
            </div>
            <div class="rounded-xl bg-red-50 px-2 py-3 ring-1 ring-inset ring-red-100">
              <dt class="flex items-center justify-center gap-1 text-[11px] font-bold uppercase tracking-wider text-red-700">
                <CircleX :size="12" aria-hidden="true" /> Rejected
              </dt>
              <dd class="mt-1 text-2xl font-extrabold text-ink">{{ stats.rejected_farmers }}</dd>
            </div>
          </dl>

          <div class="mt-5 flex items-center justify-between gap-3 rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
            <div class="flex items-center gap-2 text-sm">
              <Wheat :size="16" class="text-brand-600" aria-hidden="true" />
              <span class="text-muted">Farm records on the platform</span>
            </div>
            <span class="text-base font-extrabold text-ink">{{ stats.total_farms }}</span>
          </div>

          <div class="mt-auto pt-5">
            <Button as="router-link" :to="{ name: 'admin-farmers', query: stats.pending_farmers > 0 ? { status: 'pending' } : {} }" class="w-full">
              {{ stats.pending_farmers > 0 ? 'Review pending farmers' : 'Open farmer approvals' }}
              <ArrowRight :size="16" aria-hidden="true" />
            </Button>
          </div>
        </article>

        <article class="surface-card overflow-hidden">
          <div class="flex items-center justify-between gap-3 px-5 py-5 sm:px-6">
            <div>
              <h2 class="text-base font-bold text-ink">Recent registrations</h2>
              <p class="mt-0.5 text-sm text-muted">The latest accounts created on AgriConnect</p>
            </div>
            <RouterLink
              :to="{ name: 'admin-users' }"
              class="inline-flex shrink-0 items-center gap-1 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
              All users
              <ArrowRight :size="14" aria-hidden="true" />
            </RouterLink>
          </div>

          <div v-if="recent.length === 0" class="border-t border-brand-50">
            <EmptyState :icon="Users" title="No registrations yet" description="New accounts will appear here as people join." />
          </div>

          <div v-else class="overflow-x-auto border-t border-brand-50">
            <table class="data-table">
              <thead>
                <tr>
                  <th scope="col">User</th>
                  <th scope="col">Roles</th>
                  <th scope="col">Status</th>
                  <th scope="col">Joined</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="user in recent" :key="user.id">
                  <td>
                    <div class="flex items-center gap-3">
                      <span class="grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                        <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="h-full w-full object-cover" />
                        <template v-else>{{ initials(user.name) }}</template>
                      </span>
                      <div class="min-w-0">
                        <p class="truncate font-semibold text-ink">{{ user.name }}</p>
                        <p class="truncate text-xs text-muted">{{ user.email }}</p>
                      </div>
                    </div>
                  </td>
                  <td>
                    <div class="flex flex-wrap gap-1">
                      <span
                        v-for="role in user.roles ?? []"
                        :key="role.name"
                        class="rounded-full bg-sand px-2 py-0.5 text-[11px] font-semibold text-brand-800"
                      >
                        {{ role.display_name }}
                      </span>
                    </div>
                  </td>
                  <td>
                    <StatusBadge
                      :status="user.is_active ? 'active' : 'inactive'"
                      :label="user.is_active ? 'Active' : 'Inactive'"
                    />
                  </td>
                  <td class="whitespace-nowrap text-muted">{{ formatDate(user.created_at) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </article>
      </section>
    </template>
  </div>
</template>
