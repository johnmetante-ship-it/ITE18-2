<script setup>
import { onMounted, onUnmounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useBookingStore } from './stores/booking'
import { useMarketplaceStore } from './stores/marketplace'
import { useAuthStore } from './stores/auth'
import WebNav from './components/WebNav.vue'
import MobileShell from './components/MobileShell.vue'
import AppToast from './components/AppToast.vue'

const store = useBookingStore()
const marketplace = useMarketplaceStore()
const auth = useAuthStore()
const router = useRouter()

let modeMediaQuery = null
let syncTimer = null

function syncAccountData() {
  auth.refreshFromStorage()
  clearTimeout(syncTimer)
  syncTimer = setTimeout(async () => {
    if (!auth.isRegistered) {
      store.reset()
      await marketplace.clearMarketplaceData()
      return
    }

    await Promise.all([
      store.loadDatabaseData(),
      marketplace.loadDatabaseData(),
    ])
  }, 50)
}

function handleStorageSync(event) {
  if (event.key === 'agrisuroy.token' || event.key === 'agrisuroy.user' || event.key === 'agrisuroy.data-sync') {
    syncAccountData()
  }
}

function handleDataChanged() {
  syncAccountData()
}

function handleWindowFocus() {
  syncAccountData()
}

function syncModeToViewport() {
  store.refreshMode()
  refreshIcons()
}

function refreshIcons() {
  requestAnimationFrame(() => window.lucide?.createIcons?.())
}

onMounted(() => {
  refreshIcons()
  store.refreshMode()
  store.loadDatabaseData() // Call the booking store database loader on app startup
  marketplace.loadDatabaseData() // Load marketplace database data on app startup

  modeMediaQuery = window.matchMedia('(max-width: 760px)')
  modeMediaQuery.addEventListener('change', syncModeToViewport)
  window.addEventListener('resize', syncModeToViewport)
  window.addEventListener('storage', handleStorageSync)
  window.addEventListener('agrisuroy:data-changed', handleDataChanged)
  window.addEventListener('focus', handleWindowFocus)
})

onUnmounted(() => {
  clearTimeout(syncTimer)
  modeMediaQuery?.removeEventListener('change', syncModeToViewport)
  window.removeEventListener('resize', syncModeToViewport)
  window.removeEventListener('storage', handleStorageSync)
  window.removeEventListener('agrisuroy:data-changed', handleDataChanged)
  window.removeEventListener('focus', handleWindowFocus)
})

router.afterEach(refreshIcons)
watch(() => auth.user?.id, () => syncAccountData())
watch(() => store.mode, () => refreshIcons())
watch(() => store.theme, (theme) => {
  document.documentElement.classList.toggle('dark-theme', theme === 'dark')
  refreshIcons()
}, { immediate: true })

function toggleTheme() {
  store.toggleTheme()
}
</script>

<template>
  <div class="app-shell">
    <main class="web-stage mx-auto" :class="store.mode === 'desktop' ? 'p-5' : 'p-0'">
      <section v-if="store.mode === 'desktop'" class="web-page bg-white rounded-[30px] overflow-hidden shadow-xl shadow-blue-950/10">
        <WebNav @toggle-theme="toggleTheme" />
        <router-view v-slot="{ Component }">
          <transition name="view" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </section>
      <MobileShell v-else />
    </main>
    <AppToast />
  </div>
</template>
