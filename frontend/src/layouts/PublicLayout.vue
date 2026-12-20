<script setup>
import { ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import { LayoutDashboard, LogIn, Menu, ShoppingCart, UserPlus, X } from '@lucide/vue'
import Button from 'primevue/button'
import AppLogo from '@/components/common/AppLogo.vue'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'

const auth = useAuthStore()
const cart = useCartStore()
const route = useRoute()
const mobileOpen = ref(false)
const year = new Date().getFullYear()

const links = [
  { name: 'home', label: 'Home' },
  { name: 'marketplace', label: 'Marketplace' },
  { name: 'equipment', label: 'Equipment rental' },
  { name: 'farmers', label: 'Find farmers' },
]

watch(
  () => [auth.user?.id, auth.roles.join(',')],
  ([userId]) => {
    if (userId && auth.hasRole('buyer')) {
      cart.fetchCart().catch(() => {})
    } else if (!userId) {
      cart.reset()
    }
  },
  { immediate: true },
)

watch(
  () => route.fullPath,
  () => {
    mobileOpen.value = false
  },
)
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
    >
      Skip to content
    </a>

    <header class="sticky top-0 z-40 border-b border-brand-100/80 bg-cream/90 backdrop-blur-md">
      <div class="page-container flex h-16 items-center justify-between gap-4">
        <RouterLink :to="{ name: 'home' }" aria-label="AgriConnect home" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
          <AppLogo />
        </RouterLink>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Main navigation">
          <RouterLink
            v-for="link in links"
            :key="link.name"
            :to="{ name: link.name }"
            class="rounded-lg px-3.5 py-2 text-sm font-semibold transition"
            :class="
              route.name === link.name
                ? 'bg-brand-50 text-brand-800'
                : 'text-muted hover:bg-brand-50/70 hover:text-ink'
            "
          >
            {{ link.label }}
          </RouterLink>
        </nav>

        <div class="hidden items-center gap-2.5 md:flex">
          <template v-if="auth.isAuthenticated">
            <RouterLink
              v-if="auth.hasRole('buyer')"
              :to="{ name: 'buyer-cart' }"
              class="relative grid h-9 w-9 place-items-center rounded-xl border border-brand-100 bg-white text-brand-800 transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
              :aria-label="cart.count ? `Cart, ${cart.count} ${cart.count === 1 ? 'item' : 'items'}` : 'Cart'"
            >
              <ShoppingCart :size="17" aria-hidden="true" />
              <span
                v-if="cart.count"
                class="absolute -right-1.5 -top-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-harvest-600 px-1 text-[10px] font-bold text-white ring-2 ring-cream"
                aria-hidden="true"
              >
                {{ cart.count > 99 ? '99+' : cart.count }}
              </span>
            </RouterLink>
            <Button as="router-link" :to="auth.dashboardPath" size="small">
              <LayoutDashboard :size="15" aria-hidden="true" />
              Dashboard
            </Button>
          </template>
          <template v-else>
            <Button as="router-link" :to="{ name: 'login' }" severity="secondary" text size="small">
              <LogIn :size="15" aria-hidden="true" />
              Sign in
            </Button>
            <Button as="router-link" :to="{ name: 'register' }" size="small">
              <UserPlus :size="15" aria-hidden="true" />
              Join AgriConnect
            </Button>
          </template>
        </div>

        <button
          type="button"
          class="grid h-10 w-10 place-items-center rounded-xl border border-brand-100 bg-white text-brand-800 transition hover:bg-brand-50 md:hidden"
          :aria-expanded="mobileOpen"
          aria-controls="mobile-navigation"
          :aria-label="mobileOpen ? 'Close menu' : 'Open menu'"
          @click="mobileOpen = !mobileOpen"
        >
          <X v-if="mobileOpen" :size="20" aria-hidden="true" />
          <Menu v-else :size="20" aria-hidden="true" />
        </button>
      </div>

      <div v-if="mobileOpen" id="mobile-navigation" class="border-t border-brand-100 bg-cream md:hidden">
        <nav class="page-container flex flex-col gap-1 py-4" aria-label="Mobile navigation">
          <RouterLink
            v-for="link in links"
            :key="link.name"
            :to="{ name: link.name }"
            class="rounded-xl px-3.5 py-2.5 text-sm font-semibold transition"
            :class="
              route.name === link.name
                ? 'bg-brand-50 text-brand-800'
                : 'text-muted hover:bg-brand-50/70 hover:text-ink'
            "
          >
            {{ link.label }}
          </RouterLink>

          <div class="mt-3 flex flex-col gap-2 border-t border-brand-100 pt-4">
            <Button
              v-if="auth.isAuthenticated && auth.hasRole('buyer')"
              as="router-link"
              :to="{ name: 'buyer-cart' }"
              severity="secondary"
              outlined
              class="w-full"
            >
              <ShoppingCart :size="16" aria-hidden="true" />
              My cart{{ cart.count ? ` (${cart.count})` : '' }}
            </Button>
            <Button v-if="auth.isAuthenticated" as="router-link" :to="auth.dashboardPath" class="w-full">
              <LayoutDashboard :size="16" aria-hidden="true" />
              Go to dashboard
            </Button>
            <template v-else>
              <Button as="router-link" :to="{ name: 'login' }" severity="secondary" outlined class="w-full">
                <LogIn :size="16" aria-hidden="true" />
                Sign in
              </Button>
              <Button as="router-link" :to="{ name: 'register' }" class="w-full">
                <UserPlus :size="16" aria-hidden="true" />
                Join AgriConnect
              </Button>
            </template>
          </div>
        </nav>
      </div>
    </header>

    <main id="main-content" class="flex-1">
      <RouterView />
    </main>

    <footer class="mt-16 border-t border-brand-100 bg-white/70">
      <div class="page-container grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-1">
          <AppLogo />
          <p class="mt-4 max-w-xs text-sm leading-relaxed text-muted">
            A shared digital home for Maharashtra's farmers, buyers and equipment owners, built on verified
            profiles and trusted local data.
          </p>
        </div>

        <div>
          <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-brand-700">Explore</h2>
          <ul class="mt-4 space-y-2.5 text-sm text-muted">
            <li><RouterLink :to="{ name: 'home' }" class="transition hover:text-brand-700">Home</RouterLink></li>
            <li>
              <RouterLink :to="{ name: 'marketplace' }" class="transition hover:text-brand-700">
                Fresh produce marketplace
              </RouterLink>
            </li>
            <li>
              <RouterLink :to="{ name: 'equipment' }" class="transition hover:text-brand-700">
                Equipment rental
              </RouterLink>
            </li>
            <li><RouterLink :to="{ name: 'farmers' }" class="transition hover:text-brand-700">Find verified farmers</RouterLink></li>
          </ul>
        </div>

        <div>
          <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-brand-700">Join in</h2>
          <ul class="mt-4 space-y-2.5 text-sm text-muted">
            <li>
              <RouterLink :to="{ name: 'register', query: { role: 'farmer' } }" class="transition hover:text-brand-700">
                Register as a farmer
              </RouterLink>
            </li>
            <li>
              <RouterLink :to="{ name: 'register', query: { role: 'buyer' } }" class="transition hover:text-brand-700">
                Register as a buyer
              </RouterLink>
            </li>
            <li>
              <RouterLink :to="{ name: 'register', query: { role: 'equipment_owner' } }" class="transition hover:text-brand-700">
                Register as an equipment owner
              </RouterLink>
            </li>
            <li><RouterLink :to="{ name: 'login' }" class="transition hover:text-brand-700">Sign in</RouterLink></li>
          </ul>
        </div>

        <div>
          <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-brand-700">Your account</h2>
          <ul class="mt-4 space-y-2.5 text-sm text-muted">
            <li>
              <RouterLink v-if="auth.isAuthenticated" :to="auth.dashboardPath" class="transition hover:text-brand-700">
                Open dashboard
              </RouterLink>
              <RouterLink v-else :to="{ name: 'login' }" class="transition hover:text-brand-700">
                Open dashboard
              </RouterLink>
            </li>
            <li>
              <RouterLink :to="{ name: 'forgot-password' }" class="transition hover:text-brand-700">
                Forgot your password?
              </RouterLink>
            </li>
          </ul>
        </div>
      </div>

      <div class="border-t border-brand-100/80">
        <div class="page-container flex flex-col items-center justify-between gap-2 py-5 text-xs text-muted sm:flex-row">
          <p>© {{ year }} AgriConnect. All rights reserved.</p>
          <p>Rooted in Maharashtra's farming communities.</p>
        </div>
      </div>
    </footer>
  </div>
</template>
