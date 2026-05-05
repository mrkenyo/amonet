---
description: Limpia la caché de PrestaShop (var/cache + Smarty) en el contenedor
---

Ejecuta dentro de `amonet_app`:

```bash
docker exec amonet_app sh -c 'rm -rf var/cache/* cache/smarty/compile/* cache/smarty/cache/* && chown -R www-data:www-data var/cache cache/smarty'
```

Después comprueba que la home (http://localhost:8080) carga sin error 500 con `curl -sI http://localhost:8080 | head -1`.
