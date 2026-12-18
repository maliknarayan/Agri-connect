<script setup>
import { RouterLink, RouterView, useRoute } from 'vue-router'
import { ArrowLeft, Handshake, ShieldCheck, Sprout } from '@lucide/vue'
import AppLogo from '@/components/common/AppLogo.vue'

const route = useRoute()
const year = new Date().getFullYear()

const highlights = [
  {
    icon: ShieldCheck,
    title: 'Verified farmer profiles',
    text: 'Every farmer is reviewed and approved by an AgriConnect administrator before appearing in the public directory.',
  },
  {
    icon: Sprout,
    title: 'Your farms, organised',
    text: 'Keep farm records, land details and photographs in one place whenever you need them.',
  },
  {
    icon: Handshake,
    title: 'One account, many roles',
    text: 'Built for farmers, buyers and equipment owners across Maharashtra.',
  },
]
</script>

<template>
  <div class="flex min-h-screen bg-cream">
    <aside class="relative hidden w-[44%] flex-col justify-between overflow-hidden bg-brand-900 p-10 text-white lg:flex xl:p-14">
      <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand-600/40 blur-3xl" aria-hidden="true"></div>
      <div class="pointer-events-none absolute -bottom-28 -left-20 h-96 w-96 rounded-full bg-harvest-500/20 blur-3xl" aria-hidden="true"></div>
      <div
        class="pointer-events-none absolute inset-0 opacity-[0.07]"
        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 22px 22px"
        aria-hidden="true"
      ></div>

      <RouterLink :to="{ name: 'home' }" class="relative w-fit rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white">
        <AppLogo light />
      </RouterLink>

      <div class="relative max-w-md">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-harvest-400">AgriConnect</p>
        <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight xl:text-4xl">
          Rooted in the soil.<br />Grown on trust.
        </h1>
        <p class="mt-4 text-base leading-relaxed text-brand-100/90">
          AgriConnect brings Maharashtra's farmers, buyers and equipment owners onto one trusted platform.
        </p>

        <ul class="mt-8 space-y-5">
          <li v-for="item in highlights" :key="item.title" class="flex gap-3.5">
            <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10 text-harvest-400 ring-1 ring-inset ring-white/15">
              <component :is="item.icon" :size="19" aria-hidden="true" />
            </span>
            <div>
              <h2 class="text-sm font-bold text-white">{{ item.title }}</h2>
              <p class="mt-1 text-sm leading-relaxed text-brand-100/80">{{ item.text }}</p>
            </div>
          </li>
        </ul>
      </div>

      <p class="relative text-xs text-brand-200/80">Serving farmers across Maharashtra, one taluka at a time.</p>
    </aside>

    <div class="flex min-h-screen flex-1 flex-col">
      <div class="flex items-center justify-between px-5 py-4 sm:px-8">
        <RouterLink :to="{ name: 'home' }" class="rounded-lg lg:hidden" aria-label="AgriConnect home">
          <AppLogo />
        </RouterLink>
        <RouterLink
          :to="{ name: 'home' }"
          class="ml-auto inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-semibold text-muted transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          <ArrowLeft :size="15" aria-hidden="true" />
          Back to home
        </RouterLink>
      </div>

      <main class="flex flex-1 items-center justify-center px-5 pb-10 sm:px-8">
        <div class="w-full" :class="route.meta.wide ? 'max-w-3xl' : 'max-w-lg'">
          <RouterView />
        </div>
      </main>

      <p class="px-5 pb-6 text-center text-xs text-muted sm:px-8">
        © {{ year }} AgriConnect · Connecting Maharashtra's farms
      </p>
    </div>
  </div>
</template>
