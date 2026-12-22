# Resumen de revisión — Stardato primera versión (para análisis por otro agente IA)

**Fecha:** 2026-12-22
**Repo revisado:** `C:\wamp64\www\stardato-frameSPA-hyper`
**Documentos revisados:** `rfc-001.md` (124 líneas), `rfc-002.md` (169 líneas), `rfc-003.md` (306 líneas) — versiones actuales v0.2.0, alineadas con `idea-inicial-stardato-hypermedia.md`, más los 17 archivos PHP propios (excl. `vendor/`) y `composer.json`/`composer.lock`.
**Nota:** este resumen proviene de una revisión en modo Plan (solo lectura). No se modificó ningún archivo del repo. La evidencia incluye lint de los 17 PHP (todos OK) y una matriz en CLI invocando `Application::handle()` en memoria.

---

## 1. Veredicto ejecutivo

La primera versión es un **vertical spike funcional** (en los términos de `rfc-003.md:294-298`) y una **demo MVP manual creíble**, pero **todavía no un core estable**:

- Cumple razonablemente la estructura y los contratos principales de RFC-003.
- Faltan los tests obligatorios de `rfc-002.md:161-169`.
- El código de error **405 no está implementado**.
- Hay desviaciones de contrato en navegación SPA (`innerHTML` vs morphing Datastar), restauración de scroll y en el ciclo de vida del Web Component de ejemplo.
- La identidad de empaquetado del repo es ambigua (librería vs app demo).

## 2. Lo que cumple

### 2.1 Estructura y bootstrap
- Las 7 clases del core coinciden exactamente con `rfc-003.md:42-49`: `core/Application.php`, `core/Router.php`, `core/Request.php`, `core/Response.php`, `core/Renderer.php`, `core/DatastarAdapter.php`, `core/HttpException.php`.
- PSR-4 `Stardato\` → `core/` (`composer.json:10-14`), PHP `^8.3`.
- Front controller idéntico a la spec (`public/index.php:1-8`: `new Stardato\Application(dirname(__DIR__))` + `run()`).
- `Application::handle(Request): Response` existe (`core/Application.php:25`), permitiendo tests sin servidor HTTP, como pide `rfc-003.md:115`.

### 2.2 Routing file-based
- `pages/index.php` → `/`, `about.php` → `/about`, `products/index.php` → `/products`, `products/[id].php` → `/products/{id}`.
- Prioridad estático sobre dinámico y parámetros explícitos vía `$params` (`core/Router.php:59-113`, uso en `pages/products/[id].php:2`).
- Protección anti-traversal: rechazo de `..`, segmentos vacíos, bytes nulos y verificación `realpath` dentro de `pages/` (`core/Router.php:25-53`).
- Query string separada de la resolución de ruta (`core/Request.php:41-48`).

### 2.3 Los 3 modos de respuesta (verificado en CLI)
- **Full document:** `GET /` y `GET /products/42` devuelven HTML completo con `#stardato-app` y `#stardato-page`.
- **SPA navigation:** con header `X-Stardato-Navigation: 1` devuelven solo el fragmento para `#stardato-page` más header `X-Stardato-Title` (URL-encoded).
- **Datastar/SSE:** `GET /api/server-ping` (con señales `count=41`) emite `event: datastar-patch-elements` y `event: datastar-patch-signals` con `count=42`, usando el SDK oficial (`core/DatastarAdapter.php:7-8,34-67`; SDK bloqueado en `starfederation/datastar-php 1.0.3` según `composer.lock`).
- **Errores:** ruta inexistente devuelve 404 tanto en modo full como en modo SPA (`core/Application.php:62-91`).

### 2.4 Renderer y componentes PHP
- Renderizado en scopes aislados por closures, sin `extract()` (`core/Renderer.php:23-100`).
- Componentes con `$props` y `$slot` (string o closure con output buffering), p. ej. `components/ui/card.php` usado en las páginas demo.
- Escape correcto: `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` (`core/Renderer.php:102-105`), usado en títulos, URLs y parámetros dinámicos.
- Resolución segura de layouts/componentes con `realpath` + prefijo (`core/Renderer.php:112-129`).

### 2.5 Layout persistente y navegación SPA
- Shell `#stardato-app` persistente con header/nav, `#stardato-page` dinámico y footer (`layouts/app.php:14-26`), tal como `rfc-002.md:73-88`.
- `navigation.js` implementa las exclusiones de la spec (origen, `target`, `download`, teclas modificadoras, `data-no-spa`, anclas misma página), `AbortController` para peticiones obsoletas, fetch con `X-Stardato-Navigation: 1`, sync de `<title>`, `pushState`/`popstate` y `document.startViewTransition()` si existe (`public/assets/navigation.js:1-83`).
- Fallback progresivo: URLs reales y documento HTML completo funcionan sin JavaScript.

### 2.6 Web Component de ejemplo
- `stardato-pad` es un Custom Element con Shadow DOM, estado interno aislado, atributo `label` (props down) y `CustomEvent('pad-change', { bubbles: true })` (events up): `public/assets/stardato-pad.js:1-59`.
- Se usa con `data-ignore-morph` (`pages/index.php:28`), el mecanismo de exclusión de morphing contemplado en `rfc-002.md:146` y `rfc-003.md:265`.

### 2.7 Alineación con `idea-inicial-stardato-hypermedia.md`
- Datastar como única librería obligatoria en el navegador; sin HTMX, Alpine, Livewire, React ni Vue.
- Micro-script de navegación con History API + View Transitions (síntesis de URL, atrás/adelante, animaciones).
- Web Components solo bajo demanda para interacción local compleja.
- Sin Node.js en producción y sin paso de build obligatorio.

## 3. Brechas detectadas

| ID | Brecha | Evidencia | Prioridad sugerida |
|---|---|---|---|
| B1 | **Sin tests.** No existe `tests/` ni PHPUnit/`require-dev`; los 6 escenarios obligatorios de `rfc-002.md:161-169` no están automatizados. | Listado del repo; `composer.json` | P1 |
| B2 | **405 no implementado.** En CLI, `PUT /about`, `POST /about` y `DELETE /products/1` devuelven 200. `Request::method()` nunca se usa en `Application`/`Router`, pese a `rfc-001.md:107`, `rfc-002.md:157`, `rfc-003.md:145`. | `core/Application.php:25-69` | P1 |
| B3 | **Fuga de output buffering.** Si una página o un slot lanzan excepción, el `ob_start()` nunca se cierra (confirmado en CLI: tras un slot que lanza, `ob_get_level()` quedó en 1 y la salida posterior quedó atrapada en el buffer). Riesgo de corromper la respuesta de error. | `core/Renderer.php:38-40,65-67,83-86` (falta `try/finally`) | P1 |
| B4 | **Navegación con `innerHTML`**, no morphing compatible con Datastar como piden `rfc-002.md:100` y `rfc-003.md:254`. Consecuencias: los `<script>` insertados en un fragmento no se ejecutan vía `innerHTML`; signals y Web Components dentro de la página se recrean en cada navegación. | `public/assets/navigation.js:53` | P2 |
| B5 | **Scroll en `popstate` incompleto.** El state guardado es solo `{url}`; no se guarda/restaura la posición de scroll por entrada de historial (`rfc-002.md:102`, `rfc-003.md:256`). | `public/assets/navigation.js:56,80-82` | P2 |
| B6 | **Web Component a medias.** Solo implementa `connectedCallback`; faltan `disconnectedCallback` y `attributeChangedCallback` exigidos por `rfc-002.md:147`. El evento `pad-change` se emite pero ningún `data-on:pad-change` lo consume en la demo. `label` se interpola sin escapar dentro de un template `innerHTML` (seguro en la demo porque el valor es estático, pero es un mal patrón como contrato). | `public/assets/stardato-pad.js:9,35,45` | P2 |
| B7 | **Layouts anidados/seleccionables ausentes.** `Application` hardcodea `renderLayout('app', ...)`; no hay forma de que una página elija layout ni composición de layouts secundarios en servidor (`rfc-001.md:42,108`; `rfc-002.md:88` deja la persistencia secundaria para después del MVP, pero la composición tampoco existe). | `core/Application.php:59,89` | P2/P3 |
| B8 | **Desajuste API implementación vs snippets RFC.** Los RFC ejemplifican funciones `e()` y `component()` (`rfc-003.md:187,192,220`; `rfc-002.md:125`), pero la implementación inyecta variables `$e` y `$component` (closures). Además, el ejemplo `components/ui/button.php` de `rfc-003.md:210-215` usa `$class/$type` planos en lugar de `$props`. Seguir los snippets al pie de la letra produciría errores (`undefined function e()`, props ignoradas). | `core/Renderer.php:31-33,61-63` vs snippets citados | P3 |
| B9 | **Identidad/empaquetado ambiguo.** El repo local es `type: project`, nombre `stardato/frame-spa-hyper`, con el core incluido; `rfc-001.md:90` describe el core como dependencia Composer `vendor/stardato/core`. Tampoco existe la carpeta `resources/` de `rfc-003.md:51-55` (los assets viven en `public/assets/`); no hay `README` ni `LICENSE`; `components/ui/button.php` (ejemplo de la spec) no existe — se usa `card.php`; `starfederation/datastar-php: "*"` solo está fijado vía lock, y el JS de Datastar se carga desde CDN flotante `@1` sin SRI. | `composer.json:2-8`, `layouts/app.php:9` | P3 |
| B10 | **`debug=true` en el repo.** Con debug activo, los mensajes de excepción se exponen al cliente; la spec ejemplifica `debug=false`. La config `navigation.enabled/transitions` de `rfc-003.md:283-286` no existe ni se usa; `config/app.php:name` tampoco se consume. | `config/app.php:6-7`, `core/Application.php:65-67` | P3 |

### Hallazgos menores
- Prefijo `realpath` sin separador final (`str_starts_with($real, $base)`) en `core/Router.php:48` y `core/Renderer.php:124`: endurecer con `DIRECTORY_SEPARATOR` (riesgo teórico de sibling con prefijo común).
- `errorResponse()` vuelve a renderizar el layout `app` que pudo ser la causa del fallo (`core/Application.php:89`): falta fallback sin layout.
- `DatastarAdapter::readSignals()` lee superglobales en lugar del objeto `Request` (acoplamiento; menos testeable): `core/DatastarAdapter.php:17-27`.
- `Request::header()` no normaliza las claves si el objeto se construye manualmente con headers capitalizados (`core/Request.php:76-79`).
- Inconsistencia documental: `rfc-003.md:4` dice “MVP v0.1.0” pero `rfc-003.md:6` declara `Version: 0.2.0`.
- Solo hay `.htaccess` para Apache (`public/.htaccess`); no hay instrucciones ni router para `php -S`/nginx — DX de la demo.

## 4. Plan propuesto (no ejecutado — requiere salir de modo Plan)

### P1 — Estabilizar el contrato
1. Tests PHPUnit de caracterización usando `Application::handle()` sin servidor: full/SPA, 404, **405 con header `Allow`** (resolver ruta primero, método después, para distinguir 404 de 405), router estático-vs-dinámico, traversal, query strings.
2. Smoke tests de navegador para los 6 escenarios de `rfc-002.md:163-169`: navegación/historial/título, nodos del layout persistente intactos, patch de elementos/signals vía SSE, supervivencia de estado del Web Component, fallback sin JS, errores 404/405/500.
3. `try/finally` en los tres `ob_start()` del `Renderer` (página, layout, slot de componente) para cerrar buffers ante excepciones.

### P2 — Navegación y Web Components
1. Decidir e implementar: morphing real de `#stardato-page` vía Datastar, o documentar `innerHTML` como simplificación aceptada (asumiendo pérdida de estado intra-página y no ejecución de scripts de fragmento).
2. Guardar/restaurar scroll por entrada de historial (`pushState` con posición, restauración en `popstate`).
3. Completar el contrato del Web Component: `disconnectedCallback`/`attributeChangedCallback`, escape de `label` (o construcción DOM sin `innerHTML` con datos), y un consumidor `data-on:pad-change` en la demo que demuestre “events up”.

### P3 — Empaquetado y documentación
1. Decidir la identidad del repo: librería publicable (p. ej. `stardato/stardato`, `type: library`) vs app demo de referencia (`stardato/frame-spa-hyper`, `type: project`), y separar o documentar demo y core en consecuencia.
2. Canonizar la API de plantillas (`$e`/`$component` variables vs funciones `e()`/`component()`) y corregir los snippets de `rfc-003.md` §7–§8 (incl. el ejemplo `button` con `$props`).
3. Alinear estructura con la spec o actualizar la spec: `resources/` vs `public/assets/`, layouts anidados en alcance o fuera del MVP explícitamente.
4. Pinchar versiones de Datastar (SDK PHP `^1.0.3` y bundle JS concreto o local, con SRI si CDN), `debug=false` por defecto, `README` (cómo correr con Apache/WAMP y con `php -S`), `LICENSE`.

## 5. Preguntas abiertas para el agente analizador

1. ¿Este repo debe ser la librería `stardato/stardato` o la app demo que consume el core? ¿Cómo se resuelve la contradicción entre `rfc-001.md:90` (`vendor/stardato/core`) y el `composer.json` actual?
2. ¿Se acepta `innerHTML` como estrategia de navegación del MVP, o el morphing Datastar de `#stardato-page` es requisito bloqueante? ¿Qué pasa con scripts de página y estado de Web Components al navegar?
3. ¿Cuál es la API canónica de plantillas: variables `$e`/`$component` (implementación) o funciones `e()`/`component()` (snippets RFC)? ¿Se implementa helper global o se corrigen los RFC?
4. ¿Los layouts anidados entran en el MVP (`rfc-001.md:108`) o quedan post-MVP como sugiere `rfc-002.md:88`?
5. ¿Qué framework de tests de navegador se prefiere (Playwright/Pest/Dusk) para los escenarios obligatorios de `rfc-002.md:163-169`?

## 6. Criterios de aceptación sugeridos para cerrar el MVP formal

- Suite automatizada verde: unit/feature del core + navegador con los 6 escenarios de `rfc-002.md:163-169`.
- 404/405/500 correctos en modo full y SPA (con `Allow` en 405).
- Sin fugas de buffer ante excepciones en páginas, layouts y slots (test que fuerce excepción y verifique respuesta de error íntegra).
- Navegación SPA sin destruir `#stardato-app`, Back/Forward con URL, título y scroll correctos.
- Web Component de ejemplo sobreviviendo a un patch Datastar de su entorno, con eventos consumidos por Datastar.
- Repo ejecutable desde cero siguiendo solo el `README`, sin Node en producción.
