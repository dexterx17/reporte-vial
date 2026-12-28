#!/bin/sh
set -eu

if [ "$N8N_DB_DATABASE" != "$POSTGRES_DB" ]; then
    psql \
        --set=ON_ERROR_STOP=1 \
        --username="$POSTGRES_USER" \
        --dbname="$POSTGRES_DB" \
        --set=n8n_database="$N8N_DB_DATABASE" <<'SQL'
SELECT format('CREATE DATABASE %I OWNER %I', :'n8n_database', current_user)
WHERE NOT EXISTS (
    SELECT 1 FROM pg_database WHERE datname = :'n8n_database'
)
\gexec
SQL
fi

pg_restore \
    --exit-on-error \
    --no-owner \
    --no-acl \
    --username="$POSTGRES_USER" \
    --dbname="$POSTGRES_DB" \
    /docker-entrypoint-initdb.d/visor_layers.dump
