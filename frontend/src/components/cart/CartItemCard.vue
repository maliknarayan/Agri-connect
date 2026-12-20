<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { CircleAlert, ImageOff, Sprout, Trash2 } from '@lucide/vue'
import Button from 'primevue/button'
import InputNumber from 'primevue/inputnumber'
import { formatPrice, formatQuantity } from '@/utils/format'

const props = defineProps({
  item: { type: Object, required: true },
  updating: { type: Boolean, default: false },
  removing: { type: Boolean, default: false },
})

const emit = defineEmits(['update', 'remove'])

const draft = ref(Number(props.item.quantity))

watch(
  () => props.item.quantity,
  (value) => {
    draft.value = Number(value)
  },
)

const listing = computed(() => props.item.listing ?? null)
const image = computed(() => listing.value?.images?.[0]?.url ?? null)
const farmerName = computed(() => listing.value?.farmer_profile?.user?.name || 'Farmer')
const unit = computed(() => listing.value?.unit ?? '')
const pricePerUnit = computed(() => Number(listing.value?.price_per_unit ?? 0))
const available = computed(() => Number(listing.value?.available_quantity ?? 0))
const maxQuantity = computed(() => (available.value > 0 ? available.value : Number(props.item.quantity)))
const busy = computed(() => props.updating || props.removing)

const draftNumber = computed(() => (draft.value === null || draft.value === '' ? NaN : Number(draft.value)))
const quantityError = computed(() => {
  if (!props.item.is_available) return ''
  if (!Number.isFinite(draftNumber.value) || draftNumber.value <= 0) {
    return 'Enter a quantity greater than zero.'
  }
  if (draftNumber.value > available.value) {
    return `Only ${formatQuantity(available.value)} ${unit.value} is available.`
  }
  return ''
})

const dirty = computed(() => Number.isFinite(draftNumber.value) && draftNumber.value !== Number(props.item.quantity))
const canUpdate = computed(
  () => props.item.is_available && dirty.value && !quantityError.value && !busy.value,
)
const draftTotal = computed(() => (Number.isFinite(draftNumber.value) ? draftNumber.value * pricePerUnit.value : 0))

function submitUpdate() {
  if (!canUpdate.value) return
  emit('update', props.item, draftNumber.value)
}
</script>

<template>
  <article class="surface-card overflow-hidden" :aria-label="`Cart item: ${listing?.title ?? 'Produce'}`">
    <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:p-5">
      <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-50 text-brand-500 ring-1 ring-inset ring-brand-100">
        <img
          v-if="image"
          :src="image"
          :alt="`${listing?.title ?? 'Produce'} photograph`"
          class="h-full w-full object-cover"
          loading="lazy"
        />
        <ImageOff v-else :size="24" aria-hidden="true" />
      </span>

      <div class="min-w-0 flex-1">
        <h2 class="text-base font-bold leading-snug text-ink">
          <RouterLink
            v-if="listing?.is_publicly_visible"
            :to="{ name: 'produce-detail', params: { id: listing.id } }"
            class="rounded transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          >
            {{ listing.title }}
          </RouterLink>
          <template v-else>{{ listing?.title ?? 'Produce listing' }}</template>
        </h2>

        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
          <span class="flex items-center gap-1.5">
            <Sprout :size="14" class="shrink-0 text-brand-600" aria-hidden="true" />
            <span class="font-semibold text-ink">{{ farmerName }}</span>
          </span>
          <span>{{ formatPrice(pricePerUnit) }} per {{ unit }}</span>
          <span v-if="available > 0">{{ formatQuantity(available) }} {{ unit }} in stock</span>
        </div>

        <div
          v-if="!item.is_available"
          class="mt-3 flex items-start gap-2.5 rounded-xl border border-harvest-200 bg-harvest-50 px-3.5 py-2.5 text-sm text-harvest-900"
          role="note"
        >
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ item.availability_message || 'This item is not currently available for checkout.' }}</span>
        </div>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
          <form class="flex flex-wrap items-end gap-2.5" novalidate @submit.prevent="submitUpdate">
            <div>
              <label :for="`cart-qty-${item.id}`" class="field-label">
                Quantity <span class="font-normal text-muted">({{ unit }})</span>
              </label>
              <InputNumber
                :input-id="`cart-qty-${item.id}`"
                v-model="draft"
                :min="0.01"
                :max="Math.max(maxQuantity, 0.01)"
                :step="1"
                :max-fraction-digits="2"
                :disabled="busy || !item.is_available"
                :invalid="Boolean(quantityError)"
                :aria-invalid="Boolean(quantityError) || undefined"
                input-class="w-28"
                class="!w-32"
              />
            </div>
            <Button
              type="submit"
              size="small"
              :loading="updating"
              :disabled="!canUpdate || removing"
            >
              Update
            </Button>
            <Button
              type="button"
              size="small"
              severity="danger"
              outlined
              :loading="removing"
              :disabled="updating || removing"
              @click="emit('remove', item)"
            >
              <Trash2 v-if="!removing" :size="15" aria-hidden="true" />
              Remove
            </Button>
          </form>
        </div>
        <p v-if="quantityError" class="field-error" role="alert">{{ quantityError }}</p>
      </div>

      <div class="shrink-0 sm:w-32 sm:text-right">
        <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Line total</p>
        <p class="mt-1 text-lg font-extrabold tracking-tight text-brand-800">{{ formatPrice(item.line_total) }}</p>
        <p v-if="dirty && !quantityError" class="mt-0.5 text-xs font-semibold text-muted">
          New total: {{ formatPrice(draftTotal) }}
        </p>
      </div>
    </div>
  </article>
</template>
