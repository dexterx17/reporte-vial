# Visor GIS data

`visor_layers.dump` is a PostgreSQL custom-format dump of only the five source
tables used by the map:

- `"geo.tungurahua".cantones`
- `"geo.tungurahua".parroquias`
- `"geo.tungurahua".limite_provincial`
- `"geo.tungurahua.vias".vias_tungurahua`
- `"geo.tungurahua.vias".vias_ambato`

It contains the geospatial source layers, not application reports, user data,
database credentials, or n8n credentials. The Compose initialization creates
PostGIS and the required schemas, then restores these tables on the first
initialization of its `postgis_data` volume.

The source was PostgreSQL 18.3 with PostGIS 3.5.5. The snapshot contains 9
cantons, 53 parishes, one provincial boundary, 11,438 urban road records, and
1,271 rural road records.

To restore the archive manually into an empty PostGIS database:

```bash
pg_restore --no-owner --no-acl --dbname=reporte_vial visor_layers.dump
```

The target database must have PostGIS enabled and both schemas above created
before restoring.
