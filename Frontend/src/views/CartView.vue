<script setup>
import { useRouter } from 'vue-router'
import { useMarketplaceStore } from '../stores/marketplace'
import { useBookingStore } from '../stores/booking'
import { useAuthStore } from '../stores/auth'
import { reactive, ref } from 'vue'

const router = useRouter()
const market = useMarketplaceStore()
const store = useBookingStore()
const auth = useAuthStore()

const receiver = reactive({
  name: auth.user?.name || '',
  phone: auth.user?.phone || '',
  address: auth.user?.address || '',
  payment: 'Cash on Delivery (COD)',
})

const isCheckoutConfirmed = ref(false)
const checkoutError = ref('')
const checkoutConfirmation = ref(false)

async function updateQuantity(id, event) {
  await market.setCartQuantity(id, event.target.value)
}

async function remove(id) {
  await market.removeFromCart(id)
  store.toast('Item removed from cart')
}

function openCheckoutReview() {
  receiver.name = auth.user?.name || ''
  receiver.phone = auth.user?.phone || ''
  receiver.address = auth.user?.address || ''
  receiver.payment = 'Cash on Delivery (COD)'
  checkoutError.value = ''
  checkoutConfirmation.value = true
}

async function confirmCheckout() {
  if (!receiver.name.trim() || !receiver.phone.trim() || !receiver.address.trim()) {
    checkoutError.value = 'Receiver name, contact number, and address are required.'
    return
  }
  if (await market.checkoutCart(receiver)) {
    checkoutConfirmation.value = false
    store.toast('Order placed successfully')
  }
}

function backToMarketplace() {
  if (window.history.length > 1) router.back()
  else router.push('/marketplace')
}
</script>

<template>
  <div class="mx-auto max-w-[1100px] px-7 py-9 md:px-12">
    <button type="button" class="inline-flex items-center gap-2 text-sm font-bold text-blue-800" @click="backToMarketplace">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>Continue shopping
    </button>

    <div class="mt-5 flex items-end justify-between gap-4">
      <div>
        <p class="text-xs font-extrabold uppercase tracking-widest" style="color:#6f9d10">Marketplace · Cart</p>
        <h1 class="mt-2 font-['Fraunces'] text-3xl font-bold text-blue-950">Shopping cart</h1>
      </div>
      <p class="text-sm font-bold text-slate-500">{{ market.cartCount }} item{{ market.cartCount === 1 ? '' : 's' }}</p>
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
      <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white">
        <div v-if="market.cart.length" class="divide-y divide-slate-100">
          <article v-for="line in market.cart" :key="line.itemId" class="flex gap-4 p-5">
            <img :src="line.img" :alt="line.name" class="h-24 w-24 shrink-0 rounded-2xl object-cover">
            <div class="min-w-0 flex-1">
              <h2 class="font-bold text-blue-950">{{ line.name }}</h2>
              <p class="mt-1 text-xs font-bold text-slate-500">Seller: {{ line.seller?.name || 'Unknown seller' }}</p>
              <div class="mt-4 flex flex-wrap items-center gap-3">
                <span class="text-xs font-bold text-slate-600">Quantity</span>
                <div class="cart-quantity-control" :aria-label="`Quantity for ${line.name}`">
                  <button type="button" :disabled="line.quantity <= 1" aria-label="Decrease quantity" @click="market.setCartQuantity(line.itemId, line.quantity - 1)">−</button>
                  <span>{{ line.quantity }}</span>
                  <button type="button" aria-label="Increase quantity" @click="market.setCartQuantity(line.itemId, line.quantity + 1)">+</button>
                </div>
                <button type="button" class="cart-remove-button" @click="remove(line.itemId)">Remove</button>
              </div>
            </div>
            <p class="shrink-0 font-extrabold text-blue-900">₱{{ line.price * line.quantity }}</p>
          </article>
        </div>

        <div v-else class="p-10 text-center">
          <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400">
            <i data-lucide="shopping-cart" class="h-7 w-7"></i>
          </div>
          <h2 class="mt-4 font-['Fraunces'] text-xl font-bold text-blue-950">Your cart is empty</h2>
          <p class="mt-2 text-sm text-slate-600">Browse the marketplace and add items to your cart.</p>
          <button type="button" class="mt-5 rounded-xl px-5 py-3 text-sm font-extrabold text-white" style="background:#264ab3" @click="router.push('/marketplace')">Browse marketplace</button>
        </div>
      </section>

      <aside v-if="market.cart.length" class="rounded-3xl border border-slate-200 bg-slate-50 p-5 lg:sticky lg:top-6">
        <h2 class="font-['Fraunces'] text-xl font-bold text-blue-950">Order summary</h2>
        <dl class="mt-5 space-y-3 text-sm">
          <div class="flex justify-between gap-4 text-slate-600"><dt>Subtotal</dt><dd class="font-bold">₱{{ market.cartTotal }}</dd></div>
          <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-blue-950"><dt class="font-extrabold">Total</dt><dd class="text-lg font-extrabold">₱{{ market.cartTotal }}</dd></div>
        </dl>

        <div class="mt-5">
          <label class="block text-xs font-bold text-slate-600" for="receiver-name">Receiver's Name</label>
          <input id="receiver-name" v-model="receiver.name" type="text" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold" placeholder="Enter receiver's name">
        </div>

        <div class="mt-3">
          <label class="block text-xs font-bold text-slate-600" for="receiver-contact">Contact Number</label>
          <input id="receiver-contact" v-model="receiver.phone" type="text" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold" placeholder="Enter contact number">
        </div>

        <div class="mt-3">
          <label class="block text-xs font-bold text-slate-600" for="receiver-address">Delivery Address</label>
          <input id="receiver-address" v-model="receiver.address" type="text" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold" placeholder="Enter delivery address">
        </div>

        <button type="button" class="mt-5 w-full rounded-xl px-5 py-3 font-extrabold text-white" style="background:#264ab3" @click="openCheckoutReview">Review &amp; place order</button>
        <p v-if="checkoutConfirmation" class="mt-5 text-center text-sm text-green-600">Thank you for your order! A confirmation has been sent to your email.</p>
        <p v-if="checkoutError" class="mt-3 text-center text-sm text-red-600">{{ checkoutError }}</p>
      </aside>
    </div>

    <div v-if="checkoutConfirmation" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-5" role="dialog" aria-modal="true" aria-labelledby="checkout-review-title">
      <div class="max-h-[calc(100vh-40px)] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-4">
          <div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-lime-700" style="color:#6f9d10">Final step</p>
            <h2 id="checkout-review-title" class="mt-1 font-['Fraunces'] text-2xl font-bold text-blue-950">Review your order</h2>
          </div>
          <button type="button" class="grid h-9 w-9 place-items-center rounded-full border border-slate-200 text-slate-500" aria-label="Close order review" @click="checkoutConfirmation=false">×</button>
        </div>

        <div class="mt-5 grid gap-5 md:grid-cols-2">
          <section>
            <h3 class="font-bold text-blue-950">Receiver information</h3>
            <div class="mt-3 space-y-3">
              <div>
                <label class="mb-2 block text-sm font-bold" for="receiver-name">Receiver name</label>
                <input id="receiver-name" v-model="receiver.name" type="text" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block text-sm font-bold" for="receiver-phone">Contact number</label>
                <input id="receiver-phone" v-model="receiver.phone" type="tel" class="w-full rounded-xl border border-slate-200 px-4 py-3">
              </div>
              <div>
                <label class="mb-2 block text-sm font-bold" for="receiver-address">Delivery address</label>
                <textarea id="receiver-address" v-model="receiver.address" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-3"></textarea>
              </div>
            </div>
          </section>

          <section class="rounded-2xl bg-slate-50 p-4">
            <h3 class="font-bold text-blue-950">Payment method</h3>
            <div class="mt-3 rounded-xl border border-blue-200 bg-white p-4">
              <p class="font-extrabold text-blue-950">Cash on Delivery (COD)</p>
              <p class="mt-1 text-xs text-slate-500">Pay when your order arrives.</p>
            </div>

            <h3 class="mt-5 font-bold text-blue-950">Order summary</h3>
            <dl class="mt-3 space-y-2 text-sm">
              <div v-for="line in market.cart" :key="line.itemId" class="flex justify-between gap-3 text-slate-600">
                <dt class="min-w-0 truncate">{{ line.quantity }}× {{ line.name }}</dt>
                <dd class="shrink-0 font-bold">₱{{ line.price * line.quantity }}</dd>
              </div>
              <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 text-blue-950"><dt class="font-extrabold">Total</dt><dd class="text-lg font-extrabold">₱{{ market.cartTotal }}</dd></div>
            </dl>
          </section>
        </div>

        <p v-if="checkoutError" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700" role="alert">{{ checkoutError }}</p>
        <div class="mt-5 flex justify-end gap-3">
          <button type="button" class="rounded-xl border border-slate-200 px-5 py-3 font-extrabold text-slate-600" @click="checkoutConfirmation=false">Go back</button>
          <button type="button" class="rounded-xl px-5 py-3 font-extrabold text-white" style="background:#264ab3" @click="confirmCheckout">Confirm &amp; place order</button>
        </div>
      </div>
    </div>
  </div>
</template>
