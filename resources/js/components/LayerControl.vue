<template>
    <div class="flex flex-col gap-4">

        <!-- ── Encabezado capas ───────────────────────── -->
        <div>
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-2">Capas</h3>
            <div class="flex flex-col gap-1.5">

                <button v-for="capa in capasConfig" :key="capa.key" @click="emit('toggle', capa.key)"
                    class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg hover:bg-slate-100 transition-colors text-left w-full">
                    <!-- swatch -->
                    <span class="w-3.5 h-3.5 rounded-sm shrink-0 ring-1 ring-inset ring-black/10"
                        :style="{ backgroundColor: capa.color, opacity: capas[capa.key]?.visible ? 1 : 0.3 }"></span>

                    <!-- label -->
                    <span class="flex-1 text-sm leading-tight"
                        :class="capas[capa.key]?.visible ? 'text-slate-800' : 'text-slate-400'">
                        {{ capa.label }}
                    </span>

                    <!-- estado: ok / loading / error -->
                    <span v-if="!capas[capa.key]?.loaded && !capas[capa.key]?.error" class="text-slate-300">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                        </svg>
                    </span>
                    <span v-else-if="capas[capa.key]?.error" title="Error al cargar" class="text-red-400">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span v-else class="text-green-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2.5">
                            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>

                    <!-- toggle icon -->
                    <span class="text-slate-300 ml-1">
                        <svg v-if="capas[capa.key]?.visible" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path
                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </button>

            </div>
        </div>

        <!-- ── Leyenda de jurisdicción ────────────────── -->
        <div class="border-t border-slate-100 pt-4">
            <h3 class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-2">Jurisdicción</h3>
            <div class="flex flex-col gap-1.5 text-xs text-slate-600">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-1 rounded-full" style="background:#22C55E"></span>
                    HGPT — Red Provincial
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-6 h-1 rounded-full" style="background:#3B82F6"></span>
                    Municipio de Ambato
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-5 h-4 rounded border-2" style="background:#7C3AED20;border-color:#7C3AED"></span>
                    Cantones
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-5 h-4 rounded border-2" style="background:#DB277720;border-color:#DB2777"></span>
                    Parroquias
                </div>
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
            </div>
        </div>

    </div>
</template>

<script setup>
const props = defineProps({
    capas: { type: Object, required: true },
});
const emit = defineEmits(['toggle']);

const capasConfig = [
    { key: 'limite', label: 'Límite Provincial', color: '#1a5c34' },
    { key: 'rurales', label: 'Vías Rurales (HGPT)', color: '#22C55E' },
    { key: 'urbanas', label: 'Vías Urbanas (Ambato)', color: '#3B82F6' },
    { key: 'cantones', label: 'Cantones (km de red)', color: '#7C3AED' },
    { key: 'parroquias', label: 'Parroquias (km de red)', color: '#DB2777' },
    { key: 'reportes', label: 'Reportes Ciudadanos', color: '#EF4444' },
];
</script>
