import { createRouter, createWebHistory, type RouteLocationNormalized, type RouteRecordRaw, type RouterHistory } from 'vue-router'
import { useSessionStore } from '@/features/auth/sessionStore'

/** The navigation follows this order. */
export const sectionRoutes = [
  { path: '/', name: 'custody', component: () => import('@/features/custody/CustodyPage.vue') },
  { path: '/sellers', name: 'sellers', component: () => import('@/features/sellers/SellersPage.vue') },
  { path: '/products', name: 'products', component: () => import('@/features/products/ProductsPage.vue') },
  { path: '/customers', name: 'customers', component: () => import('@/features/customers/CustomersPage.vue') },
  { path: '/areas', name: 'areas', component: () => import('@/features/customers/AreasPage.vue') },
] as const satisfies RouteRecordRaw[]

const numericId = ({ params }: RouteLocationNormalized) => ({ id: Number(params.id) })

const routes: RouteRecordRaw[] = [
  ...sectionRoutes,
  { path: '/custody/new/:sellerId(\\d+)', name: 'handCustody', component: () => import('@/features/custody/HandCustodyPage.vue'), props: ({ params }) => ({ sellerId: Number(params.sellerId) }) },
  { path: '/custody/:id(\\d+)', name: 'custodyDetails', component: () => import('@/features/custody/CustodyDetailsPage.vue'), props: numericId },
  { path: '/custody/:id(\\d+)/edit', name: 'correctCustody', component: () => import('@/features/custody/CorrectCustodyPage.vue'), props: numericId },
  { path: '/custody/:id(\\d+)/settle', name: 'settleCustody', component: () => import('@/features/custody/SettleCustodyPage.vue'), props: numericId },
  { path: '/account', name: 'account', component: () => import('@/features/account/AccountPage.vue') },
  { path: '/login', name: 'login', component: () => import('@/features/auth/LoginPage.vue') },
  { path: '/:pathMatch(.*)*', redirect: { name: 'custody' } },
]

export function createAppRouter(history: RouterHistory = createWebHistory()) {
  const router = createRouter({ history, routes })

  router.beforeEach((to) => {
    const { isLoggedIn } = useSessionStore()
    if (!isLoggedIn && to.name !== 'login') return { name: 'login' }
    if (isLoggedIn && to.name === 'login') return { name: 'custody' }
    return true
  })

  return router
}
