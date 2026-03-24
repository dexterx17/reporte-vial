<template>
  <div class="grid grid-cols-2 gap-2.5">
    <div
      v-for="stat in statsConfig"
      :key="stat.key"
      class="bg-white/90 backdrop-blur rounded-xl p-3 shadow-sm ring-1 ring-black/5"
    >
      <p class="text-xs text-slate-500 leading-tight">{{ stat.label }}</p>
      <p class="text-2xl font-bold mt-0.5" :class="stat.color">
        <span v-if="cargando" class="inline-block w-8 h-6 bg-slate-200 animate-pulse rounded"></span>
        <span v-else>{{ formatNum(getValue(stat.key)) }}</span>
      </p>
    </div>
  </div>
</template>

<script setup>
const props = defineProps({
    stats:    { type: Object, default: null },
    cargando: { type: Boolean, default: false },
});

const statsConfig = [
    { key: 'total',        label: 'Total reportes',   color: 'text-slate-800' },
    { key: 'ultima_semana', label: 'Esta semana',      color: 'text-blue-600'  },
    { key: 'pendiente',    label: 'Pendientes',        color: 'text-orange-500'},
    { key: 'resuelto',     label: 'Resueltos',         color: 'text-green-600' },
];

function getValue(key) {
    if (!props.stats) return null;
    if (key === 'pendiente')  return props.stats.por_estado?.pendiente  ?? 0;
    if (key === 'resuelto')   return props.stats.por_estado?.resuelto   ?? 0;
    return props.stats[key] ?? 0;
}

function formatNum(n) {
    if (n === null || n === undefined) return '—';
    return Number(n).toLocaleString('es-EC');
}
</script>
