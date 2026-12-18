<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, BadgeCheck, Construction, Settings, Sprout, Tractor } from '@lucide/vue'
import Button from 'primevue/button'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/format'

const auth = useAuthStore()

const firstName = computed(() => auth.user?.name?.split(' ')[0] ?? 'there')
</script>

<template>
  <div class="space-y-6">
    <section class="relative overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-brand-900 via-brand-800 to-brand-600 p-6 text-white shadow-lift sm:p-8">
      <div
        class="pointer-events-none absolute inset-0 opacity-[0.08]"
        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px"
        aria-hidden="true"
      ></div>
      <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-harvest-500/25 blur-3xl" aria-hidden="true"></div>

      <div class="relative max-w-2xl">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-harvest-400">Equipment owner workspace</p>
        <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Welcome, {{ firstName }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-brand-100">
          Your equipment owner account is active. Equipment listings and booking tools are planned for a later
          phase of AgriConnect and aren't available yet.
        </p>
      </div>
    </section>

    <section class="surface-card p-6 sm:p-8">
      <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-harvest-50 text-harvest-700 ring-1 ring-inset ring-harvest-100">
          <Tractor :size="26" aria-hidden="true" />
        </span>
        <div class="min-w-0">
          <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-brand-200/80">
            <Construction :size="13" aria-hidden="true" />
            Coming in a later phase
          </span>
          <h3 class="mt-3 text-xl font-bold text-ink">Equipment marketplace tools</h3>
          <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
            Soon you'll be able to list tractors, harvesters, sprayers and other farm equipment, set
            availability and connect with farmers who need them. Nothing needs to be set up on your side right
            now — we'll let you know when these tools go live.
          </p>

          <div class="mt-5 grid gap-3 rounded-2xl bg-cream p-4 text-sm ring-1 ring-inset ring-brand-100/70 sm:grid-cols-3">
            <p><span class="block text-xs font-bold uppercase tracking-wider text-muted">Account holder</span><span class="mt-1 block font-semibold text-ink">{{ auth.user?.name }}</span></p>
            <p class="break-all"><span class="block text-xs font-bold uppercase tracking-wider text-muted">Email</span><span class="mt-1 block font-semibold text-ink">{{ auth.user?.email }}</span></p>
            <p><span class="block text-xs font-bold uppercase tracking-wider text-muted">Member since</span><span class="mt-1 block font-semibold text-ink">{{ formatDate(auth.user?.created_at) }}</span></p>
          </div>
        </div>
      </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2">
      <RouterLink
        :to="{ name: 'equipment-owner-account' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
          <Settings :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Account settings</span>
          <span class="mt-0.5 block text-xs text-muted">Manage your photo, contact number and password</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'farmers' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
          <Sprout :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Explore verified farmers</span>
          <span class="mt-0.5 block text-xs text-muted">Browse the public directory of approved farmers</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>
    </section>
  </div>
</template>
