# EU Cookie Law Compliance — Mòdul PrestaShop 9.x

Mòdul per complir amb el **RGPD** (Reglament General de Protecció de Dades) i la directiva **ePrivacy** europea (i la seva transposició espanyola — LSSI / guia de l'AEPD).

## Característiques

- ✅ Banner de consentiment configurable (posició, tema, disseny)
- ✅ Modal de configuració amb categories (necessàries, preferències, analítiques, marketing)
- ✅ **Bloqueig de scripts fins al consentiment** (Google Analytics, Meta Pixel, etc.)
- ✅ **Botó "Rebutjar totes" amb la mateixa visibilitat que "Acceptar"** (requeriment AEPD)
- ✅ Registre de consentiments a la BBDD (prova de consentiment — RGPD art. 7)
- ✅ **IPs anonimitzades** (hash SHA-256) — privacy by design
- ✅ Sistema de revisió: si canvies textos/categories, es torna a demanar consentiment
- ✅ Multiidioma (CA, ES, EN, FR per defecte)
- ✅ Compatible PrestaShop 8.0 - 9.x
- ✅ Enllaços configurables a CMS de Política de Privacitat i Cookies
- ✅ API JS pública: `window.EUCookieLaw.hasConsent('analytics')`

## Compatibilitat

- PrestaShop 8.0.0 → 9.99.99
- PHP 8.1+
- Cap dependència externa

## Instal·lació

1. Comprimeix la carpeta `eucookielaw/` en un ZIP
2. Backoffice → Mòduls → Gestor de mòduls → **Pujar un mòdul**
3. Configura el mòdul (textos, categories, scripts a gestionar)
4. **Important**: configura les pàgines CMS de "Política de Privacitat" i "Política de Cookies" abans d'activar-lo

## Configuració dels scripts

Els scripts (Google Analytics, Meta Pixel, etc.) es configuren en JSON. Exemple per a GA4:

```json
[
  {
    "name": "Google Analytics 4",
    "category": "analytics",
    "position": "header",
    "code": "<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-XXXXX\"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','G-XXXXX');</script>"
  }
]
```

Aquests scripts **NO s'inclouen al HTML inicial**. Només s'injecten via JS quan l'usuari accepta la categoria corresponent.

## API JavaScript pública

```javascript
// Reobrir panel de configuració
window.EUCookieLaw.openSettings();

// Comprovar consentiment per categoria (per a codi propi del tema)
if (window.EUCookieLaw.hasConsent('marketing')) {
    // executar tag de remarketing
}

// Revocar consentiment
window.EUCookieLaw.revoke();
```

## Compliment legal

Aquest mòdul implementa els requisits tècnics, però **el compliment legal final depèn de la teva configuració**:

1. La **Política de Cookies** ha de llistar totes les cookies que utilitzes amb finalitat, durada i tercer responsable
2. Has d'oferir un mecanisme de revocació tan accessible com el d'acceptació (el mòdul afegeix un enllaç al peu)
3. La durada del consentiment **no hauria d'excedir 24 mesos** (la guia de l'AEPD recomana renovar-lo abans)
4. Has de **mantenir registres de consentiment** durant el temps que duri la relació amb l'usuari (la taula `ps_eucookielaw_consent` ho fa)

> ⚠️ **Disclaimer**: aquest mòdul és una eina tècnica. La conformitat legal completa requereix una revisió de l'auditor o assessor jurídic del teu projecte.

## Estructura del mòdul

```
eucookielaw/
├── eucookielaw.php              # Classe principal
├── config.xml                   # Metadades
├── index.php                    # Protecció directori
├── .htaccess                    # Protecció Apache
├── controllers/
│   └── front/
│       └── consent.php          # Endpoint AJAX per registrar consentiments
├── views/
│   ├── css/
│   │   └── eucookielaw.css      # Estils del banner i modal
│   ├── js/
│   │   └── eucookielaw.js       # Lògica de consentiment i bloqueig de scripts
│   └── templates/
│       └── hook/
│           └── banner.tpl       # Plantilla Smarty
├── upgrade/                     # Scripts d'actualització
├── translations/
└── sql/
```

## Llicència

AFL-3.0
