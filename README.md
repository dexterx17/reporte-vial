# ReporteVialTungurahua

Sistema de gestión de reportes viales e incidentes para la provincia de Tungurahua (Ecuador). Comprende una **API REST Laravel** para recibir reportes desde el bot de WhatsApp y un **Portal Vial web** (SPA Vue 3) para visualización y análisis de la red vial provincial.

## Tech Stack

- **Laravel 12** — API REST + backend
- **Vue 3 + Pinia + MapLibre GL JS** — Portal web SPA
- **PostgreSQL + PostGIS** — Base de datos geoespacial
- **Vite + Tailwind CSS** — Build frontend

---

## Portal Vial Web

El Portal Vial es una SPA Vue 3 accesible en `/vias/`. Permite explorar y analizar la red vial provincial de Tungurahua de forma interactiva.

### Capas del mapa

| Capa | Descripción | Por defecto |
|------|-------------|-------------|
| **Límite Provincial** | Contorno del límite administrativo de Tungurahua | Activa |
| **Vías Rurales (HGPT)** | Red vial rural bajo responsabilidad del Gobierno Provincial; coloreada por estado de la vía | Activa |
| **Vías Urbanas (Ambato)** | Red vial urbana bajo responsabilidad del Municipio de Ambato | Activa |
| **Cantones (km de red)** | Polígonos de cantones con coropleta proporcional a km de red vial; clickeables | Inactiva (lazy) |
| **Parroquias (km de red)** | Polígonos de parroquias con coropleta proporcional a km de red vial; clickeables | Inactiva (lazy) |
| **Reportes Ciudadanos** | Puntos georeferenciados de reportes recibidos (clustered) | Activa |

Las capas de Cantones y Parroquias se cargan bajo demanda (lazy) — el GeoJSON solo se descarga la primera vez que se activa cada capa.

### Estados de vías rurales

Las vías rurales se colorean según su estado:

| Color | Estado |
|-------|--------|
| 🟢 Verde oscuro | EXCELENTE |
| 🟢 Verde | MUY BUENO |
| 🟩 Verde claro | BUENO |
| 🟡 Amarillo | REGULAR |
| 🔴 Rojo | MALO |
| 🔴 Rojo oscuro | MUY MALO / DEFICIENTE |
| ⚫ Granate | PÉSIMO |
| ⚪ Gris | SIN ESTADO |

### Filtros

El portal implementa un sistema de filtros **combinables** (no excluyentes):

#### Filtro por territorio

- Selección de **cantón** o **parroquia** desde el panel lateral
- Filtra las vías rurales visibles en el mapa al área seleccionada
- Las capas de Cantones/Parroquias deben estar activas para poder filtrar
- Al desactivar la capa, el filtro territorial se limpia automáticamente
- Disponible también haciendo **clic directo sobre el polígono** del mapa

#### Filtro por estado de vías

- Filtra las vías rurales por su estado (BUENO, REGULAR, MALO, etc.)
- Cuando hay un **cantón seleccionado**, las estadísticas de estado se recalculan para ese cantón (usando el desglose `por_estado[]` de `/api/portal/territorio/stats-canton`)
- Cuando se filtra por **parroquia**, las estadísticas de estado se mantienen a nivel provincial (no hay endpoint de desglose por parroquia)
- Cantón + Estado pueden estar activos simultáneamente: el mapa filtra a "vías BUENO en el cantón AMBATO"

#### Combinación de filtros

```
Sin filtros         → todas las vías rurales provinciales
Cantón activo       → vías del cantón; sidebar muestra stats del cantón
Estado activo       → vías del estado seleccionado; sidebar muestra km/segmentos del estado
Cantón + Estado     → intersección; badges apilados; km del estado DENTRO del cantón
Parroquia activa    → vías de la parroquia; stats de estado siguen siendo provinciales
```

#### Limpiar filtros

Botón **"Limpiar todos los filtros"** aparece en el sidebar cuando hay algún filtro activo. También se pueden limpiar individualmente con el ✕ de cada badge flotante.

### Interacción con el mapa

- **Clic en una vía rural/urbana** → popup con nombre, estado, tramo, longitud, proceso y jurisdicción
- **Clic en un reporte** → popup con tipo, estado, descripción, código y fecha
- **Clic en un polígono de cantón/parroquia** → popup con km de red y segmentos + opción de aplicar filtro territorial
- **Prioridad de clics**: reportes > vías > parroquias > cantones (siempre se puede llegar a la vía aunque las capas territoriales estén activas)
- **Clic en cluster de reportes** → hace zoom al grupo

> **Nota UX:** Si las capas de Cantones y Parroquias están activas simultáneamente, el clic sobre un área de parroquia puede ser interceptado por el cantón subyacente. Se recomienda desactivar la capa de Cantones cuando se necesite interacción detallada a nivel de parroquia.

### Panel lateral — estadísticas y totales

El sidebar muestra en tiempo real:

- **km totales** de la red en el contexto activo (provincial / cantón / parroquia)
- **Desglose por estado** con km, segmentos y barra proporcional — recalculados si hay un cantón filtrado
- **Porcentaje** respecto a la red en contexto (píldora `%` con etiqueta `"del cantón X"` o `"de la red provincial"`)
- **Totales por territorio** (Cantones / Parroquias) ordenados por km de red descendente
- **Badges flotantes** en el mapa para cada filtro activo, con km correspondientes

### Reportes ciudadanos

- Panel de estadísticas: total, esta semana, pendientes, resueltos
- Top 4 tipos de incidente con barras proporcionales
- Enlace a la vista completa `/reportes` con filtros por estado y tipo, paginación, y mini-mapa con fly-to

### Endpoints del portal (solo lectura, caché 1 h)

| Método | URI | Descripción |
|--------|-----|-------------|
| GET | `/api/portal/vias/rurales` | GeoJSON red vial rural (con estado, cantón, parroquia) |
| GET | `/api/portal/vias/rurales/estados` | Resumen estadístico por estado + km total provincial |
| GET | `/api/portal/vias/urbanas` | GeoJSON red vial urbana |
| GET | `/api/portal/territorio/limite` | GeoJSON límite provincial |
| GET | `/api/portal/territorio/cantones` | GeoJSON cantones con km de red vial |
| GET | `/api/portal/territorio/parroquias` | GeoJSON parroquias con km de red vial y cantón |
| GET | `/api/portal/territorio/stats-canton` | Desglose km + segmentos por cantón y por estado |
| GET | `/api/portal/reportes` | Listado paginado de reportes (filtrable por estado, tipo, fechas) |
| GET | `/api/portal/stats` | Estadísticas globales de reportes |
| POST | `/api/portal/cache-clear` | Fuerza recarga de todas las capas (invalida caché) |

---

## Fase 1 — Reportes Viales Rurales (HGPT)

Alcance original del sistema. Cubre la detección de incidentes sobre la red vial rural de la provincia de Tungurahua, bajo la responsabilidad del Gobierno Provincial (HGPT).

### Funcionalidades Fase 1

- 📍 **Road Matching Rural** – Encuentra la vía rural más cercana a unas coordenadas GPS usando la capa `vias_rurales` (PostGIS).
- 🔁 **Deduplicación** – Detecta reportes similares dentro de 100 m y 24 horas.
- 📋 **Catálogo de Incidentes** – Lista sembrada de tipos de incidente (deslizamiento, bache, socavón, etc.).
- 📸 **Carga de Multimedia** – Sube fotos antes de crear un reporte y las vincula posteriormente.
- 🗂 **Códigos Secuenciales** – Genera códigos automáticos como `2025-BCH-000001` por tipo de incidente y año.
- 🔧 **Comando Diagnóstico** – `php artisan geodata:inspect-vias` para validar la fuente de datos PostGIS.

### Endpoints Fase 1

| Método | URI | Descripción |
|--------|-----|-------------|
| GET | `/api/catalogos/tipos-incidente` | Lista los tipos de incidente activos |
| POST | `/api/incidentes/match-road` | Encuentra la vía rural más cercana |
| POST | `/api/incidentes/check-duplicates` | Verifica reportes duplicados |
| POST | `/api/incidentes` | Crea un nuevo reporte de incidente |
| POST | `/api/media` | Sube una fotografía |

#### `POST /api/incidentes/match-road`

**Request**
```json
{ "latitud": -1.234567, "longitud": -78.123456 }
```

**Response**
```json
{
  "success": true,
  "message": "Vía más cercana encontrada",
  "data": {
    "id_via": "123",
    "nombre": "Vía Ambato - Baños",
    "estado": "bueno",
    "proceso": "...",
    "origen": "...",
    "destino": "...",
    "obra": "...",
    "distancia_metros": 15.5,
    "relacion": "sobre_via",
    "layer_name": "vias_rurales"
  }
}
```

El campo `relacion` puede ser `sobre_via` (≤ 30 m), `cerca_via` (≤ 100 m) o `sin_relacion`.

---

## Fase 2 — Cobertura Urbana y Determinación de Jurisdicción

Extiende el sistema sin romper la Fase 1. Incorpora la capa urbana `vias_ambato` (red vial del cantón Ambato) para cubrir puntos que se encuentran fuera de la red rural del HGPT, y expone un mecanismo de determinación de jurisdicción útil para automatizaciones en n8n.

> **Principio de diseño:** los reportes rurales siguen siendo el objetivo principal del HGPT. Los endpoints de Fase 2 son de **solo consulta** — no crean ni modifican ningún reporte. Proveen valor agregado al flujo de automatización y permiten redirigir incidentes urbanos al Municipio de Ambato.

### Capa `vias_ambato`

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `gid` | integer | Identificador de geometría |
| `id_vias` | smallint | ID interno de la vía |
| `descripcio` | varchar | Nombre / descripción de la vía |
| `descrip_ii` | varchar | Descripción secundaria / detalle |
| `shape_leng` | numeric | Longitud de la geometría |
| `shape_le_1` | numeric | Longitud alternativa |
| `geom` | geometry | Geometría de la vía (PostGIS) |

### Lógica de Jurisdicción

El sistema consulta ambas capas en paralelo y aplica la siguiente prioridad:

| Condición | `criterio` | `jurisdiccion` | `responsable` | `dentro_cobertura_hgpt` |
|-----------|------------|----------------|---------------|-------------------------|
| Distancia a vía rural ≤ umbral rural (default 200 m) | `rural_prioritario` | `rural` | `HGPT` | `true` |
| Distancia rural > umbral rural **Y** distancia urbana ≤ umbral urbano (default 75 m) | `fallback_urbano` | `urbano` | `Municipio de Ambato` | `false` |
| Ambas distancias superan sus umbrales | `sin_via_cercana` | `sin_determinar` | `Sin determinar` | `false` |

Los umbrales son configurables vía `.env` (ver sección de variables de entorno).

### Endpoints Fase 2

| Método | URI | Descripción |
|--------|-----|-------------|
| POST | `/api/vias/match-urbano` | Vía urbana más cercana (solo capa `vias_ambato`) |
| POST | `/api/vias/match-smart` | Match dual rural + urbano con prioridad rural |
| POST | `/api/vias/jurisdiccion` | Determina jurisdicción HGPT / Municipio del punto |

Todos reciben el mismo body: `{ "latitud": float, "longitud": float }`.

#### `POST /api/vias/match-urbano`

Consulta únicamente la capa `vias_ambato`. Útil para debug o cuando se necesita saber la calle urbana sin el contexto rural.

**Response**
```json
{
  "success": true,
  "message": "Vía urbana más cercana encontrada",
  "data": {
    "id_via": 42,
    "nombre": "Av. Los Shyris",
    "detalle": "Sector norte",
    "distancia_metros": 28.5,
    "layer_name": "vias_ambato"
  }
}
```

#### `POST /api/vias/match-smart`

Consulta ambas capas y devuelve el resultado combinado. Ideal como paso de enriquecimiento en n8n antes de decidir el flujo.

**Response**
```json
{
  "success": true,
  "message": "Match de vía completado",
  "data": {
    "via_rural": { "...campos de vias_rurales..." },
    "via_urbana": { "...campos de vias_ambato..." },
    "via_seleccionada": { "...la vía recomendada..." },
    "criterio": "rural_prioritario",
    "jurisdiccion": "rural",
    "responsable": "HGPT",
    "dentro_cobertura_hgpt": true
  }
}
```

#### `POST /api/vias/jurisdiccion`

Respuesta compacta pensada para nodos de decisión en n8n. Devuelve únicamente jurisdicción y distancias, sin el detalle de la vía.

**Response**
```json
{
  "success": true,
  "message": "El punto está en jurisdicción rural (HGPT)",
  "data": {
    "jurisdiccion": "rural",
    "responsable": "HGPT",
    "dentro_cobertura_hgpt": true,
    "criterio": "rural_prioritario",
    "distancia_via_rural": 45.0,
    "distancia_via_urbana": 210.0
  }
}
```

### Flujo sugerido en n8n (Fase 2)

```
Recibir coordenadas del bot WhatsApp
        │
        ▼
POST /api/vias/jurisdiccion
        │
   ┌────┴────┐
   │         │
rural      urbano / sin_determinar
   │         │
Continúa   Notificar al usuario que el punto
flujo      está fuera de la cobertura HGPT
HGPT       (opcional: derivar al Municipio)
```

---

## Request / Response Format

All endpoints return a consistent JSON envelope:

```json
{
  "success": true,
  "message": "...",
  "data": { ... },
  "errors": null
}
```

---

## Setup

### Requirements

- PHP 8.3+
- Composer
- PostgreSQL 14+ with PostGIS extension
- Tabla `vias_rurales` en el esquema configurado (Fase 1)
- Tabla `vias_ambato` en el esquema `geo.tungurahua.vias` (Fase 2)

### Installation

```bash
# Clone and install dependencies
composer install

# Copy environment file
cp .env.example .env
php artisan key:generate

# Configure your database in .env, then run migrations
php artisan migrate

# Seed the incident type catalog
php artisan db:seed
```

### Environment Variables

```env
APP_NAME=ReporteVialTungurahua
APP_ENV=production
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=reporte_vial
DB_USERNAME=postgres
DB_PASSWORD=

# --- Fase 1: Capa rural (vias_rurales) ---
GEODATA_LAYER_NAME=vias_rurales
GEODATA_SOURCE_ALIAS=geo.tungurahua.vias
GEODATA_SCHEMA=public
GEODATA_TABLE=vias_rurales
GEODATA_GEOM_COLUMN=geom
GEODATA_ID_COLUMN=id_via
GEODATA_NOMBRE_COLUMN=nombre
GEODATA_TIPO_COLUMN=tipo
GEODATA_ESTADO_COLUMN=estado
GEODATA_DISTANCIA_SOBRE_VIA=30
GEODATA_DISTANCIA_CERCA_VIA=100

# --- Fase 2: Capa urbana (vias_ambato) ---
GEODATA_URBANO_LAYER_NAME=vias_ambato
GEODATA_URBANO_SCHEMA=geo.tungurahua.vias
GEODATA_URBANO_TABLE=vias_ambato
GEODATA_URBANO_GEOM_COLUMN=geom
GEODATA_URBANO_ID_COLUMN=gid
GEODATA_URBANO_NOMBRE_COLUMN=descripcio
GEODATA_URBANO_DETALLE_COLUMN=descrip_ii

# --- Fase 2: Umbrales de jurisdicción ---
GEODATA_UMBRAL_JURISDICCION_RURAL=200   # metros — si está dentro → HGPT
GEODATA_UMBRAL_JURISDICCION_URBANO=75   # metros — si supera rural y está dentro → Municipio
```

---

## Running Tests

Tests use an in-memory SQLite database and mock all PostGIS-dependent services:

```bash
./vendor/bin/phpunit --no-coverage
# or
php artisan test
```

---

## Diagnostic Command

```bash
php artisan geodata:inspect-vias
```

Checks PostgreSQL connectivity, PostGIS availability, table accessibility, columns, and geometry field metadata.

---

## Project Structure

```
app/
├── Console/Commands/InspectViasCommand.php
├── Http/
│   ├── Controllers/Api/
│   │   ├── CatalogoController.php       ← Fase 1
│   │   ├── IncidenteController.php      ← Fase 1
│   │   ├── MediaController.php          ← Fase 1
│   │   ├── PortalController.php         ← Portal web (GeoJSON + stats)
│   │   └── ViaController.php            ← Fase 2
│   ├── Requests/
│   │   ├── CheckDuplicatesRequest.php
│   │   ├── MatchRoadRequest.php
│   │   ├── StoreMediaRequest.php
│   │   └── StoreReporteRequest.php
│   └── Resources/
│       ├── ReporteResource.php
│       └── TipoIncidenteResource.php
├── Models/
│   ├── ConsecutivoReporte.php
│   ├── Reporte.php
│   ├── ReporteGeografico.php
│   ├── ReporteMultimedia.php
│   ├── ReporteSimilar.php
│   └── TipoIncidente.php
└── Services/
    ├── DeduplicacionService.php         ← Fase 1
    ├── GeoespacialService.php           ← Fase 1
    ├── ReporteService.php               ← Fase 1
    ├── GeoespacialUrbanoService.php     ← Fase 2
    └── MatchCombinadoService.php        ← Fase 2
config/
└── geodata.php                          ← Fase 1 + Fase 2
resources/js/                            ← Portal web SPA (Vue 3)
├── app.js
├── App.vue
├── router/index.js
├── stores/
│   ├── mapa.js                          ← Estado central del mapa (filtros, capas, stats)
│   └── reportes.js                      ← Estado de reportes ciudadanos
├── views/
│   ├── MapaVial.vue                     ← Vista principal: mapa + sidebar
│   └── Reportes.vue                     ← Vista de listado de reportes
└── components/
    ├── LayerControl.vue                 ← Toggle de capas + leyenda
    ├── TerritorialPanel.vue             ← Filtro por cantón / parroquia
    ├── ViasEstadoFiltro.vue             ← Filtro por estado de vías (contextual)
    ├── StatsPanel.vue                   ← Panel de estadísticas de reportes
    └── ReporteCard.vue                  ← Tarjeta de reporte individual
database/
├── factories/TipoIncidenteFactory.php
├── migrations/
│   ├── 2024_01_01_000001_create_tipos_incidente_table.php
│   ├── 2024_01_01_000002_create_consecutivos_reporte_table.php
│   ├── 2024_01_01_000003_create_reportes_table.php
│   ├── 2024_01_01_000004_create_reportes_geograficos_table.php
│   ├── 2024_01_01_000005_create_reportes_multimedia_table.php
│   └── 2024_01_01_000006_create_reportes_similares_table.php
└── seeders/
    ├── DatabaseSeeder.php
    └── TipoIncidenteSeeder.php
routes/
└── api.php
tests/Feature/
    ├── CatalogoTest.php                 ← Fase 1
    ├── CheckDuplicatesTest.php          ← Fase 1
    ├── IncidenteMatchRoadTest.php       ← Fase 1
    ├── MediaUploadTest.php              ← Fase 1
    ├── StoreReporteTest.php             ← Fase 1
    └── ViaSmartMatchTest.php            ← Fase 2
```
