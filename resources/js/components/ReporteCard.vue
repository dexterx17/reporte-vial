<template>
    <article @click="emit('click', reporte)" class="group bg-white rounded-xl shadow-sm ring-1 ring-black/5 p-4 cursor-pointer
           hover:shadow-md hover:ring-hgpt-600/30 transition-all duration-150"
        :class="{ 'ring-hgpt-600/50 shadow-md bg-green-50/40': activo }">
        <!-- ── Fila superior ─────────────────────── -->
        <div class="flex items-start gap-3">

            <!-- Foto thumbnail -->
            <div class="shrink-0 w-16 h-16 rounded-lg overflow-hidden bg-slate-100">
                <img v-if="reporte.foto_url" :src="reporte.foto_url" :alt="reporte.tipo"
                    class="w-full h-full object-cover" loading="lazy" />
                <div v-else class="w-full h-full flex items-center justify-center text-3xl select-none">
                    {{ tipoEmoji(reporte.tipo_sigla) }}
                </div>
            </div>

            <div class="flex-1 min-w-0">
                <!-- Tipo + estado -->
                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                    <span class="text-xs font-medium px-1.5 py-0.5 rounded-md" :class="tipoBadgeClass">
                        {{ reporte.tipo ?? 'Incidente' }}
                    </span>
                    <span class="text-xs px-1.5 py-0.5 rounded-md font-medium" :class="estadoBadgeClass">
                        {{ estadoLabel }}
                    </span>
                </div>

                <!-- Código + fecha -->
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-mono text-slate-500">{{ reporte.codigo }}</span>
                    <span class="text-xs text-slate-400 shrink-0">{{ fechaRelativa }}</span>
                </div>
            </div>
        </div>

        <!-- ── Descripción ───────────────────────── -->
        <p class="text-sm text-slate-700 mt-2.5 line-clamp-2 leading-snug">
            {{ reporte.descripcion ?? 'Sin descripción' }}
        </p>

        <!-- ── Vía + jurisdicción ────────────────── -->
        <div class="flex items-center gap-2 mt-2.5 text-xs text-slate-500">
            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="2">
                <path
                    d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 13l4.553 2.276A1 1 0 0021 21.382V10.618a1 1 0 00-.553-.894L15 7m0 13V7m0 0L9 4"
                    stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="truncate">{{ reporte.via_nombre ?? 'Vía no determinada' }}</span>
            <span class="shrink-0 text-xs px-1.5 py-0.5 rounded-full font-medium"
                :class="reporte.jurisdiccion === 'HGPT' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700'">
                {{ reporte.jurisdiccion ?? '—' }}
            </span>
        </div>
    </article>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    reporte: { type: Object, required: true },
    activo: { type: Boolean, default: false },
});
const emit = defineEmits(['click']);

// ── Estado ──────────────────────────────────
const estadoMap = {
    pendiente: { label: 'Pendiente', cls: 'bg-orange-100 text-orange-700' },
    en_proceso: { label: 'En proceso', cls: 'bg-yellow-100 text-yellow-700' },
    resuelto: { label: 'Resuelto', cls: 'bg-green-100 text-green-700' },
};
const estadoLabel = computed(() => estadoMap[props.reporte.estado]?.label ?? props.reporte.estado);
const estadoBadgeClass = computed(() => estadoMap[props.reporte.estado]?.cls ?? 'bg-slate-100 text-slate-600');
const tipoBadgeClass = computed(() =>
    props.reporte.jurisdiccion === 'HGPT'
        ? 'bg-amber-50 text-amber-800'
        : 'bg-blue-50 text-blue-800'
);

// ── Fecha relativa ───────────────────────────
const fechaRelativa = computed(() => {
    if (!props.reporte.fecha_reporte) return '';
    const diff = Date.now() - new Date(props.reporte.fecha_reporte).getTime();
    const min = Math.floor(diff / 60000);
    if (min < 60) return `hace ${min}m`;
    const hrs = Math.floor(min / 60);
    if (hrs < 24) return `hace ${hrs}h`;
    const dias = Math.floor(hrs / 24);
    if (dias < 30) return `hace ${dias}d`;
    return new Date(props.reporte.fecha_reporte).toLocaleDateString('es-EC', { day: '2-digit', month: 'short' });
});

// ── Emoji por tipo ───────────────────────────
function tipoEmoji(sigla) {
    const map = { DZ: '⛰️', HU: '🌊', DM: '🚧', ACC: '🚗', PUE: '🌉', VEG: '🌿', CLV: '🔩' };
    return map[sigla] ?? '⚠️';
}
</script>
