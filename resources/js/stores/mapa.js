import { defineStore } from 'pinia';
import { ref, computed } from 'vue';

export const useMapaStore = defineStore('mapa', () => {
    const capas = ref({
        rurales: { visible: true, loaded: false, error: false },
        urbanas: { visible: true, loaded: false, error: false },
        reportes: { visible: true, loaded: false, error: false },
    });

    const cargando      = ref(false);
    const featureActiva = ref(null);

    // ── Filtro de estado de vías rurales ────────────────────────────
    const filtroEstadoRural = ref('');         // '' = todos
    const estadosRurales    = ref([]);          // [{ estado, total_vias, km_total }]
    const totalKmRed        = ref(0);           // km totales de toda la red
    const cargandoEstados   = ref(false);

    // Km del estado seleccionado (o total si no hay filtro)
    const kmFiltrados = computed(() => {
        if (!filtroEstadoRural.value) return totalKmRed.value;
        const est = estadosRurales.value.find(e => e.estado === filtroEstadoRural.value);
        return est ? est.km_total : 0;
    });

    const viasFiltradas = computed(() => {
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
            capas.value[nombre].error  = !ok;
        }
    }

    function seleccionarFeature(feature) {
        featureActiva.value = feature;
    }

    function limpiarSeleccion() {
        featureActiva.value = null;
    }

    function setFiltroEstado(estado) {
        filtroEstadoRural.value = filtroEstadoRural.value === estado ? '' : estado;
    }

    async function cargarEstadosRurales() {
        if (estadosRurales.value.length) return;
        cargandoEstados.value = true;
        try {
            const res = await window.axios.get('/api/portal/vias/rurales/estados');
            estadosRurales.value = res.data.data.estados ?? [];
            totalKmRed.value     = res.data.data.total_km ?? 0;
        } catch (_) {
            // no-op — el filtro seguirá sin datos de km
        } finally {
            cargandoEstados.value = false;
        }
    }

    return {
        capas, cargando, featureActiva,
        filtroEstadoRural, estadosRurales, totalKmRed, cargandoEstados,
        kmFiltrados, viasFiltradas,
        toggleCapa, setCapaLoaded, seleccionarFeature, limpiarSeleccion,
        setFiltroEstado, cargarEstadosRurales,
    };
});

