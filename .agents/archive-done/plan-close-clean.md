# Plan P3 — Cierre Técnico, Higiene del Repositorio y Documentación

**Status:** verified

**Objetivo:** Resolver los puntos pendientes de prioridad P3 y hallazgos menores de `.agents/specs/plan-opencode-stardato.md`, dejando el `core/` endurecido, el repositorio limpio y listo para construir la Demo SPA.

---

## 1. Endurecimiento de `core/` y configuración

1. **Header `Vary: X-Stardato-Navigation` (`core/Application.php`):**
   - Incluir `Vary: X-Stardato-Navigation` tanto en respuestas de documento completo (`layouts/app.php`) como en respuestas SPA (`DatastarAdapter`) y respuestas de error, evitando que la caché del navegador mezcle HTML completo con streams SSE de la misma URL.
2. **Prefijo estricto en `realpath` (`core/Router.php` y `core/Renderer.php`):**
   - Verificar `str_starts_with($realFile, $this->pagesDir . DIRECTORY_SEPARATOR)` (y equivalente en `Renderer::resolveSafe`) para evitar falsos positivos con directorios hermanos que compartan prefijo.
3. **Fallback seguro en `Application::errorResponse()` (`core/Application.php`):**
   - Envolver `$renderer->renderLayout('app', ...)` en `try/catch` para que, si el propio layout falla, se devuelva el HTML mínimo de error sin provocar un segundo fallo.
4. **Versionado y configuración por defecto (`composer.json`, `config/app.php`, `layouts/app.php`):**
   - Fijar `starfederation/datastar-php` a `^1.0.3` en `composer.json`.
   - Cambiar `'debug' => false` por defecto en `config/app.php` (o documentar su activación solo en desarrollo local).
   - Mantener fijada la versión explícita del bundle de Datastar JS en `layouts/app.php` (`@v1.0.5`).

---

## 2. Higiene del repositorio y documentación

1. **`.gitignore`:**
   - Ignorar `vendor/`, `.phpunit.result.cache` y archivos locales de entorno/IDE si aparecen.
2. **`LICENSE`:**
   - Añadir licencia **MIT** en la raíz (según lo definido en `.agents/rfcs/rfc-001.md`).
3. **`README.md`:**
   - Explicar qué es Stardato (UI/SPA Hypermedia framework, no full-stack).
   - Requisitos (`PHP 8.3+`, `Composer`).
   - Cómo ejecutar el proyecto en **WAMP/Apache** y con el servidor integrado de PHP (`php -S localhost:8000 -t public`).
   - Cómo ejecutar la suite de pruebas (`vendor\bin\phpunit`).
4. **Limpieza de archivos temporales:**
   - Eliminar artefactos temporales de depuración y planes ya ejecutados (`bug-plan.png`, `plan.md`, `plan-layer-client-SPA-WComp.md`).

---

## 3. Alineación de `.agents/rfcs/rfc-003.md`

1. Actualizar los ejemplos de `.agents/rfcs/rfc-003.md` para que coincidan con la implementación real del MVP:
   - Closures de plantilla `$e(...)`, `$component(...)`, `$url(...)`, `$setTitle(...)` y acceso a `$props` en componentes.
   - Ubicación actual de los assets en `public/assets/`.

---

## 4. Verificación

- Ejecutar `php -l` en todos los archivos PHP de `core/`, `pages/`, `layouts/`, `components/` y `tests/`.
- Añadir tests en `tests/Feature/ApplicationTest.php` verificando `Vary: X-Stardato-Navigation` y el fallback de error cuando falla el layout.
- Ejecutar `vendor\bin\phpunit` y confirmar el 100 % de las pruebas en verde.

---

## 5. Evidencia de verificación (2026-12-23)

- **§1.1 `Vary`** — Default en `DatastarAdapter::sse()` (cubre SPA, error SPA y SSE de páginas) + explícito en documento completo y error full-doc en `Application`. Tests nuevos: `testFullDocumentHasVaryHeader`, `testSpaNavigationHasVaryHeader`, `testErrorResponsesHaveVaryHeader`.
- **§1.2 Prefijo estricto** — `Router` y `Renderer::resolveSafe` comparan contra `$base . DIRECTORY_SEPARATOR`.
- **§1.3 Fallback** — `errorResponse()` envuelve `renderLayout('app', ...)` en `try/catch` y devuelve HTML mínimo preservando status y `Vary`. Tests nuevos: `testErrorResponseFallsBackToMinimalHtmlWhenLayoutThrows`, `testInternalServerErrorFallsBackToMinimalHtmlWhenLayoutThrows`.
- **§1.4 Versiones/config** — `composer.json`: `starfederation/datastar-php ^1.0.3` (lock ya en `1.0.3`; `composer update --lock` + `composer validate` OK). `config/app.php`: `debug => false`. Bundle `@v1.0.5` ya fijado en `layouts/app.php` (sin cambio).
- **§2 Higiene** — `.gitignore` ya ignoraba `vendor/` y `.phpunit.result.cache` (se añadieron `.env`, `.idea/`, `.vscode/`); `LICENSE` MIT y `README.md` (no full-stack, requisitos, WAMP/`php -S`, `vendor\bin\phpunit`) ya existían conformes; los temporales listados no existen en el repo.
- **§3 `rfc-003.md`** — Ejemplos alineados a closures `$e/$component/$url/$setTitle`, `$props` en componentes y assets en `public/assets/` (fuera `resources/`).
- **§4 Verificación ejecutada** — `php -l` recursivo sobre `core/`, `pages/`, `layouts/`, `components/` y `tests/`: **19 archivos, 0 fallos**. `vendor\bin\phpunit`: **OK (38 tests, 124 assertions)**, 100 % en verde.
- **Desviación anotada (SDD)** — El resumen de `.agents/specs/tasks.md` mencionaba «Composer library packaging», ausente del cuerpo de este plan: la identidad librería-vs-demo (`type: project` vs `library`) sigue como decisión abierta B9 en `.agents/specs/plan-opencode-stardato.md` y se retiró de la descripción de esta task al cerrarla.
