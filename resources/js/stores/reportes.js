import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export const useReportesStore = defineStore('reportes', () => {
    const items = ref([]);
    const stats = ref(null);
    const tiposIncidente = ref([]);
    const cantones = ref([]);
    const parroquias = ref([]);

    const cargando = ref(false);
    const cargandoStats = ref(false);
    const error = ref(null);

    const meta = ref({ total: 0, per_page: 20, current_page: 1, last_page: 1 });

    const filtros = ref({
        estado: '',
        tipo_reporte_id: '',
        desde: '',
        hasta: '',
        jurisdiccion: '',
        canton: '',
        parroquia: '',
    });

    const reporteSeleccionado = ref(null);

    // GeoJSON derivado del listado para pintar en el mapa
    const geojsonReportes = computed(() => ({
        type: 'FeatureCollection',
        features: items.value
            .filter(r => r.latitud && r.longitud)
            .map(r => ({
                type: 'Feature',
                geometry: { type: 'Point', coordinates: [r.longitud, r.latitud] },
                properties: { ...r },
            })),
    }));

    async function cargarReportes(pagina = 1) {
        cargando.value = true;
        error.value = null;
        try {
            const params = new URLSearchParams({ page: pagina, per_page: meta.value.per_page });
            Object.entries(filtros.value).forEach(([k, v]) => { if (v) params.set(k, v); });

            const res = await window.axios.get(`/api/portal/reportes?${params}`);
            items.value = res.data.data;
            meta.value = res.data.meta;
        } catch (e) {
            error.value = 'No se pudieron cargar los reportes.';
        } finally {
            cargando.value = false;
        }
    }

    async function cargarStats() {
        cargandoStats.value = true;
        try {
            const res = await window.axios.get('/api/portal/stats');
            stats.value = res.data.data;
        } catch (_) {
            // stats are non-critical
        } finally {
            cargandoStats.value = false;
        }
    }

    async function cargarTipos() {
        if (tiposIncidente.value.length) return;
        try {
            const res = await window.axios.get('/api/catalogos/tipos-incidente');
            tiposIncidente.value = res.data.data ?? [];
        } catch (_) { /* silent */ }
    }

    async function cargarTerritorios() {
        if (cantones.value.length) return;
        try {
            const res = await window.axios.get('/api/portal/catalogos/territorios');
            cantones.value = res.data.data?.cantones ?? [];
            parroquias.value = res.data.data?.parroquias ?? [];
        } catch (_) { /* silent */ }
    }

    async function verReporte(codigo) {
        try {
            const res = await window.axios.get(`/api/portal/reportes/${codigo}`);
            reporteSeleccionado.value = res.data.data;
        } catch (_) {
            reporteSeleccionado.value = null;
        }
    }

    function aplicarFiltros() {
        cargarReportes(1);
    }

    function limpiarFiltros() {
        filtros.value = { estado: '', tipo_reporte_id: '', desde: '', hasta: '', jurisdiccion: '', canton: '', parroquia: '' };
        cargarReportes(1);
    }

    return {
        items, stats, tiposIncidente, cantones, parroquias, cargando, cargandoStats, error,
        meta, filtros, reporteSeleccionado, geojsonReportes,
        cargarReportes, cargarStats, cargarTipos, cargarTerritorios, verReporte,
        aplicarFiltros, limpiarFiltros,
    };
});
