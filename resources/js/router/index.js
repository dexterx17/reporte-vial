import { createRouter, createWebHistory } from 'vue-router';
import MapaVial from '@/views/MapaVial.vue';
import Reportes from '@/views/Reportes.vue';
import Dashboard from '@/views/Dashboard.vue';

const routes = [
    { path: '/', name: 'mapa', component: MapaVial },
    { path: '/reportes', name: 'reportes', component: Reportes },
    { path: '/dashboard', name: 'dashboard', component: Dashboard },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

export default createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes,
});
