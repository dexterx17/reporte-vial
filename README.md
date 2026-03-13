# ReporteVialTungurahua API

A Laravel 12 REST API for receiving and managing road incident reports in the Tungurahua province of Ecuador. The system supports geospatial matching against road network data via PostGIS, deduplication of nearby reports, and multimedia attachment uploads.

## Tech Stack

- **Laravel 12** – PHP framework
- **PostgreSQL + PostGIS** – Production database with geospatial support
- **SQLite (in-memory)** – Test database
- **PHP 8.3+**

## Features

- 📍 **Road Matching** – Find the nearest rural road for a given GPS coordinate using PostGIS spatial queries
- 🔁 **Deduplication** – Detect duplicate/similar reports within 100 m and 24 hours
- 📋 **Incident Catalog** – Seeded list of incident types (deslizamiento, bache, socavón, etc.)
- 📸 **Media Upload** – Upload photos before creating a report; link them afterward
- 🗂 **Sequential Code Generation** – Auto-generates codes like `2025-BCH-000001` per incident type per year
- 🔧 **Diagnostic Command** – `php artisan geodata:inspect-vias` to validate the PostGIS data source

## API Endpoints

| Method | URI | Description |
|--------|-----|-------------|
| GET | `/api/catalogos/tipos-incidente` | List active incident types |
| POST | `/api/incidentes/match-road` | Find nearest road for coordinates |
| POST | `/api/incidentes/check-duplicates` | Check for duplicate reports |
| POST | `/api/incidentes` | Create a new incident report |
| POST | `/api/media` | Upload a photo |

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

## Setup

### Requirements

- PHP 8.3+
- Composer
- PostgreSQL 14+ with PostGIS extension
- A `vias_rurales` table in the configured schema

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
```

## Running Tests

Tests use an in-memory SQLite database and mock all PostGIS-dependent services:

```bash
./vendor/bin/phpunit --no-coverage
```

## Diagnostic Command

```bash
php artisan geodata:inspect-vias
```

Checks PostgreSQL connectivity, PostGIS availability, table accessibility, columns, and geometry field metadata.

## Project Structure

```
app/
├── Console/Commands/InspectViasCommand.php
├── Http/
│   ├── Controllers/Api/
│   │   ├── CatalogoController.php
│   │   ├── IncidenteController.php
│   │   └── MediaController.php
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
    ├── DeduplicacionService.php
    ├── GeoespacialService.php
    └── ReporteService.php
config/
└── geodata.php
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
    ├── CatalogoTest.php
    ├── CheckDuplicatesTest.php
    ├── IncidenteMatchRoadTest.php
    ├── MediaUploadTest.php
    └── StoreReporteTest.php
```
