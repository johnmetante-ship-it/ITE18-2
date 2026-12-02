<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useBookingStore } from '../stores/booking'
import { useMarketplaceStore } from '../stores/marketplace'

const store = useBookingStore()
const market = useMarketplaceStore()
const router = useRouter()

const form = reactive({ name: '', category: 'Produce', price: '', stock: '', description: '', img: '' })
const error = ref('')

async function submit() {
  if (!form.name.trim() || !form.price || !form.description.trim()) {
    error.value = 'Please provide a name, price, and description for your item.'
    return
  }
  if (Number(form.price) <= 0) {
    error.value = 'Please enter a valid price.'
    return
  }
  error.value = ''
  await market.listItem(form)
  store.toast('Your item is now listed!')
  router.push('/marketplace')
}
</script>

<template>
  <div class="mx-auto max-w-[1180px] px-7 py-8 md:px-12 md:py-10">
    <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="router.push('/marketplace')">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>Back to marketplace
    </button>

    <div class="mt-5 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
      <section class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <p class="text-xs font-extrabold uppercase tracking-[0.18em]" style="color:#6f9d10">Seller dashboard · New listing</p>
        <h1 class="mt-2 font-['Fraunces'] text-3xl font-bold text-blue-950">List an item</h1>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">Add the product details customers will see in the AgriSuroy marketplace.</p>

        <form class="mt-7" @submit.prevent="submit">
          <div class="grid gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
              <label class="mb-2 block text-sm font-bold text-slate-800" for="list-name">Item name *</label>
              <input id="list-name" v-model="form.name" type="text" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="e.g. Dried mango chips">
            </div>

            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="list-category">Category *</label>
              <select id="list-category" v-model="form.category" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5">
                <option>Produce</option><option>Food</option><option>Crafts</option><option>Plants</option>
              </select>
            </div>

            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="list-stock">Available stock *</label>
              <input id="list-stock" v-model="form.stock" type="number" min="1" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="10">
            </div>

            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="list-price">Price (₱) *</label>
              <input id="list-price" v-model="form.price" type="number" min="1" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="450">
            </div>

            <div>
              <label class="mb-2 block text-sm font-bold text-slate-800" for="list-img">Image URL</label>
              <input id="list-img" v-model="form.img" type="url" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="https://…">
            </div>

            <div class="md:col-span-2">
              <label class="mb-2 block text-sm font-bold text-slate-800" for="list-desc">Description *</label>
              <textarea id="list-desc" v-model="form.description" rows="5" class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-3.5" placeholder="Tell buyers what makes this item special, how it is made, or how it should be used"></textarea>
            </div>
          </div>

          <p v-if="error" class="mt-5 rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>
          <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <button type="button" class="rounded-xl border border-slate-200 px-5 py-3 font-extrabold text-slate-600" @click="router.push('/marketplace')">Cancel</button>
            <button type="submit" class="rounded-xl px-6 py-3 font-extrabold text-white" style="background:#264ab3">Publish listing</button>
          </div>
        </form>
      </section>

      <aside class="rounded-[28px] border border-slate-200 bg-slate-50 p-5 lg:sticky lg:top-6">
        <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-slate-500">Marketplace preview</p>
        <article class="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <img class="h-44 w-full object-cover" :src="form.img || 'https://images.pexels.com/photos/533360/pexels-photo-533360.jpeg?auto=compress&cs=tinysrgb&w=700'" alt="Item listing preview">
          <div class="p-5">
            <div class="flex items-center justify-between gap-3">
              <p class="text-xs font-extrabold uppercase" style="color:#6f9d10">{{ form.category }}</p>
              <p class="text-xs font-bold text-slate-400">{{ form.stock || '0' }} left</p>
            </div>
            <h2 class="mt-2 text-lg font-bold text-blue-950">{{ form.name || 'Your item name' }}</h2>
            <p class="mt-2 min-h-12 text-sm leading-relaxed text-slate-600">{{ form.description || 'Your item description will appear here.' }}</p>
            <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
              <p class="font-extrabold text-blue-900">₱{{ form.price || '0' }}</p>
              <span class="rounded-lg px-3 py-2 text-xs font-extrabold text-white" style="background:#264ab3">Buy now</span>
            </div>
          </div>
        </article>
      </aside>
    </div>
  </div>
</template>
