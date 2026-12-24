# Plan — Corrección de limitaciones v2: Streaming SSR `$defer` y propagación BFF bidireccional

**Status:** pending
**Source:** `README.md` (bugs reportados post-`plan-upgrade-v2.md`), `core/Application.php`, `core/ApiClient.php`, `core/ApiResponse.php`

## Context

Tras verificar `plan-upgrade-v2.md` (Fases 1–5 completadas, 117 PHPUnit + 25 Playwright OK), el `README.md` documenta dos limitaciones que no están resueltas y conviene cerrar antes de subir al remote:

1. **Streaming SSR secuencial en `$defer`:** `Application::handle()` (líneas 84–98) ejecuta los productores `$defer` en orden estricto uno tras otro. Es una limitación natural de PHP sin Fibers/event-loop; si una página necesita varias llamadas externas independientes, la composición de la página se bloquea en cascada. La mitigación inmediata es documentar que cada productor puede fan-out interno con `$api->concurrent()`, pero el plan debe dejar clara esta frontera y, si es posible, añadir un helper de concurrencia para productores.
2. **Propagación BFF solo de ida:** `ApiClient::forRequest()` reenvía al backend externo un allowlist de headers entrantes (`Authorization`, `Cookie`, `Accept-Language`), pero `Application::errorResponse()` y el flujo SPA no capturan ni reenvían `Set-Cookie` de la respuesta de la API hacia el navegador. Si el backend externo autentica con cookies HttpOnly a través de Stardato como proxy BFF, la autenticación no funciona en el navegador.

## Requirements

- [ ] Mantener UI-only estricto: sin sesiones propias, sin base de datos, sin segundo motor de reactividad, sin Node.js en producción.
- [ ] `ApiResponse` debe exponer los headers de respuesta (especialmente `set-cookie`) para que `Application` pueda decidir reenviarlos al cliente cuando proceda.
- [ ] `Application` debe contar con una opción de configuración (ej. `api.forward_set_cookie => true`) que active el reenvío controlado de `Set-Cookie` de llamadas API al cliente, respetando `HttpOnly`/`Secure`/`SameSite` sin interpretar el valor (Stardato no gestiona auth).
- [ ] `$defer` en `Application` debe permitir que cada productor llame internamente a `$api->concurrent()` y documentar que las llamadas independientes dentro de un mismo productor no se secuencian en el shell de Stardato.
- [ ] Añadir un helper opcional `$api->concurrent($specs)` ya existe; verificar que los productores `$defer` pueden usarlo sin bloquear a otros productores del mismo shell.

## Out of scope

- Implementar Fibers, event loops o concurrencia real multi-hilo en PHP (fuera del alcance de `core/`).
- Gestión de sesiones, login propio o interpretación de cookies (Stardato sigue siendo sessionless).
- Reenvío automático de `Set-Cookie` sin opt-in explícito (`api.forward_set_cookie` debe ser opt-in y desactivado por defecto).
- Cambios en `datastar-php` oficial ni en el protocolo SSE.

## Tasks

- [ ] Agregar método público a `ApiResponse` para obtener headers de respuesta sin modificar el cuerpo (ej. `headers()` ya existe; documentar/asegurar que `set-cookie` se conserva).
- [ ] Modificar `Application` para capturar la respuesta de llamadas BFF cuando el opt-in `api.forward_set_cookie` esté activo y reenviar `Set-Cookie` al cliente en el `Response` final (full document y SPA patch), aplicando sanitización básica (no reenviar encabezados peligrosos si se decide futuro).
- [ ] Añadir `api.forward_set_cookie => false` por defecto en `config/app.php`.
- [ ] Documentar en `README.md` la frontera de `$defer`: productores secuenciales entre sí; concurrencia interna vía `$api->concurrent()` dentro de cada productor.
- [ ] Documentar en `README.md` la propagación BFF de `Set-Cookie` opt-in y la recomendación Bearer / auth directa contra la API para evitar el proxy de cookies.
- [ ] Añadir tests PHPUnit que verifiquen: (a) `ApiResponse` conserva `set-cookie`; (b) `Application` reenvía `Set-Cookie` solo cuando `api.forward_set_cookie => true`; (c) `$defer` ejecutan productores en orden pero cada uno puede hacer llamadas concurrentes internas.

## Acceptance criteria

- [ ] Test PHPUnit: `ApiResponse` devuelve el array de headers incluido `set-cookie`.
- [ ] Test PHPUnit: `Application` con `api.forward_set_cookie => true` y una página que llama a una API externa con `Set-Cookie` incluye ese header en el `Response` final (documento completo y modo SPA).
- [ ] Test PHPUnit: `Application` con `api.forward_set_cookie => false` (default) NO incluye `Set-Cookie` de la API en la respuesta al cliente.
- [ ] Test PHPUnit: dos productores `$defer` en una página se ejecutan en orden de registro; dentro de cada productor, `$api->concurrent([...])` resuelve múltiples endpoints en un solo round-trip de transporte (transport fake inyectable).
- [ ] `README.md` actualizado con las dos fronteras documentadas.

## Verification evidence

- Command: `vendor/bin/phpunit` (Windows: `vendor\bin\phpunit`)
- Tests: `tests/Unit/ApiClientTest.php`, `tests/Unit/ApiResponseTest.php` (nuevo), `tests/Feature/ApplicationTest.php`
- Result: <pendiente al ejecutar>
