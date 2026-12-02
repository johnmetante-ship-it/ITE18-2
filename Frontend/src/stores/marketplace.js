import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useAuthStore } from './auth'
import { api, getToken } from '../api'

const seedSellers = {
  coOp: { name: 'AgriSuroy Co-op', accountType: 'Group / Organization', email: 'agrisuroy@gmail.com', phone: '+63 917 000 1001', address: 'Butuan City, Agusan del Norte', avatar: '' },
  farmers: { name: 'Cabadbaran Farmers', accountType: 'Group / Organization', email: 'cabadbaran.farmers@gmail.com', phone: '+63 918 000 2002', address: 'Cabadbaran City, Agusan del Norte', avatar: '' },
  growers: { name: 'Jabonga Growers', accountType: 'Group / Organization', email: 'jabonga.growers@gmail.com', phone: '+63 919 000 3003', address: 'Jabonga, Agusan del Norte', avatar: '' },
  craft: { name: 'Craft Collective', accountType: 'Group / Organization', email: 'craftcollective@gmail.com', phone: '+63 920 000 4004', address: 'Butuan City, Agusan del Norte', avatar: '' },
  flavors: { name: 'Caraga Flavors', accountType: 'Group / Organization', email: 'caraga.flavors@gmail.com', phone: '+63 921 000 5005', address: 'Butuan City, Agusan del Norte', avatar: '' },
}

export const useMarketplaceStore = defineStore('marketplace', () => {
  const listings = ref([
    { id: 'm1', name: 'Caraga Wild Honey', category: 'Produce', price: 320, img: 'https://images.pexels.com/photos/1638280/pexels-photo-1638280.jpeg?auto=compress&cs=tinysrgb&w=600', description: 'Raw forest honey from local beekeepers.', seller: seedSellers.coOp, stock: 12 },
    { id: 'm2', name: 'Heirloom Rice (5kg)', category: 'Produce', price: 450, img: 'https://images.pexels.com/photos/4110256/pexels-photo-4110256.jpeg?auto=compress&cs=tinysrgb&w=600', description: 'Aromatic local rice from Caraga paddies.', seller: seedSellers.farmers, stock: 20 },
    { id: 'm3', name: 'Robusta Coffee Beans (250g)', category: 'Food', price: 280, img: 'https://images.pexels.com/photos/894695/pexels-photo-894695.jpeg?auto=compress&cs=tinysrgb&w=600', description: 'Sun-dried beans from highland growers.', seller: seedSellers.growers, stock: 15 },
    { id: 'm4', name: 'Handwoven Bamboo Basket', category: 'Crafts', price: 550, img: 'https://images.pexels.com/photos/31047258/pexels-photo-31047258.jpeg?auto=compress&cs=tinysrgb&w=600', description: 'Woven by local artisans.', seller: seedSellers.craft, stock: 6 },
    { id: 'm5', name: 'Organic Seedling Kit', category: 'Plants', price: 190, img: 'https://images.pexels.com/photos/1002703/pexels-photo-1002703.jpeg?auto=compress&cs=tinysrgb&w=600', description: 'Start your own farm garden.', seller: seedSellers.coOp, stock: 30 },
    { id: 'm6', name: 'Caraga Spiced Vinegar', category: 'Food', price: 160, img: 'https://images.pexels.com/photos/533360/pexels-photo-533360.jpeg?auto=compress&cs=tinysrgb&w=600', description: 'Small-batch flavored vinegar.', seller: seedSellers.flavors, stock: 25 },
  ])

  const userListings = ref([])
  const purchases = ref([])
  const cart = ref([])

  const cartCount = computed(() => cart.value.reduce((sum, line) => sum + line.quantity, 0))
  const cartTotal = computed(() => cart.value.reduce((sum, line) => sum + line.price * line.quantity, 0))

  const activeCategory = ref('All')

  const all = computed(() => [...userListings.value, ...listings.value])
  const categories = computed(() => ['All', ...new Set(all.value.map((x) => x.category))])
  const filtered = computed(() =>
    activeCategory.value === 'All'
      ? all.value
      : all.value.filter((x) => x.category === activeCategory.value)
  )

  function setCategory(category) {
    activeCategory.value = category
  }

  function findItem(id) {
    return all.value.find((x) => x.id === id)
  }

  async function buy(id) {
    return addToCart(id)
  }

  async function listItem(data) {
    if (!getToken()) return false
    try {
      await api.storeMarketplaceItem(data)
      await loadDatabaseData()
      return true
    } catch (error) {
      console.warn(error.message)
      return false
    }
  }

  async function unlistItem(id) {
    if (!getToken()) return false
    try {
      const numericId = parseInt(String(id).replace(/\D/g, ''), 10)
      const response = await api.unlistMarketplaceItem(numericId)
      userListings.value = response.items
      await loadDatabaseData()
      return true
    } catch (error) {
      console.warn(error.message)
      return false
    }
  }

  async function clearMarketplaceData() {
    userListings.value = []
    purchases.value = []
    cart.value = []
    activeCategory.value = 'All'
  }

  async function addToCart(id) {
    if (!getToken()) return false
    const item = findItem(id)
    if (!item || item.stock <= 0) return false

    try {
      const existing = cart.value.find((line) => line.itemId === id)
      const quantity = existing ? existing.quantity + 1 : 1
      const response = await api.updateCart(id, quantity)
      cart.value = response.cart
      return true
    } catch (error) {
      console.warn(error.message)
      return false
    }
  }

  async function setCartQuantity(id, quantity) {
    if (!getToken()) return false
    try {
      const response = await api.updateCart(id, quantity)
      cart.value = response.cart
      return true
    } catch (error) {
      console.warn(error.message)
      return false
    }
  }

  async function removeFromCart(id) {
    if (!getToken()) return false
    try {
      const response = await api.removeCart(id)
      cart.value = response.cart
      return true
    } catch (error) {
      console.warn(error.message)
      return false
    }
  }

  async function checkoutCart(receiver = null) {
    if (!getToken() || !cart.value.length) return false
    try {
      await api.checkout(receiver)
      cart.value = []
      await loadDatabaseData()
      return true
    } catch (error) {
      console.warn(error.message)
      return false
    }
  }

  async function loadDatabaseData() {
    try {
      const marketplaceResponse = await api.marketplace()
      listings.value = marketplaceResponse.items

      if (!getToken()) return

      const [cartResponse, myListingsResponse, ordersResponse] = await Promise.all([
        api.cart(),
        api.myMarketplaceItems(),
        api.orders(),
      ])

      cart.value = cartResponse.cart
      userListings.value = myListingsResponse.items
      purchases.value = ordersResponse.orders.flatMap((order) =>
        (order.items || []).map((item) => ({
          id: `p${order.id}-${item.id}`,
          name: item.name,
          price: Number(item.price),
          img: findItem(`m${item.marketplace_item_id}`)?.img || '',
          seller: seedSellers.coOp,
          purchasedAt: order.created_at,
        }))
      )
    } catch (error) {
      console.warn('Could not load marketplace database data:', error.message)
    }
  }

  return {
    listings,
    userListings,
    purchases,
    cart,
    activeCategory,
    all,
    categories,
    filtered,
    setCategory,
    buy,
    listItem,
    unlistItem,
    clearMarketplaceData,
    addToCart,
    setCartQuantity,
    removeFromCart,
    checkoutCart,
    cartCount,
    cartTotal,
    loadDatabaseData,
  }
})
