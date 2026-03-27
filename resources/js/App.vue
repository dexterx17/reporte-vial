<template>
    <div class="flex flex-col h-screen overflow-hidden">
        <!-- ── Barra de navegación ────────────────────────────────────── -->
        <header class="flex-none bg-hgpt-800 text-white shadow-md z-20">
            <div class="flex items-center justify-between px-4 h-14">

                <!-- Logo + título -->
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 17l3-10 6 4 6-4 3 10" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M3 17h18" stroke-linecap="round" />
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <p class="text-xs text-green-200 font-medium tracking-wide uppercase hidden sm:block">HGPT</p>
                        <p class="text-sm sm:text-base font-semibold">Portal Vial Tungurahua</p>
                    </div>
                </div>

                <!-- Navegación -->
                <nav class="flex items-center gap-1">
                    <RouterLink to="/" class="nav-link" :class="{ 'nav-link-active': $route.path === '/' }">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path
                                d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 13l4.553 2.276A1 1 0 0021 21.382V10.618a1 1 0 00-.553-.894L15 7m0 13V7m0 0L9 4"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="hidden sm:inline">Mapa Vial</span>
                    </RouterLink>

                    <RouterLink to="/reportes" class="nav-link"
                        :class="{ 'nav-link-active': $route.path === '/reportes' }">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="hidden sm:inline">Reportes</span>
                    </RouterLink>

                    <RouterLink to="/dashboard" class="nav-link"
                        :class="{ 'nav-link-active': $route.path === '/dashboard' }">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="hidden sm:inline">Resumen</span>
                    </RouterLink>
                </nav>

            </div>
        </header>

        <!-- ── Contenido principal ───────────────────────────────────── -->
        <main class="flex-1 overflow-hidden">
            <RouterView />
        </main>
    </div>
</template>

<script setup>
import { RouterLink, RouterView } from 'vue-router';
</script>

<style>
:root {
    --color-hgpt-800: #1a5c34;
    --color-hgpt-700: #21713f;
    --color-hgpt-600: #2d8a52;
}

.bg-hgpt-800 {
    background-color: var(--color-hgpt-800);
}

.text-hgpt-800 {
    color: var(--color-hgpt-800);
}

.border-hgpt-600 {
    border-color: var(--color-hgpt-600);
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.375rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 0.875rem;
    font-weight: 500;
    color: rgba(255, 255, 255, 0.8);
    transition: background 0.15s, color 0.15s;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.12);
    color: white;
}

.nav-link-active {
    background: rgba(255, 255, 255, 0.18) !important;
    color: white !important;
}

/* MapLibre popup overrides */
.maplibregl-popup-content {
    border-radius: 0.75rem;
    padding: 0.875rem 1rem;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.15);
    font-family: inherit;
    max-width: 260px;
}

.maplibregl-popup-close-button {
    font-size: 1.125rem;
    padding: 0.25rem 0.5rem;
    color: #6b7280;
}

.maplibregl-ctrl-attrib {
    font-size: 0.6875rem;
}
</style>
