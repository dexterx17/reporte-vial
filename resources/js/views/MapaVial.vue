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

                <!-- ── Filtro de estado vías rurales ── -->
                <div v-show="mapaStore.capas.rurales.visible" class="border-t border-slate-100 pt-4">
                    <ViasEstadoFiltro />
                </div>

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

                <!-- Botón ver reportes -->
                <RouterLink to="/reportes" class="flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl
                 text-sm font-medium text-white transition-colors" style="background-color: var(--color-hgpt-800);">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Ver todos los reportes
                </RouterLink>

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

            <!-- Badge de filtro activo flotante -->
            <Transition name="slide-down">
                <div v-if="mapaStore.filtroEstadoRural" class="absolute top-3 left-1/2 -translate-x-1/2 z-10 flex items-center gap-2
                 bg-white shadow-lg rounded-full px-3 py-1.5 ring-1 ring-black/5">
                    <span class="w-2.5 h-2.5 rounded-full"
                        :style="{ backgroundColor: colorEstado(mapaStore.filtroEstadoRural) }"></span>
                    <span class="text-xs font-medium text-slate-700">
                        Estado: <strong>{{ mapaStore.filtroEstadoRural }}</strong>
                    </span>
                    <span class="text-xs text-slate-400 font-mono ml-1">
                        {{ fmtKm(mapaStore.kmFiltrados) }} km
                    </span>
                    <button @click="mapaStore.setFiltroEstado('')" class="text-slate-300 hover:text-slate-600 ml-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2.5">
                            <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            </Transition>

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

// ── Ciclo de vida ────────────────────────────────────────────────────
onMounted(async () => {
    initMap();
    reportesStore.cargarStats();
    reportesStore.cargarReportes(1);
    mapaStore.cargarEstadosRurales();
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

    const [rurales, urbanas] = await Promise.allSettled([
        fetch('/api/portal/vias/rurales').then(r => r.json()),
        fetch('/api/portal/vias/urbanas').then(r => r.json()),
    ]);

    // ── Urbana PRIMERO (índice bajo = queda DEBAJO de rurales) ─────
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

    // ── Rural ENCIMA — coloreada por estado ──────────────────────────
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
        const props = e.features[0].properties;
        const coords = layerId === 'layer-reportes-points'
            ? e.features[0].geometry.coordinates.slice()
            : e.lngLat;

        const html = (props.capa === 'rural' || props.capa === 'urbana')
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

function buildViaPopupHtml(props) {
    const color = props.capa === 'rural' ? colorEstado(props.estado) : '#2563EB';
    const estado = props.estado ?? '—';
    const km = props.longitud_km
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
    const estadoColors = { pendiente: '#F97316', en_proceso: '#EAB308', resuelto: '#10B981' };
    const color = estadoColors[props.estado] ?? '#6B7280';
    const desc = props.descripcion?.length > 90 ? props.descripcion.slice(0, 90) + '…' : props.descripcion;
    const fecha = props.fecha_reporte
        ? new Date(props.fecha_reporte).toLocaleString('es-EC', { dateStyle: 'short', timeStyle: 'short' })
        : '';

    return `
    <div style="font-family:inherit">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px">
        <strong style="font-size:13px;color:#1e293b">${props.tipo ?? 'Incidente'}</strong>
        <span style="font-size:11px;padding:2px 8px;border-radius:20px;font-weight:600;color:${color};background:${color}20">${props.estado ?? ''}</span>
      </div>
      ${desc ? `<p style="margin:0 0 6px;font-size:12px;color:#475569">${desc}</p>` : ''}
      ${props.via_nombre ? `<p style="margin:0 0 4px;font-size:12px;color:#64748b">🛣 ${props.via_nombre}</p>` : ''}
      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px">
        <span style="font-size:11px;font-family:monospace;color:#94a3b8">${props.codigo ?? ''}</span>
        <span style="font-size:11px;color:#94a3b8">${fecha}</span>
      </div>
    </div>`;
}

// ── Watcher: toggle visibilidad de capas ────────────────────────────
watch(
    () => ({ ...mapaStore.capas }),
    (capas) => {
        if (!map?.isStyleLoaded()) return;
        const layerMap = {
            rurales: ['layer-rurales', 'layer-rurales-highlight'],
            urbanas: ['layer-urbanas'],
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

// ── Watcher: filtro de estado rural → setFilter en MapLibre ──────────
watch(
    () => mapaStore.filtroEstadoRural,
    (estado) => {
        if (!map?.getLayer('layer-rurales')) return;
        if (estado) {
            map.setFilter('layer-rurales', ['==', ['get', 'estado'], estado]);
            map.setPaintProperty('layer-rurales', 'line-width',
                ['interpolate', ['linear'], ['zoom'], 8, 1.8, 14, 5.5]
            );
        } else {
            map.setFilter('layer-rurales', null);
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
