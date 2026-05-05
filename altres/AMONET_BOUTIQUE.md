# amonet · boutique — paquete completo

**Autor:** Tomeu Marqueño

Tema editorial PrestaShop 9 + 7 módulos de soporte + script de deploy con swap de hooks.

## Qué se entrega

```
altres/
├── themes/amonet_boutique/        # tema (theme.yml + assets + templates)
├── modules/
│   ├── amonet_utilitybar/         # marquee superior (envío discreto, etc.)
│   ├── amonet_hero/               # hero editorial con título, CTAs, floatcard
│   ├── amonet_valuebar/           # 4-up: envío · pago · materiales · privacidad
│   ├── amonet_universes/          # bento de categorías (1 hero + 4 cells)
│   ├── amonet_manifesto/          # split editorial con stats
│   ├── amonet_diario/             # 3 cards de blog/editorial
│   └── amonet_reassurance/        # trio reassurance para PDP y carrito
├── ps_agegate/                    # módulo previo (Age Gate, ya existente)
└── tools/
    ├── amonet-deploy.php          # instala + reasigna hooks (idempotente)
    └── amonet-deploy.sh           # wrapper docker
```

## Instalación rápida

```bash
# 0) Stack docker arriba
docker compose up -d

# 1) Vista previa de cambios (no muta nada)
altres/tools/amonet-deploy.sh --dry-run

# 2) Ejecutar (copia a themes/ y modules/, instala módulos, reasigna hooks)
altres/tools/amonet-deploy.sh

# 3) Activar el tema cuando hayas verificado
altres/tools/amonet-deploy.sh --activate
```

O desde Claude: `/amonet-deploy --activate`.

## Mapa de hooks (lo que hace el script)

### Antes (baseline existente)

- `displayNav1`: cualquier módulo legacy
- `displayHome`: `welcome`, `gamification`, módulos de la home anterior
- `displayProductAdditionalInfo`: `blockreassurance`
- `displayShoppingCartFooter`: `blockreassurance`

### Después (estado objetivo)

| Hook | Módulo(s) en orden |
|------|---------------------|
| `displayNav1` | `amonet_utilitybar` |
| `displayHome` | `amonet_hero` → `amonet_valuebar` → `amonet_universes` → `amonet_manifesto` → `amonet_diario` |
| `displayHomeHero` | `amonet_hero` |
| `displayProductAdditionalInfo` | `amonet_reassurance` |
| `displayShoppingCartFooter` | `amonet_reassurance` |

Módulos **deshabilitados completamente**: `welcome`, `gamification`, `ps_distributionapiclient`.

## Personalización rápida

Cada módulo guarda sus textos en `Configuration::*`. Para editar:

```php
// dentro de amonet_app
docker exec amonet_app php -r '
require "config/config.inc.php";
Configuration::updateValue("AMN_HERO_EYEBROW", "Colección Primavera · 2026", true);
'
```

Las claves principales (revisa `install()` de cada módulo):

- `AMN_UB_MSG_1..3`, `AMN_UB_RIGHT_TEXT` — utility bar
- `AMN_HERO_EYEBROW`, `AMN_HERO_TITLE_*`, `AMN_HERO_LEDE`, `AMN_HERO_CTA_*` — hero
- `AMN_UNIVERSES_CELLS` (JSON) — bento de categorías
- `AMN_MAN_TITLE`, `AMN_MAN_BODY`, `AMN_MAN_STATS` (JSON) — manifesto
- `AMN_DIA_ARTICLES` (JSON) — diario

## Repetir el deploy sin miedo

El script es idempotente:
- No re-copia si el directorio ya existe.
- No re-instala si el módulo ya está instalado.
- Si un módulo ya está enganchado, sólo recoloca su `position`.
- `--dry-run` enseña qué haría sin tocar nada.

## Empaquetado para producción

Cuando esté validado en local, empaqueta y sube:

```bash
# Theme zip
cd altres/themes && zip -r amonet_boutique.zip amonet_boutique \
  -x '*.DS_Store' '*__MACOSX*' '*/_dev/*' '*/node_modules/*'

# Cada módulo zip (loop)
cd ../modules && for m in amonet_*; do
  zip -r "${m}.zip" "$m" -x '*.DS_Store' '*__MACOSX*'
done
```

Sube el theme desde Diseño → Tema y logo, y los módulos desde Módulos → Subir un módulo. Después ejecuta el deploy en producción para reasignar los hooks (modificando rutas si la carpeta admin difiere).
