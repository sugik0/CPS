import { createRouter, createWebHistory } from 'vue-router';
import AnggotaView from '@/views/AnggotaView.vue';
import AdminView from '@/views/AdminView.vue';
import KasView from '@/views/KasView.vue';
import { registerLockRedirect, useAdmin } from '@/composables/useAdmin';

const routes = [
  { path: '/', redirect: '/anggota' },
  { path: '/anggota', name: 'Anggota', component: AnggotaView },
  { path: '/admin', name: 'Admin', component: AdminView },
  { path: '/kas', name: 'Kas', component: KasView, meta: { requiresAdmin: true } }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

router.beforeEach((to) => {
  const { isUnlocked } = useAdmin();
  if (to.meta?.requiresAdmin && !isUnlocked.value) {
    return { path: '/admin' };
  }
  return true;
});

registerLockRedirect(() => {
  if (router.currentRoute.value.path.startsWith('/kas')) {
    router.replace('/admin');
  }
});

export default router;
