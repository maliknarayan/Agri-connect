<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  CircleAlert,
  ImagePlus,
  Plus,
  RotateCcw,
  ShoppingBasket,
  Sprout,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import ManageProduceCard from '@/components/produce/ManageProduceCard.vue'
import { listFarms } from '@/services/farm.service'
import {
  createProduce,
  deleteProduce,
  listCategories,
  listFarmerProduce,
  updateProduce,
} from '@/services/produce.service'
import {
  MAX_IMAGE_BYTES,
  MAX_PRODUCE_IMAGES,
  PRODUCE_IMAGE_TYPES,
  PRODUCE_UNITS,
} from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import { pluralize } from '@/utils/format'

const toast = useToast()
const confirm = useConfirm()

const listings = ref([])
const farms = ref([])
const categories = ref([])
const loading = ref(true)
const error = ref('')
const deletingId = ref(null)

const dialogOpen = ref(false)
const editingId = ref(null)
const saving = ref(false)
const formErrors = ref({})
const formError = ref('')
const existingImages = ref([])
const newFiles = ref([])
const imageError = ref('')
const fileInput = ref(null)

const form = reactive({
  farm_id: null,
  product_category_id: null,
  title: '',
  description: '',
  unit: 'kg',
  price_per_unit: null,
  available_quantity: null,
})

const isEditing = computed(() => editingId.value !== null)
const editingListing = computed(() => listings.value.find((listing) => listing.id === editingId.value) ?? null)
const editingRejected = computed(() => editingListing.value?.status === 'rejected')
const hasFarms = computed(() => farms.value.length > 0)
const farmOptions = computed(() =>
  farms.value.map((farm) => ({
    label: farm.is_primary ? `${farm.farm_name} (Primary farm)` : farm.farm_name,
    value: farm.id,
  })),
)
const categoryOptions = computed(() =>
  categories.value.map((category) => ({ label: category.name, value: category.id })),
)
const keptExistingCount = computed(() => existingImages.value.filter((image) => !image.removed).length)
const totalImageCount = computed(() => keptExistingCount.value + newFiles.value.length)
const canAddImages = computed(() => totalImageCount.value < MAX_PRODUCE_IMAGES)
const dialogTitle = computed(() => {
  if (!isEditing.value) return 'List new produce'
  return editingRejected.value ? 'Edit and resubmit listing' : 'Edit produce listing'
})

async function fetchListings() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await listFarmerProduce()
    listings.value = data.data ?? []
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load your produce listings right now.').message
    listings.value = []
  } finally {
    loading.value = false
  }
}

async function fetchFormOptions() {
  try {
    const { data } = await listFarms()
    farms.value = data.data ?? []
  } catch {
    farms.value = []
  }

  try {
    const { data } = await listCategories()
    categories.value = data.data ?? []
  } catch {
    categories.value = []
  }
}

async function loadAll() {
  await Promise.all([fetchListings(), fetchFormOptions()])
}

function releasePreviews() {
  for (const item of newFiles.value) {
    URL.revokeObjectURL(item.url)
  }
  newFiles.value = []
}

function resetForm() {
  form.farm_id = farms.value.find((farm) => farm.is_primary)?.id ?? farms.value[0]?.id ?? null
  form.product_category_id = null
  form.title = ''
  form.description = ''
  form.unit = 'kg'
  form.price_per_unit = null
  form.available_quantity = null
  formErrors.value = {}
  formError.value = ''
  imageError.value = ''
  existingImages.value = []
  releasePreviews()
  if (fileInput.value) fileInput.value.value = ''
}

function openCreate() {
  if (!hasFarms.value) {
    toast.add({
      severity: 'warn',
      summary: 'Add a farm first',
      detail: 'Every produce listing must be linked to one of your farms.',
      life: 4000,
    })
    return
  }
  editingId.value = null
  resetForm()
  dialogOpen.value = true
}

function openEdit(listing) {
  editingId.value = listing.id
  resetForm()
  form.farm_id = listing.farm?.id ?? form.farm_id
  form.product_category_id = listing.category?.id ?? null
  form.title = listing.title ?? ''
  form.description = listing.description ?? ''
  form.unit = listing.unit ?? 'kg'
  form.price_per_unit = Number(listing.price_per_unit)
  form.available_quantity = Number(listing.available_quantity)
  existingImages.value = (listing.images ?? []).map((image) => ({ ...image, removed: false }))
  dialogOpen.value = true
}

function onDialogHide() {
  if (saving.value) return
  editingId.value = null
  resetForm()
}

function onFilesSelected(event) {
  imageError.value = ''
  const files = Array.from(event.target.files ?? [])
  if (files.length === 0) return

  const accepted = []
  for (const file of files) {
    if (totalImageCount.value + accepted.length >= MAX_PRODUCE_IMAGES) {
      imageError.value = `A listing can have at most ${MAX_PRODUCE_IMAGES} photographs. Remove one before adding more.`
      break
    }
    if (!PRODUCE_IMAGE_TYPES.includes(file.type)) {
      imageError.value = `"${file.name}" is not a supported image. Use JPG, PNG or WebP.`
      continue
    }
    if (file.size > MAX_IMAGE_BYTES) {
      imageError.value = `"${file.name}" is larger than 4 MB. Please choose a smaller image.`
      continue
    }
    accepted.push({ file, url: URL.createObjectURL(file) })
  }

  newFiles.value = [...newFiles.value, ...accepted]
  event.target.value = ''
}

function removeNewFile(index) {
  const [removed] = newFiles.value.splice(index, 1)
  if (removed) URL.revokeObjectURL(removed.url)
  imageError.value = ''
}

function toggleExisting(index) {
  const image = existingImages.value[index]
  if (!image) return
  image.removed = !image.removed
  imageError.value = ''
}

async function submitForm() {
  if (saving.value) return
  formErrors.value = {}
  formError.value = ''
  imageError.value = ''

  if (totalImageCount.value > MAX_PRODUCE_IMAGES) {
    imageError.value = `A listing can have at most ${MAX_PRODUCE_IMAGES} photographs.`
    return
  }

  const data = new FormData()
  if (isEditing.value) data.append('_method', 'PUT')
  data.append('farm_id', form.farm_id ? String(form.farm_id) : '')
  data.append('product_category_id', form.product_category_id ? String(form.product_category_id) : '')
  data.append('title', form.title.trim())
  data.append('description', form.description.trim())
  data.append('unit', form.unit ?? '')
  data.append(
    'price_per_unit',
    form.price_per_unit === null || form.price_per_unit === undefined ? '' : String(form.price_per_unit),
  )
  data.append(
    'available_quantity',
    form.available_quantity === null || form.available_quantity === undefined
      ? ''
      : String(form.available_quantity),
  )

  if (isEditing.value) {
    for (const image of existingImages.value) {
      if (image.removed) data.append('remove_image_ids[]', String(image.id))
    }
  }

  for (const item of newFiles.value) {
    data.append('images[]', item.file)
  }

  saving.value = true
  try {
    const response = isEditing.value
      ? await updateProduce(editingId.value, data)
      : await createProduce(data)

    const wasRejected = editingRejected.value
    toast.add({
      severity: 'success',
      summary: isEditing.value ? (wasRejected ? 'Listing resubmitted' : 'Listing updated') : 'Listing submitted',
      detail: response.data.message ?? 'Your produce listing has been saved.',
      life: 3500,
    })
    dialogOpen.value = false
    await fetchListings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to save this produce listing right now. Please try again.')
    formErrors.value = apiError.errors

    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      formError.value = apiError.message
    }
  } finally {
    saving.value = false
  }
}

function confirmDelete(listing) {
  confirm.require({
    header: 'Remove this produce listing?',
    message: `"${listing.title}" and its photographs will be permanently removed. This cannot be undone.`,
    acceptProps: { label: 'Remove listing', severity: 'danger' },
    rejectProps: { label: 'Keep listing', severity: 'secondary', outlined: true },
    accept: () => performDelete(listing),
  })
}

async function performDelete(listing) {
  deletingId.value = listing.id
  try {
    const response = await deleteProduce(listing.id)
    toast.add({
      severity: 'success',
      summary: 'Listing removed',
      detail: response.data.message ?? 'The produce listing has been removed.',
      life: 3200,
    })
    await fetchListings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to remove this produce listing right now. Please try again.')
    toast.add({
      severity: 'error',
      summary: 'Could not remove listing',
      detail: fieldError(apiError.errors, 'produce') || apiError.message,
      life: 4500,
    })
  } finally {
    deletingId.value = null
  }
}

onMounted(loadAll)
onBeforeUnmount(releasePreviews)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <p class="text-sm leading-relaxed text-muted">
          List your harvest with a category, unit, price and stock. Every new or edited listing is reviewed by
          the admin team before it goes live on the public marketplace.
        </p>
        <p v-if="!loading && !error" class="mt-1 text-sm font-semibold text-ink">
          {{ pluralize(listings.length, 'produce listing') }} on record
        </p>
      </div>
      <Button class="shrink-0" :disabled="loading || !hasFarms" @click="openCreate">
        <Plus :size="16" aria-hidden="true" />
        List produce
      </Button>
    </div>

    <div
      v-if="!loading && !error && !hasFarms"
      class="flex flex-col gap-3 rounded-2xl border border-harvest-200 bg-harvest-50 px-4 py-3.5 text-sm text-harvest-900 sm:flex-row sm:items-center sm:justify-between"
      role="note"
    >
      <p class="flex items-start gap-2.5 leading-relaxed">
        <Sprout :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>
          You need at least one farm on your profile before you can list produce.
          <strong class="font-bold">Add a farm first</strong>, then come back to list your harvest.
        </span>
      </p>
      <Button as="router-link" :to="{ name: 'farmer-farms' }" size="small" severity="secondary" outlined class="shrink-0">
        Go to my farms
      </Button>
    </div>

    <div v-if="loading" class="grid gap-4">
      <div v-for="n in 2" :key="n" class="surface-card flex flex-col gap-4 p-5 sm:flex-row">
        <Skeleton width="14rem" height="9rem" border-radius="0.9rem" />
        <div class="flex-1 space-y-2.5">
          <Skeleton width="40%" height="1.1rem" />
          <Skeleton width="60%" height="0.85rem" />
          <Skeleton width="100%" height="3.2rem" />
        </div>
      </div>
    </div>

    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load your produce listings" :message="error" @retry="fetchListings" />
    </div>

    <div v-else-if="listings.length === 0" class="surface-card">
      <EmptyState
        :icon="ShoppingBasket"
        title="No produce listings yet"
        description="List your first harvest with its category, price per unit, available stock and photographs. The admin team reviews each listing before it appears on the marketplace."
      >
        <Button v-if="hasFarms" @click="openCreate">
          <Plus :size="16" aria-hidden="true" />
          List your first produce
        </Button>
        <Button v-else as="router-link" :to="{ name: 'farmer-farms' }" severity="secondary" outlined>
          <Sprout :size="16" aria-hidden="true" />
          Add a farm first
        </Button>
      </EmptyState>
    </div>

    <div v-else class="grid gap-4">
      <ManageProduceCard
        v-for="listing in listings"
        :key="listing.id"
        :listing="listing"
        :busy="deletingId === listing.id"
        @edit="openEdit"
        @delete="confirmDelete"
      />
    </div>

    <!-- Add / edit dialog -->
    <Dialog
      v-model:visible="dialogOpen"
      modal
      :draggable="false"
      :closable="!saving"
      :header="dialogTitle"
      class="farm-dialog"
      :style="{ width: 'min(46rem, 94vw)' }"
      @hide="onDialogHide"
    >
      <form id="produce-form" class="space-y-6 py-1" novalidate @submit.prevent="submitForm">
        <div
          v-if="formError"
          class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ formError }}</span>
        </div>

        <div
          v-if="editingRejected"
          class="flex items-start gap-2.5 rounded-xl border border-harvest-200 bg-harvest-50 px-4 py-3 text-sm leading-relaxed text-harvest-900"
          role="note"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>
            This listing was rejected<template v-if="editingListing?.rejection_reason">: “{{ editingListing.rejection_reason }}”</template>.
            Make the requested changes and save to resubmit it for admin review.
          </span>
        </div>

        <!-- Listing details -->
        <div class="grid gap-5 sm:grid-cols-2">
          <FormField label="Produce title" for-id="produce-title" :error="fieldError(formErrors, 'title')" required class="sm:col-span-2">
            <InputText
              id="produce-title"
              v-model="form.title"
              type="text"
              maxlength="120"
              placeholder="e.g. Organic Alphonso Mangoes"
              :invalid="Boolean(fieldError(formErrors, 'title'))"
            />
          </FormField>

          <FormField label="Category" for-id="produce-category" :error="fieldError(formErrors, 'product_category_id')" required>
            <Select
              input-id="produce-category"
              v-model="form.product_category_id"
              :options="categoryOptions"
              option-label="label"
              option-value="value"
              placeholder="Select category"
              filter
              filter-placeholder="Search categories"
              :invalid="Boolean(fieldError(formErrors, 'product_category_id'))"
            />
          </FormField>

          <FormField label="Farm" for-id="produce-farm" :error="fieldError(formErrors, 'farm_id')" required>
            <Select
              input-id="produce-farm"
              v-model="form.farm_id"
              :options="farmOptions"
              option-label="label"
              option-value="value"
              placeholder="Select farm"
              :invalid="Boolean(fieldError(formErrors, 'farm_id'))"
            />
          </FormField>

          <div class="sm:col-span-2">
            <FormField
              label="Description"
              for-id="produce-description"
              :error="fieldError(formErrors, 'description')"
              hint="At least 10 characters. Mention variety, grade or harvest details buyers should know."
              required
            >
              <Textarea
                id="produce-description"
                v-model="form.description"
                rows="3"
                auto-resize
                maxlength="2000"
                placeholder="Share variety, grade, harvest timing and how the produce was grown."
                :invalid="Boolean(fieldError(formErrors, 'description'))"
              />
            </FormField>
          </div>
        </div>

        <!-- Pricing and stock -->
        <div>
          <h3 class="text-sm font-bold text-ink">Pricing and stock</h3>
          <p class="mb-3 mt-0.5 text-xs text-muted">Buyers see the price per unit and available quantity on the marketplace.</p>
          <div class="grid gap-5 sm:grid-cols-3">
            <FormField label="Unit" for-id="produce-unit" :error="fieldError(formErrors, 'unit')" required>
              <Select
                input-id="produce-unit"
                v-model="form.unit"
                :options="PRODUCE_UNITS"
                option-label="label"
                option-value="value"
                placeholder="Select unit"
                :invalid="Boolean(fieldError(formErrors, 'unit'))"
              />
            </FormField>

            <FormField label="Price per unit (₹)" for-id="produce-price" :error="fieldError(formErrors, 'price_per_unit')" required>
              <InputNumber
                input-id="produce-price"
                v-model="form.price_per_unit"
                mode="decimal"
                :min="0.01"
                :max="999999.99"
                :min-fraction-digits="2"
                :max-fraction-digits="2"
                :use-grouping="false"
                placeholder="e.g. 45.00"
                :invalid="Boolean(fieldError(formErrors, 'price_per_unit'))"
              />
            </FormField>

            <FormField label="Available stock" for-id="produce-quantity" :error="fieldError(formErrors, 'available_quantity')" required>
              <InputNumber
                input-id="produce-quantity"
                v-model="form.available_quantity"
                mode="decimal"
                :min="0"
                :max="999999.99"
                :min-fraction-digits="0"
                :max-fraction-digits="2"
                :use-grouping="false"
                placeholder="e.g. 250"
                :invalid="Boolean(fieldError(formErrors, 'available_quantity'))"
              />
            </FormField>
          </div>
          <p class="mt-2 text-xs leading-relaxed text-muted">
            Listings stay public only while stock is above zero. Editing an approved listing keeps it approved;
            editing a rejected listing resubmits it for review.
          </p>
        </div>

        <!-- Photographs -->
        <div>
          <div class="flex items-center justify-between gap-3">
            <div>
              <h3 class="text-sm font-bold text-ink">Photographs</h3>
              <p class="mt-0.5 text-xs text-muted">JPG, PNG or WebP, up to 4 MB each.</p>
            </div>
            <span class="shrink-0 rounded-full bg-cream px-2.5 py-0.5 text-xs font-bold text-muted ring-1 ring-inset ring-brand-100">
              {{ totalImageCount }} of {{ MAX_PRODUCE_IMAGES }}
            </span>
          </div>

          <div v-if="totalImageCount > 0" class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
            <!-- Existing server images -->
            <div
              v-for="(image, index) in existingImages"
              :key="`existing-${image.id}`"
              class="group relative aspect-square overflow-hidden rounded-xl border border-brand-100 bg-cream"
            >
              <img
                :src="image.url"
                :alt="image.original_name || 'Produce photograph'"
                class="h-full w-full object-cover transition"
                :class="image.removed ? 'opacity-30 grayscale' : ''"
              />
              <button
                type="button"
                class="absolute right-1.5 top-1.5 grid h-7 w-7 place-items-center rounded-lg shadow-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                :class="
                  image.removed
                    ? 'bg-white text-brand-800 hover:bg-brand-50'
                    : 'bg-white/90 text-red-600 hover:bg-red-600 hover:text-white'
                "
                :aria-label="image.removed ? `Keep ${image.original_name || 'photograph'}` : `Remove ${image.original_name || 'photograph'}`"
                :title="image.removed ? 'Undo removal' : 'Remove photo'"
                :disabled="saving"
                @click="toggleExisting(index)"
              >
                <RotateCcw v-if="image.removed" :size="13" aria-hidden="true" />
                <X v-else :size="14" aria-hidden="true" />
              </button>
              <span
                v-if="image.removed"
                class="pointer-events-none absolute inset-x-0 bottom-0 bg-ink/70 py-1 text-center text-[10px] font-bold uppercase tracking-wider text-white"
              >
                Will be removed
              </span>
            </div>

            <!-- Newly selected images -->
            <div
              v-for="(item, index) in newFiles"
              :key="`new-${index}-${item.url}`"
              class="relative aspect-square overflow-hidden rounded-xl border-2 border-dashed border-brand-300 bg-brand-50/50"
            >
              <img :src="item.url" :alt="item.file.name" class="h-full w-full object-cover" />
              <span class="absolute inset-x-0 bottom-0 bg-brand-900/75 px-1 py-0.5 text-center text-[10px] font-bold uppercase tracking-wider text-white">
                New
              </span>
              <button
                type="button"
                class="absolute right-1.5 top-1.5 grid h-7 w-7 place-items-center rounded-lg bg-white/90 text-red-600 shadow-sm transition hover:bg-red-600 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                :aria-label="`Remove ${item.file.name}`"
                title="Remove photo"
                :disabled="saving"
                @click="removeNewFile(index)"
              >
                <X :size="14" aria-hidden="true" />
              </button>
            </div>
          </div>

          <div class="mt-3 flex flex-wrap items-center gap-3">
            <input
              ref="fileInput"
              id="produce-photos"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              multiple
              class="sr-only"
              :disabled="!canAddImages || saving"
              @change="onFilesSelected"
            />
            <label
              v-if="canAddImages"
              for="produce-photos"
              class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-xs font-bold text-brand-800 transition hover:bg-brand-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-brand-600"
              :class="saving ? 'pointer-events-none opacity-50' : ''"
            >
              <ImagePlus :size="14" aria-hidden="true" />
              {{ totalImageCount ? 'Add more photos' : 'Choose photos' }}
            </label>
            <span v-else class="text-xs font-semibold text-muted">
              Photo limit reached. Remove a photo to add another.
            </span>
          </div>

          <p v-if="imageError" class="field-error" role="alert">{{ imageError }}</p>
          <p v-if="fieldError(formErrors, 'images') || fieldError(formErrors, 'images.0')" class="field-error" role="alert">
            {{ fieldError(formErrors, 'images') || fieldError(formErrors, 'images.0') }}
          </p>
        </div>
      </form>

      <template #footer>
        <div class="flex flex-wrap justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="saving" @click="dialogOpen = false">Cancel</Button>
          <Button type="submit" form="produce-form" :loading="saving" :disabled="saving">
            {{
              saving
                ? 'Saving…'
                : isEditing
                  ? editingRejected
                    ? 'Save and resubmit'
                    : 'Save changes'
                  : 'Submit for review'
            }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
