import { createRouter, createWebHistory, type RouteLocationNormalized, type RouteRecordRaw, type RouterHistory } from 'vue-router'
import { useSessionStore } from '@/features/auth/sessionStore'

/** The navigation follows this order. */
export const sectionRoutes = [
  { path: '/', name: 'custody', component: () => import('@/features/custody/CustodyPage.vue') },
  { path: '/invoices', name: 'invoices', component: () => import('@/features/invoices/InvoicesPage.vue') },
  { path: '/debts', name: 'debts', component: () => import('@/features/debts/DebtsPage.vue') },
  { path: '/map', name: 'map', component: () => import('@/features/map/MapPage.vue') },
  { path: '/sellers', name: 'sellers', component: () => import('@/features/sellers/SellersPage.vue') },
  { path: '/products', name: 'products', component: () => import('@/features/products/ProductsPage.vue') },
  { path: '/customers', name: 'customers', component: () => import('@/features/customers/CustomersPage.vue') },
  { path: '/areas', name: 'areas', component: () => import('@/features/customers/AreasPage.vue') },
] as const satisfies RouteRecordRaw[]

/** A phone's bar has room for these and "more". */
export const COMPACT_SECTIONS = 4

const numericId = ({ params }: RouteLocationNormalized) => ({ id: Number(params.id) })

const routes: RouteRecordRaw[] = [
  ...sectionRoutes,
  { path: '/custody/new/:sellerId(\\d+)', name: 'handCustody', component: () => import('@/features/custody/HandCustodyPage.vue'), props: ({ params }) => ({ sellerId: Number(params.sellerId) }) },
  { path: '/custody/:id(\\d+)', name: 'custodyDetails', component: () => import('@/features/custody/CustodyDetailsPage.vue'), props: numericId },
  { path: '/custody/:id(\\d+)/edit', name: 'correctCustody', component: () => import('@/features/custody/CorrectCustodyPage.vue'), props: numericId },
  { path: '/custody/:id(\\d+)/settle', name: 'settleCustody', component: () => import('@/features/custody/SettleCustodyPage.vue'), props: numericId },
  { path: '/sellers/:id(\\d+)/custodies', name: 'sellerCustodies', component: () => import('@/features/custody/SellerCustodiesPage.vue'), props: numericId },
  { path: '/invoices/:uuid', name: 'invoiceDetails', component: () => import('@/features/invoices/InvoiceDetailsPage.vue'), props: true },
  { path: '/invoices/:uuid/edit', name: 'editInvoice', component: () => import('@/features/invoices/EditInvoicePage.vue'), props: true },
  { path: '/more', name: 'more', component: () => import('./MorePage.vue') },
  { path: '/account', name: 'account', component: () => import('@/features/account/AccountPage.vue') },
  { path: '/login', name: 'login', component: () => import('@/features/auth/LoginPage.vue'), meta: { isStandalone: true } },
  { path: '/platform', name: 'platform', component: () => import('@/features/platform/PlatformPage.vue'), meta: { isPlatform: true, isStandalone: true } },
  { path: '/platform/login', name: 'platformLogin', component: () => import('@/features/auth/LoginPage.vue'), props: { isPlatform: true }, meta: { isPlatform: true, isStandalone: true } },
  { path: '/:pathMatch(.*)*', redirect: { name: 'custody' } },
]

/** Where someone belongs: the companies' panel and the platform have a login and a home each. */
export const loginOf = (isPlatform: boolean) => ({ name: isPlatform ? 'platformLogin' : 'login' })
export const homeOf = (isPlatform: boolean) => ({ name: isPlatform ? 'platform' : 'custody' })

export function createAppRouter(history: RouterHistory = createWebHistory()) {
  const router = createRouter({ history, routes })

  router.beforeEach((to) => {
    const { isLoggedIn, isPlatform } = useSessionStore()
    const isForPlatform = to.meta.isPlatform === true
    const isLogin = to.name === loginOf(isForPlatform).name
    if (!isLoggedIn) return isLogin || loginOf(isForPlatform)
    return (!isLogin && isForPlatform === isPlatform) || homeOf(isPlatform)
  })

  return router
}
