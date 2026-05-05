---
description: Instala el theme amonet_boutique + módulos amonet_* y reasigna los hooks
argument-hint: [--dry-run|--activate]
---

Lanza `altres/tools/amonet-deploy.sh` dentro del contenedor `amonet_app` con los argumentos dados (`$ARGUMENTS`).

El script (idempotente):
1. Copia `altres/themes/amonet_boutique` → `themes/` y `altres/modules/amonet_*` → `modules/` si no están.
2. Instala todos los módulos `amonet_*` y `ps_agegate` que falten.
3. Desactiva módulos legacy (`welcome`, `gamification`, `ps_distributionapiclient`).
4. Limpia los hooks `displayNav1`, `displayHome`, `displayHomeHero` (echa cualquier módulo no-amonet).
5. Detach quirúrgico: quita `blockreassurance` de `displayProductAdditionalInfo` y `displayShoppingCartFooter`.
6. Engancha los módulos `amonet_*` en el orden definido en `$attachMap`.
7. Si pasas `--activate`, activa el tema (si no, lo dejas activable desde back office → Diseño → Tema y logo).
8. Limpia `var/cache` y `cache/smarty/`.

Recomendado para la primera ejecución:

```bash
altres/tools/amonet-deploy.sh --dry-run     # ver qué haría
altres/tools/amonet-deploy.sh                # ejecutarlo
altres/tools/amonet-deploy.sh --activate     # cuando estés seguro, activa el tema
```
