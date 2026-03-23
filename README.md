# ReporteVialTungurahua API

A Laravel 12 REST API for receiving and managing road incident reports in the Tungurahua province of Ecuador. The system supports geospatial matching against rural and urban road network layers via PostGIS, deduplication of nearby reports, multimedia attachment uploads, and jurisdiction determination between the Gobierno Provincial de Tungurahua (HGPT) and the Municipio de Ambato.

## Tech Stack

- **Laravel 12** – PHP framework
- **PostgreSQL + PostGIS** – Production database with geospatial support
- **SQLite (in-memory)** – Test database
- **PHP 8.3+**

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
