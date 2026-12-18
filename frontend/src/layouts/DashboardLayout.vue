<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import { House, Menu } from '@lucide/vue'
import Drawer from 'primevue/drawer'
import DashboardSidebar from './parts/DashboardSidebar.vue'
import { useAuthStore } from '@/stores/auth'
import { initials, roleLabel } from '@/utils/format'

const auth = useAuthStore()
const route = useRoute()
const drawerOpen = ref(false)

watch(
  () => route.fullPath,
  () => {
    drawerOpen.value = false
  },
)

const activeRole = computed(() => {
  const path = route.path
  if (path.startsWith('/farmer')) return 'farmer'
  if (path.startsWith('/buyer')) return 'buyer'
  if (path.startsWith('/equipment-owner')) return 'equipment_owner'
  if (path.startsWith('/admin')) return 'super_admin'
  return auth.primaryRole
})

const userName = computed(() => auth.user?.name ?? 'Account')
</script>

<template>
  <div class="min-h-screen bg-cream">
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-72 border-r border-brand-100 lg:block">
      <DashboardSidebar />
    </aside>

    <Drawer
      v-model:visible="drawerOpen"
      position="left"
      :style="{ width: '18rem' }"
      :pt="{ header: { style: 'display: none' }, content: { style: 'padding: 0' } }"
    >
      <DashboardSidebar @navigate="drawerOpen = false" />
    </Drawer>

    <div class="flex min-h-screen flex-col lg:pl-72">
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-brand-100 bg-cream/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
          <button
            type="button"
            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-brand-100 bg-white text-brand-800 transition hover:bg-brand-50 lg:hidden"
            aria-label="Open navigation menu"
            @click="drawerOpen = true"
          >
            <Menu :size="20" aria-hidden="true" />
          </button>
          <div class="min-w-0">
            <p class="truncate text-[11px] font-bold uppercase tracking-[0.12em] text-brand-600">
              {{ roleLabel(activeRole) }} workspace
            </p>
            <h1 class="truncate text-lg font-bold leading-tight text-ink">{{ route.meta.title }}</h1>
          </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
          <RouterLink
            :to="{ name: 'home' }"
            class="hidden items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold text-muted transition hover:bg-brand-50 hover:text-brand-800 sm:inline-flex"
          >
            <House :size="16" aria-hidden="true" />
            Public site
          </RouterLink>
          <span
            class="grid h-9 w-9 place-items-center overflow-hidden rounded-full bg-brand-100 text-xs font-bold text-brand-800 lg:hidden"
            aria-hidden="true"
          >
            <img
              v-if="auth.user?.avatar_url"
              :src="auth.user.avatar_url"
              alt=""
              class="h-full w-full object-cover"
            />
            <template v-else>{{ initials(userName) }}</template>
          </span>
        </div>
      </header>

      <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <div class="mx-auto w-full max-w-6xl">
          <RouterView />
        </div>
      </main>
    </div>
  </div>
</template>
