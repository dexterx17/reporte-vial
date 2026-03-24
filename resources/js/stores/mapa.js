import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export const useMapaStore = defineStore('mapa', () => {
    const capas = ref({
        limite: { visible: true, loaded: false, error: false },
        rurales: { visible: true, loaded: false, error: false },
        urbanas: { visible: true, loaded: false, error: false },
        cantones: { visible: false, loaded: false, error: false },
        parroquias: { visible: false, loaded: false, error: false },
        reportes: { visible: true, loaded: false, error: false },
    });

    const cargando = ref(false);
    const featureActiva = ref(null);

    // ── Filtro de estado de vías rurales ────────────────────────────
    const filtroEstadoRural = ref('');
    const estadosRurales = ref([]);
    const totalKmRed = ref(0);
    const cargandoEstados = ref(false);

    // ── Filtro territorial (cantón o parroquia) ─────────────────────
    const filtroTerritorial = ref(null);  // { tipo: 'canton'|'parroquia', nombre, km_vias, total_vias, canton? }
    const statsCanton = ref([]);
    const cargandoStats = ref(false);

    // ── Computed ────────────────────────────────────────────────────
    const kmFiltrados = computed(() => {
        if (filtroTerritorial.value) return filtroTerritorial.value.km_vias ?? 0;
        if (!filtroEstadoRural.value) return totalKmRed.value;
        const est = estadosRurales.value.find(e => e.estado === filtroEstadoRural.value);
        return est ? est.km_total : 0;
    });

    const viasFiltradas = computed(() => {
        if (filtroTerritorial.value) return filtroTerritorial.value.total_vias ?? 0;
        if (!filtroEstadoRural.value) return estadosRurales.value.reduce((s, e) => s + e.total_vias, 0);
        const est = estadosRurales.value.find(e => e.estado === filtroEstadoRural.value);
        return est ? est.total_vias : 0;
    });

    // ── Acciones ────────────────────────────────────────────────────
    function toggleCapa(nombre) {
        if (capas.value[nombre]) {
            capas.value[nombre].visible = !capas.value[nombre].visible;
        }
    }

    function setCapaLoaded(nombre, ok = true) {
        if (capas.value[nombre]) {
            capas.value[nombre].loaded = ok;
            capas.value[nombre].error = !ok;
        }
    }

    function seleccionarFeature(feature) { featureActiva.value = feature; }
    function limpiarSeleccion() { featureActiva.value = null; }

    function setFiltroEstado(estado) {
        filtroEstadoRural.value = filtroEstadoRural.value === estado ? '' : estado;
        filtroTerritorial.value = null;   // clear territorial when filtering by estado
    }

    function setFiltroTerritorial(info) {
        // info = { tipo, nombre, km_vias, total_vias, canton? }
        if (filtroTerritorial.value?.nombre === info?.nombre && filtroTerritorial.value?.tipo === info?.tipo) {
            filtroTerritorial.value = null;
        } else {
            filtroTerritorial.value = info;
        }
    }

    function limpiarFiltros() {
        filtroEstadoRural.value = '';
        filtroTerritorial.value = null;
    }

    async function cargarEstadosRurales() {
        if (estadosRurales.value.length) return;
        cargandoEstados.value = true;
        try {
            const res = await window.axios.get('/api/portal/vias/rurales/estados');
            estadosRurales.value = res.data.data.estados ?? [];
            totalKmRed.value = res.data.data.total_km ?? 0;
        } catch (_) { /* non-critical */ } finally {
            cargandoEstados.value = false;
        }
    }

    async function cargarStatsCanton() {
        if (statsCanton.value.length) return;
        cargandoStats.value = true;
        try {
            const res = await window.axios.get('/api/portal/territorio/stats-canton');
            statsCanton.value = res.data.data.cantones ?? [];
        } catch (_) { /* non-critical */ } finally {
            cargandoStats.value = false;
        }
    }

    function resetParaRecarga() {
        estadosRurales.value = [];
        totalKmRed.value     = 0;
        statsCanton.value    = [];
        // Marcar capas como no cargadas para que loadAllLayers las recargue
        Object.keys(capas.value).forEach(k => {
            capas.value[k].loaded = false;
            capas.value[k].error  = false;
        });
    }

    return {
        capas, cargando, featureActiva,
        filtroEstadoRural, estadosRurales, totalKmRed, cargandoEstados,
        filtroTerritorial, statsCanton, cargandoStats,
        kmFiltrados, viasFiltradas,
        toggleCapa, setCapaLoaded, seleccionarFeature, limpiarSeleccion,
        setFiltroEstado, setFiltroTerritorial, limpiarFiltros,
        cargarEstadosRurales, cargarStatsCanton, resetParaRecarga,
    };
});

