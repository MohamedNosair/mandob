import { createRouter, createWebHistory, type RouteRecordRaw, type RouterHistory } from 'vue-router'
import { useSessionStore } from '@/features/auth/sessionStore'

/** The bottom navigation follows this order. */
export const tabRoutes = [
  { path: '/', name: 'home', component: () => import('@/features/home/HomePage.vue') },
  { path: '/invoices/new', name: 'newInvoice', component: () => import('@/features/invoices/new/NewInvoicePage.vue'), meta: { isFullScreen: true } },
  { path: '/invoices', name: 'invoices', component: () => import('@/features/invoices/InvoiceListPage.vue') },
  { path: '/sync', name: 'sync', component: () => import('@/features/sync/SyncQueuePage.vue') },
] as const satisfies RouteRecordRaw[]

export function createAppRouter(history: RouterHistory = createWebHistory()) {
  const router = createRouter({
    history,
    routes: [
      ...tabRoutes,
      { path: '/account', name: 'account', component: () => import('@/features/account/AccountPage.vue') },
      { path: '/login', name: 'login', component: () => import('@/features/auth/LoginPage.vue') },
      { path: '/:pathMatch(.*)*', redirect: { name: 'home' } },
    ],
  })

  router.beforeEach((to) => {
    const { isLoggedIn, isExpired } = useSessionStore()
    if (!isLoggedIn && to.name !== 'login') return { name: 'login' }
    if (isLoggedIn && !isExpired && to.name === 'login') return { name: 'home' }
    return true
  })

  return router
}
