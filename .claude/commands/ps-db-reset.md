---
description: Recarga la DB local desde docker/dumps/produ_1.sql (DESTRUCTIVO)
---

**Aviso:** este comando borra el volumen `db_data` y vuelve a importar el dump. Pide confirmación al usuario antes de ejecutar.

Pasos:

1. `docker compose down` (sin `-v` aún, sólo paramos).
2. `docker volume rm amonet_db_data` (o `Amonet_db_data` según prefijo de proyecto — comprobar con `docker volume ls | grep db_data`).
3. `docker compose up -d` — al inicializar de nuevo MariaDB, el dump en `docker/dumps/produ_1.sql` se ejecuta automáticamente vía `/docker-entrypoint-initdb.d`.
4. Espera al healthcheck: `docker compose ps` debe mostrar `amonet_db` como `healthy`.
5. Borra caché de PrestaShop: ver `/ps-cache-clear`.
