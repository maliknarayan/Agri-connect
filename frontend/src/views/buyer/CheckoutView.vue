<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import {
  ArrowLeft,
  CircleAlert,
  ClipboardCheck,
  ImageOff,
  MapPin,
  Package,
  ShoppingBasket,
  UserRound,
} from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import LocationSelects from '@/components/common/LocationSelects.vue'
import { placeOrder } from '@/services/order.service'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { PAYMENT_METHODS } from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import { formatPrice, formatQuantity, locationSummary } from '@/utils/format'

const auth = useAuthStore()
const cart = useCartStore()
const toast = useToast()
const router = useRouter()

const profile = computed(() => auth.buyerProfile)

const form = reactive({
  recipient_name: auth.user?.name ?? '',
  contact_number: auth.user?.mobile_number ?? '',
  delivery_address: profile.value?.address ?? '',
  state_id: profile.value?.location?.state_id ?? null,
  district_id: profile.value?.location?.district_id ?? null,
  taluka_id: profile.value?.location?.taluka_id ?? null,
  village_id: profile.value?.location?.village_id ?? null,
  payment_method: 'cash_on_delivery',
  notes: '',
})

const errors = ref({})
const generalError = ref('')
const itemErrors = ref([])
const submitting = ref(false)

const showSkeleton = computed(() => cart.loading && !cart.initialized)
const groups = computed(() => {
  const map = new Map()
  for (const item of cart.items) {
    const farmer = item.listing?.farmer_profile ?? null
    const key = farmer?.id ?? 'unknown'
    if (!map.has(key)) {
      map.set(key, {
        id: key,
        name: farmer?.user?.name || 'Farmer',
        place: locationSummary(farmer?.location, { includeState: true }),
        items: [],
        subtotal: 0,
      })
    }
    const group = map.get(key)
    group.items.push(item)
    if (item.is_available) group.subtotal += Number(item.line_total ?? 0)
  }
  return [...map.values()]
})

const orderCount = computed(() => groups.value.length)
const hasUnavailable = computed(() => Boolean(cart.summary.has_unavailable_items))
const canSubmit = computed(() => cart.canCheckout && !submitting.value)

onMounted(() => {
  cart.fetchCart({ force: true })
})

async function refreshCart() {
  await cart.fetchCart({ force: true })
}

function itemLineTotal(item) {
  return Number(item.listing?.price_per_unit ?? 0) * Number(item.quantity ?? 0)
}

async function submitOrder() {
  if (submitting.value) return
  errors.value = {}
  generalError.value = ''
  itemErrors.value = []

  if (hasUnavailable.value) {
    generalError.value = 'Please update or remove the unavailable items in your cart before placing the order.'
    return
  }

  submitting.value = true
  try {
    const { data } = await placeOrder({
      recipient_name: form.recipient_name.trim(),
      contact_number: form.contact_number.trim(),
      delivery_address: form.delivery_address.trim(),
      payment_method: form.payment_method,
      notes: form.notes.trim() || null,
      state_id: form.state_id,
      district_id: form.district_id,
      taluka_id: form.taluka_id,
      village_id: form.village_id,
    })

    const placed = data.data?.orders ?? []

    toast.add({
      severity: 'success',
      summary: placed.length > 1 ? `${placed.length} orders placed` : 'Order placed',
      detail: data.message ?? 'Your order was sent to the farmer for confirmation.',
      life: 5000,
    })

    cart.reset()

    if (placed.length === 1) {
      await router.push({ name: 'buyer-order-detail', params: { id: placed[0].id } })
    } else {
      await router.push({ name: 'buyer-orders' })
    }
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to place your order right now.')
    errors.value = apiError.errors

    const messages = Object.entries(apiError.errors)
      .filter(([key]) => key.startsWith('items.'))
      .flatMap(([, value]) => (Array.isArray(value) ? value : [value]))
    itemErrors.value = messages

    if (apiError.status === 422) {
      const fieldKeys = Object.keys(apiError.errors).filter((key) => !key.startsWith('items.'))
      if (messages.length > 0 || fieldKeys.includes('cart')) {
        generalError.value = apiError.message
        await refreshCart()
      }
    } else {
      generalError.value = apiError.message
      if (apiError.status === 404) await refreshCart()
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <div>
      <RouterLink
        :to="{ name: 'buyer-cart' }"
        class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
      >
        <ArrowLeft :size="15" aria-hidden="true" />
        Back to cart
      </RouterLink>
      <p class="mt-3 max-w-3xl text-sm leading-relaxed text-muted">
        Share where the produce should be delivered and how you'll pay the farmer. Each farmer receives their
        own order and confirms it before delivery. No online payment is collected.
      </p>
    </div>

    <!-- Loading -->
    <div v-if="showSkeleton" class="grid gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:items-start">
      <div class="space-y-5">
        <div class="surface-card p-5 sm:p-6">
          <Skeleton width="35%" height="1.1rem" />
          <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <Skeleton width="100%" height="2.5rem" />
            <Skeleton width="100%" height="2.5rem" />
            <Skeleton width="100%" height="2.5rem" />
            <Skeleton width="100%" height="2.5rem" />
          </div>
          <Skeleton width="100%" height="5rem" class="mt-4" />
        </div>
        <div class="surface-card p-5 sm:p-6">
          <Skeleton width="35%" height="1.1rem" />
          <Skeleton width="100%" height="4rem" class="mt-4" />
        </div>
      </div>
      <div class="surface-card p-5 sm:p-6">
        <Skeleton width="45%" height="1.1rem" />
        <Skeleton width="100%" height="9rem" class="mt-4" />
        <Skeleton width="100%" height="2.6rem" class="mt-5" />
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="cart.error" class="surface-card">
      <ErrorState title="We couldn't load your cart" :message="cart.error" @retry="refreshCart" />
    </div>

    <!-- Empty cart -->
    <div v-else-if="cart.items.length === 0" class="surface-card">
      <EmptyState
        :icon="ShoppingBasket"
        title="Nothing to check out yet"
        description="Your cart is empty. Add fresh produce from the marketplace before placing an order."
      >
        <div class="flex flex-wrap justify-center gap-2.5">
          <Button as="router-link" :to="{ name: 'marketplace' }">
            <ShoppingBasket :size="16" aria-hidden="true" />
            Browse fresh produce
          </Button>
          <Button as="router-link" :to="{ name: 'buyer-orders' }" severity="secondary" outlined>
            <ClipboardCheck :size="16" aria-hidden="true" />
            View my orders
          </Button>
        </div>
      </EmptyState>
    </div>

    <!-- Checkout -->
    <template v-else>
      <div
        v-if="hasUnavailable"
        class="flex items-start gap-2.5 rounded-2xl border border-harvest-200 bg-harvest-50 px-4 py-3.5 text-sm text-harvest-900"
        role="alert"
      >
        <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>
          Some items in your cart are no longer available in the requested quantity.
          <RouterLink :to="{ name: 'buyer-cart' }" class="font-semibold underline underline-offset-2">
            Review your cart
          </RouterLink>
          and update or remove them before placing the order.
        </span>
      </div>

      <div
        v-if="generalError"
        class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-800"
        role="alert"
      >
        <p class="flex items-start gap-2.5 font-semibold">
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ generalError }}</span>
        </p>
        <ul v-if="itemErrors.length" class="mt-2 list-disc space-y-1 pl-9">
          <li v-for="(message, index) in itemErrors" :key="index">{{ message }}</li>
        </ul>
        <p v-if="itemErrors.length" class="mt-2 pl-9">
          <RouterLink :to="{ name: 'buyer-cart' }" class="font-semibold underline underline-offset-2">
            Review your cart
          </RouterLink>
        </p>
      </div>

      <form class="grid gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:items-start" novalidate @submit.prevent="submitOrder">
        <div class="space-y-5">
          <!-- Delivery details -->
          <article class="surface-card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-base font-bold text-ink">
              <MapPin :size="18" class="text-brand-600" aria-hidden="true" />
              Delivery details
            </h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
              <FormField label="Recipient name" for-id="checkout-recipient" :error="fieldError(errors, 'recipient_name')" required>
                <InputText
                  id="checkout-recipient"
                  v-model="form.recipient_name"
                  placeholder="Who should receive the order?"
                  maxlength="120"
                  autocomplete="name"
                  :invalid="Boolean(fieldError(errors, 'recipient_name'))"
                  :aria-invalid="Boolean(fieldError(errors, 'recipient_name')) || undefined"
                  :disabled="submitting"
                />
              </FormField>

              <FormField
                label="Contact number"
                for-id="checkout-contact"
                :error="fieldError(errors, 'contact_number')"
                hint="10-digit mobile number. Spaces and +91 are fine."
                required
              >
                <InputText
                  id="checkout-contact"
                  v-model="form.contact_number"
                  placeholder="e.g. 98234 56789"
                  maxlength="16"
                  inputmode="tel"
                  autocomplete="tel"
                  :invalid="Boolean(fieldError(errors, 'contact_number'))"
                  :aria-invalid="Boolean(fieldError(errors, 'contact_number')) || undefined"
                  :disabled="submitting"
                />
              </FormField>
            </div>

            <div class="mt-4">
              <FormField
                label="Delivery address"
                for-id="checkout-address"
                :error="fieldError(errors, 'delivery_address')"
                required
              >
                <Textarea
                  id="checkout-address"
                  v-model="form.delivery_address"
                  rows="3"
                  auto-resize
                  maxlength="500"
                  placeholder="House / flat, street, landmark"
                  autocomplete="street-address"
                  :invalid="Boolean(fieldError(errors, 'delivery_address'))"
                  :aria-invalid="Boolean(fieldError(errors, 'delivery_address')) || undefined"
                  :disabled="submitting"
                />
              </FormField>
            </div>

            <div class="mt-5">
              <h3 class="text-sm font-bold text-ink">Delivery location</h3>
              <p class="mt-0.5 text-xs text-muted">Choose the state, district, taluka and village for delivery.</p>
              <div class="mt-3">
                <LocationSelects
                  v-model:stateId="form.state_id"
                  v-model:districtId="form.district_id"
                  v-model:talukaId="form.taluka_id"
                  v-model:villageId="form.village_id"
                  :errors="errors"
                  :disabled="submitting"
                  id-prefix="checkout"
                  required
                />
              </div>
            </div>
          </article>

          <!-- Payment method -->
          <article class="surface-card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-base font-bold text-ink">
              <Package :size="18" class="text-brand-600" aria-hidden="true" />
              Payment method
            </h2>
            <p class="mt-1 text-sm text-muted">
              AgriConnect does not collect online payments. Choose how you'll pay the farmer directly.
            </p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Payment method">
              <label
                v-for="method in PAYMENT_METHODS"
                :key="method.value"
                class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3.5 text-sm transition focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-brand-600"
                :class="
                  form.payment_method === method.value
                    ? 'border-brand-500 bg-brand-50 ring-1 ring-brand-500'
                    : 'border-brand-100 bg-white hover:border-brand-300'
                "
              >
                <input
                  v-model="form.payment_method"
                  type="radio"
                  name="payment_method"
                  :value="method.value"
                  class="mt-0.5 h-4 w-4 shrink-0 accent-brand-700"
                  :disabled="submitting"
                />
                <span class="min-w-0">
                  <span class="block font-bold text-ink">{{ method.label }}</span>
                  <span class="mt-0.5 block text-xs leading-relaxed text-muted">{{ method.description }}</span>
                </span>
              </label>
            </div>
            <p v-if="fieldError(errors, 'payment_method')" class="field-error" role="alert">
              {{ fieldError(errors, 'payment_method') }}
            </p>
          </article>

          <!-- Notes -->
          <article class="surface-card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-base font-bold text-ink">
              <UserRound :size="18" class="text-brand-600" aria-hidden="true" />
              Order notes
            </h2>
            <div class="mt-4">
              <label for="checkout-notes" class="field-label">
                Notes for the farmer <span class="ml-1 font-normal text-muted">(optional)</span>
              </label>
              <Textarea
                id="checkout-notes"
                v-model="form.notes"
                rows="3"
                auto-resize
                maxlength="500"
                placeholder="e.g. Please pack the bananas in a jute bag and call before delivery."
                :invalid="Boolean(fieldError(errors, 'notes'))"
                :aria-invalid="Boolean(fieldError(errors, 'notes')) || undefined"
                :disabled="submitting"
              />
              <div class="mt-1 flex items-start justify-between gap-3">
                <p v-if="fieldError(errors, 'notes')" class="field-error" role="alert">
                  {{ fieldError(errors, 'notes') }}
                </p>
                <p v-else class="field-hint">Shared with each farmer on their order. Max 500 characters.</p>
                <span class="shrink-0 text-xs text-muted">{{ form.notes.length }}/500</span>
              </div>
            </div>
          </article>
        </div>

        <!-- Summary -->
        <aside class="surface-card p-5 sm:p-6 lg:sticky lg:top-24">
          <h2 class="text-base font-bold text-ink">Order summary</h2>

          <div class="mt-4 space-y-4">
            <section
              v-for="group in groups"
              :key="group.id"
              class="rounded-xl bg-cream p-3.5 ring-1 ring-inset ring-brand-100/70"
              :aria-label="`Order for ${group.name}`"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-sm font-bold text-ink">{{ group.name }}</p>
                  <p v-if="group.place" class="mt-0.5 text-xs text-muted">{{ group.place }}</p>
                </div>
                <span class="shrink-0 text-sm font-bold text-brand-800">{{ formatPrice(group.subtotal) }}</span>
              </div>

              <ul class="mt-3 space-y-2.5 border-t border-brand-100/80 pt-3">
                <li v-for="item in group.items" :key="item.id" class="flex items-start gap-3">
                  <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-lg bg-white text-brand-500 ring-1 ring-inset ring-brand-100">
                    <img
                      v-if="item.listing?.images?.[0]?.url"
                      :src="item.listing.images[0].url"
                      :alt="`${item.listing.title} photograph`"
                      class="h-full w-full object-cover"
                      loading="lazy"
                    />
                    <ImageOff v-else :size="16" aria-hidden="true" />
                  </span>
                  <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-ink">{{ item.listing?.title ?? 'Produce' }}</p>
                    <p class="mt-0.5 text-xs text-muted">
                      {{ formatQuantity(item.quantity) }} {{ item.listing?.unit }} ×
                      {{ formatPrice(item.listing?.price_per_unit) }}
                    </p>
                    <p v-if="!item.is_available" class="mt-0.5 text-xs font-semibold text-harvest-700">
                      {{ item.availability_message || 'Unavailable' }}
                    </p>
                  </div>
                  <span class="shrink-0 text-sm font-semibold text-ink">{{ formatPrice(itemLineTotal(item)) }}</span>
                </li>
              </ul>
            </section>
          </div>

          <dl class="mt-5 space-y-2.5 border-t border-brand-50 pt-4 text-sm">
            <div class="flex items-center justify-between gap-3">
              <dt class="text-muted">Subtotal</dt>
              <dd class="font-semibold text-ink">{{ formatPrice(cart.summary.subtotal) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3">
              <dt class="text-base font-bold text-ink">Total payable to farmers</dt>
              <dd class="text-xl font-extrabold tracking-tight text-brand-800">
                {{ formatPrice(cart.summary.subtotal) }}
              </dd>
            </div>
          </dl>

          <p class="mt-4 rounded-xl bg-brand-50/70 px-3.5 py-3 text-xs leading-relaxed text-brand-900 ring-1 ring-inset ring-brand-100">
            <template v-if="orderCount > 1">
              This checkout will create <strong>{{ orderCount }} orders</strong> — one for each farmer — and
              reserve stock for each of them.
            </template>
            <template v-else>
              This checkout will create <strong>1 order</strong> and reserve stock until the farmer confirms.
            </template>
          </p>

          <div class="mt-5 space-y-2.5">
            <Button type="submit" class="w-full" :loading="submitting" :disabled="!canSubmit">
              <Package v-if="!submitting" :size="16" aria-hidden="true" />
              {{ submitting ? 'Placing order…' : orderCount > 1 ? `Place ${orderCount} orders` : 'Place order' }}
            </Button>
            <Button
              as="router-link"
              :to="{ name: 'buyer-cart' }"
              severity="secondary"
              outlined
              class="w-full"
              :disabled="submitting"
            >
              <ArrowLeft :size="15" aria-hidden="true" />
              Back to cart
            </Button>
          </div>
        </aside>
      </form>
    </template>
  </div>
</template>
