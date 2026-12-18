<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  CircleAlert,
  ImagePlus,
  Plus,
  RotateCcw,
  Sprout,
  Star,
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
import FarmCard from '@/components/farms/FarmCard.vue'
import { createFarm, deleteFarm, listFarms, updateFarm } from '@/services/farm.service'
import { useAuthStore } from '@/stores/auth'
import {
  FARM_IMAGE_TYPES,
  IRRIGATION_TYPES,
  LAND_UNITS,
  MAX_FARM_IMAGES,
  MAX_IMAGE_BYTES,
} from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import { pluralize } from '@/utils/format'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const auth = useAuthStore()

const farms = ref([])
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
  farm_name: '',
  total_land_area: null,
  land_unit: 'acre',
  irrigation_type: null,
  state_id: null,
  district_id: null,
  taluka_id: null,
  village_id: null,
  address: '',
  is_primary: false,
})

const isEditing = computed(() => editingId.value !== null)
const editingFarm = computed(() => farms.value.find((farm) => farm.id === editingId.value) ?? null)
const isEditingPrimary = computed(() => Boolean(editingFarm.value?.is_primary))
const isFirstFarm = computed(() => farms.value.length === 0)
const keptExistingCount = computed(() => existingImages.value.filter((image) => !image.removed).length)
const totalImageCount = computed(() => keptExistingCount.value + newFiles.value.length)
const canAddImages = computed(() => totalImageCount.value < MAX_FARM_IMAGES)
const dialogTitle = computed(() => (isEditing.value ? 'Edit farm' : 'Add a new farm'))

async function fetchFarms() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await listFarms()
    farms.value = data.data ?? []
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load your farms right now.').message
    farms.value = []
  } finally {
    loading.value = false
  }
}

function releasePreviews() {
  for (const item of newFiles.value) {
    URL.revokeObjectURL(item.url)
  }
  newFiles.value = []
}

function resetForm() {
  form.farm_name = ''
  form.total_land_area = null
  form.land_unit = 'acre'
  form.irrigation_type = null
  form.state_id = null
  form.district_id = null
  form.taluka_id = null
  form.village_id = null
  form.address = ''
  form.is_primary = false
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
  const location = auth.farmerProfile?.location
  if (location) {
    form.state_id = location.state_id ?? null
    form.district_id = location.district_id ?? null
    form.taluka_id = location.taluka_id ?? null
    form.village_id = location.village_id ?? null
  }
  dialogOpen.value = true
}

function openEdit(farm) {
  editingId.value = farm.id
  resetForm()
  form.farm_name = farm.farm_name
  form.total_land_area = Number(farm.total_land_area)
  form.land_unit = farm.land_unit
  form.irrigation_type = farm.irrigation_type ?? null
  form.state_id = farm.location?.state_id ?? null
  form.district_id = farm.location?.district_id ?? null
  form.taluka_id = farm.location?.taluka_id ?? null
  form.village_id = farm.location?.village_id ?? null
  form.address = farm.address ?? ''
  form.is_primary = Boolean(farm.is_primary)
  existingImages.value = (farm.images ?? []).map((image) => ({ ...image, removed: false }))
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
    if (totalImageCount.value + accepted.length >= MAX_FARM_IMAGES) {
      imageError.value = `A farm can have at most ${MAX_FARM_IMAGES} photographs. Remove one before adding more.`
      break
    }
    if (!FARM_IMAGE_TYPES.includes(file.type)) {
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

  const data = new FormData()
  if (isEditing.value) data.append('_method', 'PUT')
  data.append('farm_name', form.farm_name.trim())
  data.append(
    'total_land_area',
    form.total_land_area === null || form.total_land_area === undefined ? '' : String(form.total_land_area),
  )
  data.append('land_unit', form.land_unit ?? '')
  data.append('irrigation_type', form.irrigation_type ?? '')
  data.append('state_id', form.state_id ? String(form.state_id) : '')
  data.append('district_id', form.district_id ? String(form.district_id) : '')
  data.append('taluka_id', form.taluka_id ? String(form.taluka_id) : '')
  data.append('village_id', form.village_id ? String(form.village_id) : '')
  data.append('address', form.address.trim())

  if (isEditing.value) {
    data.append('is_primary', form.is_primary ? '1' : '0')
    for (const image of existingImages.value) {
      if (image.removed) data.append('remove_image_ids[]', String(image.id))
    }
  } else {
    data.append('is_primary', form.is_primary || isFirstFarm.value ? '1' : '0')
  }

  for (const item of newFiles.value) {
    data.append('images[]', item.file)
  }

  saving.value = true
  try {
    const response = isEditing.value
      ? await updateFarm(editingId.value, data)
      : await createFarm(data)

    toast.add({
      severity: 'success',
      summary: isEditing.value ? 'Farm updated' : 'Farm added',
      detail: response.data.message ?? 'Your farm has been saved.',
      life: 3200,
    })
    dialogOpen.value = false
    await fetchFarms()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to save this farm right now. Please try again.')
    formErrors.value = apiError.errors

    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      formError.value = apiError.message
    }
  } finally {
    saving.value = false
  }
}

function confirmDelete(farm) {
  confirm.require({
    header: 'Remove this farm?',
    message: `"${farm.farm_name}" and its photographs will be permanently removed. You must keep at least one farm on your profile.`,
    acceptProps: { label: 'Remove farm', severity: 'danger' },
    rejectProps: { label: 'Keep farm', severity: 'secondary', outlined: true },
    accept: () => performDelete(farm),
  })
}

async function performDelete(farm) {
  deletingId.value = farm.id
  try {
    const response = await deleteFarm(farm.id)
    toast.add({
      severity: 'success',
      summary: 'Farm removed',
      detail: response.data.message ?? 'The farm has been removed.',
      life: 3200,
    })
    await fetchFarms()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to remove this farm right now. Please try again.')
    toast.add({
      severity: 'error',
      summary: 'Could not remove farm',
      detail: fieldError(apiError.errors, 'farm') || apiError.message,
      life: 4500,
    })
  } finally {
    deletingId.value = null
  }
}

onMounted(async () => {
  await fetchFarms()
  if (route.query.new === '1' && !error.value) {
    router.replace({ name: 'farmer-farms' }).catch(() => {})
    openCreate()
  }
})

onBeforeUnmount(releasePreviews)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <p class="text-sm leading-relaxed text-muted">
          Keep your farm records accurate — they appear on your public farmer profile once your account is
          verified.
        </p>
        <p v-if="!loading && !error" class="mt-1 text-sm font-semibold text-ink">
          {{ pluralize(farms.length, 'farm') }} on record
        </p>
      </div>
      <Button class="shrink-0" :disabled="loading" @click="openCreate">
        <Plus :size="16" aria-hidden="true" />
        Add farm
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
      <ErrorState title="We couldn't load your farms" :message="error" @retry="fetchFarms" />
    </div>

    <div v-else-if="farms.length === 0" class="surface-card">
      <EmptyState
        :icon="Sprout"
        title="No farms added yet"
        description="Add your first farm with its land area, location and photographs."
      >
        <Button @click="openCreate">
          <Plus :size="16" aria-hidden="true" />
          Add your first farm
        </Button>
      </EmptyState>
    </div>

    <div v-else class="grid gap-4">
      <FarmCard
        v-for="farm in farms"
        :key="farm.id"
        :farm="farm"
        actions
        :busy="deletingId === farm.id"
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
      <form id="farm-form" class="space-y-6 py-1" novalidate @submit.prevent="submitForm">
        <div
          v-if="formError"
          class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ formError }}</span>
        </div>

        <!-- Farm details -->
        <div class="grid gap-5 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <FormField label="Farm name" for-id="farm-name" :error="fieldError(formErrors, 'farm_name')" required>
              <InputText
                id="farm-name"
                v-model="form.farm_name"
                type="text"
                placeholder="e.g. Patil Family Farm"
                :invalid="Boolean(fieldError(formErrors, 'farm_name'))"
              />
            </FormField>
          </div>

          <FormField
            label="Total land area"
            for-id="farm-land-area"
            :error="fieldError(formErrors, 'total_land_area')"
            required
          >
            <InputNumber
              input-id="farm-land-area"
              v-model="form.total_land_area"
              mode="decimal"
              :min="0"
              :max="100000"
              :min-fraction-digits="0"
              :max-fraction-digits="2"
              :use-grouping="false"
              placeholder="e.g. 2.5"
              :invalid="Boolean(fieldError(formErrors, 'total_land_area'))"
            />
          </FormField>

          <FormField label="Land unit" for-id="farm-land-unit" :error="fieldError(formErrors, 'land_unit')" required>
            <Select
              input-id="farm-land-unit"
              v-model="form.land_unit"
              :options="LAND_UNITS"
              option-label="label"
              option-value="value"
              placeholder="Select unit"
              :invalid="Boolean(fieldError(formErrors, 'land_unit'))"
            />
          </FormField>

          <FormField
            label="Irrigation type"
            for-id="farm-irrigation"
            :error="fieldError(formErrors, 'irrigation_type')"
            optional
            class="sm:col-span-2"
          >
            <Select
              input-id="farm-irrigation"
              v-model="form.irrigation_type"
              :options="IRRIGATION_TYPES"
              option-label="label"
              option-value="value"
              placeholder="Select irrigation type"
              show-clear
              :invalid="Boolean(fieldError(formErrors, 'irrigation_type'))"
            />
          </FormField>
        </div>

        <!-- Location -->
        <div>
          <h3 class="text-sm font-bold text-ink">Farm location</h3>
          <p class="mb-3 mt-0.5 text-xs text-muted">Where is this farm situated?</p>
          <LocationSelects
            v-model:stateId="form.state_id"
            v-model:districtId="form.district_id"
            v-model:talukaId="form.taluka_id"
            v-model:villageId="form.village_id"
            :errors="formErrors"
            :disabled="saving"
            id-prefix="farm-location"
            required
          />

          <div class="mt-4">
            <FormField label="Address or landmark" for-id="farm-address" :error="fieldError(formErrors, 'address')" optional>
              <Textarea
                id="farm-address"
                v-model="form.address"
                rows="2"
                auto-resize
                placeholder="Directions, survey number or nearby landmark (optional)"
                :invalid="Boolean(fieldError(formErrors, 'address'))"
              />
            </FormField>
          </div>
        </div>

        <!-- Primary toggle -->
        <div class="rounded-xl bg-cream p-4 ring-1 ring-inset ring-brand-100/70">
          <p v-if="isFirstFarm" class="flex items-start gap-2 text-sm text-muted">
            <Star :size="16" class="mt-0.5 shrink-0 text-harvest-500" aria-hidden="true" />
            <span>Your first farm automatically becomes your <strong class="font-semibold text-ink">primary farm</strong>.</span>
          </p>
          <p v-else-if="isEditingPrimary" class="flex items-start gap-2 text-sm text-muted">
            <Star :size="16" class="mt-0.5 shrink-0 text-harvest-500" aria-hidden="true" />
            <span>
              This is your <strong class="font-semibold text-ink">primary farm</strong>, so it can't be demoted.
              To change your primary farm, edit another farm and mark it as primary.
            </span>
          </p>
          <div v-else class="flex items-start gap-3">
            <Checkbox v-model="form.is_primary" input-id="farm-primary" binary :disabled="saving" class="mt-0.5" />
            <div>
              <label for="farm-primary" class="text-sm font-semibold text-ink">Make this my primary farm</label>
              <p class="mt-0.5 text-xs leading-relaxed text-muted">
                The primary farm is highlighted on your profile. Only one farm can be primary.
              </p>
            </div>
          </div>
        </div>

        <!-- Photographs -->
        <div>
          <div class="flex items-center justify-between gap-3">
            <div>
              <h3 class="text-sm font-bold text-ink">Photographs</h3>
              <p class="mt-0.5 text-xs text-muted">JPG, PNG or WebP, up to 4 MB each.</p>
            </div>
            <span class="shrink-0 rounded-full bg-cream px-2.5 py-0.5 text-xs font-bold text-muted ring-1 ring-inset ring-brand-100">
              {{ totalImageCount }} of {{ MAX_FARM_IMAGES }}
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
                :alt="image.original_name || 'Farm photograph'"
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
              id="farm-photos"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              multiple
              class="sr-only"
              :disabled="!canAddImages || saving"
              @change="onFilesSelected"
            />
            <label
              v-if="canAddImages"
              for="farm-photos"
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
          <Button type="submit" form="farm-form" :loading="saving" :disabled="saving">
            {{ saving ? 'Saving…' : isEditing ? 'Save changes' : 'Add farm' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
