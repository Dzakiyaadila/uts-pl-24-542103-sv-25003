import { createRouter, createWebHistory } from 'vue-router'

import { TOKEN_KEY } from '../services/api'

import DashboardLayout from '../layouts/DashboardLayout.vue'

import LoginView from '../views/LoginView.vue'
import DashboardView from '../views/DashboardView.vue'
import EndpointsView from '../views/EndpointsView.vue'
import EndpointFormView from '../views/EndpointFormView.vue'
import EndpointDetailView from '../views/EndpointDetailView.vue'

import OrdersView from '../views/OrdersView.vue'
import OrderFormView from '../views/OrderFormView.vue'
import OrderDetailView from '../views/OrderDetailView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),

  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
    },

    {
      path: '/',
      component: DashboardLayout,
      meta: {
        requiresAuth: true,
      },

      children: [
        {
          path: '',
          redirect: '/dashboard',
        },
        {
          path: 'dashboard',
          name: 'dashboard',
          component: DashboardView,
          meta: {
            title: 'Overview',
          },
        },
        {
          path: 'endpoints',
          name: 'endpoints',
          component: EndpointsView,
          meta: {
            title: 'Endpoints',
          },
        },
        {
          path: 'endpoints/new',
          name: 'endpoint-create',
          component: EndpointFormView,
          meta: {
            title: 'Add endpoint',
          },
        },
        {
          path: 'endpoints/:id/edit',
          name: 'endpoint-edit',
          component: EndpointFormView,
          meta: {
            title: 'Edit endpoint',
          },
        },
        {
          path: 'endpoints/:id',
          name: 'endpoint-detail',
          component: EndpointDetailView,
          meta: {
            title: 'Endpoint details',
          },
        },
      ],
    },

    {
      path: '/orders',
      name: 'orders',
      component: OrdersView,
      meta: {
        requiresAuth: true,
      },
    },
    {
      path: '/orders/new',
      name: 'order-create',
      component: OrderFormView,
      meta: {
        requiresAuth: true,
      },
    },
    {
      path: '/orders/:id/edit',
      name: 'order-edit',
      component: OrderFormView,
      meta: {
        requiresAuth: true,
      },
    },
    {
      path: '/orders/:id',
      name: 'order-detail',
      component: OrderDetailView,
      meta: {
        requiresAuth: true,
      },
    },

    {
      path: '/:pathMatch(.*)*',
      redirect: '/dashboard',
    },
  ],
})

router.beforeEach((to) => {
  const hasToken = Boolean(sessionStorage.getItem(TOKEN_KEY))

  if (to.meta.requiresAuth && !hasToken) {
    return { name: 'login' }
  }

  if (to.name === 'login' && hasToken) {
    return { name: 'dashboard' }
  }
})

export default router
