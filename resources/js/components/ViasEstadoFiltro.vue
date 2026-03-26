<template>
    <div>
        <!-- ── Título + km total ─────────────────────────────────── -->
        <div class="flex items-end justify-between mb-1">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400">
                Estado de Vías Rurales
            </h3>
            <span v-if="mapaStore.totalKmFiltrado" class="text-xs text-slate-400 font-mono">{{ fmt(mapaStore.totalKmFiltrado) }}
                km red</span>
        </div>
        <!-- Sub-título contextual cuando hay un cantón seleccionado -->
        <p v-if="mapaStore.filtroTerritorial?.tipo === 'canton'" class="text-xs text-violet-500 font-medium mb-3">
            en {{ mapaStore.filtroTerritorial.nombre }}
        </p>
        <div v-else class="mb-3"></div>

        <!-- ── Cargando ──────────────────────────────────────────── -->
        <div v-if="mapaStore.cargandoEstados" class="space-y-2">
            <div v-for="i in 3" :key="i" class="h-10 bg-slate-100 rounded-lg animate-pulse"></div>
        </div>

        <!-- ── Sin datos ──────────────────────────────────────────── -->
        <div v-else-if="!mapaStore.estadosRuralesFiltrados.length" class="text-xs text-slate-400 italic">
            Sin datos de estado disponibles.
        </div>

        <!-- ── Botones de estado ─────────────────────────────────── -->
        <div v-else class="space-y-1.5">

            <!-- Todos -->
            <button @click="mapaStore.setFiltroEstado('')" class="estado-btn w-full"
                :class="mapaStore.filtroEstadoRural === '' ? 'estado-btn-active' : 'hover:bg-slate-50'"
                :style="mapaStore.filtroEstadoRural === '' ? { backgroundColor: '#1a5c34', color: 'white' } : {}">
                <span class="flex items-center gap-2 flex-1 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                        :style="{ backgroundColor: mapaStore.filtroEstadoRural === '' ? 'rgba(255,255,255,0.65)' : '#94A3B8' }"></span>
                    <span class="text-sm font-medium truncate">Todas las vías</span>
                </span>
                <span class="flex items-center gap-2 shrink-0 text-right">
                    <span class="text-xs" :style="{ opacity: mapaStore.filtroEstadoRural === '' ? '0.85' : '0.6' }">{{
                        fmt(mapaStore.totalKmFiltrado) }} km</span>
                </span>
            </button>

            <!-- Por estado -->
            <button v-for="est in mapaStore.estadosRuralesFiltrados" :key="est.estado"
                @click="mapaStore.setFiltroEstado(est.estado)" class="estado-btn w-full" :class="mapaStore.filtroEstadoRural === est.estado
                    ? `estado-btn-active text-white`
                    : 'hover:bg-slate-50'" :style="mapaStore.filtroEstadoRural === est.estado
                        ? { backgroundColor: colorEstado(est.estado) }
                        : {}">
                <span class="flex items-center gap-2 flex-1 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                        :style="{ backgroundColor: colorEstado(est.estado) }"></span>
                    <span class="text-sm font-medium truncate">{{ est.estado }}</span>
                    <span class="text-xs opacity-60 shrink-0">{{ est.total_vias }} vías</span>
                </span>

                <!-- Barra + km -->
                <span class="flex items-center gap-2 shrink-0">
                    <span class="text-xs font-mono opacity-80">{{ fmt(est.km_total) }} km</span>
                    <!-- Barra proporcional -->
                    <span class="w-12 h-1.5 bg-black/10 rounded-full overflow-hidden hidden sm:block">
                        <span class="block h-full rounded-full" :style="{
                            width: pct(est.km_total) + '%',
                            backgroundColor: mapaStore.filtroEstadoRural === est.estado ? 'white' : colorEstado(est.estado),
                        }"></span>
                    </span>
                </span>
            </button>
        </div>

        <!-- ── Panel destacado cuando hay filtro activo ──────────── -->
        <Transition name="expand">
            <div v-if="mapaStore.filtroEstadoRural" class="mt-3 rounded-xl p-3 text-white"
                :style="{ backgroundColor: colorEstado(mapaStore.filtroEstadoRural) }">
                <p class="text-xs font-semibold uppercase tracking-widest opacity-80 mb-1">
                    {{ mapaStore.filtroEstadoRural }}
                </p>
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-2xl font-bold leading-none">{{ fmt(mapaStore.kmEstadoFiltrado) }}</p>
                        <p class="text-xs opacity-80 mt-0.5">km de red vial</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-semibold leading-none">{{ viasEstadoFiltrado.toLocaleString('es-EC') }}</p>
                        <p class="text-xs opacity-80 mt-0.5">segmentos</p>
                    </div>
                </div>
                <div class="mt-2 h-1.5 bg-white/20 rounded-full overflow-hidden">
                    <div class="h-full bg-white/60 rounded-full"
                        :style="{ width: pct(mapaStore.kmEstadoFiltrado) + '%' }"></div>
                </div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs opacity-75">{{ pctContexto }}</span>
                    <span class="bg-white/25 rounded-full px-2 py-0.5 text-xs font-bold tabular-nums">
                        {{ pct(mapaStore.kmEstadoFiltrado).toFixed(1) }}%
                    </span>
                </div>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useMapaStore } from '@/stores/mapa.js';

const mapaStore = useMapaStore();

// Segmentos del estado activo dentro del contexto territorial actual
const viasEstadoFiltrado = computed(() => {
    if (!mapaStore.filtroEstadoRural) return 0;
    return mapaStore.estadosRuralesFiltrados.find(
        e => e.estado === mapaStore.filtroEstadoRural
    )?.total_vias ?? 0;
});

// Etiqueta contextual para el denominador del porcentaje
const pctContexto = computed(() =>
    mapaStore.filtroTerritorial?.tipo === 'canton'
        ? `del cantón ${mapaStore.filtroTerritorial.nombre}`
        : 'de la red provincial'
);

// ── Colores de estado ─────────────────────────────────────────────
const COLORES = {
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
    return COLORES[estado?.toUpperCase()] ?? '#6B7280';
}

// ── Helpers ───────────────────────────────────────────────────────
function fmt(km) {
    if (!km && km !== 0) return '—';
    return Number(km).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}

function pct(km) {
    if (!mapaStore.totalKmFiltrado || !km) return 0;
    return Math.min(100, (km / mapaStore.totalKmFiltrado) * 100);
}
</script>

<style scoped>
.estado-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.5rem 0.625rem;
    border-radius: 0.625rem;
    border: 1px solid transparent;
    color: #334155;
    transition: background 0.15s, color 0.15s, border-color 0.15s;
    cursor: pointer;
    text-align: left;
}

.estado-btn:not(.estado-btn-active):hover {
    border-color: #e2e8f0;
}

.estado-btn-active {
    border-color: transparent;
    color: white;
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
