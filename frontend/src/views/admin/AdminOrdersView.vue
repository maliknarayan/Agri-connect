<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  CircleAlert,
  CircleCheck,
  CircleX,
  ClipboardCheck,
  Clock3,
  Eye,
  Hourglass,
  ImageOff,
  MapPin,
  Package,
  Search,
  ShoppingBasket,
  Sprout,
  Truck,
  UserRound,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Skeleton from 'primevue/skeleton'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { getOrder, listOrders } from '@/services/admin.service'
import { ORDER_STATUSES } from '@/utils/constants'
import { getApiError } from '@/utils/errors'
import {
  formatDateTime,
  formatPrice,
  formatQuantity,
  locationSummary,
  orderBadge,
  paymentStatusBadge,
  pluralize,
} from '@/utils/format'

const PER_PAGE = 12

const TAB_ICONS = {
  pending: Hourglass,
  confirmed: CircleCheck,
  delivered: CircleCheck,
  rejected: CircleX,
  cancelled: X,
}

const TABS = [
  { value: '', label: 'All orders', icon: Package },
  ...ORDER_STATUSES.map((status) => ({
    value: status.value,
    label: status.label,
    icon: TAB_ICONS[status.value] ?? Package,
  })),
]

const route = useRoute()
const router = useRouter()

const activeStatus = ref(
  ORDER_STATUSES.some((status) => status.value === route.query.status) ? String(route.query.status) : '',
)
const searchInput = ref(String(route.query.search ?? ''))
const search = ref(String(route.query.search ?? '').trim())
const page = ref(Number(route.query.page) > 0 ? Number(route.query.page) : 1)

const orders = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')

const detailOpen = ref(false)
const detailLoading = ref(false)
const detailError = ref('')
const detailOrder = ref(null)

const hasFilters = computed(() => Boolean(search.value))

const emptyCopy = computed(() => {
  if (search.value) {
    return {
      title: 'No orders match your search',
      description:
        'Try a different order number, buyer or farmer name, email or recipient name, or clear the search to see every order in this tab.',
    }
  }
  switch (activeStatus.value) {
    case 'pending':
      return {
        title: 'No orders awaiting farmers',
        description: 'Orders buyers place will appear here until the farmer confirms or rejects them.',
      }
    case 'confirmed':
      return {
        title: 'No confirmed orders',
        description: 'Orders a farmer confirms will be listed here until they are marked as delivered.',
      }
    case 'delivered':
      return {
        title: 'No delivered orders yet',
        description: 'Orders marked as delivered by farmers will be listed here with payment recorded.',
      }
    case 'rejected':
      return {
        title: 'No rejected orders',
        description: 'Orders farmers decline will be listed here with the reason shared with the buyer.',
      }
    case 'cancelled':
      return {
        title: 'No cancelled orders',
        description: 'Orders buyers cancel before delivery will be listed here.',
      }
    default:
      return {
        title: 'No produce orders yet',
        description: 'When buyers check out, each farmer receives their own order and it will appear here for oversight.',
      }
  }
})

function syncQuery() {
  const query = {}
  if (activeStatus.value) query.status = activeStatus.value
  if (search.value) query.search = search.value
  if (page.value > 1) query.page = String(page.value)
  router.replace({ query }).catch(() => {})
}

async function fetchOrders(targetPage = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page: targetPage, per_page: PER_PAGE }
    if (activeStatus.value) params.status = activeStatus.value
    if (search.value) params.search = search.value
    const { data } = await listOrders(params)
    orders.value = data.data ?? []
    meta.value = data.meta ?? null
    page.value = data.meta?.current_page ?? targetPage
    syncQuery()
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load orders right now.').message
    orders.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

function setStatus(next) {
  if (next === activeStatus.value) return
  activeStatus.value = next
  fetchOrders(1)
}

function applySearch() {
  search.value = searchInput.value.trim()
  fetchOrders(1)
}

function clearFilters() {
  searchInput.value = ''
  search.value = ''
  fetchOrders(1)
}

function changePage(nextPage) {
  fetchOrders(nextPage)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function buyerName(order) {
  return order.buyer?.name || 'Buyer'
}

function farmerName(order) {
  return order.farmer_profile?.user?.name || 'Farmer'
}

function deliveryPlace(order) {
  return locationSummary(order.delivery_location, { includeState: true })
}

function farmerPlace(order) {
  return locationSummary(order.farmer_profile?.location, { includeState: true })
}

async function openDetail(order) {
  detailOpen.value = true
  detailLoading.value = true
  detailError.value = ''
  detailOrder.value = order

  try {
    const { data } = await getOrder(order.id)
    detailOrder.value = data.data
  } catch (requestError) {
    detailError.value = getApiError(requestError, 'Unable to load this order right now.').message
  } finally {
    detailLoading.value = false
  }
}

async function retryDetail() {
  if (!detailOrder.value) return
  await openDetail(detailOrder.value)
}

onMounted(() => fetchOrders(page.value))
</script>

<template>
  <div class="space-y-5">
    <!-- Tabs and search -->
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
      <div
        class="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-2xl border border-brand-100 bg-white p-1.5 shadow-soft"
        role="tablist"
        aria-label="Order status"
      >
        <button
          v-for="tab in TABS"
          :key="tab.value"
          type="button"
          role="tab"
          :aria-selected="activeStatus === tab.value"
          class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          :class="
            activeStatus === tab.value
              ? 'bg-brand-700 text-white shadow-sm'
              : 'text-muted hover:bg-brand-50 hover:text-brand-900'
          "
          @click="setStatus(tab.value)"
        >
          <component :is="tab.icon" :size="15" aria-hidden="true" />
          {{ tab.label }}
        </button>
      </div>

      <form class="flex w-full gap-2 sm:w-auto" role="search" @submit.prevent="applySearch">
        <div class="relative w-full sm:w-72">
          <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
          <InputText
            id="orders-admin-search"
            v-model="searchInput"
            type="search"
            placeholder="Order no, buyer, farmer or recipient"
            aria-label="Search orders"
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
          aria-label="Clear search"
          class="shrink-0"
          @click="clearFilters"
        >
          <X :size="16" aria-hidden="true" />
        </Button>
      </form>
    </div>

    <p v-if="!loading && !error && meta?.total" class="text-sm font-medium text-muted" aria-live="polite">
      Showing <span class="font-bold text-ink">{{ meta.from }}–{{ meta.to }}</span> of
      <span class="font-bold text-ink">{{ meta.total }}</span>
      {{ meta.total === 1 ? 'order' : 'orders' }}
    </p>

    <!-- Loading -->
    <div v-if="loading" class="space-y-4">
      <div v-for="n in 2" :key="n" class="surface-card p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
          <div class="flex-1 space-y-2">
            <Skeleton width="12rem" height="1.2rem" />
            <Skeleton width="20rem" height="0.85rem" />
            <Skeleton width="16rem" height="0.85rem" />
          </div>
          <Skeleton width="7rem" height="2.2rem" />
        </div>
        <div class="mt-5 space-y-2 border-t border-brand-50 pt-5">
          <Skeleton width="100%" height="2.5rem" />
          <Skeleton width="100%" height="2.5rem" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load orders" :message="error" @retry="fetchOrders(page)" />
    </div>

    <!-- Empty -->
    <div v-else-if="orders.length === 0" class="surface-card">
      <EmptyState :icon="ClipboardCheck" :title="emptyCopy.title" :description="emptyCopy.description">
        <Button v-if="hasFilters" severity="secondary" outlined @click="clearFilters">
          <X :size="15" aria-hidden="true" />
          Clear search
        </Button>
        <Button v-else-if="activeStatus" severity="secondary" outlined @click="setStatus('')">
          View all orders
        </Button>
      </EmptyState>
    </div>

    <!-- Orders -->
    <template v-else>
      <div class="space-y-4">
        <article
          v-for="order in orders"
          :key="order.id"
          class="surface-card overflow-hidden"
          :aria-label="`Order ${order.order_number}`"
        >
          <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-ink">{{ order.order_number }}</h2>
                <StatusBadge :status="orderBadge(order.status)" :label="order.status_label" />
                <StatusBadge
                  :status="paymentStatusBadge(order.payment_status)"
                  :label="order.payment_status_label"
                />
              </div>

              <div class="mt-2 grid gap-1.5 text-sm text-muted sm:grid-cols-2 sm:gap-x-6">
                <p class="flex items-start gap-1.5">
                  <UserRound :size="14" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span>
                    <span class="font-semibold text-ink">{{ buyerName(order) }}</span>
                    <template v-if="order.buyer?.email"> · {{ order.buyer.email }}</template>
                  </span>
                </p>
                <p class="flex items-start gap-1.5">
                  <Sprout :size="14" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span>
                    <span class="font-semibold text-ink">{{ farmerName(order) }}</span>
                    <template v-if="farmerPlace(order)"> · {{ farmerPlace(order) }}</template>
                  </span>
                </p>
              </div>

              <p class="mt-2 text-xs text-muted">
                Placed {{ formatDateTime(order.placed_at) }} ·
                {{ pluralize(order.items_count ?? 0, 'item') }} ·
                {{ order.payment_method_label }}
              </p>
            </div>

            <div class="flex shrink-0 flex-col items-start gap-3 lg:items-end">
              <p class="text-xl font-extrabold tracking-tight text-brand-800">
                {{ formatPrice(order.total_amount) }}
              </p>
              <Button size="small" severity="secondary" outlined @click="openDetail(order)">
                <Eye :size="14" aria-hidden="true" />
                View details
              </Button>
            </div>
          </div>

          <div
            v-if="order.status === 'rejected' && order.rejection_reason"
            class="mx-5 mb-5 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-6 sm:mb-6"
          >
            <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
            <div>
              <p class="font-semibold">Farmer's rejection reason</p>
              <p class="mt-0.5 whitespace-pre-line leading-relaxed">{{ order.rejection_reason }}</p>
            </div>
          </div>

          <div class="border-t border-brand-50 p-5 sm:p-6">
            <ul class="grid gap-3 sm:grid-cols-2">
              <li
                v-for="item in order.items ?? []"
                :key="item.id"
                class="flex items-center gap-3 rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70"
              >
                <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-lg bg-white text-brand-500 ring-1 ring-inset ring-brand-100">
                  <img
                    v-if="item.image_url"
                    :src="item.image_url"
                    :alt="`${item.title} photograph`"
                    class="h-full w-full object-cover"
                    loading="lazy"
                  />
                  <ImageOff v-else :size="17" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-semibold text-ink">{{ item.title }}</p>
                  <p class="mt-0.5 text-xs text-muted">
                    {{ formatQuantity(item.quantity) }} {{ item.unit }} × {{ formatPrice(item.unit_price) }}
                  </p>
                </div>
                <span class="shrink-0 text-sm font-bold text-ink">{{ formatPrice(item.line_total) }}</span>
              </li>
            </ul>
          </div>
        </article>
      </div>

      <div v-if="meta && meta.last_page > 1" class="surface-card overflow-hidden">
        <AppPagination :meta="meta" unit="orders" @change="changePage" />
      </div>
    </template>

    <!-- Order detail dialog -->
    <Dialog
      v-model:visible="detailOpen"
      modal
      :draggable="false"
      :header="detailOrder ? `Order ${detailOrder.order_number}` : 'Order details'"
      :style="{ width: 'min(46rem, 95vw)' }"
    >
      <div v-if="detailLoading" class="space-y-4 py-1">
        <Skeleton width="60%" height="1.4rem" />
        <Skeleton width="100%" height="5rem" />
        <Skeleton width="100%" height="8rem" />
      </div>

      <div v-else-if="detailError" class="py-2">
        <ErrorState title="We couldn't load this order" :message="detailError" @retry="retryDetail" />
      </div>

      <div v-else-if="detailOrder" class="space-y-5 py-1">
        <div class="flex flex-wrap items-center gap-2">
          <StatusBadge :status="orderBadge(detailOrder.status)" :label="detailOrder.status_label" />
          <StatusBadge
            :status="paymentStatusBadge(detailOrder.payment_status)"
            :label="detailOrder.payment_status_label"
          />
          <span class="text-xs text-muted">Placed {{ formatDateTime(detailOrder.placed_at) }}</span>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <section class="rounded-xl bg-cream p-4 ring-1 ring-inset ring-brand-100/70">
            <h3 class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
              <UserRound :size="13" aria-hidden="true" /> Buyer
            </h3>
            <p class="mt-1.5 text-sm font-bold text-ink">{{ buyerName(detailOrder) }}</p>
            <p v-if="detailOrder.buyer?.email" class="mt-0.5 text-xs text-muted">{{ detailOrder.buyer.email }}</p>
            <p v-if="detailOrder.buyer?.mobile_number" class="mt-0.5 text-xs text-muted">
              +91 {{ detailOrder.buyer.mobile_number }}
            </p>
          </section>

          <section class="rounded-xl bg-cream p-4 ring-1 ring-inset ring-brand-100/70">
            <h3 class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
              <Sprout :size="13" aria-hidden="true" /> Farmer
            </h3>
            <p class="mt-1.5 text-sm font-bold text-ink">{{ farmerName(detailOrder) }}</p>
            <p v-if="detailOrder.farmer_profile?.user?.email" class="mt-0.5 text-xs text-muted">
              {{ detailOrder.farmer_profile.user.email }}
            </p>
            <p v-if="farmerPlace(detailOrder)" class="mt-0.5 text-xs text-muted">{{ farmerPlace(detailOrder) }}</p>
          </section>
        </div>

        <section>
          <h3 class="flex items-center gap-1.5 text-sm font-bold text-ink">
            <Package :size="15" class="text-brand-600" aria-hidden="true" /> Items
          </h3>
          <ul class="mt-2.5 divide-y divide-brand-50 overflow-hidden rounded-xl border border-brand-100">
            <li
              v-for="item in detailOrder.items ?? []"
              :key="item.id"
              class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-sm"
            >
              <div class="min-w-0">
                <p class="truncate font-semibold text-ink">{{ item.title }}</p>
                <p class="text-xs text-muted">
                  {{ formatQuantity(item.quantity) }} {{ item.unit }} × {{ formatPrice(item.unit_price) }}
                </p>
              </div>
              <span class="shrink-0 font-bold text-ink">{{ formatPrice(item.line_total) }}</span>
            </li>
          </ul>
          <dl class="mt-2.5 space-y-1.5 text-sm">
            <div class="flex justify-between gap-3">
              <dt class="text-muted">Subtotal</dt>
              <dd class="font-semibold text-ink">{{ formatPrice(detailOrder.subtotal) }}</dd>
            </div>
            <div class="flex justify-between gap-3">
              <dt class="font-bold text-ink">Total</dt>
              <dd class="text-base font-extrabold text-brand-800">{{ formatPrice(detailOrder.total_amount) }}</dd>
            </div>
          </dl>
        </section>

        <div class="grid gap-4 sm:grid-cols-2">
          <section>
            <h3 class="flex items-center gap-1.5 text-sm font-bold text-ink">
              <MapPin :size="15" class="text-brand-600" aria-hidden="true" /> Delivery details
            </h3>
            <dl class="mt-2 space-y-2 rounded-xl bg-cream p-3.5 text-sm ring-1 ring-inset ring-brand-100/70">
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Recipient</dt>
                <dd class="font-semibold text-ink">{{ detailOrder.recipient_name }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Contact number</dt>
                <dd class="font-semibold text-ink">{{ detailOrder.contact_number }}</dd>
              </div>
              <div>
                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Address</dt>
                <dd class="whitespace-pre-line leading-relaxed text-ink">{{ detailOrder.delivery_address }}</dd>
              </div>
              <div v-if="deliveryPlace(detailOrder)">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Location</dt>
                <dd class="text-ink">{{ deliveryPlace(detailOrder) }}</dd>
              </div>
            </dl>
          </section>

          <section>
            <h3 class="flex items-center gap-1.5 text-sm font-bold text-ink">
              <Clock3 :size="15" class="text-brand-600" aria-hidden="true" /> Timeline & payment
            </h3>
            <dl class="mt-2 space-y-1.5 rounded-xl bg-cream p-3.5 text-sm ring-1 ring-inset ring-brand-100/70">
              <div class="flex justify-between gap-3">
                <dt class="text-muted">Payment method</dt>
                <dd class="font-semibold text-ink">{{ detailOrder.payment_method_label }}</dd>
              </div>
              <div class="flex justify-between gap-3">
                <dt class="text-muted">Placed</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(detailOrder.placed_at) }}</dd>
              </div>
              <div v-if="detailOrder.confirmed_at" class="flex justify-between gap-3">
                <dt class="text-muted">Confirmed</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(detailOrder.confirmed_at) }}</dd>
              </div>
              <div v-if="detailOrder.delivered_at" class="flex justify-between gap-3">
                <dt class="text-muted">Delivered</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(detailOrder.delivered_at) }}</dd>
              </div>
              <div v-if="detailOrder.rejected_at" class="flex justify-between gap-3">
                <dt class="text-muted">Rejected</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(detailOrder.rejected_at) }}</dd>
              </div>
              <div v-if="detailOrder.cancelled_at" class="flex justify-between gap-3">
                <dt class="text-muted">Cancelled</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(detailOrder.cancelled_at) }}</dd>
              </div>
            </dl>
          </section>
        </div>

        <div
          v-if="detailOrder.rejection_reason"
          class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
        >
          <p class="flex items-center gap-1.5 font-semibold">
            <CircleAlert :size="15" aria-hidden="true" /> Farmer's rejection reason
          </p>
          <p class="mt-1 whitespace-pre-line leading-relaxed">{{ detailOrder.rejection_reason }}</p>
        </div>

        <div v-if="detailOrder.notes" class="rounded-xl border border-brand-100 bg-brand-50/50 px-4 py-3 text-sm text-ink">
          <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
            <ShoppingBasket :size="12" aria-hidden="true" /> Buyer's notes
          </p>
          <p class="mt-1 whitespace-pre-line leading-relaxed">{{ detailOrder.notes }}</p>
        </div>

        <p class="flex items-start gap-1.5 rounded-xl bg-cream px-3.5 py-2.5 text-xs text-muted ring-1 ring-inset ring-brand-100/70">
          <Truck :size="14" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
          <span>
            Payment is settled directly between buyer and farmer. AgriConnect does not process online payments.
          </span>
        </p>
      </div>

      <template #footer>
        <div class="flex justify-end">
          <Button severity="secondary" outlined @click="detailOpen = false">Close</Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
