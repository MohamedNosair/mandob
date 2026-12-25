import { createRouter, createWebHistory, type RouteRecordRaw, type RouterHistory } from 'vue-router'

const placeholder = () => import('@/shared/components/PlaceholderPage.vue')

/** The bottom navigation follows this order. */
export const routes: RouteRecordRaw[] = [
  { path: '/', name: 'home', component: () => import('@/features/home/HomePage.vue') },
  { path: '/invoices/new', name: 'newInvoice', component: placeholder },
  { path: '/invoices', name: 'invoices', component: placeholder },
  { path: '/sync', name: 'sync', component: placeholder },
]

export function createAppRouter(history: RouterHistory = createWebHistory()) {
  return createRouter({
    history,
    routes: [...routes, { path: '/:pathMatch(.*)*', redirect: { name: 'home' } }],
  })
}
