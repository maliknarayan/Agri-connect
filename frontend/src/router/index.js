import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

import PublicLayout from '@/layouts/PublicLayout.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import DashboardLayout from '@/layouts/DashboardLayout.vue'

const routes = [
  {
    path: '/',
    component: PublicLayout,
    children: [
      {
        path: '',
        name: 'home',
        component: () => import('@/views/public/HomeView.vue'),
        meta: { title: 'Fresh from the farm' },
      },
      {
        path: 'farmers',
        name: 'farmers',
        component: () => import('@/views/public/FarmersView.vue'),
        meta: { title: 'Find verified farmers' },
      },
      {
        path: 'farmers/:id(\\d+)',
        name: 'farmer-detail',
        component: () => import('@/views/public/FarmerDetailView.vue'),
        meta: { title: 'Farmer profile' },
      },
      {
        path: 'marketplace',
        name: 'marketplace',
        component: () => import('@/views/public/MarketplaceView.vue'),
        meta: { title: 'Produce marketplace' },
      },
      {
        path: 'marketplace/:id(\\d+)',
        name: 'produce-detail',
        component: () => import('@/views/public/ProduceDetailView.vue'),
        meta: { title: 'Produce details' },
      },
      {
        path: 'equipment',
        name: 'equipment',
        component: () => import('@/views/public/EquipmentMarketplaceView.vue'),
        meta: { title: 'Equipment rental' },
      },
      {
        path: 'equipment/:id(\\d+)',
        name: 'equipment-detail',
        component: () => import('@/views/public/EquipmentDetailView.vue'),
        meta: { title: 'Equipment details' },
      },
      {
        path: 'forbidden',
        name: 'forbidden',
        component: () => import('@/views/public/ForbiddenView.vue'),
        meta: { title: 'Access restricted' },
      },
    ],
  },
  {
    path: '/login',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'login',
        component: () => import('@/views/auth/LoginView.vue'),
        meta: { title: 'Sign in', guestOnly: true },
      },
    ],
  },
  {
    path: '/register',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'register',
        component: () => import('@/views/auth/RegisterView.vue'),
        meta: { title: 'Create your account', guestOnly: true, wide: true },
      },
    ],
  },
  {
    path: '/forgot-password',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'forgot-password',
        component: () => import('@/views/auth/ForgotPasswordView.vue'),
        meta: { title: 'Forgot password', guestOnly: true },
      },
    ],
  },
  {
    path: '/reset-password',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'reset-password',
        component: () => import('@/views/auth/ResetPasswordView.vue'),
        meta: { title: 'Reset password', guestOnly: true },
      },
    ],
  },
  {
    path: '/farmer',
    component: DashboardLayout,
    meta: { requiresAuth: true, roles: ['farmer'] },
    children: [
      {
        path: '',
        name: 'farmer-dashboard',
        component: () => import('@/views/farmer/FarmerDashboardView.vue'),
        meta: { title: 'Farmer overview' },
      },
      {
        path: 'farms',
        name: 'farmer-farms',
        component: () => import('@/views/farmer/FarmerFarmsView.vue'),
        meta: { title: 'My farms' },
      },
      {
        path: 'produce',
        name: 'farmer-produce',
        component: () => import('@/views/farmer/FarmerProduceView.vue'),
        meta: { title: 'My produce listings' },
      },
      {
        path: 'orders',
        name: 'farmer-orders',
        component: () => import('@/views/farmer/FarmerOrdersView.vue'),
        meta: { title: 'Produce orders', permission: 'orders.fulfill' },
      },
      {
        path: 'rentals',
        name: 'farmer-rentals',
        component: () => import('@/views/farmer/FarmerRentalsView.vue'),
        meta: { title: 'My equipment rentals', permission: 'equipment.book' },
      },
      {
        path: 'profile',
        name: 'farmer-profile',
        component: () => import('@/views/farmer/FarmerProfileView.vue'),
        meta: { title: 'Farmer profile' },
      },
      {
        path: 'account',
        name: 'farmer-account',
        component: () => import('@/views/shared/AccountSettingsView.vue'),
        meta: { title: 'Account settings' },
      },
    ],
  },
  {
    path: '/buyer',
    component: DashboardLayout,
    meta: { requiresAuth: true, roles: ['buyer'] },
    children: [
      {
        path: '',
        name: 'buyer-dashboard',
        component: () => import('@/views/buyer/BuyerDashboardView.vue'),
        meta: { title: 'Buyer overview' },
      },
      {
        path: 'cart',
        name: 'buyer-cart',
        component: () => import('@/views/buyer/CartView.vue'),
        meta: { title: 'My cart', permission: 'orders.place' },
      },
      {
        path: 'checkout',
        name: 'buyer-checkout',
        component: () => import('@/views/buyer/CheckoutView.vue'),
        meta: { title: 'Checkout', permission: 'orders.place' },
      },
      {
        path: 'orders',
        name: 'buyer-orders',
        component: () => import('@/views/buyer/BuyerOrdersView.vue'),
        meta: { title: 'My orders', permission: 'orders.place' },
      },
      {
        path: 'orders/:id(\\d+)',
        name: 'buyer-order-detail',
        component: () => import('@/views/buyer/BuyerOrderDetailView.vue'),
        meta: { title: 'Order details', permission: 'orders.place' },
      },
      {
        path: 'profile',
        name: 'buyer-profile',
        component: () => import('@/views/buyer/BuyerProfileView.vue'),
        meta: { title: 'Buyer profile' },
      },
      {
        path: 'account',
        name: 'buyer-account',
        component: () => import('@/views/shared/AccountSettingsView.vue'),
        meta: { title: 'Account settings' },
      },
    ],
  },
  {
    path: '/equipment-owner',
    component: DashboardLayout,
    meta: { requiresAuth: true, roles: ['equipment_owner'] },
    children: [
      {
        path: '',
        name: 'equipment-owner-dashboard',
        component: () => import('@/views/equipment/EquipmentOwnerDashboardView.vue'),
        meta: { title: 'Equipment owner overview' },
      },
      {
        path: 'equipment',
        name: 'equipment-owner-equipment',
        component: () => import('@/views/equipment/EquipmentOwnerEquipmentView.vue'),
        meta: { title: 'My equipment' },
      },
      {
        path: 'bookings',
        name: 'equipment-owner-bookings',
        component: () => import('@/views/equipment/EquipmentOwnerBookingsView.vue'),
        meta: { title: 'Booking requests' },
      },
      {
        path: 'profile',
        name: 'equipment-owner-profile',
        component: () => import('@/views/equipment/EquipmentOwnerProfileView.vue'),
        meta: { title: 'Business profile' },
      },
      {
        path: 'account',
        name: 'equipment-owner-account',
        component: () => import('@/views/shared/AccountSettingsView.vue'),
        meta: { title: 'Account settings' },
      },
    ],
  },
  {
    path: '/admin',
    component: DashboardLayout,
    meta: { requiresAuth: true, roles: ['super_admin'] },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: () => import('@/views/admin/AdminDashboardView.vue'),
        meta: { title: 'Admin overview' },
      },
      {
        path: 'farmers',
        name: 'admin-farmers',
        component: () => import('@/views/admin/AdminFarmersView.vue'),
        meta: { title: 'Farmer approvals' },
      },
      {
        path: 'produce',
        name: 'admin-produce',
        component: () => import('@/views/admin/AdminProduceView.vue'),
        meta: { title: 'Produce moderation' },
      },
      {
        path: 'equipment',
        name: 'admin-equipment',
        component: () => import('@/views/admin/AdminEquipmentView.vue'),
        meta: { title: 'Equipment moderation', permission: 'equipment.review' },
      },
      {
        path: 'orders',
        name: 'admin-orders',
        component: () => import('@/views/admin/AdminOrdersView.vue'),
        meta: { title: 'Produce orders', permission: 'orders.view' },
      },
      {
        path: 'users',
        name: 'admin-users',
        component: () => import('@/views/admin/AdminUsersView.vue'),
        meta: { title: 'User management' },
      },
      {
        path: 'activity-logs',
        name: 'admin-activity-logs',
        component: () => import('@/views/admin/AdminActivityLogsView.vue'),
        meta: { title: 'Activity logs' },
      },
      {
        path: 'account',
        name: 'admin-account',
        component: () => import('@/views/shared/AccountSettingsView.vue'),
        meta: { title: 'Account settings' },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/public/NotFoundView.vue'),
    meta: { title: 'Page not found' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  await auth.initialize()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return {
      name: 'login',
      query: to.fullPath && to.fullPath !== '/' ? { redirect: to.fullPath } : {},
    }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return auth.dashboardPath
  }

  if (to.meta.roles?.length && !to.meta.roles.some((role) => auth.hasRole(role))) {
    return { name: 'forbidden' }
  }

  if (to.meta.permission && !auth.hasPermission(to.meta.permission)) {
    return { name: 'forbidden' }
  }

  return true
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · AgriConnect` : 'AgriConnect'
})

export default router
