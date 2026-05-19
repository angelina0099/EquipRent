<template>
  <div class="app-shell">
    <aside :class="['sidebar', { 'sidebar--open': mobileOpen }]">
      <div class="sidebar-top">
        <RouterLink to="/" class="logo-link" @click="mobileOpen = false">
          <span class="logo-mark">ER</span>
          <span class="logo-copy">
            <strong>EquipRent</strong>
            <small>Admin control</small>
          </span>
        </RouterLink>
        <button class="close-mobile" type="button" @click="mobileOpen = false" aria-label="Close menu">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
        </button>
      </div>

      <nav class="sidebar-nav">
        <RouterLink to="/admin/dashboard" class="nav-item" @click="mobileOpen = false">
          <svg class="nav-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"/><path d="M12 2.252A8.014 8.014 0 0117.748 8H12V2.252z"/></svg>
          Dashboard
        </RouterLink>
        <RouterLink to="/admin/equipment" class="nav-item" @click="mobileOpen = false">
          <svg class="nav-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M4 3a2 2 0 100 4h12a2 2 0 100-4H4z"/><path fill-rule="evenodd" d="M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
          Equipements
        </RouterLink>
        <RouterLink to="/admin/categories" class="nav-item" @click="mobileOpen = false">
          <svg class="nav-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zm0 8a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zm6-6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zm0 8a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
          Categories
        </RouterLink>
        <RouterLink to="/admin/users" class="nav-item" @click="mobileOpen = false">
          <svg class="nav-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>
          Utilisateurs
        </RouterLink>
        <RouterLink to="/admin/reservations" class="nav-item" @click="mobileOpen = false">
          <svg class="nav-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>
          Reservations
          <span v-if="pendingCount" class="nav-badge">{{ pendingCount }}</span>
        </RouterLink>
      </nav>

      <div class="sidebar-user">
        <div class="user-avatar">{{ auth.user?.name?.[0] || '?' }}</div>
        <div class="user-copy">
          <strong>{{ auth.user?.name || 'Admin' }}</strong>
          <small>{{ auth.user?.email || 'administrator' }}</small>
        </div>
        <button class="logout-btn" type="button" title="Deconnexion" @click="handleLogout">
          <svg class="logout-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 3a1 1 0 011 1v12a1 1 0 11-2 0V4a1 1 0 011-1zm7.707 3.293a1 1 0 010 1.414L9.414 9H17a1 1 0 110 2H9.414l1.293 1.293a1 1 0 01-1.414 1.414l-3-3a1 1 0 010-1.414l3-3a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
        </button>
      </div>
    </aside>

    <div v-if="mobileOpen" class="overlay" @click="mobileOpen = false"></div>

    <div class="main-area">
      <header class="topbar">
        <button class="menu-btn" type="button" @click="mobileOpen = !mobileOpen" aria-label="Open menu">
          <svg class="menu-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
        </button>
        <div class="topbar-copy">
          <p class="topbar-kicker">Administration</p>
          <h1>{{ pageTitle }}</h1>
        </div>
        <RouterLink to="/admin/reservations" class="btn-ghost topbar-link">Reservations</RouterLink>
      </header>

      <main class="content">
        <RouterView v-slot="{ Component }">
          <Transition name="page" mode="out-in">
            <component :is="Component" />
          </Transition>
        </RouterView>
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useReservationStore } from '@/stores/reservation'

const auth = useAuthStore()
const resStore = useReservationStore()
const router = useRouter()
const route = useRoute()
const mobileOpen = ref(false)

const pendingCount = computed(() =>
  resStore.adminReservations.filter((r) => r.status === 'pending').length
)

const titles = {
  'admin.dashboard': 'Tableau de bord',
  'admin.equipment': 'Gestion equipements',
  'admin.categories': 'Gestion categories',
  'admin.users': 'Gestion utilisateurs',
  'admin.reservations': 'Gestion reservations',
}

const pageTitle = computed(() => titles[String(route.name)] || 'Administration')

async function handleLogout() {
  await auth.logout()
  router.push({ name: 'home' })
}

onMounted(async () => {
  try {
    await resStore.fetchAll({ per_page: 30 })
  } catch {
    // keep layout usable
  }
})
</script>

<style scoped>
.app-shell {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 264px minmax(0, 1fr);
}

.sidebar {
  position: relative;
  background:
    radial-gradient(120% 80% at 30% 10%, rgba(14, 165, 233, 0.16), transparent 58%),
    linear-gradient(180deg, #0f172a, #111f38);
  color: #e2e8f0;
  border-right: 1px solid rgba(148, 163, 184, 0.24);
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  z-index: 40;
}

.sidebar-top {
  padding: 1rem 0.95rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  border-bottom: 1px solid rgba(148, 163, 184, 0.2);
}

.logo-link {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  color: #fff;
}

.logo-mark {
  width: 2.1rem;
  height: 2.1rem;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-weight: 800;
  color: #fff;
  background: linear-gradient(145deg, #f97316, #ea580c);
}

.logo-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
}

.logo-copy strong {
  font-size: 0.94rem;
}

.logo-copy small {
  font-size: 0.66rem;
  color: #93c5fd;
  font-weight: 700;
}

.close-mobile {
  display: none;
  color: #94a3b8;
  width: 30px;
  height: 30px;
  border-radius: 9px;
}

.close-mobile:hover {
  color: #fff;
  background: rgba(148, 163, 184, 0.18);
}

.close-mobile svg {
  width: 16px;
  height: 16px;
}

.sidebar-nav {
  padding: 0.8rem;
  display: grid;
  gap: 0.35rem;
}

.nav-item {
  border-radius: 10px;
  color: #cbd5e1;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.6rem 0.7rem;
  font-size: 0.82rem;
  font-weight: 700;
  border: 1px solid transparent;
}

.nav-item:hover {
  color: #fff;
  border-color: rgba(148, 163, 184, 0.25);
  background: rgba(148, 163, 184, 0.12);
}

.nav-item.router-link-active {
  color: #fff;
  border-color: rgba(249, 115, 22, 0.45);
  background: linear-gradient(145deg, rgba(249, 115, 22, 0.3), rgba(234, 88, 12, 0.2));
}

.nav-icon {
  width: 0.95rem;
  height: 0.95rem;
  flex-shrink: 0;
}

.nav-badge {
  margin-left: auto;
  border-radius: 999px;
  background: rgba(14, 165, 233, 0.2);
  border: 1px solid rgba(14, 165, 233, 0.35);
  color: #7dd3fc;
  padding: 0.06rem 0.42rem;
  font-size: 0.67rem;
  font-weight: 800;
}

.sidebar-user {
  margin-top: auto;
  padding: 0.9rem;
  border-top: 1px solid rgba(148, 163, 184, 0.2);
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.user-avatar {
  width: 2rem;
  height: 2rem;
  border-radius: 999px;
  display: grid;
  place-items: center;
  font-weight: 800;
  color: #fff;
  background: linear-gradient(145deg, #0ea5e9, #0284c7);
}

.user-copy {
  min-width: 0;
  display: flex;
  flex-direction: column;
  line-height: 1.12;
}

.user-copy strong {
  font-size: 0.79rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-copy small {
  font-size: 0.66rem;
  color: #94a3b8;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.logout-btn {
  margin-left: auto;
  width: 30px;
  height: 30px;
  border-radius: 9px;
  color: #94a3b8;
  display: grid;
  place-items: center;
}

.logout-btn:hover {
  color: #fff;
  background: rgba(220, 38, 38, 0.22);
}

.logout-icon {
  width: 15px;
  height: 15px;
}

.overlay {
  display: none;
}

.main-area {
  min-width: 0;
  display: grid;
  grid-template-rows: auto minmax(0, 1fr);
}

.topbar {
  position: sticky;
  top: 0;
  z-index: 20;
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(8px);
  border-bottom: 1px solid #dbe6f3;
  padding: 0.85rem 1rem;
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.menu-btn {
  display: none;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: #eef4fb;
  color: #334155;
}

.menu-btn:hover {
  background: #e2ebf6;
}

.menu-icon {
  width: 18px;
  height: 18px;
}

.topbar-copy {
  min-width: 0;
  flex: 1;
}

.topbar-kicker {
  margin: 0 0 0.08rem;
  font-size: 0.66rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #64748b;
  font-weight: 800;
}

.topbar-copy h1 {
  font-size: 1rem;
}

.topbar-link {
  white-space: nowrap;
}

.content {
  min-height: 0;
  overflow: auto;
  padding: 1rem;
}

@media (max-width: 980px) {
  .app-shell {
    grid-template-columns: 1fr;
  }

  .sidebar {
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    width: min(84vw, 320px);
    transform: translateX(-100%);
    transition: transform 0.22s ease;
  }

  .sidebar--open {
    transform: translateX(0);
  }

  .close-mobile {
    display: inline-grid;
    place-items: center;
  }

  .overlay {
    display: block;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 35;
  }

  .menu-btn {
    display: inline-grid;
    place-items: center;
  }
}
</style>
