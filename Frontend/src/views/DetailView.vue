<script setup>
import { computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useBookingStore } from '../stores/booking'

const route = useRoute()
const router = useRouter()
const store = useBookingStore()

watch(
  () => route.params.id,
  (id) => {
    const exists = store.destinations.some((d) => d.id === id)
    if (!exists) {
      router.replace('/explore')
      return
    }
    store.openDetail(id)
  },
  { immediate: true }
)

const current = computed(() => store.current)
const saved = computed(() => store.isSaved(current.value.id))

function toggleSave() {
  const nowSaved = !saved.value
  store.toggleSave(current.value.id)
  store.toast(nowSaved ? 'Saved to your trip ideas' : 'Removed from saved destinations')
}

function backToExplore() {
  if (window.history.length > 1) router.back()
  else router.push('/explore')
}
</script>

<template>
  <div>
    <div class="px-7 pt-7 md:px-14">
      <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="backToExplore">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>Back to explore
      </button>
    </div>

    <div class="px-7 py-6 md:px-14 md:grid md:grid-cols-2 md:gap-10">
      <div class="grid grid-cols-3 gap-2">
        <img loading="lazy" class="col-span-3 h-64 w-full rounded-3xl object-cover" :src="current.img" :alt="current.name">
        <img loading="lazy" class="h-24 w-full rounded-xl object-cover" :src="store.detailImages.second" alt="Macapagal Bridge over the Agusan River">
        <img loading="lazy" class="col-span-2 h-24 w-full rounded-xl object-cover" :src="store.detailImages.third" alt="Guingona Park in Butuan">
      </div>

      <div class="pt-7 md:pt-0">
        <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color: #6f9d10">Destination</p>
        <h2 class="mt-2 font-['Fraunces'] text-3xl font-bold text-blue-950">{{ current.name }}</h2>
        <p class="mt-4 leading-relaxed text-slate-600">{{ current.overview }}</p>

        <div class="mt-6 grid grid-cols-2 gap-3 text-sm">
          <div class="rounded-xl bg-slate-50 p-4">
            <p class="font-extrabold text-blue-900">Available activities</p>
            <p class="mt-1 text-slate-600">{{ current.activities }}</p>
          </div>
          <div class="rounded-xl bg-slate-50 p-4">
            <p class="font-extrabold text-blue-900">Includes</p>
            <p class="mt-1 text-slate-600">{{ current.includes || 'Local guide, welcome snack, shared stories' }}</p>
          </div>
        </div>

        <div class="mt-4 rounded-xl border border-lime-200 bg-lime-50 p-4">
          <p class="text-xs font-extrabold uppercase text-lime-700" style="color: #6f9d10">Host &amp; community</p>
          <p class="mt-1 text-sm text-slate-700">{{ current.host }}</p>

          <div v-if="current.owner" class="mt-3 border-t border-lime-200 pt-3">
            <p class="text-xs font-extrabold uppercase tracking-widest text-slate-500">Listed by</p>
            <div class="mt-2 flex items-center gap-3">
              <img v-if="current.owner.avatar" :src="current.owner.avatar" class="h-10 w-10 rounded-full object-cover" alt="Listing owner photo">
              <div v-else class="grid h-10 w-10 place-items-center rounded-full bg-blue-800 text-sm font-extrabold text-white">{{ (current.owner.name || '?').charAt(0).toUpperCase() }}</div>
              <div class="min-w-0">
                <p class="font-bold text-blue-950">{{ current.owner.name }}</p>
                <p class="text-xs font-bold text-slate-500">{{ current.owner.accountType }}</p>
              </div>
            </div>
            <dl class="mt-3 grid gap-2 sm:grid-cols-3">
              <div><dt class="text-[10px] font-extrabold uppercase text-slate-500">Email</dt><dd class="break-words text-xs font-bold text-slate-700">{{ current.owner.email || 'Not provided' }}</dd></div>
              <div><dt class="text-[10px] font-extrabold uppercase text-slate-500">Phone</dt><dd class="text-xs font-bold text-slate-700">{{ current.owner.phone || 'Not provided' }}</dd></div>
              <div><dt class="text-[10px] font-extrabold uppercase text-slate-500">Address</dt><dd class="text-xs font-bold text-slate-700">{{ current.owner.address || 'Not provided' }}</dd></div>
            </dl>
          </div>
        </div>

        <div class="mt-6 flex items-center justify-between gap-3">
          <div>
            <p class="text-xs font-bold text-slate-500">Price</p>
            <p class="font-extrabold text-blue-900">{{ current.price }}</p>
          </div>
          <div class="flex gap-2">
            <button
              type="button"
              class="heart-button grid h-12 w-12 place-items-center rounded-xl border border-slate-200"
              :class="saved ? 'saved' : 'text-slate-600'"
              :aria-label="saved ? 'Remove saved destination' : 'Save destination'"
              :title="saved ? 'Remove saved destination' : 'Save destination'"
              @click="toggleSave"
            ><svg
              class="heart-icon h-5 w-5"
              viewBox="0 0 24 24"
              :fill="saved ? 'currentColor' : 'none'"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            ><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z" /></svg></button>
            <button type="button" class="rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff" @click="router.push('/booking')">Book now</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
