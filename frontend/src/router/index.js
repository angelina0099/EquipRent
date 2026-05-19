import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// Public
const HomeView = () => import('@/views/public/HomeView.vue')

// Auth
const LoginView = () => import('@/views/auth/LoginView.vue')
const RegisterView = () => import('@/views/auth/RegisterView.vue')

// Client
const CatalogueView = () => import('@/views/client/CatalogueView.vue')
const EquipmentDetail = () => import('@/views/client/EquipmentDetail.vue')
const MyReservations = () => import('@/views/client/MyReservations.vue')
const ProfileView = () => import('@/views/client/ProfileView.vue')

// Admin
const DashboardView = () => import('@/views/admin/DashboardView.vue')
const AdminEquipment = () => import('@/views/admin/EquipmentView.vue')
const AdminCategories = () => import('@/views/admin/CategoriesView.vue')
const AdminUsers = () => import('@/views/admin/UsersView.vue')
const AdminReservations = () => import('@/views/admin/ReservationsView.vue')

// Layouts
const ClientLayout = () => import('@/components/shared/ClientLayout.vue')
const AdminLayout = () => import('@/components/shared/AdminLayout.vue')

const routes = [
  // Public
  { path: '/', name: 'home', component: HomeView },
  { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
  { path: '/register', name: 'register', component: RegisterView, meta: { guest: true } },

  // Client (keeps URLs at root while using ClientLayout)
  {
    path: '/app',
    component: ClientLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/catalogue' },
      { path: '/catalogue', name: 'catalogue', component: CatalogueView },
      { path: '/equipment/:id', name: 'equipment.show', component: EquipmentDetail },
      { path: '/reservations', name: 'reservations', component: MyReservations },
      { path: '/profile', name: 'profile', component: ProfileView },
    ],
  },

  // Admin
  {
    path: '/admin',
    component: AdminLayout,
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', name: 'admin.dashboard', component: DashboardView },
      { path: 'equipment', name: 'admin.equipment', component: AdminEquipment },
      { path: 'categories', name: 'admin.categories', component: AdminCategories },
      { path: 'users', name: 'admin.users', component: AdminUsers },
      { path: 'reservations', name: 'admin.reservations', component: AdminReservations },
    ],
  },

  // 404
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Restore session if token present but user not loaded
  if (auth.token && !auth.user) {
    await auth.fetchMe()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.requiresAdmin && !auth.isAdmin) {
    return { name: 'catalogue' }
  }

  if (to.meta.guest && auth.isAuthenticated) {
    return auth.isAdmin ? { name: 'admin.dashboard' } : { name: 'catalogue' }
  }
})

export default router
