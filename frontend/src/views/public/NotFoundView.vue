<script setup>
import { RouterLink } from 'vue-router'
import { ArrowLeft, Compass, House } from '@lucide/vue'
import Button from 'primevue/button'
import AppLogo from '@/components/common/AppLogo.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div class="flex min-h-screen flex-col bg-cream">
    <header class="page-container flex h-16 items-center">
      <RouterLink :to="{ name: 'home' }" aria-label="AgriConnect home">
        <AppLogo />
      </RouterLink>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-16">
      <div class="w-full max-w-xl text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
          <Compass :size="30" aria-hidden="true" />
        </span>
        <p class="mt-6 text-6xl font-extrabold tracking-tight text-brand-700">404</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
          We couldn't find that page
        </h1>
        <p class="mt-4 text-base leading-relaxed text-muted">
          The page may have been moved, removed, or the link might be incomplete. Let's get you back to
          familiar ground.
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
          <Button as="router-link" :to="{ name: 'home' }">
            <House :size="16" aria-hidden="true" />
            Back to home
          </Button>
          <Button v-if="auth.isAuthenticated" as="router-link" :to="auth.dashboardPath" severity="secondary" outlined>
            <ArrowLeft :size="16" aria-hidden="true" />
            Open dashboard
          </Button>
          <Button v-else as="router-link" :to="{ name: 'farmers' }" severity="secondary" outlined>
            Browse verified farmers
          </Button>
        </div>
      </div>
    </main>
  </div>
</template>
