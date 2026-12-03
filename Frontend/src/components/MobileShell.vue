<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useBookingStore } from '../stores/booking'
import { useMarketplaceStore } from '../stores/marketplace'

const auth = useAuthStore()
const store = useBookingStore()
const market = useMarketplaceStore()

const view = ref('home')
const viewHistory = ref([])
const tabs = [
  { key: 'home', icon: 'house', label: 'Home' },
  { key: 'explore', icon: 'compass', label: 'Explore' },
  { key: 'market', icon: 'store', label: 'Market' },
  { key: 'bookings', icon: 'calendar-days', label: 'Bookings' },
  { key: 'profile', icon: 'circle-user-round', label: 'Profile' },
]
const primary = ['home', 'explore', 'market', 'bookings', 'profile']
const isPrimary = computed(() => primary.includes(view.value))

const current = computed(() => store.current)
const all = computed(() => store.destinations)

const form = reactive({ date: '', guests: '', activity: '', name: '', email: '' })
const error = ref('')

// Guest-only mobile flow
const guestView = ref('landing')
const regForm = reactive({ name: '', email: '', password: '', phone: '', address: '', accountType: 'Personal' })
const loginForm = reactive({ email: '', password: '' })
const authError = ref('')

const initials = computed(() =>
  (auth.user?.name || '?')
    .split(' ')
    .filter(Boolean)
    .map((w) => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase()
)

// Marketplace
const marketForm = reactive({ name: '', category: 'Produce', price: '', stock: '', description: '' })
const marketError = ref('')

// Seller info
const sellerInfo = ref(null)
const sellerInitials = computed(() =>
  (sellerInfo.value?.name || '?')
    .split(' ')
    .filter(Boolean)
    .map((w) => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase()
)

// Profile editing
const profileForm = reactive({ name: '', email: '', phone: '', address: '', accountType: 'Personal', avatar: '' })
const profileError = ref('')
const deleteConfirmation = ref(false)
const signOutConfirmation = ref(false)

// Place listings
const placeForm = reactive({ name: '', category: 'Nature', location: '', description: '', activities: '', includes: '', host: '', price: '', img: '' })
const placeError = ref('')

// Mobile checkout review
const mobileCheckoutReview = ref(false)
const mobileCheckoutError = ref('')
const mobileReceiver = reactive({ name: '', phone: '', address: '', payment: 'Cash on Delivery (COD)' })

function refresh() {
  requestAnimationFrame(() => window.lucide?.createIcons?.())
}

function go(viewName) {
  if (viewName !== view.value) viewHistory.value.push(view.value)
  view.value = viewName
  refresh()
}

function goBack(fallback) {
  const previous = viewHistory.value.pop()
  view.value = previous || fallback
  refresh()
}

function guestGo(viewName) {
  guestView.value = viewName
}

function buyNow(id) {
  if (market.buy(id)) store.toast('Purchase completed')
  else store.toast('That item is out of stock.')
}

function viewSeller(seller) {
  sellerInfo.value = seller
  view.value = 'seller'
}

function unlist(id) {
  if (market.unlistItem(id)) store.toast('Item unlisted')
}

async function submitListing() {
  if (!marketForm.name.trim() || !marketForm.price || !marketForm.description.trim()) {
    marketError.value = 'Please provide a name, price, and description for your item.'
    return
  }
  marketError.value = ''
  await market.listItem(marketForm)
  view.value = 'market'
  store.toast('Your item is now listed!')
}

function openDetail(id) {
  store.openDetail(id)
  view.value = 'detail'
}

function toggleSave() {
  const nowSaved = !store.isSaved(current.value.id)
  store.toggleSave(current.value.id)
  store.toast(nowSaved ? 'Saved to your trip ideas' : 'Removed from saved destinations')
}

async function submitBooking() {
  if (!form.date || !form.guests || !form.activity || !form.name.trim() || !form.email.trim()) {
    error.value = 'Please complete each field to continue.'
    return
  }
  error.value = ''
  try {
    await store.confirmBooking({
      date: form.date,
      guests: form.guests,
      activity: form.activity,
      name: form.name.trim(),
      email: form.email.trim(),
      destination: current.value.name,
    })
  } catch (apiError) {
    error.value = apiError.message
    return
  }
  view.value = 'confirmation'
  store.toast('Booking prepared')
}

async function submitRegister() {
  if (!regForm.name.trim() || !regForm.email.trim() || !regForm.password) {
    authError.value = 'Please fill in your name, email, and a password to continue.'
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(regForm.email.trim())) {
    authError.value = 'Please enter a valid email address.'
    return
  }
  authError.value = ''
  const result = await auth.register({ name: regForm.name, email: regForm.email, password: regForm.password, phone: regForm.phone, address: regForm.address, accountType: regForm.accountType })
  if (!result.ok) {
    authError.value = result.message
    return
  }
  view.value = 'home'
  guestView.value = 'landing'
  store.toast(`Welcome to AgriSuroy, ${regForm.name.trim().split(' ')[0]}!`)
  refresh()
}

async function submitLogin() {
  if (!loginForm.email.trim() || !loginForm.password) {
    authError.value = 'Please enter your email address and password.'
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(loginForm.email.trim())) {
    authError.value = 'Please enter a valid email address.'
    return
  }

  const result = await auth.login({ email: loginForm.email, password: loginForm.password })
  if (!result.ok) {
    authError.value = result.message
    return
  }

  authError.value = ''
  view.value = 'home'
  guestView.value = 'landing'
  store.toast('Welcome back!')
  refresh()
}

function signOut() {
  auth.logout()
  view.value = 'home'
  guestView.value = 'landing'
  store.toast('Signed out')
  refresh()
}

function startEditProfile() {
  profileForm.name = auth.user?.name || ''
  profileForm.email = auth.user?.email || ''
  profileForm.phone = auth.user?.phone || ''
  profileForm.address = auth.user?.address || ''
  profileForm.accountType = auth.user?.accountType || 'Personal'
  profileForm.avatar = auth.user?.avatar || ''
  profileError.value = ''
  view.value = 'edit-profile'
}

function onAvatarChange(e) {
  const file = e.target.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => {
    profileForm.avatar = reader.result
  }
  reader.readAsDataURL(file)
}

function saveProfile() {
  if (!profileForm.name.trim() || !profileForm.email.trim()) {
    profileError.value = 'Name and email are required.'
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(profileForm.email.trim())) {
    profileError.value = 'Please enter a valid email address.'
    return
  }
  profileError.value = ''
  auth.updateProfile({ ...profileForm, avatar: profileForm.avatar || auth.user?.avatar || '' })
  view.value = 'profile'
  store.toast('Profile updated')
}

function deleteAccount() {
  market.clearMarketplaceData()
  store.reset()
  auth.deleteAccount()
  deleteConfirmation.value = false
  view.value = 'home'
  guestView.value = 'landing'
  refresh()
}

function confirmSignOut() {
  auth.logout()
  signOutConfirmation.value = false
  view.value = 'home'
  guestView.value = 'landing'
  store.toast('Signed out')
  refresh()
}

async function submitPlaceListing() {
  if (!placeForm.name.trim() || !placeForm.location.trim() || !placeForm.description.trim() || !placeForm.activities.trim() || !placeForm.includes.trim() || !placeForm.host.trim() || !placeForm.price) {
    placeError.value = 'Please complete all required listing information.'
    return
  }
  if (Number(placeForm.price) <= 0) {
    placeError.value = 'Please enter a valid price.'
    return
  }
  placeError.value = ''
  try {
    const place = await store.listPlace(placeForm)
    openDetail(place.id)
    store.toast('Your place is now listed!')
  } catch (apiError) {
    placeError.value = apiError.message
  }
}

async function addToCart(id) {
  if (await market.addToCart(id)) store.toast('Added to your cart')
  else store.toast('That item is unavailable or already at its stock limit.')
}

async function updateCartQuantity(id, event) {
  await market.setCartQuantity(id, event.target.value)
}

async function removeFromCart(id) {
  if (await market.removeFromCart(id)) store.toast('Item removed from cart')
}

function checkoutCart() {
  openMobileCheckoutReview()
}

function openMobileCheckoutReview() {
  mobileReceiver.name = auth.user?.name || ''
  mobileReceiver.phone = auth.user?.phone || ''
  mobileReceiver.address = auth.user?.address || ''
  mobileReceiver.payment = 'Cash on Delivery (COD)'
  mobileCheckoutError.value = ''
  mobileCheckoutReview.value = true
}

async function confirmMobileCheckout() {
  if (!mobileReceiver.name.trim() || !mobileReceiver.phone.trim() || !mobileReceiver.address.trim()) {
    mobileCheckoutError.value = 'Receiver name, contact number, and address are required.'
    return
  }
  if (await market.checkoutCart(mobileReceiver)) {
    mobileCheckoutReview.value = false
    view.value = 'market'
    store.toast('Order placed successfully')
  } else {
    mobileCheckoutError.value = 'Could not place the order. Please check your cart and try again.'
  }
}

const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10)

onMounted(refresh)
</script>

<template>
  <section class="mx-auto">
    <div class="phone">
      <div class="mobile-content">
        <!-- GUEST MOBILE EXPERIENCE -->
        <template v-if="!auth.isRegistered">
          <div class="flex items-center justify-between p-5">
            <div>
              <p class="text-[10px] font-extrabold text-blue-800" style="color: #264ab3">BUGTECH CORP.</p>
              <h2 class="text-lg font-extrabold text-blue-950">AgriSuroy</h2>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" class="grid h-9 w-9 place-items-center rounded-full border border-slate-200 text-slate-600" :aria-label="store.theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'" @click="store.toggleTheme()">
                <i :data-lucide="store.theme === 'dark' ? 'sun' : 'moon'" class="h-4 w-4"></i>
              </button>
              <button type="button" class="rounded-full border border-slate-200 px-3 py-2 text-xs font-extrabold text-blue-800" @click="guestGo('login')">Sign in</button>
            </div>
          </div>

          <div v-show="guestView === 'landing'" class="px-5">
            <img loading="lazy" class="h-40 w-full rounded-3xl object-cover" src="https://images.pexels.com/photos/27138224/pexels-photo-27138224.jpeg?auto=compress&cs=tinysrgb&w=800" alt="Rice field and mountain landscape">
            <p class="mt-4 font-['Fraunces'] text-2xl font-bold text-blue-950">Discover nature, one local story at a time.</p>
            <p class="mt-2 text-sm text-slate-600">Browse Caraga experiences as a guest. Create a free account to save and book your trip.</p>
            <button class="mt-4 w-full rounded-xl py-3 font-extrabold" type="button" style="background: #264ab3; color: #fff" @click="guestGo('register')">Create free account</button>
            <button class="mt-3 w-full rounded-xl border border-blue-200 py-3 font-extrabold text-blue-800" type="button" @click="guestGo('browse')">Browse experiences</button>
            <button class="mt-3 w-full rounded-xl border border-blue-200 py-3 font-extrabold text-blue-800" type="button" @click="guestGo('market')">Browse marketplace</button>

            <h3 class="mt-7 font-bold text-blue-950">Featured experiences</h3>
            <div class="mt-3 space-y-3">
              <button v-for="d in all.slice(0, 3)" :key="d.id" class="w-full rounded-2xl border border-slate-100 p-3 text-left flex gap-3 shadow-sm" @click="guestGo('register')">
                <img :src="d.img" alt="" class="h-14 w-14 rounded-xl object-cover">
                <span>
                  <b class="block text-sm text-blue-950">{{ d.name }}</b>
                  <small class="text-slate-500">{{ d.category }}</small>
                </span>
              </button>
            </div>
          </div>

          <div v-show="guestView === 'browse'" class="px-5">
            <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="guestGo('landing')">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>Back
            </button>
            <h3 class="mt-3 font-['Fraunces'] text-2xl font-bold text-blue-950">Explore Caraga</h3>
            <p class="mt-2 text-sm text-slate-600">Browse experiences. Register to unlock full details and booking.</p>
            <div class="mt-4 space-y-3">
              <button v-for="d in all" :key="d.id" class="w-full rounded-2xl border border-slate-100 p-3 text-left flex gap-3 shadow-sm" @click="guestGo('register')">
                <img :src="d.img" alt="" class="h-14 w-14 rounded-xl object-cover">
                <span>
                  <b class="block text-sm text-blue-950">{{ d.name }}</b>
                  <small class="text-slate-500">{{ d.category }}</small>
                </span>
              </button>
            </div>
          </div>

          <div v-show="guestView === 'market'" class="px-5">
            <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="guestGo('landing')">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>Back
            </button>
            <h3 class="mt-3 font-['Fraunces'] text-2xl font-bold text-blue-950">Marketplace</h3>
            <p class="mt-2 text-sm text-slate-600">Browse Caraga farm &amp; craft goods. Register to purchase or list items.</p>
            <div class="mt-4 space-y-3">
              <div v-for="item in market.all" :key="item.id" class="rounded-2xl border border-slate-100 p-3 flex gap-3 shadow-sm">
                <img :src="item.img" alt="" class="h-14 w-14 rounded-xl object-cover">
                <span class="min-w-0 flex-1">
                  <b class="block text-sm text-blue-950">{{ item.name }}</b>
                  <small class="text-slate-500">{{ item.category }} · {{ item.seller.name }} · ₱{{ item.price }}</small>
                </span>
                <button type="button" class="shrink-0 rounded-lg px-3 py-2 text-xs font-extrabold" style="background: #a8dc2f; color: #18202a" @click="guestGo('register')">Register</button>
              </div>
            </div>
          </div>

          <div v-show="guestView === 'register'" class="px-5">
            <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="guestGo('landing')">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>Back
            </button>
            <h2 class="mt-3 font-['Fraunces'] text-2xl font-bold text-blue-950">Create your free account</h2>
            <p class="mt-2 text-sm text-slate-600">Save destinations and plan bookings across Caraga.</p>

            <form class="mt-5 space-y-4" @submit.prevent="submitRegister">
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-reg-name">Full name</label>
                <input id="m-reg-name" v-model="regForm.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-reg-email">Email address</label>
                <input id="m-reg-email" v-model="regForm.email" type="email" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-reg-type">Account type</label>
                <select id="m-reg-type" v-model="regForm.accountType" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                  <option>Personal</option><option>Business / Corporation</option><option>Group / Organization</option>
                </select>
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-reg-phone">Contact number</label>
                <input id="m-reg-phone" v-model="regForm.phone" type="tel" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-reg-address">Address</label>
                <input id="m-reg-address" v-model="regForm.address" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-reg-password">Password</label>
                <input id="m-reg-password" v-model="regForm.password" type="password" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <p v-if="authError" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ authError }}</p>
              <button type="submit" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff">Create account</button>
            </form>

            <p class="mt-5 text-center text-sm text-slate-600">
              Already have an account?
              <button type="button" class="font-bold text-blue-800" @click="guestGo('login')">Sign in</button>
            </p>
          </div>

          <div v-show="guestView === 'login'" class="px-5">
            <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="guestGo('landing')">
              <i data-lucide="arrow-left" class="w-4 h-4"></i>Back
            </button>
            <h2 class="mt-3 font-['Fraunces'] text-2xl font-bold text-blue-950">Welcome back</h2>
            <p class="mt-2 text-sm text-slate-600">Sign in to continue planning your Caraga trip.</p>

            <form class="mt-5 space-y-4" @submit.prevent="submitLogin">
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-login-email">Email address</label>
                <input id="m-login-email" v-model="loginForm.email" type="email" autocomplete="email" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="m-login-password">Password</label>
                <input id="m-login-password" v-model="loginForm.password" type="password" autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <p v-if="authError" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ authError }}</p>
              <button type="submit" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff">Sign in</button>
            </form>

            <p class="mt-5 text-center text-sm text-slate-600">
              New to AgriSuroy?
              <button type="button" class="font-bold text-blue-800" @click="guestGo('register')">Create an account</button>
            </p>
          </div>
        </template>

        <!-- REGISTERED MOBILE EXPERIENCE -->
        <template v-else>
        <div class="flex items-center justify-between p-5">
          <div>
            <p class="text-[10px] font-extrabold text-blue-800" style="color: #264ab3">BUGTECH CORP.</p>
            <h2 class="text-lg font-extrabold text-blue-950">AgriSuroy</h2>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" class="grid h-9 w-9 place-items-center rounded-full border border-slate-200 text-slate-600" :aria-label="store.theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'" @click="store.toggleTheme()">
              <i :data-lucide="store.theme === 'dark' ? 'sun' : 'moon'" class="h-4 w-4"></i>
            </button>
            <button type="button" class="rounded-full bg-lime-200 p-2 text-blue-900" @click="go('profile')" aria-label="Open profile">
              <i data-lucide="user" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- HOME -->
        <div v-show="view === 'home'" class="px-5">
          <img loading="lazy" class="h-40 w-full rounded-3xl object-cover" src="https://images.pexels.com/photos/27138224/pexels-photo-27138224.jpeg?auto=compress&cs=tinysrgb&w=800" alt="Rice field and mountain landscape">
          <p class="mt-4 font-['Fraunces'] text-2xl font-bold text-blue-950">Discover nature, one local story at a time.</p>
          <button class="mt-4 w-full rounded-xl py-3 font-extrabold" type="button" style="background: #264ab3; color: #fff" @click="go('explore')">Explore destinations</button>
          <h3 class="mt-7 font-bold text-blue-950">Featured experiences</h3>
          <div class="mt-3 space-y-3">
            <button v-for="d in all.slice(0, 3)" :key="d.id" class="w-full rounded-2xl border border-slate-100 p-3 text-left flex gap-3 shadow-sm" @click="openDetail(d.id)">
              <img :src="d.img" alt="" class="h-14 w-14 rounded-xl object-cover">
              <span>
                <b class="block text-sm text-blue-950">{{ d.name }}</b>
                <small class="text-slate-500">{{ d.category }}</small>
              </span>
            </button>
          </div>
        </div>

        <!-- EXPLORE -->
        <div v-show="view === 'explore'" class="px-5">
          <div class="flex items-center justify-between gap-3">
            <h3 class="font-['Fraunces'] text-2xl font-bold text-blue-950">Explore Caraga</h3>
            <button type="button" class="shrink-0 rounded-full px-3 py-2 text-xs font-extrabold" style="background:#264ab3;color:#fff" @click="view='list-place'">List place</button>
          </div>
          <div class="mt-4 space-y-3">
            <button v-for="d in all" :key="d.id" class="w-full rounded-2xl border border-slate-100 p-3 text-left flex gap-3 shadow-sm" @click="openDetail(d.id)">
              <img :src="d.img" alt="" class="h-14 w-14 rounded-xl object-cover">
              <span>
                <b class="block text-sm text-blue-950">{{ d.name }}</b>
                <small class="text-slate-500">{{ d.category }}</small>
              </span>
            </button>
          </div>
        </div>

        <!-- MARKET -->
        <div v-show="view === 'market'" class="px-5">
          <div class="flex items-center justify-between gap-3">
            <h3 class="font-['Fraunces'] text-2xl font-bold text-blue-950">Marketplace</h3>
            <div class="flex items-center gap-2">
              <button type="button" class="rounded-full border border-slate-200 px-3 py-2 text-xs font-extrabold text-blue-800" @click="view = 'cart'">Cart {{ market.cartCount ? `(${market.cartCount})` : '' }}</button>
              <button type="button" class="rounded-full px-3 py-2 text-xs font-extrabold" style="background: #264ab3; color: #fff" @click="view = 'list'">List item</button>
            </div>
          </div>
          <div class="mt-4 space-y-3">
            <div v-for="item in market.all" :key="item.id" class="rounded-2xl border border-slate-100 p-3 flex gap-3 shadow-sm">
              <img :src="item.img" alt="" class="h-14 w-14 rounded-xl object-cover">
              <span class="min-w-0 flex-1">
                <b class="block text-sm text-blue-950">{{ item.name }}</b>
                <small class="text-slate-500">{{ item.category }} · {{ item.seller.name }}</small>
                <small class="block text-xs font-bold text-blue-900">₱{{ item.price }} · {{ item.stock > 0 ? `${item.stock} left` : 'Sold out' }}</small>
                <button type="button" class="mt-1 text-xs font-extrabold text-blue-800" @click="viewSeller(item.seller)">View seller info</button>
              </span>
              <button type="button" class="shrink-0 rounded-lg px-3 py-2 text-xs font-extrabold" :disabled="item.stock <= 0" :class="item.stock > 0 ? '' : 'opacity-50'" style="background: #264ab3; color: #fff" @click="addToCart(item.id)">Add to cart</button>
            </div>
          </div>
        </div>

        <!-- CART -->
        <div v-show="view === 'cart'" class="px-5 pb-6">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('market')">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>Continue shopping
          </button>

          <p class="mt-5 text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color:#6f9d10">Marketplace · Cart</p>
          <h2 class="mt-1 font-['Fraunces'] text-2xl font-bold text-blue-950">Shopping cart</h2>

          <div v-if="market.cart.length" class="mt-4 space-y-3">
            <article v-for="line in market.cart" :key="line.itemId" class="rounded-2xl border border-slate-100 p-3 shadow-sm">
              <div class="flex gap-3">
                <img :src="line.img" :alt="line.name" class="h-20 w-20 shrink-0 rounded-xl object-cover">
                <div class="min-w-0">
                  <h3 class="text-sm font-bold text-blue-950">{{ line.name }}</h3>
                  <p class="mt-1 text-xs font-bold text-slate-500">Seller: {{ line.seller?.name || 'Unknown seller' }}</p>
                  <p class="mt-2 font-extrabold text-blue-900">₱{{ line.price * line.quantity }}</p>
                </div>
              </div>

              <div class="mt-3 flex flex-wrap items-center gap-3">
                <span class="text-xs font-bold text-slate-600">Quantity</span>
                <div class="cart-quantity-control" :aria-label="`Quantity for ${line.name}`">
                  <button type="button" :disabled="line.quantity <= 1" aria-label="Decrease quantity" @click="market.setCartQuantity(line.itemId, line.quantity - 1)">−</button>
                  <span>{{ line.quantity }}</span>
                  <button type="button" aria-label="Increase quantity" @click="market.setCartQuantity(line.itemId, line.quantity + 1)">+</button>
                </div>
                <button type="button" class="cart-remove-button" @click="removeFromCart(line.itemId)">Remove</button>
              </div>
            </article>

            <aside class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
              <h3 class="font-['Fraunces'] text-lg font-bold text-blue-950">Order summary</h3>
              <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-4 text-slate-600"><dt>Subtotal</dt><dd class="font-bold">₱{{ market.cartTotal }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-blue-950"><dt class="font-extrabold">Total</dt><dd class="text-lg font-extrabold">₱{{ market.cartTotal }}</dd></div>
              </dl>
              <button type="button" class="mt-4 w-full rounded-xl px-5 py-3 font-extrabold text-white" style="background:#264ab3" @click="checkoutCart">Review &amp; place order</button>
            </aside>
          </div>

          <div v-else class="mt-5 rounded-2xl border border-slate-100 p-8 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400">
              <i data-lucide="shopping-cart" class="h-7 w-7"></i>
            </div>
            <h3 class="mt-4 font-['Fraunces'] text-xl font-bold text-blue-950">Your cart is empty</h3>
            <p class="mt-2 text-sm text-slate-600">Browse the marketplace and add items to your cart.</p>
            <button type="button" class="mt-5 w-full rounded-xl px-5 py-3 text-sm font-extrabold text-white" style="background:#264ab3" @click="go('market')">Browse marketplace</button>
          </div>

          <div v-if="mobileCheckoutReview" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-5" role="dialog" aria-modal="true" aria-labelledby="mobile-cart-review-title">
            <div class="max-h-[calc(100vh-40px)] w-full overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color:#6f9d10">Final step</p>
                  <h3 id="mobile-cart-review-title" class="mt-1 font-['Fraunces'] text-xl font-bold text-blue-950">Review your order</h3>
                </div>
                <button type="button" class="grid h-9 w-9 place-items-center rounded-full border border-slate-200 text-slate-500" aria-label="Close order review" @click="mobileCheckoutReview=false">×</button>
              </div>

              <div class="mt-4 space-y-3">
                <div><label class="mb-2 block text-sm font-bold" for="mobile-receiver-name">Receiver name</label><input id="mobile-receiver-name" v-model="mobileReceiver.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3"></div>
                <div><label class="mb-2 block text-sm font-bold" for="mobile-receiver-phone">Contact number</label><input id="mobile-receiver-phone" v-model="mobileReceiver.phone" type="tel" class="w-full rounded-xl border border-slate-200 px-4 py-3"></div>
                <div><label class="mb-2 block text-sm font-bold" for="mobile-receiver-address">Delivery address</label><textarea id="mobile-receiver-address" v-model="mobileReceiver.address" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-3"></textarea></div>

                <div class="rounded-xl bg-slate-50 p-4">
                  <p class="font-bold text-blue-950">Payment: {{ mobileReceiver.payment }}</p>
                  <div class="mt-3 space-y-2 text-sm">
                    <div v-for="line in market.cart" :key="line.itemId" class="flex justify-between gap-3 text-slate-600"><span class="min-w-0 truncate">{{ line.quantity }}× {{ line.name }}</span><strong class="shrink-0">₱{{ line.price * line.quantity }}</strong></div>
                    <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 text-blue-950"><strong>Total</strong><strong>₱{{ market.cartTotal }}</strong></div>
                  </div>
                </div>

                <p v-if="mobileCheckoutError" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ mobileCheckoutError }}</p>
                <div class="grid grid-cols-2 gap-3">
                  <button type="button" class="rounded-xl border border-slate-200 px-3 py-3 font-extrabold text-slate-600" @click="mobileCheckoutReview=false">Go back</button>
                  <button type="button" class="rounded-xl px-3 py-3 font-extrabold text-white" style="background:#264ab3" @click="confirmMobileCheckout">Place order</button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- SELLER INFO -->
        <div v-show="view === 'seller'" class="px-5">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('market')">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>Back to marketplace
          </button>
          <div v-if="sellerInfo" class="mt-4">
            <div class="flex items-center gap-3">
              <img v-if="sellerInfo.avatar" :src="sellerInfo.avatar" class="h-12 w-12 shrink-0 rounded-full object-cover" alt="Seller photo">
              <div v-else class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-blue-800 text-sm font-extrabold text-white">{{ sellerInitials }}</div>
              <div class="min-w-0">
                <h3 class="font-['Fraunces'] text-xl font-bold text-blue-950">{{ sellerInfo.name }}</h3>
                <span class="text-xs font-extrabold" style="color: #6f9d10">{{ sellerInfo.accountType }}</span>
              </div>
            </div>

            <dl class="mt-5 space-y-3">
              <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Email address</dt>
                <dd class="mt-1 text-sm font-bold text-blue-950 break-words">{{ sellerInfo.email || 'Not provided' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Contact number</dt>
                <dd class="mt-1 text-sm font-bold text-blue-950">{{ sellerInfo.phone || 'Not provided' }}</dd>
              </div>
              <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Address</dt>
                <dd class="mt-1 text-sm font-bold text-blue-950">{{ sellerInfo.address || 'Not provided' }}</dd>
              </div>
            </dl>
          </div>
        </div>

        <!-- LIST -->
        <div v-show="view === 'list'" class="px-5">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('market')">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>Back to marketplace
          </button>
          <h2 class="mt-3 font-['Fraunces'] text-2xl font-bold text-blue-950">List an item</h2>
          <form class="mt-4 space-y-3" @submit.prevent="submitListing">
            <div>
              <label class="mb-2 block font-bold text-sm" for="ml-name">Item name</label>
              <input id="ml-name" v-model="marketForm.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="ml-category">Category</label>
              <select id="ml-category" v-model="marketForm.category" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                <option>Produce</option><option>Food</option><option>Crafts</option><option>Plants</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="mb-2 block font-bold text-sm" for="ml-price">Price (₱)</label>
                <input id="ml-price" v-model="marketForm.price" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block font-bold text-sm" for="ml-stock">Stock</label>
                <input id="ml-stock" v-model="marketForm.stock" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="ml-desc">Description</label>
              <textarea id="ml-desc" v-model="marketForm.description" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-3"></textarea>
            </div>
            <p v-if="marketError" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ marketError }}</p>
            <button type="submit" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff">Publish listing</button>
          </form>
        </div>

        <!-- DETAIL -->
        <div v-show="view === 'detail'" class="px-5">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('explore')">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>Back to explore
          </button>
          <img loading="lazy" class="mt-4 h-44 w-full rounded-3xl object-cover" :src="current.img" :alt="current.name">
          <p class="mt-4 text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color: #6f9d10">Destination</p>
          <h2 class="mt-1 font-['Fraunces'] text-2xl font-bold text-blue-950">{{ current.name }}</h2>
          <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ current.overview }}</p>

          <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl bg-slate-50 p-3">
              <p class="font-extrabold text-blue-900">Activities</p>
              <p class="mt-1 text-slate-600">{{ current.activities }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
              <p class="font-extrabold text-blue-900">Includes</p>
              <p class="mt-1 text-slate-600">{{ current.includes || 'Guide, welcome snack, shared stories' }}</p>
            </div>
          </div>

          <div class="mt-3 rounded-xl border border-lime-200 bg-lime-50 p-3">
            <p class="text-xs font-extrabold uppercase text-lime-700" style="color: #6f9d10">Host &amp; community</p>
            <p class="mt-1 text-sm text-slate-700">{{ current.host }}</p>

            <div v-if="current.owner" class="mt-3 border-t border-lime-200 pt-3">
              <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Listed by</p>
              <div class="mt-2 flex items-center gap-3">
                <img v-if="current.owner.avatar" :src="current.owner.avatar" class="h-9 w-9 rounded-full object-cover" alt="Listing owner photo">
                <div v-else class="grid h-9 w-9 place-items-center rounded-full bg-blue-800 text-sm font-extrabold text-white">{{ (current.owner.name || '?').charAt(0).toUpperCase() }}</div>
                <div class="min-w-0">
                  <p class="text-sm font-bold text-blue-950">{{ current.owner.name }}</p>
                  <p class="text-xs font-bold text-slate-500">{{ current.owner.accountType }}</p>
                </div>
              </div>
              <dl class="mt-3 space-y-2">
                <div><dt class="text-[10px] font-extrabold uppercase text-slate-500">Email</dt><dd class="break-words text-xs font-bold text-slate-700">{{ current.owner.email || 'Not provided' }}</dd></div>
                <div><dt class="text-[10px] font-extrabold uppercase text-slate-500">Phone</dt><dd class="text-xs font-bold text-slate-700">{{ current.owner.phone || 'Not provided' }}</dd></div>
                <div><dt class="text-[10px] font-extrabold uppercase text-slate-500">Address</dt><dd class="text-xs font-bold text-slate-700">{{ current.owner.address || 'Not provided' }}</dd></div>
              </dl>
            </div>
          </div>

          <div class="mt-4 flex items-center justify-between gap-3">
            <div>
              <p class="text-xs font-bold text-slate-500">Price</p>
              <p class="font-extrabold text-blue-900">{{ current.price }}</p>
            </div>
            <div class="flex gap-2">
              <button type="button" class="rounded-xl border border-slate-200 p-3" :class="store.isSaved(current.id) ? 'saved' : 'text-slate-600'" :aria-label="store.isSaved(current.id) ? 'Remove saved destination' : 'Save destination'" @click="toggleSave">
                <i data-lucide="heart" class="w-5 h-5"></i>
              </button>
              <button type="button" class="rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff" @click="go('booking')">Book now</button>
            </div>
          </div>
        </div>

        <!-- BOOKING -->
        <div v-show="view === 'booking'" class="px-5">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('detail')">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>Back to destination
          </button>
          <h2 class="mt-4 font-['Fraunces'] text-2xl font-bold text-blue-950">Plan your escape</h2>
          <p class="mt-2 text-sm text-slate-600">Choose your preferred dates and travel details.</p>

          <form class="mt-5 space-y-4" @submit.prevent="submitBooking">
            <div>
              <label class="mb-2 block font-bold text-sm" for="m-date">Preferred date</label>
              <input id="m-date" v-model="form.date" type="date" :min="today" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="m-guests">Guest count</label>
              <select id="m-guests" v-model="form.guests" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                <option value="">Select guests</option>
                <option>1 guest</option><option>2 guests</option><option>3–4 guests</option><option>5+ guests</option>
              </select>
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="m-activity">Preferred activity</label>
              <select id="m-activity" v-model="form.activity" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                <option value="">Select an activity</option>
                <option>Farm walk</option><option>Rice-field tour</option><option>Local food tasting</option><option>Viewpoint hike</option>
              </select>
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="m-name">Your name</label>
              <input id="m-name" v-model="form.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="m-email">Email address</label>
              <input id="m-email" v-model="form.email" type="email" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <p v-if="error" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ error }}</p>

            <aside class="rounded-2xl p-4" style="background: #eff6ff">
              <h3 class="font-bold text-blue-950">Booking summary</h3>
              <dl class="mt-3 space-y-2 text-sm text-slate-600">
                <div class="flex justify-between gap-4"><dt>Destination</dt><dd class="font-bold text-right">{{ current.name }}</dd></div>
                <div class="flex justify-between gap-4"><dt>Date</dt><dd class="font-bold text-right">{{ form.date || 'Choose a date' }}</dd></div>
                <div class="flex justify-between gap-4"><dt>Guests</dt><dd class="font-bold text-right">{{ form.guests || 'Choose guests' }}</dd></div>
                <div class="flex justify-between gap-4"><dt>Price</dt><dd class="font-bold text-right">price on request</dd></div>
              </dl>
              <button type="submit" class="mt-4 w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff">Confirm booking</button>
            </aside>
          </form>
        </div>

        <!-- CONFIRMATION -->
        <div v-show="view === 'confirmation'" class="px-5 py-8 text-center">
          <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-lime-200 text-blue-900">
            <i data-lucide="check" class="w-7 h-7"></i>
          </div>
          <h2 class="mt-4 font-['Fraunces'] text-2xl font-bold text-blue-950">Your trip is ready to plan!</h2>
          <p class="mx-auto mt-3 text-sm leading-relaxed text-slate-600">Your booking request has been prepared. Review it in your itinerary or continue exploring.</p>
          <div class="mt-5 space-y-3">
            <button type="button" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff" @click="go('bookings')">View my itinerary</button>
            <button type="button" class="w-full rounded-xl border border-blue-200 bg-white px-5 py-3 font-extrabold text-blue-800" @click="go('explore')">Keep exploring</button>
          </div>
        </div>

        <!-- BOOKINGS -->
        <div v-show="view === 'bookings'" class="px-5">
          <h3 class="font-['Fraunces'] text-2xl font-bold text-blue-950">My bookings</h3>
          <div class="mt-4 rounded-2xl bg-lime-100 p-4 text-sm text-slate-700">
            {{ store.booked ? `${store.booked.destination} · ${store.booked.date} · ${store.booked.guests}` : 'No booking yet. Explore an experience to plan your trip.' }}
          </div>
          <h4 class="mt-6 font-bold text-blue-950">Saved destinations</h4>
          <div v-if="store.savedList.length" class="mt-2 space-y-2 text-sm text-slate-600">
            <div v-for="d in store.savedList" :key="d.id" class="rounded-lg bg-white px-3 py-2">{{ d.name }}</div>
          </div>
          <div v-else class="mt-2 text-sm text-slate-600">No saved destinations yet. Tap the heart on any listing.</div>
          <button class="mt-4 w-full rounded-xl py-3 font-extrabold" type="button" style="background: #264ab3; color: #fff" @click="go('explore')">Plan my trip</button>
        </div>

        <!-- PROFILE -->
        <div v-show="view === 'profile'" class="px-5">
          <div class="flex items-center gap-3">
            <img v-if="auth.user.avatar" :src="auth.user.avatar" class="h-12 w-12 shrink-0 rounded-full object-cover" alt="Profile photo">
            <div v-else class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-blue-800 text-white font-extrabold">{{ initials }}</div>
            <div class="min-w-0">
              <h3 class="font-['Fraunces'] text-xl font-bold text-blue-950">{{ auth.user.name }}</h3>
              <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-[10px] font-extrabold" style="background: #ecfccb; color: #264ab3">{{ auth.user.accountType || 'Personal' }}</span>
            </div>
          </div>

          <dl class="mt-5 space-y-3">
            <div class="rounded-xl bg-slate-50 p-3">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Email address</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950 break-words">{{ auth.user.email || 'Not provided' }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Contact number</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950">{{ auth.user.phone || 'Not provided' }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
              <dt class="text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Address</dt>
              <dd class="mt-1 text-sm font-bold text-blue-950">{{ auth.user.address || 'Not provided' }}</dd>
            </div>
          </dl>

          <div class="mt-5 rounded-2xl border border-slate-100 bg-white p-4">
            <div class="flex items-center justify-between gap-3">
              <div>
                <h4 class="font-bold text-blue-950">Shopping cart</h4>
                <p class="mt-1 text-xs text-slate-500">{{ market.cartCount }} item{{ market.cartCount === 1 ? '' : 's' }} · ₱{{ market.cartTotal }} total</p>
              </div>
              <button type="button" class="rounded-full border border-blue-200 px-3 py-2 text-xs font-extrabold text-blue-800" @click="view = 'cart'">View cart</button>
            </div>
          </div>

          <div class="mt-3 rounded-2xl border border-slate-100 bg-white p-4">
            <h4 class="font-bold text-blue-950">Saved trip ideas</h4>
            <div v-if="store.savedList.length" class="mt-3 space-y-2">
              <button v-for="destination in store.savedList" :key="destination.id" type="button" class="flex w-full items-center gap-3 rounded-xl bg-slate-50 p-3 text-left" @click="openDetail(destination.id)">
                <img :src="destination.img" :alt="destination.name" class="h-12 w-12 shrink-0 rounded-lg object-cover">
                <div class="min-w-0"><p class="truncate text-sm font-bold text-blue-950">{{ destination.name }}</p><p class="mt-1 text-xs text-slate-500">{{ destination.category }}</p></div>
              </button>
            </div>
            <p v-else class="mt-2 text-sm text-slate-600">No saved trip ideas yet.</p>
          </div>

          <div class="mt-5">
            <div class="flex items-center justify-between gap-3">
              <h4 class="font-bold text-blue-950">My listings</h4>
              <button type="button" class="rounded-full px-3 py-1.5 text-xs font-extrabold" style="background: #264ab3; color: #fff" @click="view = 'list'">
                {{ market.userListings.length ? 'List an item' : 'List now' }}
              </button>
            </div>
            <div v-if="market.userListings.length" class="mt-2 space-y-2">
              <div v-for="item in market.userListings" :key="item.id" class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                <img :src="item.img" class="h-10 w-10 rounded-lg object-cover" alt="">
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-bold text-blue-950">{{ item.name }}</p>
                  <p class="text-xs text-slate-500">{{ item.category }} · {{ item.stock }} left</p>
                </div>
                <div class="flex flex-col items-end gap-1">
                  <span class="text-sm font-extrabold text-blue-900">₱{{ item.price }}</span>
                  <button type="button" class="rounded-full px-2 py-0.5 text-[10px] font-extrabold" style="background: #fee2e2; color: #b91c1c" @click="unlist(item.id)">Unlist</button>
                </div>
              </div>
            </div>
            <p v-else class="mt-2 text-sm text-slate-600">No listings yet.</p>
          </div>

          <div class="mt-5 rounded-2xl bg-slate-50 p-4 text-left">
            <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color: #6f9d10">Connect with AgriSuroy</p>
            <p class="mt-2 text-sm font-bold text-blue-900" style="color: #264ab3">CARAGRISUROY@GMAIL.COM</p>
            <p class="mt-1 text-sm font-bold text-blue-800" style="color: #264ab3">WWW.AGRISUROY.COM</p>
          </div>
          <button class="mt-6 w-full rounded-xl py-3 font-extrabold" type="button" style="background: #264ab3; color: #fff" @click="startEditProfile">Edit profile</button>
          <button class="mt-3 w-full rounded-xl border border-slate-200 py-3 font-extrabold text-slate-600" type="button" @click="signOutConfirmation = true">Sign out</button>

          <div v-if="signOutConfirmation" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-5" role="dialog" aria-modal="true" aria-labelledby="mobile-signout-title">
            <div class="w-full rounded-3xl bg-white p-5 shadow-2xl">
              <h3 id="mobile-signout-title" class="font-['Fraunces'] text-lg font-bold text-blue-950">Sign out of your account?</h3>
              <p class="mt-2 text-sm leading-relaxed text-slate-600">You can sign back in later with the same email address and password.</p>
              <div class="mt-5 grid grid-cols-2 gap-3">
                <button type="button" class="rounded-xl border border-slate-200 px-3 py-3 font-extrabold text-slate-600" @click="signOutConfirmation = false">Cancel</button>
                <button type="button" class="rounded-xl px-3 py-3 font-extrabold text-white" style="background: #264ab3" @click="confirmSignOut">Sign out</button>
              </div>
            </div>
          </div>

          <div v-if="deleteConfirmation" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-5" role="dialog" aria-modal="true" aria-labelledby="mobile-delete-title">
            <div class="w-full rounded-3xl bg-white p-5 shadow-2xl">
              <h3 id="mobile-delete-title" class="font-['Fraunces'] text-lg font-bold text-red-900">Permanently delete account?</h3>
              <p class="mt-2 text-sm leading-relaxed text-slate-600">This action cannot be undone. Your profile and account data will be removed.</p>
              <div class="mt-5 grid grid-cols-2 gap-3">
                <button type="button" class="rounded-xl border border-slate-200 px-3 py-3 font-extrabold text-slate-600" @click="deleteConfirmation = false">Cancel</button>
                <button type="button" class="rounded-xl bg-red-700 px-3 py-3 font-extrabold text-white" @click="deleteAccount">Delete</button>
              </div>
            </div>
          </div>
        </div>

        <!-- EDIT PROFILE -->
        <div v-show="view === 'edit-profile'" class="px-5">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('profile')">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>Back to profile
          </button>
          <h2 class="mt-3 font-['Fraunces'] text-2xl font-bold text-blue-950">Edit profile</h2>

          <form class="mt-4 space-y-3" @submit.prevent="saveProfile">
            <div class="flex items-center gap-3">
              <img v-if="profileForm.avatar" :src="profileForm.avatar" class="h-12 w-12 rounded-full object-cover" alt="Avatar preview">
              <div v-else class="grid h-12 w-12 place-items-center rounded-full bg-blue-800 text-white font-extrabold">{{ initials }}</div>
              <label class="cursor-pointer">
                <span class="inline-block rounded-xl px-3 py-2 text-xs font-extrabold" style="background: #ecfccb; color: #264ab3">Choose photo</span>
                <input type="file" accept="image/*" class="hidden" @change="onAvatarChange">
              </label>
            </div>

            <div>
              <label class="mb-2 block font-bold text-sm" for="mpf-name">Name</label>
              <input id="mpf-name" v-model="profileForm.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="mpf-type">Account type</label>
              <select id="mpf-type" v-model="profileForm.accountType" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                <option>Personal</option><option>Business / Corporation</option><option>Group / Organization</option>
              </select>
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="mpf-email">Email address</label>
              <input id="mpf-email" v-model="profileForm.email" type="email" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="mpf-phone">Contact number</label>
              <input id="mpf-phone" v-model="profileForm.phone" type="tel" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>
            <div>
              <label class="mb-2 block font-bold text-sm" for="mpf-address">Address</label>
              <input id="mpf-address" v-model="profileForm.address" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
            </div>

            <p v-if="profileError" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ profileError }}</p>

            <button type="submit" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background: #264ab3; color: #fff">Save changes</button>
          </form>
        </div>

        <!-- LIST PLACE -->
        <div v-show="view === 'list-place'" class="px-5">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('explore')">
            <i data-lucide="arrow-left" class="h-4 h-4"></i>Back to explore
          </button>
          <p class="mt-4 text-xs font-extrabold uppercase tracking-widest" style="color:#6f9d10">Create a listing</p>
          <h2 class="mt-1 font-['Fraunces'] text-2xl font-bold text-blue-950">List a place</h2>
          <p class="mt-2 text-sm text-slate-600">Share a destination, experience, or community attraction in Caraga.</p>

          <form class="mt-4 space-y-3" @submit.prevent="submitPlaceListing">
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-name">Place name *</label>
              <input id="place-mobile-name" v-model="placeForm.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="e.g. Agusan River Eco Camp">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-category">Category *</label>
              <select id="place-mobile-category" v-model="placeForm.category" class="w-full rounded-xl border border-slate-200 px-4 py-3">
                <option>Nature</option><option>Culture</option><option>Adventure</option><option>Food</option><option>Farm stay</option>
              </select>
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-location">Location *</label>
              <input id="place-mobile-location" v-model="placeForm.location" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Municipality or barangay, province">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-description">Description *</label>
              <textarea id="place-mobile-description" v-model="placeForm.description" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Describe what makes this place special"></textarea>
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-activities">Available activities *</label>
              <input id="place-mobile-activities" v-model="placeForm.activities" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Hiking · Birdwatching">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-includes">Includes *</label>
              <input id="place-mobile-includes" v-model="placeForm.includes" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Guide, welcome snack, shared stories">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-host">Host or community *</label>
              <input id="place-mobile-host" v-model="placeForm.host" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="Hosted by local guides in ...">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-price">Price per guest (₱) *</label>
              <input id="place-mobile-price" v-model="placeForm.price" type="number" min="1" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="600">
            </div>
            <div>
              <label class="mb-2 block text-sm font-bold" for="place-mobile-image">Image URL</label>
              <input id="place-mobile-image" v-model="placeForm.img" type="url" class="w-full rounded-xl border border-slate-200 px-4 py-3" placeholder="https://…">
            </div>
            <p v-if="placeError" class="rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ placeError }}</p>
            <button type="submit" class="w-full rounded-xl px-5 py-3 font-extrabold" style="background:#264ab3;color:#fff">Publish place listing</button>
          </form>
        </div>

        <!-- SAVED TRIP IDEAS -->
        <div v-show="view === 'saved-trips'" class="px-5 pb-6">
          <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="goBack('profile')">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>Back to profile
          </button>
          <p class="mt-5 text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color:#6f9d10">My destinations</p>
          <h2 class="mt-1 font-['Fraunces'] text-2xl font-bold text-blue-950">Saved trip ideas</h2>

          <div v-if="store.savedList.length" class="mt-4 space-y-3">
            <article v-for="destination in store.savedList" :key="destination.id" class="flex items-center gap-3 rounded-2xl border border-slate-100 p-3 shadow-sm">
              <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-left" @click="openDetail(destination.id)">
                <img :src="destination.img" :alt="destination.name" class="h-16 w-16 shrink-0 rounded-xl object-cover">
                <div class="min-w-0"><p class="truncate text-sm font-bold text-blue-950">{{ destination.name }}</p><p class="mt-1 text-xs text-slate-500">{{ destination.category }}</p></div>
              </button>
              <button type="button" class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-red-200 text-red-600" aria-label="Remove saved destination" @click="store.toggleSave(destination.id); store.toast('Removed from saved destinations')">
                <i data-lucide="heart" class="h-4 w-4"></i>
              </button>
            </article>
          </div>
          <div v-else class="mt-5 rounded-2xl bg-slate-50 p-8 text-center">
            <p class="text-sm text-slate-600">No saved trip ideas yet.</p>
            <button type="button" class="mt-4 rounded-xl px-5 py-3 text-sm font-extrabold text-white" style="background:#264ab3" @click="view = 'explore'">Explore destinations</button>
          </div>
        </div>
        </template>
      </div>
    </div>

    <nav v-show="isPrimary && auth.isRegistered" class="mobile-bottom" aria-label="Mobile app navigation">
      <button
        v-for="t in tabs"
        :key="t.key"
        class="bottom-nav grid place-items-center gap-1 text-[10px] font-bold"
        :class="{ active: view === t.key }"
        type="button"
        @click="go(t.key)"
      >
        <i :data-lucide="t.icon" class="w-5 h-5"></i>
        <span>{{ t.label }}</span>
      </button>
    </nav>
  </section>
</template>
