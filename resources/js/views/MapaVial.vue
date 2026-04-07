<template>
    <div class="flex h-full relative overflow-hidden">

        <!-- ── Botón toggle sidebar (mobile) ─────────────────────────── -->
        <button @click="sidebarOpen = !sidebarOpen" class="absolute top-3 left-3 z-20 lg:hidden bg-white shadow-md rounded-lg p-2
             text-slate-600 hover:text-slate-900 transition-colors">
            <svg v-if="!sidebarOpen" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="2">
                <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" />
            </svg>
            <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" />
            </svg>
        </button>

        <!-- ── Panel lateral izquierdo ───────────────────────────────── -->
        <aside
            class="absolute inset-y-0 left-0 z-10 w-72 bg-white shadow-xl flex flex-col transition-transform duration-300 lg:relative lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex-1 overflow-y-auto p-4 space-y-6">

                <!-- Marca -->
                <div class="pt-1">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest">Red Vial Provincial</p>
                    <p class="text-sm text-slate-600 mt-0.5">Tungurahua — {{ new Date().getFullYear() }}</p>
                </div>

                <!-- Control de capas -->
                <LayerControl :capas="mapaStore.capas" @toggle="mapaStore.toggleCapa" />

                <!-- ── Panel territorial (cantones / parroquias) ── -->
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-3">Por territorio</h3>
                    <TerritorialPanel />
                </div>

                <!-- ── Filtro de estado vías rurales ── -->
                <div v-show="mapaStore.capas.rurales.visible" class="border-t border-slate-100 pt-4">
                    <ViasEstadoFiltro />
                </div>

                <!-- Limpiar filtros activos -->
                <Transition name="fade">
                    <div v-if="mapaStore.filtroTerritorial || mapaStore.filtroEstadoRural"
                        class="border-t border-slate-100 pt-3">
                        <button @click="mapaStore.limpiarFiltros()" class="w-full flex items-center justify-center gap-2 text-xs font-medium
                                   text-slate-400 hover:text-red-500 hover:bg-red-50
                                   transition-colors py-2 rounded-lg">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2.5">
                                <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" />
                            </svg>
                            Limpiar todos los filtros
                        </button>
                    </div>
                </Transition>

                <!-- ── Leyenda dinámica ── -->
                <Transition name="fade">
                    <div v-if="mapaStore.capas.rurales?.visible || mapaStore.capas.urbanas?.visible || mapaStore.capas.intervenciones?.visible || mapaStore.capas.cantones?.visible || mapaStore.capas.parroquias?.visible || mapaStore.capas.reportes?.visible"
                        class="border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-2">Jurisdicción
                        </h3>
                        <div class="flex flex-col gap-1.5 text-xs text-slate-600">
                            <div v-if="mapaStore.capas.rurales?.visible" class="flex items-center gap-2">
                                <span class="w-6 h-1 rounded-full" style="background:#22C55E"></span>
                                HGPT — Red Provincial
                            </div>
                            <div v-if="mapaStore.capas.urbanas?.visible" class="flex items-center gap-2">
                                <span class="w-6 h-1 rounded-full" style="background:#3B82F6"></span>
                                Municipio de Ambato
                            </div>
                            <div v-if="mapaStore.capas.intervenciones?.visible" class="flex items-center gap-2">
                                <span class="w-6 h-2 rounded-sm"
                                    style="background:repeating-linear-gradient(90deg,#FDE047 0,#FDE047 6px,#78350F 6px,#78350F 9px)"></span>
                                Intervención 2026 🚧
                            </div>
                            <div v-if="mapaStore.capas.cantones?.visible" class="flex items-center gap-2">
                                <span class="w-5 h-4 rounded border-2"
                                    style="background:#7C3AED20;border-color:#7C3AED"></span>
                                Cantones
                            </div>
                            <div v-if="mapaStore.capas.parroquias?.visible" class="flex items-center gap-2">
                                <span class="w-5 h-4 rounded border-2"
                                    style="background:#DB277720;border-color:#DB2777"></span>
                                Parroquias
                            </div>
                            <template v-if="mapaStore.capas.reportes?.visible">
                                <div class="flex items-center gap-2 mt-1.5 border-t border-slate-100 pt-1.5">
                                    <span class="w-3 h-3 rounded-full"
                                        style="background:#EF4444; border:1.5px solid white; box-shadow:0 0 0 1px #EF4444"></span>
                                    Pendiente
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full"
                                        style="background:#F59E0B; border:1.5px solid white; box-shadow:0 0 0 1px #F59E0B"></span>
                                    En proceso
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full"
                                        style="background:#10B981; border:1.5px solid white; box-shadow:0 0 0 1px #10B981"></span>
                                    Resuelto
                                </div>
                            </template>
                        </div>
                    </div>
                </Transition>

                <!-- Estadísticas -->
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-3">Estadísticas</h3>
                    <StatsPanel :stats="reportesStore.stats" :cargando="reportesStore.cargandoStats" />
                </div>

                <!-- Top incidentes -->
                <div v-if="reportesStore.stats?.por_tipo?.length">
                    <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-3">Top incidentes</h3>
                    <div class="space-y-2">
                        <div v-for="tipo in reportesStore.stats.por_tipo.slice(0, 4)" :key="tipo.sigla"
                            class="flex items-center gap-2">
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between text-xs mb-0.5">
                                    <span class="text-slate-700 truncate">{{ tipo.nombre }}</span>
                                    <span class="text-slate-400 shrink-0 ml-2">{{ tipo.total }}</span>
                                </div>
                                <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-hgpt-800/70 rounded-full transition-all"
                                        :style="{ width: barWidth(tipo.total) + '%' }"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Herramientas -->
                <div class="flex items-center justify-between gap-2">
                    <RouterLink to="/reportes" class="flex-1 flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl
                     text-sm font-medium text-white transition-colors"
                        style="background-color: var(--color-hgpt-800);">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Ver todos los reportes
                    </RouterLink>
                    <!-- Botón limpiar caché -->
                    <button @click="clearCache" :disabled="limpiandoCache" class="flex items-center justify-center p-2.5 rounded-xl border border-slate-200
                               text-slate-500 hover:text-red-600 hover:border-red-200 hover:bg-red-50
                               disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                        title="Forzar recarga de capas (limpiar caché)">
                        <svg class="w-4 h-4" :class="{ 'animate-spin': limpiandoCache }" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>

            </div>
        </aside>

        <!-- ── Overlay cierre sidebar en mobile ──────────────────────── -->
        <div v-if="sidebarOpen" @click="sidebarOpen = false" class="absolute inset-0 bg-black/30 z-[9] lg:hidden"></div>

        <!-- ── Contenedor del mapa ────────────────────────────────────── -->
        <div class="flex-1 relative">

            <!-- Loading overlay -->
            <Transition name="fade">
                <div v-if="cargandoCapas"
                    class="absolute inset-0 bg-white/70 backdrop-blur-sm flex flex-col items-center justify-center z-10">
                    <svg class="w-10 h-10 animate-spin text-green-700 mb-3" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                    </svg>
                    <p class="text-sm font-medium text-slate-600">Cargando capas viales…</p>
                </div>
            </Transition>

            <!-- Badges flotantes: se apilan verticalmente cuando ambos están activos -->
            <div
                class="absolute top-3 left-1/2 -translate-x-1/2 z-10 flex flex-col items-center gap-2 pointer-events-none">

                <!-- Badge de filtro territorial -->
                <Transition name="slide-down">
                    <div v-if="mapaStore.filtroTerritorial" class="flex items-center gap-2 pointer-events-auto
                     bg-white shadow-lg rounded-full px-3 py-1.5 ring-1 ring-black/5">
                        <span class="w-2.5 h-2.5 rounded-full"
                            :style="{ backgroundColor: mapaStore.filtroTerritorial.tipo === 'canton' ? '#7C3AED' : '#DB2777' }"></span>
                        <span class="text-xs font-medium text-slate-700">
                            {{ mapaStore.filtroTerritorial.tipo === 'canton' ? 'Cantón' : 'Parroquia' }}:
                            <strong>{{ mapaStore.filtroTerritorial.nombre }}</strong>
                        </span>
                        <span class="text-xs text-slate-400 font-mono ml-1">{{ fmtKm(mapaStore.totalKmFiltrado) }}
                            km</span>
                        <button @click="mapaStore.setFiltroTerritorial(mapaStore.filtroTerritorial)"
                            class="text-slate-300 hover:text-slate-600 ml-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2.5">
                                <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>
                </Transition>

                <!-- Badge de filtro por estado -->
                <Transition name="slide-down">
                    <div v-if="mapaStore.filtroEstadoRural" class="flex items-center gap-2 pointer-events-auto
                         bg-white shadow-lg rounded-full px-3 py-1.5 ring-1 ring-black/5">
                        <span class="w-2.5 h-2.5 rounded-full"
                            :style="{ backgroundColor: colorEstado(mapaStore.filtroEstadoRural) }"></span>
                        <span class="text-xs font-medium text-slate-700">
                            Estado: <strong>{{ mapaStore.filtroEstadoRural }}</strong>
                        </span>
                        <span class="text-xs text-slate-400 font-mono ml-1">{{ fmtKm(mapaStore.kmEstadoFiltrado) }}
                            km</span>
                        <button @click="mapaStore.setFiltroEstado('')" class="text-slate-300 hover:text-slate-600 ml-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2.5">
                                <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" />
                            </svg>
                        </button>
                    </div>
                </Transition>

            </div>

            <div ref="mapContainer" class="w-full h-full"></div>

        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import LayerControl from '@/components/LayerControl.vue';
import StatsPanel from '@/components/StatsPanel.vue';
import ViasEstadoFiltro from '@/components/ViasEstadoFiltro.vue';
import TerritorialPanel from '@/components/TerritorialPanel.vue';
import { useMapaStore } from '@/stores/mapa.js';
import { useReportesStore } from '@/stores/reportes.js';

const COLORES_ESTADO = {
    'EXCELENTE': '#15803D',
    'MUY BUENO': '#22C55E',
    'BUENO': '#86EFAC',
    'REGULAR': '#F59E0B',
    'MALO': '#EF4444',
    'MUY MALO': '#DC2626',
    'DEFICIENTE': '#DC2626',
    'PÉSIMO': '#991B1B',
    'SIN ESTADO': '#94A3B8',
};

function colorEstado(estado) {
    return COLORES_ESTADO[estado?.toUpperCase()] ?? '#6B7280';
}

function fmtKm(km) {
    return Number(km || 0).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}

// ── Stores ──────────────────────────────────────────────────────────
const mapaStore = useMapaStore();
const reportesStore = useReportesStore();

// ── Refs ─────────────────────────────────────────────────────────────
const mapContainer = ref(null);
const sidebarOpen = ref(false);
const cargandoCapas = ref(true);

let map = null;
let popup = null;
const limpiandoCache = ref(false);
const portalNocache = ref('');   // '?v=timestamp' tras cache-clear

// ── Helper fetch con cache-busting ───────────────────────────────
const _base = import.meta.env.BASE_URL.replace(/\/$/, '');
function portalFetch(url) {
    const opts = portalNocache.value ? { cache: 'reload' } : {};
    return fetch(_base + url + portalNocache.value, opts).then(r => r.json());
}

// ── Limpiar caché del portal ──────────────────────────────────
async function clearCache() {
    limpiandoCache.value = true;
    try {
        await fetch(_base + '/api/portal/cache-clear', {
            method: 'POST',
            cache: 'no-store',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' },
        });
        // Activar modo no-cache para todos los fetch siguientes
        portalNocache.value = '?v=' + Date.now();
        // Resetear estado de stores para que recarguen
        mapaStore.resetParaRecarga();
        mapaStore.limpiarFiltros();
        // Destruir mapa y reiniciar
        map?.remove();
        map = null;
        await new Promise(r => setTimeout(r, 200));
        initMap();
        // Recargar datos del panel lateral
        await Promise.allSettled([
            mapaStore.cargarEstadosRurales(),
            mapaStore.cargarStatsCanton(),
            reportesStore.cargarStats(),
        ]);
    } catch (e) {
        console.warn('Error limpiando caché:', e);
    } finally {
        limpiandoCache.value = false;
    }
}

// ── Ciclo de vida ────────────────────────────────────────────────────
onMounted(async () => {
    initMap();
    reportesStore.cargarStats();
    reportesStore.cargarReportes(1);
    mapaStore.cargarEstadosRurales();
    mapaStore.cargarStatsCanton();
});

onUnmounted(() => {
    popup?.remove();
    map?.remove();
});

// ── Inicialización del mapa ──────────────────────────────────────────
function initMap() {
    map = new maplibregl.Map({
        container: mapContainer.value,
        style: 'https://tiles.openfreemap.org/styles/positron',
        center: [-78.62, -1.25],
        zoom: 10,
        attributionControl: true,
    });

    map.addControl(new maplibregl.NavigationControl(), 'top-right');
    map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-right');
    map.addControl(new maplibregl.GeolocateControl({
        positionOptions: { enableHighAccuracy: true },
        trackUserLocation: false,
    }), 'top-right');

    popup = new maplibregl.Popup({ closeButton: true, maxWidth: '300px' });

    map.on('load', loadAllLayers);
}

// ── Carga de capas ───────────────────────────────────────────────────
async function loadAllLayers() {
    cargandoCapas.value = true;

    const [limite, rurales, urbanas, intervenciones] = await Promise.allSettled([
        portalFetch('/api/portal/territorio/limite'),
        portalFetch('/api/portal/vias/rurales'),
        portalFetch('/api/portal/vias/urbanas'),
        portalFetch('/api/portal/vias/intervenciones'),
    ]);

    // ── 1. Límite provincial (fondo, siempre visible) ──────────────
    if (limite.status === 'fulfilled' && limite.value?.features?.length) {
        map.addSource('limite-provincial', { type: 'geojson', data: limite.value });
        map.addLayer({
            id: 'layer-limite-fill',
            type: 'fill',
            source: 'limite-provincial',
            paint: { 'fill-color': '#1a5c34', 'fill-opacity': 0.04 },
        });
        map.addLayer({
            id: 'layer-limite-line',
            type: 'line',
            source: 'limite-provincial',
            paint: { 'line-color': '#1a5c34', 'line-width': 2.5, 'line-dasharray': [4, 2], 'line-opacity': 0.7 },
        });
        mapaStore.setCapaLoaded('limite', true);
    }

    // ── 2. Urbana PRIMERO (índice bajo = queda DEBAJO de rurales) ─────
    if (urbanas.status === 'fulfilled' && urbanas.value?.features?.length) {
        map.addSource('vias-urbanas', { type: 'geojson', data: urbanas.value });
        map.addLayer({
            id: 'layer-urbanas',
            type: 'line',
            source: 'vias-urbanas',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: {
                'line-color': '#3B82F6',
                'line-width': ['interpolate', ['linear'], ['zoom'], 8, 0.6, 14, 2],
                'line-opacity': 0.55,
            },
        });
        mapaStore.setCapaLoaded('urbanas', true);
        attachPopup('layer-urbanas');
    } else {
        mapaStore.setCapaLoaded('urbanas', urbanas.status === 'fulfilled');
    }

    // ── 5. Rural ENCIMA — coloreada por estado ──────────────────────────
    if (rurales.status === 'fulfilled' && rurales.value?.features?.length) {
        map.addSource('vias-rurales', { type: 'geojson', data: rurales.value });
        map.addLayer({
            id: 'layer-rurales',
            type: 'line',
            source: 'vias-rurales',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: {
                'line-color': [
                    'match', ['get', 'estado'],
                    'EXCELENTE', '#15803D',
                    'MUY BUENO', '#22C55E',
                    'BUENO', '#86EFAC',
                    'REGULAR', '#F59E0B',
                    'MALO', '#EF4444',
                    'MUY MALO', '#DC2626',
                    'DEFICIENTE', '#DC2626',
                    '#94A3B8',
                ],
                'line-width': ['interpolate', ['linear'], ['zoom'], 8, 1.2, 14, 4],
                'line-opacity': 0.9,
            },
        });
        map.addLayer({
            id: 'layer-rurales-highlight',
            type: 'line',
            source: 'vias-rurales',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: { 'line-color': '#FBBF24', 'line-width': 7, 'line-opacity': 0 },
            filter: ['==', 'id', ''],
        });
        mapaStore.setCapaLoaded('rurales', true);
        attachPopup('layer-rurales');
    } else {
        mapaStore.setCapaLoaded('rurales', false);
    }

    // ── 6. Intervenciones activas (pavimentación) — encima de rurales ──────
    if (intervenciones.status === 'fulfilled' && intervenciones.value?.features?.length) {
        map.addSource('vias-intervenciones', { type: 'geojson', data: intervenciones.value });
        // Borde oscuro (crea contraste en cualquier fondo)
        map.addLayer({
            id: 'layer-intervenciones-bg',
            type: 'line',
            source: 'vias-intervenciones',
            layout: { 'line-join': 'round', 'line-cap': 'butt' },
            paint: {
                'line-color': '#78350F',
                'line-width': ['interpolate', ['linear'], ['zoom'], 8, 6, 14, 12],
                'line-opacity': 0.9,
            },
        });
        // Línea amarilla entrecortada principal (aspecto de obra)
        map.addLayer({
            id: 'layer-intervenciones',
            type: 'line',
            source: 'vias-intervenciones',
            layout: { 'line-join': 'round', 'line-cap': 'butt' },
            paint: {
                'line-color': '#FDE047',
                'line-width': ['interpolate', ['linear'], ['zoom'], 8, 3.5, 14, 7],
                'line-dasharray': [4, 2],
                'line-opacity': 1,
            },
        });
        mapaStore.setCapaLoaded('intervenciones', true);
        attachPopup('layer-intervenciones');
    } else {
        mapaStore.setCapaLoaded('intervenciones', intervenciones.status === 'fulfilled');
    }

    // Capa reportes ciudadanos
    await loadReportesLayer();

    cargandoCapas.value = false;
}

async function loadReportesLayer() {
    // Usa los datos ya cargados en el store
    await reportesStore.cargarReportes(1);
    const geojson = reportesStore.geojsonReportes;

    if (map.getSource('reportes')) {
        map.getSource('reportes').setData(geojson);
        return;
    }

    map.addSource('reportes', { type: 'geojson', data: geojson, cluster: true, clusterMaxZoom: 13, clusterRadius: 40 });

    // Círculos de cluster
    map.addLayer({
        id: 'layer-reportes-cluster',
        type: 'circle',
        source: 'reportes',
        filter: ['has', 'point_count'],
        paint: {
            'circle-color': ['step', ['get', 'point_count'], '#FCA5A5', 5, '#EF4444', 20, '#B91C1C'],
            'circle-radius': ['step', ['get', 'point_count'], 18, 5, 24, 20, 30],
            'circle-opacity': 0.9,
            'circle-stroke-width': 2,
            'circle-stroke-color': '#fff',
        },
    });
    map.addLayer({
        id: 'layer-reportes-cluster-count',
        type: 'symbol',
        source: 'reportes',
        filter: ['has', 'point_count'],
        layout: { 'text-field': '{point_count_abbreviated}', 'text-size': 12, 'text-font': ['Noto Sans Bold'] },
        paint: { 'text-color': '#fff' },
    });

    // Puntos individuales
    map.addLayer({
        id: 'layer-reportes-points',
        type: 'circle',
        source: 'reportes',
        filter: ['!', ['has', 'point_count']],
        paint: {
            'circle-radius': 7,
            'circle-color': ['match', ['get', 'estado'],
                'pendiente', '#EF4444',
                'en_proceso', '#F59E0B',
                'resuelto', '#10B981',
                '#6B7280'],
            'circle-stroke-color': '#fff',
            'circle-stroke-width': 2,
            'circle-opacity': 0.95,
        },
    });

    mapaStore.setCapaLoaded('reportes', true);
    attachPopup('layer-reportes-points');

    // Expandir cluster al hacer clic
    map.on('click', 'layer-reportes-cluster', (e) => {
        e.originalEvent._mapaHandled = true;
        const features = map.queryRenderedFeatures(e.point, { layers: ['layer-reportes-cluster'] });
        const clusterId = features[0].properties.cluster_id;
        map.getSource('reportes').getClusterExpansionZoom(clusterId, (err, zoom) => {
            if (!err) map.easeTo({ center: features[0].geometry.coordinates, zoom });
        });
    });
    map.on('mouseenter', 'layer-reportes-cluster', () => { map.getCanvas().style.cursor = 'pointer'; });
    map.on('mouseleave', 'layer-reportes-cluster', () => { map.getCanvas().style.cursor = ''; });
}

// ── Popups ───────────────────────────────────────────────────────────
function attachPopup(layerId) {
    map.on('click', layerId, (e) => {
        e.originalEvent._mapaHandled = true;
        const props = e.features[0].properties;
        const coords = layerId === 'layer-reportes-points'
            ? e.features[0].geometry.coordinates.slice()
            : e.lngLat;

        const html = (props.capa === 'intervencion')
            ? buildIntervencionPopupHtml(props)
            : (props.capa === 'rural' || props.capa === 'urbana')
                ? buildViaPopupHtml(props)
                : buildReportePopupHtml(props);

        popup.setLngLat(coords).setHTML(html).addTo(map);

        if (layerId === 'layer-rurales' && map.getLayer('layer-rurales-highlight')) {
            map.setFilter('layer-rurales-highlight', ['==', 'id', props.id ?? '']);
            map.setPaintProperty('layer-rurales-highlight', 'line-opacity', 0.7);
        }
    });

    map.on('mouseenter', layerId, () => { map.getCanvas().style.cursor = 'pointer'; });
    map.on('mouseleave', layerId, () => { map.getCanvas().style.cursor = ''; });
}

function buildIntervencionPopupHtml(props) {
    const kmT = props.km_tramo != null
        ? `${Number(props.km_tramo).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} km`
        : '—';
    const kmI = props.km_intervencion != null
        ? `${Number(props.km_intervencion).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} km`
        : '—';

    return `
    <div style="font-family:inherit;min-width:220px;overflow:hidden">
      <div style="background:#FEF9C3;padding:10px 12px;border-radius:8px 8px 0 0;margin:-12px -12px 10px;display:flex;align-items:center;gap:8px;border-bottom:3px solid #FDE047">
        <span style="font-size:18px;line-height:1">🚧</span>
        <div>
          <div style="font-size:10px;font-weight:700;color:#9a3412;text-transform:uppercase;letter-spacing:.06em">Intervención Vial 2026</div>
          <div style="font-size:11px;font-weight:600;color:#ea580c">${props.tipo_intervencion ?? 'Pavimentación'}</div>
        </div>
      </div>
      <strong style="display:block;font-size:13px;color:#1e293b;line-height:1.4;margin-bottom:10px">${props.proyecto || props.nombre_via || 'Vía en intervención'}</strong>
      <table style="border-collapse:collapse;font-size:12px;color:#475569;width:100%">
        ${props.nombre_via ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Segmento</td><td style="font-weight:500">${props.nombre_via}</td></tr>` : ''}
        <tr>
          <td style="padding:2px 8px 2px 0;color:#94a3b8">Tramo total</td>
          <td style="font-weight:600">${kmT}</td>
        </tr>
        <tr>
          <td style="padding:2px 8px 2px 0;color:#94a3b8">A pavimentar</td>
          <td><span style="font-weight:700;color:#ea580c">${kmI}</span></td>
        </tr>
        <tr>
          <td style="padding:4px 8px 0 0;color:#94a3b8">Año</td>
          <td style="font-weight:600;padding-top:4px">${props.anio ?? 2026}</td>
        </tr>
        ${props.estado_via ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Estado actual</td><td>${props.estado_via}</td></tr>` : ''}
      </table>
    </div>`;
}

function buildViaPopupHtml(props) {
    const color = props.capa === 'rural' ? colorEstado(props.estado) : '#2563EB';
    const estado = props.estado ?? '—';
    const km = props.longitud_km != null
        ? `${Number(props.longitud_km).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} km`
        : null;

    return `
    <div style="font-family:inherit;min-width:200px">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
        <span style="width:10px;height:10px;border-radius:3px;background:${color};flex-shrink:0;display:inline-block"></span>
        <strong style="font-size:14px;color:#1e293b;line-height:1.3">${props.nombre || 'Vía sin nombre'}</strong>
      </div>
      <table style="border-collapse:collapse;font-size:12px;color:#475569;width:100%">
        <tr>
          <td style="padding:2px 8px 2px 0;color:#94a3b8">Estado</td>
          <td><span style="display:inline-block;padding:1px 8px;border-radius:20px;font-weight:600;font-size:11px;color:${color};background:${color}20">${estado}</span></td>
        </tr>
        ${km ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Longitud</td><td style="font-weight:600">${km}</td></tr>` : ''}
        ${props.origen ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Tramo</td><td>${props.origen} → ${props.destino || ''}</td></tr>` : ''}
        ${props.proceso ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Proceso</td><td>${props.proceso}</td></tr>` : ''}
        <tr><td style="padding:4px 8px 0 0;color:#94a3b8">Jurisdicción</td><td style="font-weight:600;padding-top:4px">${props.jurisdiccion || '—'}</td></tr>
      </table>
    </div>`;
}

function buildReportePopupHtml(props) {
    const estadoMeta = {
        pendiente: { label: 'Pendiente', color: '#F97316' },
        en_proceso: { label: 'En proceso', color: '#EAB308' },
        resuelto: { label: 'Resuelto', color: '#10B981' },
    };
    const em = estadoMeta[props.estado] ?? { label: props.estado ?? '—', color: '#6B7280' };
    const desc = props.descripcion?.length > 100
        ? props.descripcion.slice(0, 100) + '…'
        : (props.descripcion || null);
    const fecha = props.fecha_reporte
        ? new Date(props.fecha_reporte).toLocaleString('es-EC', { dateStyle: 'medium', timeStyle: 'short' })
        : null;

    const imgHtml = props.foto_url
        ? `<img src="${props.foto_url}" alt="Foto del reporte"
             style="width:100%;height:140px;object-fit:cover;border-radius:6px 6px 0 0;display:block"
             loading="lazy" onerror="this.style.display='none'" />`
        : '';

    const row = (icon, label, value) =>
        `<tr>
           <td style="padding:3px 10px 3px 0;color:#94a3b8;white-space:nowrap;vertical-align:top">
             <span style="margin-right:4px">${icon}</span>${label}
           </td>
           <td style="padding:3px 0;color:#334155;font-weight:500">${value}</td>
         </tr>`;

    return `
    <div style="font-family:inherit;min-width:240px;overflow:hidden">
      ${imgHtml}
      <div style="padding:${imgHtml ? '10px 12px 12px' : '12px'}">

        <!-- Header: tipo + estado -->
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:10px">
          <strong style="font-size:13px;color:#0f172a;line-height:1.3">${props.tipo ?? 'Incidente'}</strong>
          <span style="flex-shrink:0;font-size:11px;padding:2px 9px;border-radius:20px;font-weight:600;
                       color:${em.color};background:${em.color}1a;border:1px solid ${em.color}40">
            ${em.label}
          </span>
        </div>

        <!-- Descripción -->
        ${desc ? `<p style="margin:0 0 10px;font-size:12px;color:#475569;line-height:1.5;border-left:3px solid #e2e8f0;padding-left:8px">${desc}</p>` : ''}

        <!-- Tabla de campos -->
        <table style="border-collapse:collapse;font-size:11.5px;width:100%">
          ${row('📋', 'Código', `<span style="font-family:monospace;color:#64748b">${props.codigo ?? '—'}</span>`)}
          ${fecha ? row('📅', 'Fecha', fecha) : ''}
          ${props.via_nombre ? row('🛣️', 'Vía', props.via_nombre) : ''}
          ${props.jurisdiccion ? row('🏛️', 'Jurisdicción',
        `<span style="display:inline-block;padding:1px 7px;border-radius:10px;font-size:11px;font-weight:600;
              color:${props.jurisdiccion === 'HGPT' ? '#92400e' : '#1e40af'};
              background:${props.jurisdiccion === 'HGPT' ? '#fef3c7' : '#dbeafe'}">
              ${props.jurisdiccion}
            </span>`) : ''}
        </table>
      </div>
    </div>`;
}

function buildTerritorialPopupHtml(tipo, props) {
    const esCanton = tipo === 'canton';
    const nombre = esCanton ? (props.canton_nam || props.canton) : props.parroquia;
    const color = esCanton ? '#7C3AED' : '#DB2777';
    const km = Number(props.km_vias || 0).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    return `
    <div style="font-family:inherit;min-width:180px">
      <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px">
        <span style="width:10px;height:10px;border-radius:2px;background:${color};display:inline-block;flex-shrink:0"></span>
        <strong style="font-size:13px;color:#1e293b">${nombre ?? '—'}</strong>
      </div>
      <table style="border-collapse:collapse;font-size:12px;color:#475569;width:100%">
        ${!esCanton ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Cantón</td><td style="font-weight:600">${props.canton || '—'}</td></tr>` : ''}
        <tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Red vial</td><td style="font-weight:600">${km} km</td></tr>
        <tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Segmentos</td><td>${Number(props.total_vias || 0).toLocaleString('es-EC')}</td></tr>
        ${esCanton && props.area_cant ? `<tr><td style="padding:2px 8px 2px 0;color:#94a3b8">Área</td><td>${Number(props.area_cant).toFixed(0)} km²</td></tr>` : ''}
      </table>
      <p style="font-size:11px;color:${color};margin:8px 0 0;text-align:center;font-weight:600">↑ Filtrar red vial en este territorio</p>
    </div>`;
}

// ── Carga diferida de capas territoriales (solo al activarlas) ─────
async function loadTerritorialLayer(tipo) {
    if (map?.getSource(tipo)) return; // ya registrada — solo relanzar visibilidad
    if (!map?.isStyleLoaded()) return;
    try {
        const data = await portalFetch(`/api/portal/territorio/${tipo}`);
        if (!data?.features?.length) return;
        const kms = data.features.map(f => f.properties?.km_vias ?? 0);
        const maxKm = Math.max(...kms, 1);

        if (tipo === 'cantones') {
            // Cantones deben ir siempre debajo de parroquias. Si parroquias ya fue cargada,
            // insertar antes de ella; si no, antes de layer-rurales.
            const cantonesBeforeId = map.getLayer('layer-parroquias-fill')
                ? 'layer-parroquias-fill'
                : 'layer-rurales';
            const cantonesVis = mapaStore.capas.cantones?.visible ? 'visible' : 'none';
            map.addSource('cantones', { type: 'geojson', data });
            map.addLayer({
                id: 'layer-cantones-fill', type: 'fill', source: 'cantones',
                layout: { visibility: cantonesVis },
                paint: {
                    'fill-color': [
                        'interpolate', ['linear'], ['coalesce', ['get', 'km_vias'], 0],
                        0, '#EDE9FE', maxKm * 0.25, '#DDD6FE', maxKm * 0.75, '#C4B5FD', maxKm, '#A78BFA',
                    ],
                    'fill-opacity': 0.08,
                },
            }, cantonesBeforeId);
            map.addLayer({
                id: 'layer-cantones-line', type: 'line', source: 'cantones',
                layout: { visibility: cantonesVis },
                paint: { 'line-color': '#7C3AED', 'line-width': 1.5, 'line-opacity': 0.9 },
            }, cantonesBeforeId);
            map.on('click', 'layer-cantones-fill', (e) => {
                // Las vías y reportes tienen prioridad sobre el fill territorial
                if (e.originalEvent._mapaHandled) return;
                e.originalEvent._mapaHandled = true;
                const p = e.features[0].properties;
                popup.setLngLat(e.lngLat).setHTML(buildTerritorialPopupHtml('canton', p)).addTo(map);
                mapaStore.setFiltroTerritorial({ tipo: 'canton', nombre: p.canton, km_vias: p.km_vias, total_vias: p.total_vias, canton: p.canton });
            });
            map.on('mouseenter', 'layer-cantones-fill', () => { map.getCanvas().style.cursor = 'pointer'; });
            map.on('mouseleave', 'layer-cantones-fill', () => { map.getCanvas().style.cursor = ''; });
        } else {
            // Parroquias deben renderizarse SIEMPRE encima de cantones pero debajo de vías.
            // Siempre se insertan justo debajo de layer-rurales: como MapLibre inserta en la
            // posición del beforeId, cualquier capa previa (cantones) queda por debajo.
            const parroquiasVis = mapaStore.capas.parroquias?.visible ? 'visible' : 'none';
            map.addSource('parroquias', { type: 'geojson', data });
            map.addLayer({
                id: 'layer-parroquias-fill', type: 'fill', source: 'parroquias',
                layout: { visibility: parroquiasVis },
                paint: {
                    'fill-color': [
                        'interpolate', ['linear'], ['coalesce', ['get', 'km_vias'], 0],
                        0, '#FCE7F3', maxKm * 0.25, '#FBCFE8', maxKm * 0.75, '#F9A8D4', maxKm, '#F472B6',
                    ],
                    'fill-opacity': 0.08,
                },
            }, 'layer-rurales');
            map.addLayer({
                id: 'layer-parroquias-line', type: 'line', source: 'parroquias',
                layout: { visibility: parroquiasVis },
                paint: { 'line-color': '#DB2777', 'line-width': 1.2, 'line-opacity': 0.85 },
            }, 'layer-rurales');
            map.on('click', 'layer-parroquias-fill', (e) => {
                // Las vías y reportes tienen prioridad sobre el fill territorial
                if (e.originalEvent._mapaHandled) return;
                e.originalEvent._mapaHandled = true;
                const p = e.features[0].properties;
                popup.setLngLat(e.lngLat).setHTML(buildTerritorialPopupHtml('parroquia', p)).addTo(map);
                mapaStore.setFiltroTerritorial({ tipo: 'parroquia', nombre: p.parroquia, km_vias: p.km_vias, total_vias: p.total_vias, canton: p.canton });
            });
            map.on('mouseenter', 'layer-parroquias-fill', () => { map.getCanvas().style.cursor = 'pointer'; });
            map.on('mouseleave', 'layer-parroquias-fill', () => { map.getCanvas().style.cursor = ''; });
        }
        mapaStore.setCapaLoaded(tipo, true);
    } catch (err) {
        console.warn(`[Portal] Error cargando capa ${tipo}:`, err);
    }
}

// ── Watcher: toggle visibilidad de capas ────────────────────────────
watch(
    () => ({ ...mapaStore.capas }),
    (capas) => {
        if (!map?.isStyleLoaded()) return;
        const layerMap = {
            limite: ['layer-limite-fill', 'layer-limite-line'],
            rurales: ['layer-rurales', 'layer-rurales-highlight'],
            urbanas: ['layer-urbanas'],
            intervenciones: ['layer-intervenciones-bg', 'layer-intervenciones'],
            cantones: ['layer-cantones-fill', 'layer-cantones-line'],
            parroquias: ['layer-parroquias-fill', 'layer-parroquias-line'],
            reportes: ['layer-reportes-points', 'layer-reportes-cluster', 'layer-reportes-cluster-count'],
        };
        Object.entries(layerMap).forEach(([key, ids]) => {
            const vis = capas[key]?.visible ? 'visible' : 'none';
            ids.forEach(id => {
                if (map.getLayer(id)) map.setLayoutProperty(id, 'visibility', vis);
            });
        });
    },
    { deep: true }
);

// ── Watchers: lazy load territorial al primera activación ──────────
watch(() => mapaStore.capas.cantones?.visible, (v) => { if (v) loadTerritorialLayer('cantones'); });
watch(() => mapaStore.capas.parroquias?.visible, (v) => { if (v) loadTerritorialLayer('parroquias'); });

// ── Filtro combinado de vías rurales ────────────────────────────────
function applyRuralesFilter() {
    if (!map?.getLayer('layer-rurales')) return;
    const territorial = mapaStore.filtroTerritorial;
    const estado = mapaStore.filtroEstadoRural;
    const condiciones = [];

    if (territorial?.tipo === 'canton') {
        condiciones.push(['==', ['upcase', ['get', 'canton']], territorial.nombre.toUpperCase()]);
    } else if (territorial?.tipo === 'parroquia') {
        condiciones.push(['==', ['upcase', ['get', 'parroquia']], territorial.nombre.toUpperCase()]);
        condiciones.push(['==', ['upcase', ['get', 'canton']], territorial.canton.toUpperCase()]);
    }

    if (estado) {
        condiciones.push(['==', ['get', 'estado'], estado]);
    }

    if (condiciones.length === 0) {
        map.setFilter('layer-rurales', null);
    } else if (condiciones.length === 1) {
        map.setFilter('layer-rurales', condiciones[0]);
    } else {
        map.setFilter('layer-rurales', ['all', ...condiciones]);
    }
}

// ── Watcher: filtro territorial → setFilter en rurales + highlight capas ──
watch(
    () => mapaStore.filtroTerritorial,
    (filtro) => {
        // Highlight del cantón seleccionado
        if (map?.getLayer('layer-cantones-fill')) {
            if (filtro?.tipo === 'canton') {
                map.setPaintProperty('layer-cantones-fill', 'fill-opacity',
                    ['case', ['==', ['get', 'canton'], filtro.nombre], 0.42, 0.06]);
                map.setPaintProperty('layer-cantones-line', 'line-width',
                    ['case', ['==', ['get', 'canton'], filtro.nombre], 2.8, 1.5]);
            } else {
                map.setPaintProperty('layer-cantones-fill', 'fill-opacity', 0.08);
                map.setPaintProperty('layer-cantones-line', 'line-width', 1.5);
            }
        }
        // Highlight de la parroquia seleccionada
        if (map?.getLayer('layer-parroquias-fill')) {
            if (filtro?.tipo === 'parroquia') {
                map.setPaintProperty('layer-parroquias-fill', 'fill-opacity',
                    ['case', ['==', ['get', 'parroquia'], filtro.nombre], 0.42, 0.06]);
                map.setPaintProperty('layer-parroquias-line', 'line-width',
                    ['case', ['==', ['get', 'parroquia'], filtro.nombre], 2.5, 1.2]);
            } else {
                map.setPaintProperty('layer-parroquias-fill', 'fill-opacity', 0.08);
                map.setPaintProperty('layer-parroquias-line', 'line-width', 1.2);
            }
        }
        applyRuralesFilter();
    }
);

// ── Watcher: filtro de estado rural → setFilter en MapLibre ──────────
watch(
    () => mapaStore.filtroEstadoRural,
    (estado) => {
        if (!map?.getLayer('layer-rurales')) return;
        applyRuralesFilter();
        if (estado) {
            map.setPaintProperty('layer-rurales', 'line-width',
                ['interpolate', ['linear'], ['zoom'], 8, 1.8, 14, 5.5]
            );
        } else {
            map.setPaintProperty('layer-rurales', 'line-width',
                ['interpolate', ['linear'], ['zoom'], 8, 1.2, 14, 4]
            );
        }
    }
);

// ── Watcher: actualizar capa reportes ────────────────────────────────
watch(() => reportesStore.geojsonReportes, (geojson) => {
    if (map?.getSource('reportes')) {
        map.getSource('reportes').setData(geojson);
    }
});

// ── Barra de top incidentes ──────────────────────────────────────────
function barWidth(total) {
    const max = reportesStore.stats?.por_tipo?.[0]?.total ?? 1;
    return Math.round((total / max) * 100);
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-down-enter-active,
.slide-down-leave-active {
    transition: all 0.25s ease;
}

.slide-down-enter-from,
.slide-down-leave-to {
    opacity: 0;
    transform: translateX(-50%) translateY(-12px);
}

.slide-down-enter-to,
.slide-down-leave-from {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}
</style>
