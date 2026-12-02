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

async function submit() {
  if (!form.name.trim() || !form.location.trim() || !form.description.trim() || !form.activities.trim() || !form.includes.trim() || !form.host.trim() || !form.price) {
    error.value = 'Please complete all required listing information.'
    return
  }
  if (Number(form.price) <= 0) {
    error.value = 'Please enter a valid price.'
    return
  }

  try {
    const place = await store.listPlace(form)
    store.toast('Your place is now listed!')
    router.push(`/detail/${place.id}`)
  } catch (apiError) {
    error.value = apiError.message
  }
}
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-7 py-8 md:px-12 md:py-10">
    <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="router.push('/explore')">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>Back to explore
    </button>

    <div class="mt-5 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_390px]">
      <section class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <p class="text-xs font-extrabold uppercase tracking-[0.18em]" style="color:#6f9d10">Destination dashboard · New listing</p>
        <h1 class="mt-2 font-['Fraunces'] text-3xl font-bold text-blue-950">List a place</h1>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">Create a complete destination profile for travelers exploring Caraga.</p>

        <form class="mt-7" @submit.prevent="submit">
          <div class="grid gap-5 md:grid-cols-2">
            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-name">Place name *</label>
              <input id="place-name" v-model="form.name" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="e.g. Agusan River Eco Camp">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-category">Category *</label>
              <select id="place-category" v-model="form.category" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5">
                <option>Nature</option><option>Culture</option><option>Adventure</option><option>Food</option><option>Farm stay</option>
              </select>
            </div>

            <div class="md:col-span-2">
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-location">Location *</label>
              <input id="place-location" v-model="form.location" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="Municipality or barangay, province">
            </div>

            <div class="md:col-span-2">
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-description">Description *</label>
              <textarea id="place-description" v-model="form.description" rows="5" class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="Describe the destination, its setting, history, or local story"></textarea>
            </div>

            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-activities">Available activities *</label>
              <input id="place-activities" v-model="form.activities" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="Hiking · Birdwatching">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-price">Price per guest (₱) *</label>
              <input id="place-price" v-model="form.price" type="number" min="1" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="600">
            </div>

            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-includes">Includes *</label>
              <input id="place-includes" v-model="form.includes" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="Guide, welcome snack, shared stories">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-host">Host or community *</label>
              <input id="place-host" v-model="form.host" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="Hosted by local guides in …">
            </div>

            <div class="md:col-span-2">
              <label class="mb-2 block text-sm font-bold text-slate-800" for="place-image">Image URL</label>
              <input id="place-image" v-model="form.img" type="url" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="https://…">
            </div>
          </div>

          <p v-if="error" class="mt-5 rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>
          <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <button type="button" class="rounded-xl border border-slate-200 px-5 py-3 font-extrabold text-slate-600" @click="router.push('/explore')">Cancel</button>
            <button type="submit" class="rounded-xl px-6 py-3 font-extrabold text-white" style="background:#264ab3">Publish place listing</button>
          </div>
        </form>
      </section>

      <aside class="rounded-[28px] border border-slate-200 bg-slate-50 p-5 lg:sticky lg:top-6">
        <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-slate-500">Destination preview</p>
        <article class="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <img class="h-52 w-full object-cover" :src="form.img || 'https://images.pexels.com/photos/27138224/pexels-photo-27138224.jpeg?auto=compress&cs=tinysrgb&w=800'" alt="Place listing preview">
          <div class="p-5">
            <p class="text-xs font-extrabold uppercase" style="color:#6f9d10">{{ form.category }} · {{ form.location || 'Location not set' }}</p>
            <h2 class="mt-2 text-xl font-bold text-blue-950">{{ form.name || 'Your place name' }}</h2>
            <p class="mt-2 min-h-16 text-sm leading-relaxed text-slate-600">{{ form.description || 'Your place description will appear here.' }}</p>
            <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
              <div class="rounded-xl bg-slate-50 p-3"><dt class="font-extrabold text-blue-900">Activities</dt><dd class="mt-1 text-slate-600">{{ form.activities || 'Not set' }}</dd></div>
              <div class="rounded-xl bg-slate-50 p-3"><dt class="font-extrabold text-blue-900">Includes</dt><dd class="mt-1 text-slate-600">{{ form.includes || 'Not set' }}</dd></div>
            </dl>
            <div class="mt-4 border-t border-slate-100 pt-4">
              <p class="text-xs font-bold text-slate-500">Price</p>
              <div class="mt-1 flex items-center justify-between gap-3">
                <p class="font-extrabold text-blue-900">₱{{ form.price || '0' }} / guest</p>
                <span class="rounded-lg px-3 py-2 text-xs font-extrabold text-white" style="background:#264ab3">Book now</span>
              </div>
            </div>
          </div>
        </article>
      </aside>
    </div>
  </div>
</template>
