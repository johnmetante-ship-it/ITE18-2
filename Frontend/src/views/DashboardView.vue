<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useBookingStore } from '../stores/booking'

const store = useBookingStore()
const router = useRouter()

const upcoming = computed(() =>
  store.booked
    ? `${store.booked.destination} · ${store.booked.date} · ${store.booked.guests} · ${store.booked.activity}`
    : 'No upcoming bookings yet. Explore a destination to begin.'
)
</script>

<template>
  <div class="px-7 py-9 md:px-14">
    <div class="flex items-center justify-between">
      <div>
        <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color: #6f9d10">My trip space</p>
        <h2 class="mt-2 font-['Fraunces'] font-bold text-blue-950" style="font-size: 24px">Your Caraga itinerary</h2>
      </div>
      <button type="button" class="rounded-full border border-slate-200 p-2 text-blue-800" @click="router.push('/home')" aria-label="Back to home">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
      </button>
    </div>

    <div class="mt-7 grid items-stretch gap-5 md:grid-cols-2">
      <section class="dashboard-card-lime flex min-h-[180px] flex-col rounded-2xl p-6">
        <h3 class="font-bold text-blue-950">Upcoming booking</h3>
        <div class="dashboard-inner mt-4 min-h-[76px] rounded-xl p-4 text-sm text-slate-600">{{ upcoming }}</div>
      </section>
      <section class="dashboard-card-blue flex min-h-[180px] flex-col rounded-2xl p-6">
        <h3 class="font-bold text-blue-950">Saved destinations</h3>
        <div v-if="store.savedList.length" class="mt-4 space-y-2 text-sm text-slate-600">
          <div v-for="d in store.savedList" :key="d.id" class="dashboard-inner rounded-lg px-3 py-2">{{ d.name }}</div>
        </div>
        <div v-else class="mt-4 text-sm text-slate-600">No saved destinations yet. Tap the heart on a listing.</div>
      </section>
    </div>

    <button type="button" class="mt-6 rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff" @click="router.push('/explore')">Plan my trip</button>
  </div>
</template>
