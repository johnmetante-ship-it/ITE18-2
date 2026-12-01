<script setup>
import { useRouter } from 'vue-router'
import { useBookingStore } from '../stores/booking'

const router = useRouter()
const store = useBookingStore()

function openDestination(destination) {
  store.openDetail(destination.id)
  router.push(`/detail/${destination.id}`)
}

function removeDestination(destination) {
  store.toggleSave(destination.id)
  store.toast('Removed from saved destinations')
}

function backToProfile() {
  if (window.history.length > 1) router.back()
  else router.push('/profile')
}
</script>

<template>
  <div class="px-7 py-9 md:px-14">
    <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="backToProfile">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>Back to profile
    </button>

    <div class="mt-5">
      <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color:#6f9d10">My destinations</p>
      <h1 class="mt-2 font-['Fraunces'] text-3xl font-bold text-blue-950">Saved trip ideas</h1>
      <p class="mt-2 text-sm text-slate-500">
        {{ store.savedList.length ? `${store.savedList.length} destination${store.savedList.length === 1 ? '' : 's'} saved` : 'No saved trip ideas yet' }}
      </p>
    </div>

    <div v-if="store.savedList.length" class="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
      <article v-for="destination in store.savedList" :key="destination.id" class="overflow-hidden rounded-2xl border border-slate-100 shadow-sm">
        <button type="button" class="block w-full text-left" @click="openDestination(destination)">
          <img :src="destination.img" :alt="destination.name" class="h-40 w-full object-cover">
          <div class="p-5">
            <p class="text-xs font-extrabold uppercase text-lime-700" style="color:#6f9d10">{{ destination.category }}</p>
            <h2 class="mt-1 font-bold text-lg text-blue-950">{{ destination.name }}</h2>
            <p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ destination.overview }}</p>
          </div>
        </button>
        <div class="flex justify-end px-5 pb-5">
          <button type="button" class="cart-remove-button" @click="removeDestination(destination)">Remove</button>
        </div>
      </article>
    </div>

    <div v-else class="mt-6 rounded-2xl bg-slate-50 p-10 text-center">
      <p class="text-slate-600">No saved trip ideas yet. Use the heart button on a destination.</p>
      <button type="button" class="mt-5 rounded-xl px-5 py-3 font-extrabold text-white" style="background:#264ab3" @click="router.push('/explore')">Explore destinations</button>
    </div>
  </div>
</template>
