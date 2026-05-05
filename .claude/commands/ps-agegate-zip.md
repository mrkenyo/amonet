---
description: Empaqueta el módulo ps_agegate (altres/ps_agegate) en un ZIP listo para subir al back office
argument-hint: [output-path]
---

El módulo custom `ps_agegate` vive en [altres/ps_agegate/](../../altres/ps_agegate/) (fuera de `modules/` para no mezclarse con los módulos sincronizados desde producción).

Genera `ps_agegate.zip` (o la ruta indicada en `$ARGUMENTS`) excluyendo basura del macOS:

```bash
cd altres && \
  zip -r ${1:-ps_agegate.zip} ps_agegate \
    -x '*.DS_Store' '*__MACOSX*' '*/.git/*' '*/node_modules/*'
```

Verifica el tamaño y los archivos incluidos con `unzip -l ${1:-ps_agegate.zip}`. Después se sube desde **Back office → Módulos → Subir un módulo**.
