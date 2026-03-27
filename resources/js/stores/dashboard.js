import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useDashboardStore = defineStore('dashboard', () => {
    const datos = ref(null);
    const cargando = ref(false);
    const error = ref(null);

    async function cargarDashboard() {
        if (cargando.value) return;
        cargando.value = true;
        error.value = null;
        try {
            const res = await window.axios.get('/api/portal/dashboard');
            datos.value = res.data.data;
        } catch (e) {
            error.value = 'No se pudo cargar el dashboard.';
        } finally {
            cargando.value = false;
        }
    }

    return { datos, cargando, error, cargarDashboard };
});
