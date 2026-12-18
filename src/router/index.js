import { createRouter, createWebHistory } from 'vue-router';
import AnggotaView from '@/views/AnggotaView.vue';
import AdminView from '@/views/AdminView.vue';
import KasView from '@/views/KasView.vue';

const routes = [
  { path: '/', redirect: '/anggota' },
  { path: '/anggota', name: 'Anggota', component: AnggotaView },
  { path: '/admin', name: 'Admin', component: AdminView },
  { path: '/kas', name: 'Kas', component: KasView }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

export default router;