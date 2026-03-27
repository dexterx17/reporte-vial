<template>
    <div class="flex h-full overflow-hidden">

        <!-- ── Panel izquierdo: filtros + listado ────────────────────── -->
        <aside class="w-full max-w-sm flex-none flex flex-col bg-white border-r border-slate-100 overflow-hidden">

            <!-- Filtros -->
            <div class="px-4 py-3 border-b border-slate-100 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-800">Reportes Ciudadanos</h2>
                    <span class="text-xs bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full font-medium">
                        {{ reportesStore.meta.total.toLocaleString('es-EC') }}
                    </span>
                </div>

                <!-- Filtro: estado -->
                <div class="flex gap-1.5 flex-wrap">
                    <button v-for="opt in estadoOpciones" :key="opt.value" @click="toggleEstado(opt.value)"
                        class="text-xs px-2.5 py-1 rounded-full border font-medium transition-colors" :class="reportesStore.filtros.estado === opt.value
                            ? `${opt.activeClass} border-transparent`
                            : 'border-slate-200 text-slate-500 hover:border-slate-300'">
                        {{ opt.label }}
                    </button>
                </div>

                <!-- Filtro: tipo de incidente -->
                <div class="flex gap-2">
                    <select v-model="reportesStore.filtros.tipo_reporte_id" @change="reportesStore.aplicarFiltros()"
                        class="flex-1 text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30">
                        <option value="">Todos los tipos</option>
                        <option v-for="t in reportesStore.tiposIncidente" :key="t.id" :value="t.id">
                            {{ t.nombre }}
                        </option>
                    </select>
                    <button v-if="hayFiltros" @click="reportesStore.limpiarFiltros()"
                        class="text-xs text-red-500 px-2 hover:text-red-700" title="Limpiar filtros">
                        ✕ Limpiar
                    </button>
                </div>

                <!-- Más filtros: toggle -->
                <button @click="masFiltros = !masFiltros"
                    class="flex items-center gap-1 text-xs text-slate-500 hover:text-slate-700 font-medium">
                    <svg class="w-3.5 h-3.5 transition-transform" :class="masFiltros ? 'rotate-180' : ''"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                    {{ masFiltros ? 'Menos filtros' : 'Más filtros' }}
                    <span v-if="hayFiltrosExtra"
                        class="ml-1 w-2 h-2 rounded-full bg-green-500 inline-block"></span>
                </button>

                <!-- Filtros extendidos -->
                <div v-show="masFiltros" class="space-y-2">

                    <!-- Filtro: rango de fechas -->
                    <div class="space-y-1">
                        <label class="text-xs text-slate-500 font-medium">Rango de fechas</label>
                        <div class="flex gap-1.5 items-center">
                            <input type="date" v-model="reportesStore.filtros.desde" @change="reportesStore.aplicarFiltros()"
                                class="flex-1 text-xs border border-slate-200 rounded-lg px-2 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30" />
                            <span class="text-slate-400 text-xs">—</span>
                            <input type="date" v-model="reportesStore.filtros.hasta" @change="reportesStore.aplicarFiltros()"
                                :min="reportesStore.filtros.desde || undefined"
                                class="flex-1 text-xs border border-slate-200 rounded-lg px-2 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30" />
                        </div>
                    </div>

                    <!-- Filtro: jurisdicción -->
                    <div class="space-y-1">
                        <label class="text-xs text-slate-500 font-medium">Jurisdicción</label>
                        <select v-model="reportesStore.filtros.jurisdiccion" @change="reportesStore.aplicarFiltros()"
                            class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30">
                            <option value="">Todas las jurisdicciones</option>
                            <option value="HGPT">HGPT (vías rurales)</option>
                            <option value="municipio">Municipio de Ambato</option>
                        </select>
                    </div>

                    <!-- Filtro: cantón -->
                    <div class="space-y-1">
                        <label class="text-xs text-slate-500 font-medium">Cantón</label>
                        <select v-model="reportesStore.filtros.canton" @change="onCantonChange()"
                            class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30">
                            <option value="">Todos los cantones</option>
                            <option v-for="c in reportesStore.cantones" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>

                    <!-- Filtro: parroquia -->
                    <div class="space-y-1">
                        <label class="text-xs text-slate-500 font-medium">Parroquia</label>
                        <select v-model="reportesStore.filtros.parroquia" @change="reportesStore.aplicarFiltros()"
                            :disabled="!reportesStore.filtros.canton"
                            class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30 disabled:opacity-50 disabled:cursor-not-allowed">
                            <option value="">Todas las parroquias</option>
                            <option v-for="p in parroquiasFiltradas" :key="p.parroquia" :value="p.parroquia">
                                {{ p.parroquia }}
                            </option>
                        </select>
                    </div>

                </div>
            </div>

            <!-- Lista de reportes -->
            <div class="flex-1 overflow-y-auto">
                <!-- Cargando -->
                <div v-if="reportesStore.cargando" class="flex flex-col items-center justify-center h-40 gap-3">
                    <svg class="w-8 h-8 animate-spin text-green-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                    </svg>
                    <p class="text-sm text-slate-500">Cargando reportes…</p>
                </div>

                <!-- Error -->
                <div v-else-if="reportesStore.error" class="p-4 text-center text-sm text-red-500">
                    {{ reportesStore.error }}
                </div>

                <!-- Sin resultados -->
                <div v-else-if="!reportesStore.items.length"
                    class="flex flex-col items-center justify-center h-40 text-center p-4">
                    <span class="text-4xl mb-2">🔍</span>
                    <p class="text-sm text-slate-500">No se encontraron reportes con los filtros aplicados.</p>
                </div>

                <!-- Cards -->
                <div v-else class="p-3 space-y-2.5">
                    <ReporteCard v-for="r in reportesStore.items" :key="r.codigo" :reporte="r"
                        :activo="reporteActivo?.codigo === r.codigo" @click="seleccionarReporte(r)" />
                </div>
            </div>

            <!-- Paginación -->
            <div v-if="reportesStore.meta.last_page > 1"
                class="flex-none flex items-center justify-between px-4 py-2.5 border-t border-slate-100 bg-white">
                <button class="text-xs px-3 py-1.5 rounded-lg border font-medium transition-colors disabled:opacity-40"
                    :disabled="reportesStore.meta.current_page === 1"
                    @click="cambiarPagina(reportesStore.meta.current_page - 1)">← Anterior</button>

                <span class="text-xs text-slate-500">
                    {{ reportesStore.meta.current_page }} / {{ reportesStore.meta.last_page }}
                </span>

                <button class="text-xs px-3 py-1.5 rounded-lg border font-medium transition-colors disabled:opacity-40"
                    :disabled="reportesStore.meta.current_page === reportesStore.meta.last_page"
                    @click="cambiarPagina(reportesStore.meta.current_page + 1)">Siguiente →</button>
            </div>
        </aside>

        <!-- ── Mapa de reportes ───────────────────────────────────────── -->
        <div class="flex-1 relative hidden md:block">
            <div ref="mapContainer" class="w-full h-full"></div>

            <!-- Panel detalle del reporte seleccionado -->
            <Transition name="slide-up">
                <div v-if="reporteActivo"
                    class="absolute bottom-4 left-1/2 -translate-x-1/2 w-[320px] bg-white rounded-2xl shadow-xl ring-1 ring-black/10 overflow-hidden z-10">

                    <!-- Foto miniatura -->
                    <img v-if="reporteActivo.foto_url" :src="reporteActivo.foto_url"
                        class="w-full h-36 object-cover" loading="lazy" alt="Foto del reporte" />

                    <div class="p-4">
                        <!-- Header: tipo + estado + cerrar -->
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div class="flex-1 min-w-0">
                                <h3 class="text-sm font-semibold text-slate-900 leading-snug">
                                    {{ reporteActivo.tipo ?? 'Incidente' }}
                                </h3>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="text-xs px-2 py-0.5 rounded-full font-semibold border"
                                    :class="estadoMeta(reporteActivo.estado).badgeClass">
                                    {{ estadoMeta(reporteActivo.estado).label }}
                                </span>
                                <button @click="reporteActivo = null"
                                    class="text-slate-400 hover:text-slate-700 p-1 rounded-lg hover:bg-slate-100 transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Descripción -->
                        <p v-if="reporteActivo.descripcion"
                            class="text-xs text-slate-600 leading-relaxed mb-3 border-l-2 border-slate-200 pl-2.5 line-clamp-2">
                            {{ reporteActivo.descripcion }}
                        </p>

                        <!-- Tabla de campos -->
                        <table class="w-full text-xs border-collapse">
                            <tbody>
                                <tr>
                                    <td class="text-slate-400 pr-2 py-0.5 whitespace-nowrap align-top">📋 Código</td>
                                    <td class="text-slate-700 font-mono font-medium py-0.5">{{ reporteActivo.codigo }}</td>
                                </tr>
                                <tr v-if="reporteActivo.fecha_reporte">
                                    <td class="text-slate-400 pr-2 py-0.5 whitespace-nowrap">📅 Fecha</td>
                                    <td class="text-slate-700 font-medium py-0.5">
                                        {{ new Date(reporteActivo.fecha_reporte).toLocaleString('es-EC', { dateStyle: 'medium', timeStyle: 'short' }) }}
                                    </td>
                                </tr>
                                <tr v-if="reporteActivo.via_nombre">
                                    <td class="text-slate-400 pr-2 py-0.5 whitespace-nowrap">🛣️ Vía</td>
                                    <td class="text-slate-700 font-medium py-0.5">{{ reporteActivo.via_nombre }}</td>
                                </tr>
                                <tr v-if="reporteActivo.jurisdiccion">
                                    <td class="text-slate-400 pr-2 py-0.5 whitespace-nowrap align-middle">🏛️ Jurisdicción</td>
                                    <td class="py-0.5">
                                        <span class="inline-block text-xs px-2 py-0.5 rounded-full font-semibold"
                                            :class="reporteActivo.jurisdiccion === 'HGPT'
                                                ? 'bg-amber-100 text-amber-800'
                                                : 'bg-blue-100 text-blue-800'">
                                            {{ reporteActivo.jurisdiccion }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </Transition>
        </div>

    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import ReporteCard from '@/components/ReporteCard.vue';
import { useReportesStore } from '@/stores/reportes.js';

const reportesStore = useReportesStore();
const mapContainer = ref(null);
const reporteActivo = ref(null);
let map = null;

// ── Init ─────────────────────────────────────────────────────────────
onMounted(async () => {
    await Promise.all([
        reportesStore.cargarReportes(1),
        reportesStore.cargarTipos(),
        reportesStore.cargarStats(),
        reportesStore.cargarTerritorios(),
    ]);
    initMap();
});

onUnmounted(() => map?.remove());

function initMap() {
    if (!mapContainer.value) return;

    map = new maplibregl.Map({
        container: mapContainer.value,
        style: 'https://tiles.openfreemap.org/styles/positron',
        center: [-78.62, -1.25],
        zoom: 10,
    });

    map.addControl(new maplibregl.NavigationControl(), 'top-right');
    map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-right');

    map.on('load', () => {
        addReportesLayer(reportesStore.geojsonReportes);
    });
}

function addReportesLayer(geojson) {
    if (!map) return;

    if (map.getSource('reportes')) {
        map.getSource('reportes').setData(geojson);
        return;
    }

    map.addSource('reportes', {
        type: 'geojson', data: geojson,
        cluster: true, clusterMaxZoom: 13, clusterRadius: 40,
    });

    map.addLayer({
        id: 'clusters', type: 'circle', source: 'reportes',
        filter: ['has', 'point_count'],
        paint: {
            'circle-color': ['step', ['get', 'point_count'], '#FCA5A5', 5, '#EF4444', 20, '#B91C1C'],
            'circle-radius': ['step', ['get', 'point_count'], 18, 5, 24, 20, 30],
            'circle-stroke-width': 2, 'circle-stroke-color': '#fff',
        },
    });
    map.addLayer({
        id: 'cluster-count', type: 'symbol', source: 'reportes',
        filter: ['has', 'point_count'],
        layout: { 'text-field': '{point_count_abbreviated}', 'text-size': 12 },
        paint: { 'text-color': '#fff' },
    });
    map.addLayer({
        id: 'reportes-points', type: 'circle', source: 'reportes',
        filter: ['!', ['has', 'point_count']],
        paint: {
            'circle-radius': 8,
            'circle-color': ['match', ['get', 'estado'],
                'pendiente', '#EF4444', 'en_proceso', '#F59E0B', 'resuelto', '#10B981', '#6B7280'],
            'circle-stroke-color': '#fff', 'circle-stroke-width': 2,
        },
    });

    map.on('click', 'reportes-points', (e) => {
        const props = e.features[0].properties;
        seleccionarReporte(props);
    });
    map.on('click', 'clusters', (e) => {
        const f = map.queryRenderedFeatures(e.point, { layers: ['clusters'] });
        map.getSource('reportes').getClusterExpansionZoom(f[0].properties.cluster_id, (err, zoom) => {
            if (!err) map.easeTo({ center: f[0].geometry.coordinates, zoom });
        });
    });

    ['clusters', 'reportes-points'].forEach(id => {
        map.on('mouseenter', id, () => { map.getCanvas().style.cursor = 'pointer'; });
        map.on('mouseleave', id, () => { map.getCanvas().style.cursor = ''; });
    });
}

// ── Selección de reporte ──────────────────────────────────────────────
function seleccionarReporte(r) {
    reporteActivo.value = r;
    if (map && r.latitud && r.longitud) {
        map.flyTo({ center: [r.longitud, r.latitud], zoom: Math.max(map.getZoom(), 14), duration: 800 });
    }
}

// ── Watchers ─────────────────────────────────────────────────────────
watch(() => reportesStore.geojsonReportes, (geojson) => {
    if (map?.getSource('reportes')) {
        map.getSource('reportes').setData(geojson);
    }
});

// ── Filtros ───────────────────────────────────────────────────────────
const estadoOpciones = [
    { value: '', label: 'Todos', activeClass: 'bg-slate-700 text-white' },
    { value: 'pendiente', label: 'Pendiente', activeClass: 'bg-orange-500 text-white' },
    { value: 'en_proceso', label: 'En proceso', activeClass: 'bg-yellow-500 text-white' },
    { value: 'resuelto', label: 'Resuelto', activeClass: 'bg-green-600 text-white' },
];

const masFiltros = ref(false);

const hayFiltros = computed(() =>
    reportesStore.filtros.estado || reportesStore.filtros.tipo_reporte_id ||
    reportesStore.filtros.desde || reportesStore.filtros.hasta ||
    reportesStore.filtros.jurisdiccion || reportesStore.filtros.canton ||
    reportesStore.filtros.parroquia
);

const hayFiltrosExtra = computed(() =>
    reportesStore.filtros.desde || reportesStore.filtros.hasta ||
    reportesStore.filtros.jurisdiccion || reportesStore.filtros.canton ||
    reportesStore.filtros.parroquia
);

watch(hayFiltrosExtra, (val) => {
    if (val) masFiltros.value = true;
});

const parroquiasFiltradas = computed(() => {
    if (!reportesStore.filtros.canton) return [];
    return reportesStore.parroquias.filter(
        p => p.canton.toUpperCase() === reportesStore.filtros.canton.toUpperCase()
    );
});

function onCantonChange() {
    reportesStore.filtros.parroquia = '';
    reportesStore.aplicarFiltros();
}

function toggleEstado(val) {
    reportesStore.filtros.estado = reportesStore.filtros.estado === val ? '' : val;
    reportesStore.aplicarFiltros();
}

function cambiarPagina(pagina) {
    reportesStore.cargarReportes(pagina);
    reporteActivo.value = null;
}

function estadoClass(estado) {
    return {
        pendiente: 'bg-orange-100 text-orange-700',
        en_proceso: 'bg-yellow-100 text-yellow-700',
        resuelto: 'bg-green-100 text-green-700',
    }[estado] ?? 'bg-slate-100 text-slate-600';
}

function estadoMeta(estado) {
    const map = {
        pendiente:  { label: 'Pendiente',  badgeClass: 'bg-orange-100 text-orange-700 border-orange-200' },
        en_proceso: { label: 'En proceso', badgeClass: 'bg-yellow-100 text-yellow-700 border-yellow-200' },
        resuelto:   { label: 'Resuelto',   badgeClass: 'bg-green-100 text-green-700 border-green-200' },
    };
    return map[estado] ?? { label: estado ?? '—', badgeClass: 'bg-slate-100 text-slate-600 border-slate-200' };
}
</script>

<style scoped>
.slide-up-enter-active,
.slide-up-leave-active {
    transition: all 0.3s ease;
}

.slide-up-enter-from,
.slide-up-leave-to {
    opacity: 0;
    transform: translateX(-50%) translateY(20px);
}
</style>
