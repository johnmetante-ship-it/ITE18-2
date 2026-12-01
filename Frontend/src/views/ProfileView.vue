<script setup>
import { computed, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useBookingStore } from '../stores/booking'
import { useMarketplaceStore } from '../stores/marketplace'

const auth = useAuthStore()
const store = useBookingStore()
const market = useMarketplaceStore()
const router = useRouter()

const editing = ref(false)
const deleteConfirmation = ref(false)
const form = reactive({ name: '', email: '', phone: '', address: '', accountType: 'Personal', avatar: '' })
const error = ref('')

const initials = computed(() =>
  (auth.user?.name || '?')
    .split(' ')
    .filter(Boolean)
    .map((w) => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase()
)

const memberSince = computed(() => {
  if (!auth.user?.registeredAt) return ''
  return new Date(auth.user.registeredAt).toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' })
})

function startEdit() {
  form.name = auth.user?.name || ''
  form.email = auth.user?.email || ''
  form.phone = auth.user?.phone || ''
  form.address = auth.user?.address || ''
  form.accountType = auth.user?.accountType || 'Personal'
  form.avatar = auth.user?.avatar || ''
  error.value = ''
  editing.value = true
}

function cancelEdit() {
  editing.value = false
  error.value = ''
}

function onFileChange(e) {
  const file = e.target.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => {
    form.avatar = reader.result
  }
  reader.readAsDataURL(file)
}

function save() {
  if (!form.name.trim() || !form.email.trim()) {
    error.value = 'Name and email are required.'
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
    error.value = 'Please enter a valid email address.'
    return
  }
  error.value = ''
  auth.updateProfile({ ...form, avatar: form.avatar || auth.user?.avatar || '' })
  editing.value = false
  store.toast('Profile updated')
}

function unlist(id) {
  if (market.unlistItem(id)) store.toast('Item unlisted')
}

function deleteAccount() {
  market.clearMarketplaceData()
  store.reset()
  auth.deleteAccount()
  deleteConfirmation.value = false
  router.replace('/welcome')
}
</script>

<template>
  <div class="mx-auto min-h-[calc(100vh-110px)] max-w-[1600px] overflow-y-auto px-8 pb-6 pt-5">
    <div class="mb-4 flex items-end justify-between">
      <div>
        <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color: #6f9d10">My profile</p>
        <h2 class="mt-1 font-['Fraunces'] font-bold text-blue-950" style="font-size: 28px">Account details</h2>
      </div>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[300px_minmax(0,1fr)]">
      <aside>
        <section class="max-h-[calc(100vh-190px)] overflow-y-auto rounded-3xl border border-slate-100 bg-white p-5 shadow-sm">
          <div class="flex items-center gap-4">
            <img v-if="auth.user?.avatar" :src="auth.user.avatar" class="h-16 w-16 shrink-0 rounded-full object-cover" alt="Profile photo">
            <div v-else class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-blue-800 text-xl font-extrabold text-white">{{ initials }}</div>
            <div class="min-w-0">
              <h3 class="font-['Fraunces'] text-xl font-bold text-blue-950 break-words">{{ auth.user?.name }}</h3>
              <span class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-extrabold" style="background: #ecfccb; color: #264ab3">{{ auth.user?.accountType || 'Personal' }}</span>
            </div>
          </div>

          <dl class="mt-4 grid grid-cols-2 gap-2">
            <div class="rounded-xl bg-slate-50 p-3">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Email address</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950 break-words">{{ auth.user?.email || 'Not provided' }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Contact number</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950">{{ auth.user?.phone || 'Not provided' }}</dd>
            </div>
            <div class="col-span-2 rounded-xl bg-slate-50 p-2.5">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Address</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950">{{ auth.user?.address || 'Not provided' }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Member since</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950">{{ memberSince || 'Just now' }}</dd>
            </div>
          </dl>

          <button v-if="!editing" type="button" class="mt-5 w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff" @click="startEdit">Edit profile</button>
        </section>
      </aside>

      <main class="min-w-0 space-y-3">
        <section class="flex items-center justify-between gap-4 rounded-3xl border border-slate-100 bg-white p-4 shadow-sm">
          <div>
            <h3 class="font-['Fraunces'] font-bold text-blue-950" style="font-size:20px">Shopping cart</h3>
            <p class="mt-1 text-sm text-slate-500">{{ market.cartCount }} item{{ market.cartCount === 1 ? '' : 's' }} · ₱{{ market.cartTotal }} total</p>
          </div>
          <button type="button" class="shrink-0 rounded-full border border-blue-200 px-4 py-2 text-sm font-extrabold text-blue-800" @click="router.push('/cart')">View cart</button>
        </section>

        <section class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm">
          <div>
            <h3 class="font-['Fraunces'] font-bold text-blue-950" style="font-size:20px">Saved trip ideas</h3>
            <p class="mt-1 text-sm text-slate-500">Destinations you want to revisit or book later</p>
          </div>

          <div v-if="store.savedList.length" class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <button v-for="destination in store.savedList" :key="destination.id" type="button" class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 text-left hover:border-blue-200" @click="router.push(`/detail/${destination.id}`)">
              <img :src="destination.img" :alt="destination.name" class="h-14 w-14 shrink-0 rounded-lg object-cover">
              <div class="min-w-0">
                <p class="truncate text-sm font-bold text-blue-950">{{ destination.name }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ destination.category }}</p>
              </div>
            </button>
          </div>
          <p v-else class="mt-3 rounded-xl bg-slate-50 p-5 text-sm text-slate-600">No saved trip ideas yet. Use the heart button on a destination.</p>
        </section>

        <section class="rounded-3xl border border-slate-100 bg-white p-4 shadow-sm">
          <div class="flex items-center justify-between gap-4">
            <div>
              <h3 class="font-['Fraunces'] font-bold text-blue-950" style="font-size: 20px">My listings</h3>
              <p class="mt-1 text-sm text-slate-500">Manage products available in the marketplace</p>
            </div>
            <button type="button" class="shrink-0 rounded-full px-4 py-2 text-sm font-extrabold" style="background: #264ab3; color: #fff" @click="router.push('/marketplace/list')">
              {{ market.userListings.length ? 'List an item' : 'List now' }}
            </button>
          </div>

          <div v-if="market.userListings.length" class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <div v-for="item in market.userListings" :key="item.id" class="flex items-center gap-3 rounded-xl border border-slate-100 p-3">
              <img :src="item.img" class="h-14 w-14 shrink-0 rounded-lg object-cover" alt="">
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-blue-950">{{ item.name }}</p>
                <p class="text-xs text-slate-500">{{ item.category }} · {{ item.stock }} left</p>
                <span class="mt-1 block font-extrabold text-sm text-blue-900">₱{{ item.price }}</span>
              </div>
              <button type="button" class="rounded-full px-2.5 py-1 text-xs font-extrabold" style="background: #fee2e2; color: #b91c1c" @click="unlist(item.id)">Unlist</button>
            </div>
          </div>
          <p v-else class="mt-5 rounded-xl bg-slate-50 p-5 text-sm text-slate-600">You haven't listed anything yet. Head to the Marketplace to add your first item.</p>
        </section>

        <section class="flex flex-col gap-4 rounded-3xl border border-red-200 bg-red-50 p-6 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h3 class="font-['Fraunces'] font-bold text-red-900" style="font-size: 20px">Delete account</h3>
            <p class="mt-1 max-w-xl text-sm text-red-800">This permanently removes your profile, listings, purchases, bookings, and saved data from this device.</p>
          </div>
          <button type="button" class="shrink-0 rounded-xl bg-red-700 px-5 py-3 font-extrabold text-white" @click="deleteConfirmation = true">Delete my account</button>
        </section>
      </main>
    </div>

    <div v-if="deleteConfirmation" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-5" role="dialog" aria-modal="true" aria-labelledby="desktop-delete-title">
      <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <h3 id="desktop-delete-title" class="font-['Fraunces'] text-xl font-bold text-red-900">Permanently delete account?</h3>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">This action cannot be undone. Your profile and account data will be removed.</p>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" class="rounded-xl border border-slate-200 px-4 py-3 font-extrabold text-slate-600" @click="deleteConfirmation = false">Cancel</button>
          <button type="button" class="rounded-xl bg-red-700 px-4 py-3 font-extrabold text-white" @click="deleteAccount">Yes, delete account</button>
        </div>
      </div>
    </div>

    <div v-if="editing" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-5" role="dialog" aria-modal="true" aria-labelledby="desktop-edit-title">
      <div class="max-h-[calc(100vh-40px)] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between gap-4">
          <div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color: #6f9d10">Account</p>
            <h3 id="desktop-edit-title" class="mt-1 font-['Fraunces'] text-2xl font-bold text-blue-950">Edit profile</h3>
          </div>
          <button type="button" class="grid h-9 w-9 place-items-center rounded-full border border-slate-200 text-slate-500" aria-label="Close edit profile" @click="cancelEdit">×</button>
        </div>

        <form class="mt-5 space-y-4" @submit.prevent="save">
          <div class="flex items-center gap-4">
            <img v-if="form.avatar" :src="form.avatar" class="h-16 w-16 rounded-full object-cover" alt="Avatar preview">
            <div v-else class="grid h-16 w-16 place-items-center rounded-full bg-blue-800 text-xl font-extrabold text-white">{{ initials }}</div>
            <label class="cursor-pointer">
              <span class="inline-block rounded-xl px-4 py-2 text-sm font-extrabold" style="background: #ecfccb; color: #264ab3">Choose photo</span>
              <input type="file" accept="image/*" class="hidden" @change="onFileChange">
            </label>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-2 block text-sm font-bold" for="pf-name">Name</label>
              <input id="pf-name" v-model="form.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="pf-type">Account type</label>
              <select id="pf-type" v-model="form.accountType" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                <option>Personal</option><option>Business / Corporation</option><option>Group / Organization</option>
              </select>
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="pf-email">Email address</label>
              <input id="pf-email" v-model="form.email" type="email" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="pf-phone">Contact number</label>
              <input id="pf-phone" v-model="form.phone" type="tel" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div class="sm:col-span-2">
              <label class="mb-2 block text-sm font-bold" for="pf-address">Address</label>
              <input id="pf-address" v-model="form.address" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
          </div>

          <p v-if="error" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>
          <div class="flex justify-end gap-3">
            <button type="button" class="rounded-xl border border-slate-200 px-5 py-3 font-extrabold text-slate-600" @click="cancelEdit">Cancel</button>
            <button type="submit" class="rounded-xl px-5 py-3 font-extrabold text-white" style="background: #264ab3">Save changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
