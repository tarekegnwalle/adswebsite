import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const routes = [
  {
    path: '/',
    name: 'Home',
    component: () => import('../views/HomeView.vue'),
    meta: { title: 'Dokma Gebya - Ethiopian Classifieds Market | Buy & Sell' }
  },
  {
    path: '/search',
    name: 'Search',
    component: () => import('../views/SearchView.vue'),
    meta: { title: 'Search Listings - Dokma Gebya' }
  },
  {
    path: '/ads/:id',
    name: 'AdDetails',
    component: () => import('../views/AdDetailView.vue'),
    meta: { title: 'Ad Details - Dokma Gebya' }
  },
  {
    path: '/login',
    name: 'Login',
    component: () => import('../views/LoginView.vue'),
    meta: { title: 'Sign In - Dokma Gebya', guestOnly: true }
  },
  {
    path: '/register',
    name: 'Register',
    component: () => import('../views/RegisterView.vue'),
    meta: { title: 'Register Account - Dokma Gebya', guestOnly: true }
  },
  {
    path: '/post-ad',
    name: 'PostAd',
    component: () => import('../views/PostAdView.vue'),
    meta: { title: 'Post a Paid Ad - Dokma Gebya', requiresAuth: true }
  },
  {
    path: '/ads/:id/edit',
    name: 'EditAd',
    component: () => import('../views/PostAdView.vue'), // Reuse PostAdView for edit
    meta: { title: 'Edit Ad - Dokma Gebya', requiresAuth: true }
  },
  {
    path: '/dashboard',
    name: 'Dashboard',
    component: () => import('../views/DashboardView.vue'),
    meta: { title: 'My Dashboard - Dokma Gebya', requiresAuth: true }
  },
  {
    path: '/admin',
    name: 'Admin',
    component: () => import('../views/AdminDashboardView.vue'),
    meta: { title: 'Admin Moderation Hub - Dokma Gebya', requiresAuth: true, adminOnly: true }
  },
  {
    path: '/about',
    name: 'About',
    component: () => import('../views/AboutView.vue'),
    meta: { title: 'About Us - Dokma Gebya' }
  },
  {
    path: '/contact',
    name: 'Contact',
    component: () => import('../views/ContactView.vue'),
    meta: { title: 'Contact Support - Dokma Gebya' }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition;
    } else {
      return { top: 0 };
    }
  }
});

// Route Guards for Auth checks
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore();
  
  // Set window title dynamically for premium look & SEO
  document.title = to.meta.title || 'Dokma Gebya Classifieds Platform';

  // Fetch profile if authenticated but not loaded in store yet
  if (authStore.token && !authStore.user) {
    try {
      await authStore.fetchProfile();
    } catch (e) {
      console.error('Session expired.');
    }
  }

  const isLoggedIn = authStore.isAuthenticated;
  const isAdmin = authStore.isAdmin;

  if (to.meta.requiresAuth && !isLoggedIn) {
    next({ name: 'Login' });
  } else if (to.meta.guestOnly && isLoggedIn) {
    next({ name: 'Dashboard' });
  } else if (to.meta.adminOnly && !isAdmin) {
    next({ name: 'Dashboard' }); // Standard dashboard fallback for unauth role
  } else {
    next();
  }
});

export default router;
