<script setup>
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from '@lucide/vue'

const props = defineProps({
  meta: { type: Object, default: null },
  unit: { type: String, default: 'results' },
})

const emit = defineEmits(['change'])

const currentPage = computed(() => props.meta?.current_page ?? 1)
const lastPage = computed(() => props.meta?.last_page ?? 1)
const total = computed(() => props.meta?.total ?? 0)
const from = computed(() => props.meta?.from ?? 0)
const to = computed(() => props.meta?.to ?? 0)

const pages = computed(() => {
  const last = lastPage.value
  const current = currentPage.value
  const start = Math.max(1, Math.min(current - 2, last - 4))
  const end = Math.min(last, start + 4)
  const list = []
  for (let page = start; page <= end; page++) list.push(page)
  return list
})

function go(page) {
  if (page < 1 || page > lastPage.value || page === currentPage.value) return
  emit('change', page)
}
</script>

<template>
  <nav
    v-if="meta && total > 0"
    class="flex flex-col items-center justify-between gap-3 border-t border-brand-100 px-4 py-4 sm:flex-row sm:px-6"
    aria-label="Pagination"
  >
    <p class="text-sm text-muted">
      Showing <span class="font-semibold text-ink">{{ from }}–{{ to }}</span> of
      <span class="font-semibold text-ink">{{ total }}</span> {{ unit }}
    </p>

    <div v-if="lastPage > 1" class="flex items-center gap-1.5">
      <button
        type="button"
        class="grid h-9 w-9 place-items-center rounded-lg border border-brand-100 bg-white text-brand-800 transition hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="currentPage <= 1"
        aria-label="Previous page"
        @click="go(currentPage - 1)"
      >
        <ChevronLeft :size="17" aria-hidden="true" />
      </button>

      <button
        v-for="page in pages"
        :key="page"
        type="button"
        class="h-9 min-w-9 rounded-lg px-2.5 text-sm font-semibold transition"
        :class="
          page === currentPage
            ? 'bg-brand-700 text-white shadow-sm'
            : 'border border-brand-100 bg-white text-brand-800 hover:bg-brand-50'
        "
        :aria-current="page === currentPage ? 'page' : undefined"
        :aria-label="`Go to page ${page}`"
        @click="go(page)"
      >
        {{ page }}
      </button>

      <button
        type="button"
        class="grid h-9 w-9 place-items-center rounded-lg border border-brand-100 bg-white text-brand-800 transition hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="currentPage >= lastPage"
        aria-label="Next page"
        @click="go(currentPage + 1)"
      >
        <ChevronRight :size="17" aria-hidden="true" />
      </button>
    </div>
  </nav>
</template>
