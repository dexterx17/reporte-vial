<template>
    <div class="h-full overflow-y-auto bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 py-6 space-y-8">

            <!-- ── Encabezado ─────────────────────────────────────────── -->
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-800">Resumen Ejecutivo</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Red Vial Provincial — Tungurahua {{ new
                        Date().getFullYear() }}</p>
                </div>
                <button @click="store.cargarDashboard()" :disabled="store.cargando"
                    class="flex items-center gap-1.5 text-xs text-slate-400 hover:text-slate-700 disabled:opacity-40 transition-colors">
                    <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': store.cargando }" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Actualizar
                </button>
            </div>

            <!-- ── Skeleton global ────────────────────────────────────── -->
            <div v-if="store.cargando && !store.datos" class="space-y-8 animate-pulse">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div v-for="i in 4" :key="i" class="h-24 bg-slate-200 rounded-2xl"></div>
                </div>
                <div class="h-64 bg-slate-200 rounded-2xl"></div>
                <div class="h-64 bg-slate-200 rounded-2xl"></div>
            </div>

            <!-- ── Error ──────────────────────────────────────────────── -->
            <div v-else-if="store.error && !store.datos"
                class="flex flex-col items-center justify-center py-20 text-center gap-3">
                <span class="text-4xl">⚠️</span>
                <p class="text-slate-500 text-sm">{{ store.error }}</p>
                <button @click="store.cargarDashboard()"
                    class="text-xs px-4 py-1.5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 transition-colors">
                    Reintentar
                </button>
            </div>

            <template v-else-if="store.datos">

                <!-- ═══════════════════════════════════════════════════════
                     KPIs GLOBALES
                ═══════════════════════════════════════════════════════ -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl p-4 shadow-sm ring-1 ring-black/5">
                        <p class="text-xs text-slate-500 font-medium mb-1">Total red provincial</p>
                        <p class="text-3xl font-bold text-slate-900 tabular-nums leading-none">
                            {{ fmtKm(rv.general.total_km) }}
                        </p>
                        <p class="text-xs text-slate-400 mt-1">km de vías rurales</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 shadow-sm ring-1 ring-black/5">
                        <p class="text-xs text-slate-500 font-medium mb-1">Segmentos en red</p>
                        <p class="text-3xl font-bold text-slate-900 tabular-nums leading-none">
                            {{ fmtN(rv.general.total_segmentos) }}
                        </p>
                        <p class="text-xs text-slate-400 mt-1">tramos catastra dos</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 shadow-sm ring-1 ring-black/5">
                        <p class="text-xs text-slate-500 font-medium mb-1">Reportes ciudadanos</p>
                        <p class="text-3xl font-bold text-slate-900 tabular-nums leading-none">
                            {{ fmtN(rp.global.total) }}
                        </p>
                        <p class="text-xs text-slate-400 mt-1">total registrados</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 shadow-sm ring-1 ring-black/5">
                        <p class="text-xs text-slate-500 font-medium mb-1">Reportes esta semana</p>
                        <p class="text-3xl font-bold text-blue-600 tabular-nums leading-none">
                            {{ fmtN(rp.global.esta_semana) }}
                        </p>
                        <p class="text-xs text-slate-400 mt-1">últimos 7 días</p>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════
                     RED VIAL PROVINCIAL
                ═══════════════════════════════════════════════════════ -->
                <section class="bg-white rounded-2xl shadow-sm ring-1 ring-black/5 overflow-hidden">

                    <!-- Header + Tabs -->
                    <div class="flex items-center justify-between gap-4 px-6 pt-5 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Estado de Red Vial Provincial</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Red rural administrada por el HGPT</p>
                        </div>
                        <div class="flex gap-1 bg-slate-100 rounded-lg p-0.5 shrink-0">
                            <button v-for="tab in tabsRed" :key="tab.key" @click="tabRed = tab.key"
                                class="text-xs px-3 py-1.5 rounded-md font-medium transition-colors" :class="tabRed === tab.key
                                    ? 'bg-white text-slate-900 shadow-sm'
                                    : 'text-slate-500 hover:text-slate-700'">
                                {{ tab.label }}
                            </button>
                        </div>
                    </div>

                    <!-- Tab: General -->
                    <div v-if="tabRed === 'general'" class="px-6 py-5">
                        <div class="space-y-2.5">
                            <!-- Totales row -->
                            <div class="flex items-center gap-3 pb-3 mb-1 border-b border-slate-100">
                                <span class="text-sm font-semibold text-slate-700 flex-1">Todas las vías</span>
                                <span class="text-sm font-bold text-slate-900 tabular-nums">
                                    {{ fmtKm(rv.general.total_km) }} km
                                </span>
                                <span class="text-xs text-slate-400 tabular-nums w-20 text-right">
                                    {{ fmtN(rv.general.total_segmentos) }} seg.
                                </span>
                            </div>
                            <!-- Por estado -->
                            <div v-for="est in rv.general.estados" :key="est.estado" class="flex items-center gap-3">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                    :style="{ backgroundColor: colorEstado(est.estado) }"></span>
                                <span class="text-sm text-slate-700 flex-1 min-w-0 truncate">{{ est.estado }}</span>
                                <!-- Barra proporcional -->
                                <div
                                    class="w-28 h-2 bg-slate-100 rounded-full overflow-hidden hidden sm:block shrink-0">
                                    <div class="h-full rounded-full"
                                        :style="{ width: pct(est.km_total, rv.general.total_km) + '%', backgroundColor: colorEstado(est.estado) }">
                                    </div>
                                </div>
                                <span
                                    class="text-xs font-semibold tabular-nums w-12 text-right shrink-0 hidden sm:block"
                                    :style="{ color: colorEstado(est.estado) }">
                                    {{ pct(est.km_total, rv.general.total_km).toFixed(1) }}%
                                </span>
                                <span
                                    class="text-sm font-semibold text-slate-800 tabular-nums w-24 text-right shrink-0">
                                    {{ fmtKm(est.km_total) }} km
                                </span>
                                <span class="text-xs text-slate-400 tabular-nums w-20 text-right shrink-0">
                                    {{ fmtN(est.total_vias) }} seg.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Por Cantón -->
                    <div v-else-if="tabRed === 'canton'" class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                    <th class="text-left px-6 py-3 font-medium">Cantón</th>
                                    <th class="text-right px-4 py-3 font-medium">km totales</th>
                                    <th class="text-right px-4 py-3 font-medium">Segmentos</th>
                                    <th class="px-4 py-3 font-medium text-left hidden lg:table-cell">Estado</th>
                                    <th class="text-right px-4 py-3 font-medium hidden lg:table-cell">% red</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="c in rv.cantonesList" :key="c.canton"
                                    class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-3 font-medium text-slate-800">{{ c.canton }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-700 font-semibold">
                                        {{ fmtKm(c.km_total) }}
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-500">
                                        {{ fmtN(c.total_vias) }}
                                    </td>
                                    <td class="px-4 py-3 hidden lg:table-cell">
                                        <div class="flex gap-1 items-center h-3">
                                            <template v-for="est in c.por_estado" :key="est.estado">
                                                <div class="h-3 rounded-sm min-w-[3px]"
                                                    :title="`${est.estado}: ${fmtKm(est.km_total)} km`" :style="{
                                                        width: pct(est.km_total, c.km_total) + '%',
                                                        backgroundColor: colorEstado(est.estado),
                                                        maxWidth: '200px',
                                                    }">
                                                </div>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums hidden lg:table-cell">
                                        <span class="text-xs font-semibold text-slate-500">
                                            {{ pct(c.km_total, rv.general.total_km).toFixed(1) }}%
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Tab: Por Parroquia -->
                    <div v-else-if="tabRed === 'parroquia'" class="overflow-x-auto">
                        <!-- Buscador -->
                        <div class="px-6 pt-4 pb-2">
                            <input v-model="buscarParroquia" type="text" placeholder="Buscar parroquia o cantón…"
                                class="w-full max-w-xs text-xs border border-slate-200 rounded-lg px-3 py-1.5 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-green-500/30" />
                        </div>
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                    <th class="text-left px-6 py-3 font-medium">Parroquia</th>
                                    <th class="text-left px-4 py-3 font-medium hidden md:table-cell">Cantón</th>
                                    <th class="text-right px-4 py-3 font-medium">km totales</th>
                                    <th class="text-right px-4 py-3 font-medium">Segmentos</th>
                                    <th class="px-4 py-3 font-medium text-left hidden lg:table-cell">Estado</th>
                                    <th class="text-right px-4 py-3 font-medium hidden lg:table-cell">% red</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="p in parroquiasFiltradas" :key="p.canton + p.parroquia"
                                    class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-2.5 font-medium text-slate-800">{{ p.parroquia }}</td>
                                    <td class="px-4 py-2.5 text-slate-500 hidden md:table-cell text-xs">{{ p.canton }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-700 font-semibold">
                                        {{ fmtKm(p.km_total) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-500">
                                        {{ fmtN(p.total_vias) }}
                                    </td>
                                    <td class="px-4 py-2.5 hidden lg:table-cell">
                                        <div class="flex gap-1 items-center h-3">
                                            <template v-for="est in p.por_estado" :key="est.estado">
                                                <div class="h-3 rounded-sm min-w-[3px]"
                                                    :title="`${est.estado}: ${fmtKm(est.km_total)} km`" :style="{
                                                        width: pct(est.km_total, p.km_total) + '%',
                                                        backgroundColor: colorEstado(est.estado),
                                                        maxWidth: '200px',
                                                    }">
                                                </div>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums hidden lg:table-cell">
                                        <span class="text-xs font-semibold text-slate-500">
                                            {{ pct(p.km_total, rv.general.total_km).toFixed(1) }}%
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!parroquiasFiltradas.length" class="text-center text-sm text-slate-400 py-8">
                            Sin resultados para "{{ buscarParroquia }}"
                        </p>
                    </div>

                </section>

                <!-- ═══════════════════════════════════════════════════════
                     INTERVENCIÓN VIAL 2026
                ═══════════════════════════════════════════════════════ -->
                <section v-if="iv" class="bg-white rounded-2xl shadow-sm ring-1 ring-black/5 overflow-hidden">

                    <!-- Header -->
                    <div class="flex items-center gap-3 px-6 pt-5 pb-3 border-b border-slate-100">
                        <span class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0"
                            style="background:repeating-linear-gradient(90deg,#FDE047 0,#FDE047 6px,#78350F 6px,#78350F 9px)">
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Intervención 2026</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Proyectos de pavimentación — Red Provincial HGPT
                            </p>
                        </div>
                        <div class="ml-auto flex gap-6 text-center shrink-0">
                            <div>
                                <p class="text-2xl font-bold text-amber-600 tabular-nums leading-none">{{
                                    fmtN(iv.resumen.total_proyectos) }}</p>
                                <p class="text-xs text-slate-400 mt-1">proyectos</p>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-amber-600 tabular-nums leading-none">{{
                                    fmtKm(iv.resumen.km_intervencion) }}</p>
                                <p class="text-xs text-slate-400 mt-1">km a pavimentar</p>
                            </div>
                            <div>
                                <p class="text-2xl font-bold text-slate-600 tabular-nums leading-none">{{
                                    fmtKm(iv.resumen.km_tramo) }}
                                </p>
                                <p class="text-xs text-slate-400 mt-1">km de tramo</p>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de proyectos -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                    <th class="text-left px-6 py-3 font-medium">#</th>
                                    <th class="text-left px-2 py-3 font-medium">Corredor vial</th>
                                    <th class="text-right px-4 py-3 font-medium">Tramo</th>
                                    <th class="text-right px-4 py-3 font-medium">A pavimentar</th>
                                    <th class="text-center px-4 py-3 font-medium hidden md:table-cell">En mapa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="(p, i) in iv.proyectos" :key="p.id"
                                    class="hover:bg-amber-50/40 transition-colors">
                                    <td class="px-6 py-3 text-slate-400 tabular-nums text-xs">{{ i + 1 }}</td>
                                    <td class="px-2 py-3 font-medium text-slate-800 text-xs leading-snug max-w-xs">{{
                                        p.nombre }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-500 text-xs">{{
                                        fmtKm(p.km_tramo) }} km</td>
                                    <td class="px-4 py-3 text-right tabular-nums font-semibold text-amber-600 text-xs">
                                        {{
                                        fmtKm(p.km_intervencion) }} km</td>
                                    <td class="px-4 py-3 text-center hidden md:table-cell">
                                        <span v-if="p.tiene_match"
                                            class="inline-block w-2.5 h-2.5 rounded-full bg-green-500"
                                            title="Visible en el mapa"></span>
                                        <span v-else class="inline-block w-2.5 h-2.5 rounded-full bg-slate-300"
                                            title="Sin match en capa vial"></span>
                                    </td>
                                </tr>
                                <!-- Fila total -->
                                <tr class="bg-amber-50 font-semibold">
                                    <td class="px-6 py-3 text-xs text-slate-500" colspan="2">TOTAL</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-slate-600 text-xs">{{
                                        fmtKm(iv.resumen.km_tramo)
                                        }} km</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-amber-700 text-xs">{{
                                        fmtKm(iv.resumen.km_intervencion) }} km</td>
                                    <td class="hidden md:table-cell"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </section>

                <!-- ═══════════════════════════════════════════════════════
                     REPORTES CIUDADANOS
                ═══════════════════════════════════════════════════════ -->
                <section class="space-y-5">
                    <h2 class="text-sm font-semibold text-slate-800">Reportes Ciudadanos</h2>

                    <!-- KPIs de estado -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-orange-50 border border-orange-100 rounded-2xl p-4">
                            <p class="text-xs text-orange-600 font-medium mb-1">Pendientes</p>
                            <p class="text-3xl font-bold text-orange-700 tabular-nums leading-none">
                                {{ fmtN(rp.global.por_estado.pendiente) }}
                            </p>
                            <p class="text-xs text-orange-500 mt-1">
                                {{ pct(rp.global.por_estado.pendiente, rp.global.total).toFixed(1) }}% del total
                            </p>
                        </div>
                        <div class="bg-yellow-50 border border-yellow-100 rounded-2xl p-4">
                            <p class="text-xs text-yellow-700 font-medium mb-1">En proceso</p>
                            <p class="text-3xl font-bold text-yellow-700 tabular-nums leading-none">
                                {{ fmtN(rp.global.por_estado.en_proceso) }}
                            </p>
                            <p class="text-xs text-yellow-600 mt-1">
                                {{ pct(rp.global.por_estado.en_proceso, rp.global.total).toFixed(1) }}% del total
                            </p>
                        </div>
                        <div class="bg-green-50 border border-green-100 rounded-2xl p-4">
                            <p class="text-xs text-green-700 font-medium mb-1">Resueltos</p>
                            <p class="text-3xl font-bold text-green-700 tabular-nums leading-none">
                                {{ fmtN(rp.global.por_estado.resuelto) }}
                            </p>
                            <p class="text-xs text-green-600 mt-1">
                                {{ pct(rp.global.por_estado.resuelto, rp.global.total).toFixed(1) }}% del total
                            </p>
                        </div>
                        <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4">
                            <p class="text-xs text-blue-600 font-medium mb-1">Esta semana</p>
                            <p class="text-3xl font-bold text-blue-700 tabular-nums leading-none">
                                {{ fmtN(rp.global.esta_semana) }}
                            </p>
                            <p class="text-xs text-blue-500 mt-1">últimos 7 días</p>
                        </div>
                    </div>

                    <!-- Dos columnas: por tipo + por cantón -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                        <!-- Por tipo de incidente -->
                        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-black/5 p-5">
                            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-4">
                                Por tipo de incidente
                            </h3>
                            <div v-if="!rp.global.por_tipo.length" class="text-xs text-slate-400 italic">Sin datos.
                            </div>
                            <div v-else class="space-y-3">
                                <div v-for="tipo in rp.global.por_tipo" :key="tipo.sigla"
                                    class="flex items-center gap-3">
                                    <span class="text-xs font-mono text-slate-400 w-8 shrink-0 text-right">
                                        {{ tipo.sigla }}
                                    </span>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="text-slate-700 truncate">{{ tipo.nombre }}</span>
                                            <span class="text-slate-500 shrink-0 ml-2 font-semibold tabular-nums">
                                                {{ fmtN(tipo.total) }}
                                            </span>
                                        </div>
                                        <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all"
                                                :style="{ width: pct(tipo.total, rp.global.total) + '%', backgroundColor: 'var(--color-hgpt-800)', opacity: 0.7 }">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Por cantón -->
                        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-black/5 overflow-hidden">
                            <div class="px-5 pt-5 pb-2">
                                <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400">
                                    Por cantón
                                </h3>
                            </div>
                            <div v-if="!rp.porCanton.length" class="px-5 pb-4 text-xs text-slate-400 italic">Sin datos.
                            </div>
                            <table v-else class="w-full text-xs">
                                <thead>
                                    <tr class="text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                        <th class="text-left px-5 py-2 font-medium">Cantón</th>
                                        <th class="text-right px-3 py-2 font-medium">Total</th>
                                        <th class="text-right px-3 py-2 font-medium text-orange-400">Pend.</th>
                                        <th class="text-right px-3 py-2 font-medium text-yellow-500">En proc.</th>
                                        <th class="text-right px-4 py-2 font-medium text-green-600">Resuelto</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <tr v-for="c in rp.porCanton" :key="c.canton"
                                        class="hover:bg-slate-50 transition-colors">
                                        <td class="px-5 py-2 font-medium text-slate-700">{{ c.canton }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums font-semibold text-slate-800">
                                            {{ fmtN(c.total) }}
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums text-orange-600">
                                            {{ fmtN(c.pendiente) }}
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums text-yellow-600">
                                            {{ fmtN(c.en_proceso) }}
                                        </td>
                                        <td class="px-4 py-2 text-right tabular-nums text-green-600">
                                            {{ fmtN(c.resuelto) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </section>

            </template>

        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useDashboardStore } from '@/stores/dashboard.js';

const store = useDashboardStore();

onMounted(() => {
    if (!store.datos) store.cargarDashboard();
});

// ── Atajos a los datos ───────────────────────────────────────────────
const rv = computed(() => store.datos?.redVial);
const rp = computed(() => store.datos?.reportes);
const iv = computed(() => store.datos?.intervenciones);

// ── Tabs red vial ────────────────────────────────────────────────────
const tabRed = ref('general');
const tabsRed = [
    { key: 'general', label: 'General' },
    { key: 'canton', label: 'Por Cantón' },
    { key: 'parroquia', label: 'Por Parroquia' },
];

// ── Búsqueda parroquias ──────────────────────────────────────────────
const buscarParroquia = ref('');
const parroquiasFiltradas = computed(() => {
    const lista = rv.value?.parroquiasList ?? [];
    const q = buscarParroquia.value.trim().toLowerCase();
    if (!q) return lista;
    return lista.filter(p =>
        p.parroquia.toLowerCase().includes(q) || p.canton.toLowerCase().includes(q)
    );
});

// ── Colores de estado ────────────────────────────────────────────────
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

// ── Formatters ───────────────────────────────────────────────────────
function fmtKm(km) {
    if (km === null || km === undefined) return '—';
    return Number(km).toLocaleString('es-EC', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
}
function fmtN(n) {
    if (n === null || n === undefined) return '—';
    return Number(n).toLocaleString('es-EC');
}
function pct(valor, total) {
    if (!total || !valor) return 0;
    return Math.min(100, (valor / total) * 100);
}
</script>
