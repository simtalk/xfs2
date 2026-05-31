import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      redirect: '/home'
    },
    {
      path: '/home',
      name: 'home',
      component: () => import('../views/HomeView.vue')
    },
    {
      path: '/accounts',
      name: 'accounts',
      component: () => import('../views/AccountsView.vue')
    },
    {
      path: '/accounts/search',
      name: 'search-accounts',
      component: () => import('../views/SearchAccountsView.vue')
    },
    {
      path: '/tasks',
      name: 'tasks',
      component: () => import('../views/TasksView.vue')
    },
    {
      path: '/tasks/new',
      name: 'new-task',
      component: () => import('../views/NewTaskView.vue')
    },
    {
      path: '/data/awemes',
      name: 'awemes',
      component: () => import('../views/AwemesView.vue')
    },
    {
      path: '/data/comments',
      name: 'comments',
      component: () => import('../views/CommentsView.vue')
    },
    {
      path: '/data/creators',
      name: 'creators',
      component: () => import('../views/CreatorsView.vue')
    }
  ]
})

export default router