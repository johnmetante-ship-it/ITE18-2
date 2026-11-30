<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useBookingStore } from '../stores/booking'

const router = useRouter()
const store = useBookingStore()

const form = reactive({
  name: '',
  category: 'Nature',
  location: '',
  description: '',
  activities: '',
  includes: '',
  host: '',
  price: '',
  img: '',
})
const error = ref('')

function submit() {
  if (!form.name.trim() || !form.location.trim() || !form.description.trim() || !form.activities.trim() || !form.includes.trim() || !form.host.trim() || !form.price) {
    error.value = 'Please complete all required listing information.'
    return
  }
  if (Number(form.price) <= 0) {
    error.value = 'Please enter a valid price.'
    return
  }

  const place = store.listPlace(form)
  store.toast('Your place is now listed!')
  router.push(`/detail/${place.id}`)
}
</script>

<template>
  <div class="mx-auto max-w-2xl px-7 py-10 md:px-10">
    <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="router.push('/explore')">
      <i data-lucide="arrow-left" class="h-5 w-5"></i>Back to explore
    </button>

    <div class="mt-6 rounded-3xl border border-slate-100 bg-white p-7 shadow-sm">
      <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color:#6f9d10">Create a listing</p>
      <h1 class="mt-2 font-['Fraunces'] text-3xl font-bold text-blue-950">List a place</h1>
      <p class="mt-2 text-sm text-slate-600">Share a destination, experience, or community attraction in Caraga.</p>

      <form class="mt-7 space-y-5" @submit.prevent="submit">
        <div class="grid gap-4 md:grid-cols-2">
          <div>
            <label class="mb-2 block text-sm font-bold" for="place-name">Place name *</label>
            <input id="place-name" v-model="form.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="e.g. Agusan River Eco Camp">
          </div>
          <div>
            <label class="mb-2 block text-sm font-bold" for="place-category">Category *</label>
            <select id="place-category" v-model="form.category" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              <option>Nature</option><option>Culture</option><option>Adventure</option><option>Food</option><option>Farm stay</option>
            </select>
          </div>
        </div>

        <div>
          <label class="mb-2 block text-sm font-bold" for="place-location">Location *</label>
          <input id="place-location" v-model="form.location" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Municipality or barangay, province">
        </div>

        <div>
          <label class="mb-2 block text-sm font-bold" for="place-description">Description *</label>
          <textarea id="place-description" v-model="form.description" rows="4" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Describe what makes this place special"></textarea>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          <div>
            <label class="mb-2 block text-sm font-bold" for="place-activities">Available activities *</label>
            <input id="place-activities" v-model="form.activities" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Hiking · Birdwatching">
          </div>
          <div>
            <label class="mb-2 block text-sm font-bold" for="place-price">Price per guest (₱) *</label>
            <input id="place-price" v-model="form.price" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="600">
          </div>
        </div>

        <div>
          <label class="mb-2 block text-sm font-bold" for="place-includes">Includes *</label>
          <input id="place-includes" v-model="form.includes" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Guide, welcome snack, shared stories">
        </div>

        <div>
          <label class="mb-2 block text-sm font-bold" for="place-host">Host or community *</label>
          <input id="place-host" v-model="form.host" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Hosted by local guides in ...">
        </div>

        <div>
          <label class="mb-2 block text-sm font-bold" for="place-image">Image URL</label>
          <input id="place-image" v-model="form.img" type="url" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="https://…">
        </div>

        <p v-if="error" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>
        <button type="submit" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background:#264ab3;color:#fff">Publish place listing</button>
      </form>
    </div>
  </div>
</template>
