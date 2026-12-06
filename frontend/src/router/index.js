import { createRouter, createWebHistory } from 'vue-router'

import { TOKEN_KEY } from '../services/api'

import DashboardLayout from '../layouts/DashboardLayout.vue'

import LoginView from '../views/LoginView.vue'
import DashboardView from '../views/DashboardView.vue'
import EndpointsView from '../views/EndpointsView.vue'
import EndpointFormView from '../views/EndpointFormView.vue'
import EndpointDetailView from '../views/EndpointDetailView.vue'
import IncidentsView from '../views/IncidentsView.vue'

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
        {
          path: 'incidents',
          name: 'incidents',
          component: IncidentsView,
          meta: {
            title: 'Incidents',
          },
        },
      ],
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