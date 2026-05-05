# Amonet — PrestaShop 9.0.2 (amoneterotic.com)

Tienda PrestaShop ya operativa. Producción: **https://amoneterotic.com**. Local: Docker en **http://localhost:8080**.

## Stack

- **PrestaShop:** 9.0.2 (ver [src/Core/Version.php](src/Core/Version.php))
- **PHP:** 8.3 (Apache, ver [Dockerfile](Dockerfile))
- **DB:** MariaDB 10.11
- **Tema activo:** `thecosmetic` 2.1.5 (también disponibles `classic`, `hummingbird`)
- **Composer:** vendored, sin reinstalar (ver [composer.lock](composer.lock))

## Entorno local (Docker)

`docker compose up -d` levanta tres contenedores ([docker-compose.yml](docker-compose.yml)):

| Servicio | Contenedor | URL / puerto host | Notas |
|----------|------------|-------------------|-------|
| PrestaShop (Apache+PHP 8.3) | `amonet_app` | http://localhost:8080 | volumen bind a la raíz del repo |
| MariaDB 10.11 | `amonet_db` | `localhost:3307` → 3306 | datos en volumen `db_data` |
| phpMyAdmin | `amonet_pma` | http://localhost:8081 | host: `db`, user: `root` / `root` |

Credenciales DB de la app (en [docker-compose.yml](docker-compose.yml)):
- Database: `amonet`
- User: `myamoneter24`
- Password: `perpoz-2qyhgi-vomjAq`

El dump de producción está en [docker/dumps/produ_1.sql](docker/dumps/produ_1.sql) (~2.7 MB) y se carga automáticamente la primera vez que se inicializa el volumen `db_data` (montado en `/docker-entrypoint-initdb.d`). Para forzar una recarga: `docker compose down -v && docker compose up -d`.

## Acceso back office

- Local: http://localhost:8080/admin541nrkyryybqg03nvdp/
- Producción: usa el mismo nombre de carpeta admin (`admin541nrkyryybqg03nvdp`).

## Estructura relevante

- [modules/](modules/) — 97 módulos instalados (módulos PS, terceros: `ets_*`, `ybc_*`, etc.)
- [altres/ps_agegate/](altres/ps_agegate/) — **módulo custom propio** (Age Gate 1.0.1, autor Tomeu Marqueño). NO está dentro de `modules/`; se empaqueta en ZIP y se sube desde el back office. Ver [altres/ps_agegate/README.md](altres/ps_agegate/README.md).
- [override/classes/controller/ProductListingFrontController.php](override/classes/controller/ProductListingFrontController.php) — único override custom.
- [themes/thecosmetic/](themes/thecosmetic/) — tema activo (PrestaHero, child-theme posible vía `_dev/`).
- [admin-api/](admin-api/) — endpoint API admin (entry point Symfony).
- [altres/](altres/) — recursos varios fuera del flujo PrestaShop estándar (logos, PDF, módulo custom).
- [altres/themes/amonet_boutique/](altres/themes/amonet_boutique/) — **tema editorial custom** (autor Tomeu Marqueño) staged aquí; se copia a `themes/` con `amonet-deploy`. Ver [altres/AMONET_BOUTIQUE.md](altres/AMONET_BOUTIQUE.md).
- [altres/modules/amonet_*/](altres/modules/) — 7 módulos `amonet_*` (utilitybar, hero, valuebar, universes, manifesto, diario, reassurance) que componen la home editorial.
- [altres/tools/amonet-deploy.php](altres/tools/amonet-deploy.php) — script idempotente que instala los módulos `amonet_*`, desengancha los legacy de los hooks compartidos y engancha los nuevos. Wrapper: [altres/tools/amonet-deploy.sh](altres/tools/amonet-deploy.sh). Slash command: `/amonet-deploy`.

## Convenciones del proyecto

- **Nunca** modificar archivos del core de PrestaShop (`classes/`, `controllers/`, `src/PrestaShop*`). Customizar siempre vía `override/`, módulo o tema child.
- El módulo `ps_agegate` vive en `altres/` para mantenerlo versionado fuera de `modules/` (que se sincroniza con producción). Para probar local: copiar/symlink a `modules/ps_agegate/` y reinstalar.
- Cache de PrestaShop: `var/cache/` y `cache/smarty/`. Tras cambios en módulos/templates, borrar caché desde back office o `rm -rf var/cache/* cache/smarty/compile/* cache/smarty/cache/*`.
- `.dockerignore` excluye `docker/dumps`, caches y sesiones del build context.

## Despliegue a producción

(pendiente de documentar — preguntar al usuario el método actual: FTP / git / rsync / panel del hosting).

## Comandos útiles

Ver [.claude/commands/](.claude/commands/) para slash commands del proyecto:
- `/ps-up` — levantar el stack docker
- `/ps-down` — parar el stack
- `/ps-cache-clear` — limpiar cache de PrestaShop dentro del contenedor
- `/ps-db-reset` — recargar la DB desde el dump
- `/ps-agegate-zip` — empaquetar el módulo `ps_agegate` para subir al back office
- `/amonet-deploy` — instala el theme `amonet_boutique` + módulos `amonet_*` y reasigna los hooks (idempotente, soporta `--dry-run` y `--activate`)
