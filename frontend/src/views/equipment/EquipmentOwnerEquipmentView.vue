<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  CircleAlert,
  ImagePlus,
  MapPin,
  Plus,
  RotateCcw,
  Tractor,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Checkbox from 'primevue/checkbox'
import Dialog from 'primevue/dialog'
import InputNumber from 'primevue/inputnumber'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import LocationSelects from '@/components/common/LocationSelects.vue'
import ManageEquipmentCard from '@/components/equipment/ManageEquipmentCard.vue'
import { listEquipmentCategories } from '@/services/equipment.service'
import {
  createListing,
  deleteListing,
  listOwnListings,
  updateListing,
} from '@/services/equipmentOwner.service'
import { useAuthStore } from '@/stores/auth'
import {
  EQUIPMENT_IMAGE_TYPES,
  MAX_EQUIPMENT_IMAGES,
  MAX_IMAGE_BYTES,
} from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import { pluralize } from '@/utils/format'

const auth = useAuthStore()
const toast = useToast()
const confirm = useConfirm()

const listings = ref([])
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
  equipment_category_id: null,
  title: '',
  description: '',
  brand: '',
  model: '',
  price_per_day: null,
  state_id: null,
  district_id: null,
  taluka_id: null,
  village_id: null,
  is_available: true,
})

const isEditing = computed(() => editingId.value !== null)
const editingListing = computed(() => listings.value.find((listing) => listing.id === editingId.value) ?? null)
const editingRejected = computed(() => editingListing.value?.status === 'rejected')
const categoryOptions = computed(() =>
  categories.value.map((category) => ({ label: category.name, value: category.id })),
)
const keptExistingCount = computed(() => existingImages.value.filter((image) => !image.removed).length)
const totalImageCount = computed(() => keptExistingCount.value + newFiles.value.length)
const canAddImages = computed(() => totalImageCount.value < MAX_EQUIPMENT_IMAGES)
const dialogTitle = computed(() => {
  if (!isEditing.value) return 'List new equipment'
  return editingRejected.value ? 'Edit and resubmit equipment listing' : 'Edit equipment listing'
})

async function fetchListings() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await listOwnListings()
    listings.value = data.data ?? []
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load your equipment listings right now.').message
    listings.value = []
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

async function loadAll() {
  await Promise.all([fetchListings(), fetchCategories()])
}

function releasePreviews() {
  for (const item of newFiles.value) {
    URL.revokeObjectURL(item.url)
  }
  newFiles.value = []
}

function resetForm() {
  const ownerLocation = auth.equipmentOwnerProfile?.location
  form.equipment_category_id = null
  form.title = ''
  form.description = ''
  form.brand = ''
  form.model = ''
  form.price_per_day = null
  form.state_id = ownerLocation?.state_id ?? null
  form.district_id = ownerLocation?.district_id ?? null
  form.taluka_id = ownerLocation?.taluka_id ?? null
  form.village_id = ownerLocation?.village_id ?? null
  form.is_available = true
  formErrors.value = {}
  formError.value = ''
  imageError.value = ''
  existingImages.value = []
  releasePreviews()
  if (fileInput.value) fileInput.value.value = ''
}

function openCreate() {
  editingId.value = null
  resetForm()
  dialogOpen.value = true
}

function openEdit(listing) {
  editingId.value = listing.id
  resetForm()
  form.equipment_category_id = listing.category?.id ?? null
  form.title = listing.title ?? ''
  form.description = listing.description ?? ''
  form.brand = listing.brand ?? ''
  form.model = listing.model ?? ''
  form.price_per_day = Number(listing.price_per_day)
  form.state_id = listing.location?.state_id ?? null
  form.district_id = listing.location?.district_id ?? null
  form.taluka_id = listing.location?.taluka_id ?? null
  form.village_id = listing.location?.village_id ?? null
  form.is_available = Boolean(listing.is_available)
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
    if (totalImageCount.value + accepted.length >= MAX_EQUIPMENT_IMAGES) {
      imageError.value = `A listing can have at most ${MAX_EQUIPMENT_IMAGES} photographs. Remove one before adding more.`
      break
    }
    if (!EQUIPMENT_IMAGE_TYPES.includes(file.type)) {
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

  if (totalImageCount.value > MAX_EQUIPMENT_IMAGES) {
    imageError.value = `A listing can have at most ${MAX_EQUIPMENT_IMAGES} photographs.`
    return
  }

  const data = new FormData()
  if (isEditing.value) data.append('_method', 'PUT')
  data.append(
    'equipment_category_id',
    form.equipment_category_id ? String(form.equipment_category_id) : '',
  )
  data.append('title', form.title.trim())
  data.append('description', form.description.trim())
  data.append('brand', form.brand.trim())
  data.append('model', form.model.trim())
  data.append(
    'price_per_day',
    form.price_per_day === null || form.price_per_day === undefined ? '' : String(form.price_per_day),
  )
  data.append('state_id', form.state_id ? String(form.state_id) : '')
  data.append('district_id', form.district_id ? String(form.district_id) : '')
  data.append('taluka_id', form.taluka_id ? String(form.taluka_id) : '')
  data.append('village_id', form.village_id ? String(form.village_id) : '')
  data.append('is_available', form.is_available ? '1' : '0')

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
      ? await updateListing(editingId.value, data)
      : await createListing(data)

    const wasRejected = editingRejected.value
    toast.add({
      severity: 'success',
      summary: isEditing.value
        ? wasRejected
          ? 'Listing resubmitted'
          : 'Listing updated'
        : 'Listing submitted',
      detail: response.data.message ?? 'Your equipment listing has been saved.',
      life: 3500,
    })
    dialogOpen.value = false
    await fetchListings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to save this equipment listing right now. Please try again.')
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
    header: 'Remove this equipment listing?',
    message: `"${listing.title}" and its photographs will be permanently removed. Any bookings linked to it may be affected. This cannot be undone.`,
    acceptProps: { label: 'Remove listing', severity: 'danger' },
    rejectProps: { label: 'Keep listing', severity: 'secondary', outlined: true },
    accept: () => performDelete(listing),
  })
}

async function performDelete(listing) {
  deletingId.value = listing.id
  try {
    const response = await deleteListing(listing.id)
    toast.add({
      severity: 'success',
      summary: 'Listing removed',
      detail: response.data.message ?? 'The equipment listing has been removed.',
      life: 3200,
    })
    await fetchListings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to remove this equipment listing right now. Please try again.')
    toast.add({
      severity: 'error',
      summary: 'Could not remove listing',
      detail: fieldError(apiError.errors, 'equipment') || apiError.message,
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
          List your tractors, harvesters, rotavators and other farm equipment with a category, daily rental
          price and location. Every new or edited listing is reviewed by the admin team before it appears in
          the public equipment rental catalog.
        </p>
        <p v-if="!loading && !error" class="mt-1 text-sm font-semibold text-ink">
          {{ pluralize(listings.length, 'equipment listing') }} on record
        </p>
      </div>
      <Button class="shrink-0" :disabled="loading" @click="openCreate">
        <Plus :size="16" aria-hidden="true" />
        List equipment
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
      <ErrorState title="We couldn't load your equipment listings" :message="error" @retry="fetchListings" />
    </div>

    <div v-else-if="listings.length === 0" class="surface-card">
      <EmptyState
        :icon="Tractor"
        title="No equipment listings yet"
        description="List your first machine with its category, daily rental price, location and photographs. The admin team reviews each listing before it appears in the equipment rental catalog."
      >
        <Button @click="openCreate">
          <Plus :size="16" aria-hidden="true" />
          List your first equipment
        </Button>
      </EmptyState>
    </div>

    <div v-else class="grid gap-4">
      <ManageEquipmentCard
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
      <form id="equipment-form" class="space-y-6 py-1" novalidate @submit.prevent="submitForm">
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
          class="flex items-start gap-2.5 rounded-xl border border-harvest-100 bg-harvest-50 px-4 py-3 text-sm leading-relaxed text-harvest-700"
          role="note"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>
            This listing was rejected<template v-if="editingListing?.rejection_reason">: “{{ editingListing.rejection_reason }}”</template>.
            Make the requested changes and save to resubmit it for admin review.
          </span>
        </div>

        <!-- Equipment details -->
        <div class="grid gap-5 sm:grid-cols-2">
          <FormField label="Equipment title" for-id="equipment-title" :error="fieldError(formErrors, 'title')" required class="sm:col-span-2">
            <InputText
              id="equipment-title"
              v-model="form.title"
              type="text"
              maxlength="120"
              placeholder="e.g. Mahindra 575 DI Tractor with Rotavator"
              :invalid="Boolean(fieldError(formErrors, 'title'))"
            />
          </FormField>

          <FormField label="Category" for-id="equipment-category" :error="fieldError(formErrors, 'equipment_category_id')" required>
            <Select
              input-id="equipment-category"
              v-model="form.equipment_category_id"
              :options="categoryOptions"
              option-label="label"
              option-value="value"
              placeholder="Select category"
              filter
              filter-placeholder="Search categories"
              :invalid="Boolean(fieldError(formErrors, 'equipment_category_id'))"
            />
          </FormField>

          <div class="sm:col-span-2">
            <FormField
              label="Description"
              for-id="equipment-description"
              :error="fieldError(formErrors, 'description')"
              hint="At least 10 characters. Mention condition, capacity, attachments or operator details."
              required
            >
              <Textarea
                id="equipment-description"
                v-model="form.description"
                rows="3"
                auto-resize
                maxlength="2000"
                placeholder="Describe the machine, its condition, what it is best suited for and any operator or attachment included."
                :invalid="Boolean(fieldError(formErrors, 'description'))"
              />
            </FormField>
          </div>

          <FormField label="Brand" for-id="equipment-brand" :error="fieldError(formErrors, 'brand')" optional>
            <InputText
              id="equipment-brand"
              v-model="form.brand"
              type="text"
              maxlength="80"
              placeholder="e.g. Mahindra"
              :invalid="Boolean(fieldError(formErrors, 'brand'))"
            />
          </FormField>

          <FormField label="Model" for-id="equipment-model" :error="fieldError(formErrors, 'model')" optional>
            <InputText
              id="equipment-model"
              v-model="form.model"
              type="text"
              maxlength="80"
              placeholder="e.g. 575 DI"
              :invalid="Boolean(fieldError(formErrors, 'model'))"
            />
          </FormField>
        </div>

        <!-- Pricing and availability -->
        <div>
          <h3 class="text-sm font-bold text-ink">Pricing and availability</h3>
          <p class="mb-3 mt-0.5 text-xs text-muted">
            Farmers see the daily rental price and availability on the equipment rental catalog.
          </p>
          <div class="grid gap-5 sm:grid-cols-2">
            <FormField label="Rental price per day (₹)" for-id="equipment-price" :error="fieldError(formErrors, 'price_per_day')" required>
              <InputNumber
                input-id="equipment-price"
                v-model="form.price_per_day"
                mode="decimal"
                :min="0.01"
                :max="99999.99"
                :min-fraction-digits="2"
                :max-fraction-digits="2"
                :use-grouping="false"
                placeholder="e.g. 1800.00"
                :invalid="Boolean(fieldError(formErrors, 'price_per_day'))"
              />
            </FormField>

            <div>
              <span class="field-label">Booking availability</span>
              <label
                for="equipment-available"
                class="flex items-start gap-2.5 rounded-xl border border-brand-100 bg-cream/70 px-4 py-3 text-sm text-ink"
              >
                <Checkbox
                  v-model="form.is_available"
                  input-id="equipment-available"
                  binary
                  :invalid="Boolean(fieldError(formErrors, 'is_available'))"
                  class="mt-0.5"
                />
                <span>
                  <span class="block font-semibold">Available for booking</span>
                  <span class="mt-0.5 block text-xs leading-relaxed text-muted">
                    Uncheck to pause bookings without deleting the listing. Paused equipment is hidden from
                    the public catalog.
                  </span>
                </span>
              </label>
              <p v-if="fieldError(formErrors, 'is_available')" class="field-error" role="alert">
                {{ fieldError(formErrors, 'is_available') }}
              </p>
            </div>
          </div>
          <p class="mt-2 text-xs leading-relaxed text-muted">
            Editing an approved listing keeps it approved; editing a rejected listing resubmits it for
            review.
          </p>
        </div>

        <!-- Location -->
        <div>
          <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
            <MapPin :size="16" class="text-brand-600" aria-hidden="true" />
            Equipment location
          </h3>
          <p class="mb-3 mt-0.5 text-xs text-muted">
            Where the equipment is kept. Farmers use this to find machines near their village.
          </p>
          <LocationSelects
            v-model:stateId="form.state_id"
            v-model:districtId="form.district_id"
            v-model:talukaId="form.taluka_id"
            v-model:villageId="form.village_id"
            :errors="formErrors"
            :disabled="saving"
            id-prefix="equipment-location"
            required
          />
        </div>

        <!-- Photographs -->
        <div>
          <div class="flex items-center justify-between gap-3">
            <div>
              <h3 class="text-sm font-bold text-ink">Photographs</h3>
              <p class="mt-0.5 text-xs text-muted">JPG, PNG or WebP, up to 4 MB each.</p>
            </div>
            <span class="shrink-0 rounded-full bg-cream px-2.5 py-0.5 text-xs font-bold text-muted ring-1 ring-inset ring-brand-100">
              {{ totalImageCount }} of {{ MAX_EQUIPMENT_IMAGES }}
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
                :alt="image.original_name || 'Equipment photograph'"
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
              id="equipment-photos"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              multiple
              class="sr-only"
              :disabled="!canAddImages || saving"
              @change="onFilesSelected"
            />
            <label
              v-if="canAddImages"
              for="equipment-photos"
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
          <Button type="submit" form="equipment-form" :loading="saving" :disabled="saving">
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
