# Resumen de revisión — Stardato primera versión (pendientes)

**Fecha:** 2026-12-22 · **Depurado:** 2026-12-23
**Repo revisado:** `C:\wamp64\www\stardato-frameSPA-hyper`
**Status:** in-progress

> **Notas de depuración (2026-12-23):** (1) Se eliminaron los conceptos ya implementados en el repo —la antigua §2 «Lo que cumple» y las brechas **B2–B6**— conservando solo lo no implementado o parcial, con los ID originales. (2) Se eliminaron además los conceptos **duplicados con `.agents/specs/plan-close-clean.md`**, que es el documento canónico para esos conceptos (sus §1.2, §1.3, §1.4, §2, §3 y §4): prefijo estricto de `realpath`, fallback de `errorResponse()`, pin de `starfederation/datastar-php`, `debug=false`, bundle JS `@v1.0.5`, higiene `LICENSE`/`README`/`.gitignore`, alineación de snippets de `rfc-003.md` (closures `$e`/`$component`, `$props`, assets en `public/assets/`), ejecución con WAMP/`php -S` documentada en el README y verificación con `vendor/bin/phpunit`. La antigua brecha **B8** era íntegramente uno de esos duplicados y se retiró por completo.

---

## 1. Veredicto ejecutivo

El core ya superó la fase de spike en los contratos P1/P2. **Todavía no es un core estable**: quedan pendientes la verificación en navegador, los layouts seleccionables/anidados y la decisión de identidad del repo.

- Faltan los smoke tests de navegador obligatorios de `rfc-002.md:161-169`.
- No hay forma de que una página elija layout ni composición de layouts anidados.
- La identidad de empaquetado del repo sigue ambigua (librería vs app demo).
- Hay config declarada que el core nunca consume (`navigation.*`, `name`) y dos acoplamientos menores (`readSignals()` sobre superglobales, normalización de headers en `Request`).

## 2. Brechas pendientes

| ID | Brecha | Evidencia | Prioridad sugerida |
|---|---|---|---|
| B1 | **Verificación en navegador — resuelta (2026-12-23).** Los 6 escenarios de navegador de `rfc-002.md:161-169` están automatizados en Playwright (7 passed) y el 500 de `Application` en modo full/SPA tiene test PHPUnit propio; ver «Evidencia de verificación registrada» en §5. | `tests/` (solo PHPUnit/`Application::handle()` en memoria); `tests/e2e/stardato.spec.js`; evidencia en §5 | P1 |
| B7 | **Layouts anidados/seleccionables ausentes.** `Application` hardcodea `renderLayout('app', ...)`; no hay forma de que una página elija layout ni composición de layouts secundarios en servidor (`rfc-001.md:42,108`; `rfc-002.md:88` deja la persistencia secundaria para después del MVP, pero la composición tampoco existe). | `core/Application.php:57,91`; único layout: `layouts/app.php` | P2/P3 |
| B9 | **Identidad/empaquetado ambiguo (parcial).** El repo local sigue siendo `type: project`, nombre `stardato/frame-spa-hyper`, con el core incluido, mientras `rfc-001.md:90` describe el core como dependencia Composer `vendor/stardato/core`; el JS de Datastar se carga desde CDN sin SRI (ni bundle local). | `composer.json:2-8`, `layouts/app.php:9` | P3 |
| B10 | **Config declarada no consumida.** La config `navigation.enabled/transitions` de `rfc-003.md:283-286` no existe ni se usa; `config/app.php:name` tampoco se consume (el core solo lee `paths` y `debug`). | `config/app.php:5-13`, `core/Application.php:27,63` | P3 |

### Hallazgos menores

- `DatastarAdapter::readSignals()` lee superglobales en lugar del objeto `Request` (acoplamiento; menos testeable): `core/DatastarAdapter.php:17-27`.
- `Request::header()` no normaliza las claves si el objeto se construye manualmente con headers capitalizados (`core/Request.php:9-16,76-79`): solo se normaliza la clave buscada, no las almacenadas.
- Inconsistencia documental: `rfc-003.md:4` dice “MVP v0.1.0” pero `rfc-003.md:6` declara `Version: 0.2.0`.

## 3. Plan pendiente

### P1 — Resto por estabilizar

1. Smoke tests de navegador para los 6 escenarios de `rfc-002.md:163-169`: navegación/historial/título, nodos del layout persistente intactos, patch de elementos/signals vía SSE, supervivencia de estado del Web Component, fallback sin JS, errores 404/405/500.
2. Test de caracterización del 500 de `Application` en modo full y SPA.

### P3 — Empaquetado y documentación

1. Decidir la identidad del repo: librería publicable (p. ej. `stardato/stardato`, `type: library`) vs app demo de referencia (`stardato/frame-spa-hyper`, `type: project`), y separar o documentar demo y core en consecuencia.
2. Decidir si los layouts anidados/seleccionables entran en alcance (ver B7).
3. Bundle JS de Datastar local o con SRI si se sirve por CDN.

## 4. Preguntas abiertas para el agente analizador

1. ¿Este repo debe ser la librería `stardato/stardato` o la app demo que consume el core? ¿Cómo se resuelve la contradicción entre `rfc-001.md:90` (`vendor/stardato/core`) y el `composer.json` actual?
2. ¿Los layouts anidados entran en el MVP (`rfc-001.md:108`) o quedan post-MVP como sugiere `rfc-002.md:88`?
3. ¿Qué framework de tests de navegador se prefiere (Playwright/Pest/Dusk) para los escenarios obligatorios de `rfc-002.md:163-169`?

## 5. Criterios de aceptación pendientes para cerrar el MVP formal

- Los 6 escenarios de `rfc-002.md:163-169` verificados en navegador: navegación SPA sin destruir `#stardato-app`, Back/Forward con URL, título y scroll correctos, patch de elementos/signals vía SSE, Web Component sobreviviendo a un patch Datastar de su entorno con eventos consumidos por Datastar, fallback sin JS y errores 404/405/500 correctos en modo full y SPA.
- Identidad del repo decidida y reflejada en `composer.json` y en la documentación del proyecto.

### Evidencia de verificación registrada

- **2026-12-23 — Escenarios de navegador (criterio 1):** `tests/e2e/stardato.spec.js` (Playwright, `npm test` en `tests/e2e/`) — **7 passed**: navegación SPA sin destruir `#stardato-app` (mismo nodo DOM) con back/forward y título, restauración de scroll en `popstate`, patch SSE de elementos + signals, supervivencia del `stardato-pad` ante un patch con consumo de `pad-change`, fallback sin JS, y 404/405 full + SPA. El 500 se evidencia con PHPUnit (abajo), sin ruta de error en producción.
- **2026-12-23 — 500 (parte del criterio 1):** `tests/Feature/ApplicationTest.php::testInternalServerErrorFullDocumentHidesExceptionMessage` y `::testInternalServerErrorSpaReturnsDatastarPatchElements` (fixture temporal, sin rutas rotas en producción). Suite completa: `vendor/bin/phpunit` → OK (33 tests, 104 assertions).
- Pendiente para cerrar este plan: criterio 2 (identidad del repo) y las brechas B7/B9/B10 no cubiertas por esta evidencia.
