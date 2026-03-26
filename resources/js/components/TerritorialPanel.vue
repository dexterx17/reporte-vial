<template>
    <div>
        <!-- ── Tabs cantón / parroquia ──────────────────────────── -->
        <div class="flex gap-1 mb-3 bg-slate-100 p-0.5 rounded-lg">
            <button v-for="tab in tabs" :key="tab.key" @click="tabActivo = tab.key"
                class="flex-1 text-xs font-medium py-1.5 rounded-md transition-colors" :class="tabActivo === tab.key
                    ? 'bg-white text-slate-800 shadow-sm'
                    : 'text-slate-500 hover:text-slate-700'">{{ tab.label }}</button>
        </div>

        <!-- ── Cargando ────────────────────────────────────────── -->
        <div v-if="mapaStore.cargandoStats" class="space-y-2">
            <div v-for="i in 4" :key="i" class="h-10 bg-slate-100 rounded-lg animate-pulse"></div>
        </div>

        <!-- ── Sin datos ───────────────────────────────────────── -->
        <div v-else-if="!mapaStore.statsCanton.length" class="text-xs text-slate-400 italic text-center py-3">
            Sin datos disponibles
        </div>

        <!-- ── Lista kantones ──────────────────────────────────── -->
        <div v-else-if="tabActivo === 'canton'" class="space-y-1.5">
            <template v-if="mapaStore.capas.cantones?.visible">
                <button v-for="c in cantonesOrdenados" :key="c.canton" @click="seleccionar('canton', c)"
                    class="territorial-btn w-full" :class="esFiltroActivo('canton', c.canton)
                        ? 'territorial-btn-active'
                        : 'hover:bg-slate-50'"
                    :style="esFiltroActivo('canton', c.canton) ? { background: '#7C3AED', color: 'white' } : {}">
                    <span class="flex-1 min-w-0 text-left">
                        <span class="block text-sm font-medium leading-tight truncate">{{ c.canton }}</span>
                        <span class="block text-xs opacity-60 mt-0.5 truncate">{{ c.total_vias }} segmentos</span>
                    </span>
                    <span class="text-xs font-mono shrink-0 ml-2">{{ fmt(c.km_total) }} km</span>
                </button>
            </template>
            <div v-else class="text-xs text-slate-400 italic text-center py-2">
                Activa la capa <strong>Cantones</strong> para filtrar
            </div>
        </div>

        <!-- ── Lista parroquias ─────────────────────────────────── -->
        <div v-else-if="tabActivo === 'parroquia'" class="space-y-1.5">
            <template v-if="mapaStore.capas.parroquias?.visible">
                <!-- Selector de cantón para filtrar parroquias -->
                <select v-model="cantonFiltroParroquia" class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 mb-2
                 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-pink-400/30">
                    <option value="">Todos los cantones</option>
                    <option v-for="c in cantonesOrdenados" :key="c.canton" :value="c.canton">{{ c.canton }}</option>
                </select>

                <button v-for="p in parroquiasFiltradas" :key="p.parroquia" @click="seleccionar('parroquia', p)"
                    class="territorial-btn w-full" :class="esFiltroActivo('parroquia', p.parroquia)
                        ? 'territorial-btn-active'
                        : 'hover:bg-slate-50'"
                    :style="esFiltroActivo('parroquia', p.parroquia) ? { background: '#DB2777', color: 'white' } : {}">
                    <span class="flex-1 min-w-0 text-left">
                        <span class="block text-sm font-medium leading-tight truncate">{{ p.parroquia }}</span>
                        <span class="block text-xs opacity-60 mt-0.5 truncate">{{ p.canton }}</span>
                    </span>
                    <span class="text-xs font-mono shrink-0 ml-2">{{ fmt(p.km_vias) }} km</span>
                </button>

                <div v-if="!parroquiasFiltradas.length" class="text-xs text-slate-400 italic text-center py-2">
                    Sin datos de parroquias disponibles
                </div>
            </template>
            <div v-else class="text-xs text-slate-400 italic text-center py-2">
                Activa la capa <strong>Parroquias</strong> para filtrar
            </div>
        </div>

        <!-- ── Panel resumen filtro activo ──────────────────────── -->
        <Transition name="expand">
            <div v-if="mapaStore.filtroTerritorial" class="mt-3 rounded-xl p-3 text-white"
                :style="{ backgroundColor: mapaStore.filtroTerritorial.tipo === 'canton' ? '#7C3AED' : '#DB2777' }">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80 mb-0.5">
                    {{ mapaStore.filtroTerritorial.tipo === 'canton' ? 'Cantón' : 'Parroquia' }}
                </p>
                <p class="text-sm font-bold mb-2 leading-tight">{{ mapaStore.filtroTerritorial.nombre }}</p>
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-2xl font-bold leading-none">{{ fmt(mapaStore.filtroTerritorial.km_vias) }}</p>
                        <p class="text-xs opacity-80 mt-0.5">km de red vial</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-semibold leading-none">{{ (mapaStore.filtroTerritorial.total_vias ||
                            0).toLocaleString('es-EC') }}</p>
                        <p class="text-xs opacity-80 mt-0.5">segmentos</p>
                    </div>
                </div>
                <!-- Barra proporcional -->
                <div class="mt-2 h-1.5 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-white/60 rounded-full" :style="{ width: pctTotal + '%' }"></div>
                </div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs opacity-75">de la red provincial</span>
                    <span class="bg-white/25 rounded-full px-2 py-0.5 text-xs font-bold tabular-nums">
                        {{ pctTotal.toFixed(1) }}%
                    </span>
                </div>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useMapaStore } from '@/stores/mapa.js';

const mapaStore = useMapaStore();

const tabActivo = ref('canton');
const cantonFiltroParroquia = ref('');
const parroquiasData = ref([]);   // se carga al cambiar al tab de parroquias

const tabs = [
    { key: 'canton', label: 'Cantones' },
    { key: 'parroquia', label: 'Parroquias' },
];

// ── Datos ────────────────────────────────────────────────────────
const cantonesOrdenados = computed(() =>
    [...mapaStore.statsCanton].sort((a, b) => b.km_total - a.km_total)
);

const parroquiasFiltradas = computed(() => {
    const base = parroquiasData.value;
    if (!cantonFiltroParroquia.value) return [...base].sort((a, b) => b.km_vias - a.km_vias);
    return base
        .filter(p => p.canton?.toUpperCase() === cantonFiltroParroquia.value?.toUpperCase())
        .sort((a, b) => b.km_vias - a.km_vias);
});

const pctTotal = computed(() => {
    const kmNet = mapaStore.totalKmRed || 342;
    const km = mapaStore.filtroTerritorial?.km_vias ?? 0;
    return Math.min(100, (km / kmNet) * 100);
});

// Cargar parroquias la primera vez que se activa ese tab
import { watch } from 'vue';
watch(tabActivo, async (tab) => {
    if (tab === 'parroquia' && !parroquiasData.value.length) {
        try {
            const res = await window.axios.get('/api/portal/territorio/parroquias');
            parroquiasData.value = (res.data.features ?? []).map(f => f.properties);
        } catch (_) { /* non-critical */ }
    }
}, { immediate: false });

// ── Acciones ─────────────────────────────────────────────────────
function seleccionar(tipo, item) {
    const nombre = tipo === 'canton' ? item.canton : item.parroquia;
    const km_vias = tipo === 'canton' ? item.km_total : item.km_vias;
    const total = tipo === 'canton' ? item.total_vias : item.total_vias;
    mapaStore.setFiltroTerritorial({ tipo, nombre, km_vias, total_vias: total, canton: item.canton });
}

function esFiltroActivo(tipo, nombre) {
    return mapaStore.filtroTerritorial?.tipo === tipo &&
        mapaStore.filtroTerritorial?.nombre === nombre;
}

function fmt(km) {
    if (!km && km !== 0) return '0.0';
    return Number(km).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}
</script>

<style scoped>
.territorial-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 0.625rem;
    border-radius: 0.625rem;
    border: 1px solid transparent;
    color: #334155;
    transition: all 0.15s;
    cursor: pointer;
}

.territorial-btn:not(.territorial-btn-active):hover {
    border-color: #e2e8f0;
}

.expand-enter-active,
.expand-leave-active {
    transition: all 0.25s ease;
    overflow: hidden;
}

.expand-enter-from,
.expand-leave-to {
    opacity: 0;
    max-height: 0;
    margin-top: 0;
}

.expand-enter-to,
.expand-leave-from {
    opacity: 1;
    max-height: 200px;
}
</style>
