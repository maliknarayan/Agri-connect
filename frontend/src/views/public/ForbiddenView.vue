<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, ShieldAlert } from '@lucide/vue'
import Button from 'primevue/button'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const canGoBack = computed(() => window.history.length > 1)

function goBack() {
  if (canGoBack.value) {
    router.back()
  } else {
    router.push({ name: 'home' })
  }
}
</script>

<template>
  <section class="page-container py-20 sm:py-28">
    <div class="mx-auto max-w-xl text-center">
      <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-harvest-50 text-harvest-600 ring-1 ring-harvest-100">
        <ShieldAlert :size="30" aria-hidden="true" />
      </span>
      <p class="eyebrow mt-6 justify-center">Access restricted</p>
      <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
        This area isn't available for your account
      </h1>
      <p class="mt-4 text-base leading-relaxed text-muted">
        Your account doesn't have the role or permission needed to open that page. If you believe this is a
        mistake, contact the AgriConnect administrator.
      </p>

      <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        <template v-if="auth.isAuthenticated">
          <Button as="router-link" :to="auth.dashboardPath">
            Go to my dashboard
          </Button>
        </template>
        <Button v-else as="router-link" :to="{ name: 'login' }">
          Sign in
        </Button>
        <Button severity="secondary" outlined @click="goBack">
          <ArrowLeft :size="16" aria-hidden="true" />
          Go back
        </Button>
      </div>
    </div>
  </section>
</template>
