---
description: Abre una shell dentro del contenedor amonet_app (PHP 8.3 + Apache)
---

`docker exec -it amonet_app bash`

Útil para ejecutar `php bin/console`, `composer`, ver logs de Apache (`tail -f /var/log/apache2/error.log`), o inspeccionar permisos de `var/cache`.
