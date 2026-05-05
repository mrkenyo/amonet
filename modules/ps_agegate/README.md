# Age Verification Gate — PrestaShop 9.0.2

Módulo que muestra un banner de verificación de edad bloqueante al entrar a la tienda. El visitante debe confirmar que tiene la edad mínima configurada (por defecto 18) para poder acceder. La confirmación se guarda durante el número de días configurado (por defecto 7).

## Características

- **Totalmente configurable** desde el back office:
  - Activar/desactivar
  - Edad mínima (1–120)
  - Duración de la confirmación en días (1–365, por defecto 7)
  - Título, mensaje y textos de los botones
  - Logo (subida desde el admin)
  - URL de redirección para menores de edad
  - Colores personalizables (overlay, modal, texto, botones)
  - Opacidad del overlay
- **Overlay bloqueante** con blur de fondo que impide el scroll y la interacción con la página hasta confirmar.
- **Almacenamiento doble** de la confirmación:
  - Cookie de PrestaShop (sesión)
  - Cookie HTTP dedicada `ps_agegate_confirmed` con `HttpOnly`, `SameSite=Lax` y `Secure` en HTTPS, vigente durante los días configurados.
- **Protección CSRF** con token de PrestaShop en la petición AJAX.
- **Responsive** y con animación de entrada.
- Compatible con PrestaShop 9.0.x.

## Instalación

1. Comprime la carpeta `ps_agegate` en un ZIP (`ps_agegate.zip`).
2. Back office → **Módulos → Administrador de módulos → Subir un módulo**.
3. Selecciona el ZIP y pulsa instalar.
4. Configura el módulo en **Módulos instalados → Age Verification Gate → Configurar**.

Alternativa manual: copia la carpeta `ps_agegate/` en `/modules/` de tu PrestaShop e instala desde el back office.

## Configuración

Todos los parámetros del banner se editan desde la pantalla de configuración del módulo. Los valores se aplican inmediatamente en el front.

### Parámetros clave

| Parámetro | Descripción | Por defecto |
|-----------|-------------|-------------|
| `AGEGATE_ENABLED` | Activa o desactiva el banner | 1 |
| `AGEGATE_MIN_AGE` | Edad mínima requerida | 18 |
| `AGEGATE_COOKIE_DAYS` | Días que dura la confirmación | 7 |
| `AGEGATE_DENIED_URL` | URL de redirección si el visitante no confirma | https://www.google.com |

## Cómo funciona

1. Cuando un visitante entra por primera vez, el hook `displayBeforeBodyClosingTag` inyecta el overlay bloqueante.
2. El CSS bloquea el scroll con `overflow: hidden` en `<html>` y `<body>`.
3. Al pulsar **Confirmar**, el JS envía una petición AJAX POST a `/module/ps_agegate/confirm` con el token CSRF.
4. El front controller valida el token y graba la confirmación en:
   - la cookie de sesión de PrestaShop (`agegate_confirmed` + `agegate_expires`),
   - una cookie HTTP dedicada (`ps_agegate_confirmed`) con duración de N días.
5. En las siguientes visitas, el módulo detecta cualquiera de las dos cookies y no muestra el banner.
6. Al pulsar **Denegar**, se redirige a la URL configurada.

## Hooks utilizados

- `actionFrontControllerSetMedia` — registro de CSS/JS.
- `displayBeforeBodyClosingTag` — renderizado del overlay.
- `displayHeader` — reservado (compatibilidad).

## Estructura del módulo

```
ps_agegate/
├── ps_agegate.php                    (módulo principal)
├── config.xml
├── index.php                         (seguridad)
├── README.md
├── controllers/
│   └── front/
│       └── confirm.php               (endpoint AJAX)
└── views/
    ├── css/agegate.css
    ├── js/agegate.js
    └── templates/hook/banner.tpl
```

## Desinstalación

Desde **Módulos instalados → Age Verification Gate → Desinstalar**. Se eliminan todas las variables de configuración y el logo subido.

## Notas

- La comprobación real es **declarativa** (el usuario declara que tiene la edad). Este es el enfoque estándar para tiendas que venden productos restringidos (alcohol, tabaco, etc.).
- Si necesitas fecha de nacimiento exacta en vez de un botón sí/no, se puede extender el template añadiendo inputs de día/mes/año y la validación en JS + backend.
- El banner NO se muestra a bots que no ejecutan JS, pero tampoco se cargan cookies, por lo que no afecta al SEO (el contenido HTML sigue siendo visible para crawlers detrás del overlay).

## Licencia

MIT
