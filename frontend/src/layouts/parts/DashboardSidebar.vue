<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import {
  Activity,
  Building2,
  CalendarDays,
  ClipboardCheck,
  House,
  LayoutDashboard,
  LogOut,
  Package,
  Settings,
  ShoppingBasket,
  ShoppingCart,
  Sprout,
  Store,
  Tractor,
  UserRound,
  Users,
  Wheat,
} from '@lucide/vue'
import Button from 'primevue/button'
import AppLogo from '@/components/common/AppLogo.vue'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { initials, roleLabel } from '@/utils/format'

const emit = defineEmits(['navigate'])

const auth = useAuthStore()
const cart = useCartStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()
const loggingOut = ref(false)

onMounted(() => {
  if (auth.hasRole('buyer')) {
    cart.fetchCart().catch(() => {})
  }
})

const activeRole = computed(() => {
  const path = route.path
  if (path.startsWith('/farmer')) return 'farmer'
  if (path.startsWith('/buyer')) return 'buyer'
  if (path.startsWith('/equipment-owner')) return 'equipment_owner'
  if (path.startsWith('/admin')) return 'super_admin'
  return auth.primaryRole
})

const basePath = computed(
  () =>
    ({
      farmer: '/farmer',
      buyer: '/buyer',
      equipment_owner: '/equipment-owner',
      super_admin: '/admin',
    })[activeRole.value] ?? '/',
)

const navItems = computed(() => {
  const base = basePath.value

  switch (activeRole.value) {
    case 'farmer':
      return [
        { to: base, label: 'Overview', icon: LayoutDashboard, exact: true },
        { to: `${base}/farms`, label: 'My farms', icon: Sprout },
        { to: `${base}/produce`, label: 'My produce', icon: ShoppingBasket },
        { to: `${base}/orders`, label: 'Produce orders', icon: Package },
        { to: `${base}/rentals`, label: 'Equipment rentals', icon: Tractor },
        { to: `${base}/profile`, label: 'Farmer profile', icon: UserRound },
        { to: `${base}/account`, label: 'Account settings', icon: Settings },
      ]
    case 'buyer':
      return [
        { to: base, label: 'Overview', icon: LayoutDashboard, exact: true },
        { to: `${base}/cart`, label: 'My cart', icon: ShoppingCart, badge: cart.count },
        { to: `${base}/orders`, label: 'My orders', icon: Package },
        { to: `${base}/profile`, label: 'Buyer profile', icon: UserRound },
        { to: `${base}/account`, label: 'Account settings', icon: Settings },
      ]
    case 'equipment_owner':
      return [
        { to: base, label: 'Overview', icon: LayoutDashboard, exact: true },
        { to: `${base}/equipment`, label: 'My equipment', icon: Tractor },
        { to: `${base}/bookings`, label: 'Booking requests', icon: CalendarDays },
        { to: `${base}/profile`, label: 'Business profile', icon: Building2 },
        { to: `${base}/account`, label: 'Account settings', icon: Settings },
      ]
    case 'super_admin':
      return [
        { to: base, label: 'Overview', icon: LayoutDashboard, exact: true },
        { to: `${base}/farmers`, label: 'Farmer approvals', icon: ClipboardCheck },
        { to: `${base}/produce`, label: 'Produce moderation', icon: Store },
        { to: `${base}/equipment`, label: 'Equipment moderation', icon: Tractor },
        { to: `${base}/orders`, label: 'Produce orders', icon: Package },
        { to: `${base}/users`, label: 'Users', icon: Users },
        { to: `${base}/activity-logs`, label: 'Activity logs', icon: Activity },
        { to: `${base}/account`, label: 'Account settings', icon: Settings },
      ]
    default:
      return []
  }
})

const SPACES = {
  farmer: { to: '/farmer', label: 'Farmer workspace', icon: Sprout },
  buyer: { to: '/buyer', label: 'Buyer workspace', icon: Users },
  super_admin: { to: '/admin', label: 'Admin console', icon: ClipboardCheck },
  equipment_owner: { to: '/equipment-owner', label: 'Equipment workspace', icon: Wheat },
}

const otherSpaces = computed(() =>
  auth.roles
    .filter((role) => role !== activeRole.value && SPACES[role])
    .map((role) => SPACES[role]),
)

const publicLinks = [
  { to: { name: 'home' }, label: 'Public home', icon: House },
  { to: { name: 'marketplace' }, label: 'Produce marketplace', icon: ShoppingBasket },
  { to: { name: 'equipment' }, label: 'Equipment rental', icon: Tractor },
  { to: { name: 'farmers' }, label: 'Find farmers', icon: Wheat },
]

function isActive(item) {
  return item.exact ? route.path === item.to : route.path.startsWith(item.to)
}

const userName = computed(() => auth.user?.name ?? 'Account')
const userEmail = computed(() => auth.user?.email ?? '')

async function handleLogout() {
  if (loggingOut.value) return
  loggingOut.value = true
  try {
    await auth.logout()
    cart.reset()
    toast.add({ severity: 'success', summary: 'Signed out', detail: 'You have been signed out securely.', life: 3000 })
    await router.push({ name: 'home' })
  } finally {
    loggingOut.value = false
  }
}
</script>

<template>
  <div class="flex h-full min-h-0 flex-col bg-white">
    <div class="flex h-16 shrink-0 items-center border-b border-brand-50 px-5">
      <RouterLink :to="{ name: 'home' }" class="rounded-lg" aria-label="AgriConnect home" @click="emit('navigate')">
        <AppLogo />
      </RouterLink>
    </div>

    <div class="flex-1 overflow-y-auto px-4 py-5">
      <p class="px-3 text-[11px] font-bold uppercase tracking-[0.14em] text-muted">
        {{ roleLabel(activeRole) }} workspace
      </p>
      <nav class="mt-2.5 space-y-1" aria-label="Workspace navigation">
        <RouterLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition"
          :class="
            isActive(item)
              ? 'bg-brand-700 text-white shadow-sm'
              : 'text-brand-900/75 hover:bg-brand-50 hover:text-brand-900'
          "
          :aria-current="isActive(item) ? 'page' : undefined"
          @click="emit('navigate')"
        >
          <component :is="item.icon" :size="18" aria-hidden="true" />
          <span class="min-w-0 flex-1">{{ item.label }}</span>
          <span
            v-if="item.badge"
            class="grid h-5 min-w-5 place-items-center rounded-full px-1.5 text-[11px] font-bold"
            :class="isActive(item) ? 'bg-white/20 text-white' : 'bg-brand-100 text-brand-800'"
            :aria-label="`${item.badge} items in cart`"
          >
            {{ item.badge > 99 ? '99+' : item.badge }}
          </span>
        </RouterLink>
      </nav>

      <div v-if="otherSpaces.length" class="mt-7">
        <p class="px-3 text-[11px] font-bold uppercase tracking-[0.14em] text-muted">Your spaces</p>
        <nav class="mt-2.5 space-y-1" aria-label="Other workspaces">
          <RouterLink
            v-for="space in otherSpaces"
            :key="space.to"
            :to="space.to"
            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-brand-900/75 transition hover:bg-brand-50 hover:text-brand-900"
            @click="emit('navigate')"
          >
            <component :is="space.icon" :size="18" aria-hidden="true" />
            {{ space.label }}
          </RouterLink>
        </nav>
      </div>

      <div class="mt-7 border-t border-brand-50 pt-5">
        <p class="px-3 text-[11px] font-bold uppercase tracking-[0.14em] text-muted">Public site</p>
        <nav class="mt-2.5 space-y-1" aria-label="Public site links">
          <RouterLink
            v-for="link in publicLinks"
            :key="link.label"
            :to="link.to"
            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-brand-900/75 transition hover:bg-brand-50 hover:text-brand-900"
            @click="emit('navigate')"
          >
            <component :is="link.icon" :size="18" aria-hidden="true" />
            {{ link.label }}
          </RouterLink>
        </nav>
      </div>
    </div>

    <div class="shrink-0 border-t border-brand-50 p-4">
      <div class="flex items-center gap-3 rounded-xl bg-cream px-3 py-2.5 ring-1 ring-inset ring-brand-100/70">
        <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-100 text-sm font-bold text-brand-800">
          <img
            v-if="auth.user?.avatar_url"
            :src="auth.user.avatar_url"
            :alt="userName"
            class="h-full w-full object-cover"
          />
          <template v-else>{{ initials(userName) }}</template>
        </span>
        <div class="min-w-0">
          <p class="truncate text-sm font-bold text-ink">{{ userName }}</p>
          <p class="truncate text-xs text-muted">{{ userEmail }}</p>
        </div>
      </div>

      <Button
        severity="secondary"
        outlined
        size="small"
        class="mt-3 w-full"
        :loading="loggingOut"
        @click="handleLogout"
      >
        <LogOut v-if="!loggingOut" :size="15" aria-hidden="true" />
        Sign out
      </Button>
    </div>
  </div>
</template>
