# amonet · boutique — PrestaShop 9 theme

**Autor:** Tomeu Marqueño · **Versión:** 1.0.0 · **PS compat.:** 9.0.0+

Tema editorial estilo boutique íntima para [amoneterotic.com](https://amoneterotic.com), siguiendo el sistema de diseño de la maqueta `amonet · boutique íntima`:

- **Tipografía:** Cormorant Garamond (serif display) + Inter (sans body) + JetBrains Mono (caption).
- **Paleta:** blanco hueso `#FAF7F4`, tinta `#1A1416`, acento `#f82e56`, accent-soft `#fde6eb`, gold `#b69162`.
- **Vocabulario visual:** bordes finos, `eyebrow` en mayúsculas tracked, números grandes en serif para precios, placeholders de gradiente con silueta y label mono.

## Estructura

```
amonet_boutique/
├── config/theme.yml          # manifest + hook map
├── assets/
│   ├── css/theme.css         # tokens + utilidades + componentes editoriales
│   ├── js/theme.js
│   └── img/
├── templates/
│   ├── _partials/header*.tpl, footer.tpl, head.tpl, ...
│   ├── layouts/layout-full-width.tpl
│   ├── index.tpl             # home
│   ├── catalog/listing/      # category listing
│   ├── catalog/product.tpl   # PDP
│   ├── checkout/cart.tpl     # cart
│   ├── checkout/checkout.tpl # checkout
│   └── contact.tpl           # contacto
└── preview.png               # placeholder — sustituir por imagen real
```

El tema **delega gran parte del contenido editorial a módulos `amonet_*`** (hero, value bar, universos, manifesto, diario, reassurance, utility bar). Los hooks están declarados en `config/theme.yml` y los aplica el script `altres/tools/amonet-deploy.php`.

## Instalación

1. Levanta el stack docker: `docker compose up -d`.
2. Ejecuta el deploy:

   ```bash
   altres/tools/amonet-deploy.sh --dry-run
   altres/tools/amonet-deploy.sh
   altres/tools/amonet-deploy.sh --activate
   ```

   También disponible vía slash command: `/amonet-deploy --activate`.

3. Verifica en http://localhost:8080 (tema activo) y back office en `admin541nrkyryybqg03nvdp/` → Diseño → Tema y logo.

## Notas

- El tema **vive en `altres/`** (igual que `ps_agegate`) para evitar mezclas con el `themes/` que se sincroniza con producción. El script lo copia a `themes/` cuando se instala.
- El logo: si subes uno desde back office, se renderiza automáticamente; si no, aparece el wordmark `amonet.` en serif itálico.
- La fuente Cormorant Garamond se carga desde Google Fonts (preconnect en `head.tpl`).
- Para producción, considera servir las fuentes self-hosted y cachear `assets/css/theme.css` con un hash en la URL.
