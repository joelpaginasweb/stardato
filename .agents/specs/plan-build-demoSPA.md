# Plan — Demo SPA Real con Stardato (Validación Hypermedia vs React)

**Status:** pending

**Objetivo:** Construir una aplicación SPA funcional y realista sobre Stardato que demuestre en la práctica la fluidez, reactividad y experiencia de usuario de una SPA moderna (comparable a React + Next.js), utilizando únicamente **PHP 8.3+**, **Datastar**, **APIs nativas del navegador** y **Web Components nativos**.

---

## 1. Concepto de la Demo: Workspace / Gestor de Tareas & Catálogo

Una mini-aplicación de productividad con **layout persistente** (barra lateral + cabecera con estado global) y múltiples vistas navegables sin recarga:

- `/` — **Resumen (Dashboard):** Métricas rápidas, actividad reciente y acceso rápido.
- `/tasks` — **Gestor de tareas interactivo:** Búsqueda en tiempo real, filtros por estado (`Todas`, `Pendientes`, `Completadas`), creación y cambio de estado sin recargar.
- `/tasks/[id]` — **Detalle de tarea:** Ruta dinámica con edición y notas.
- `/settings` — **Preferencias / Acerca:** Demostración de transición visual y persistencia del shell `#stardato-app`.

---

## 2. Arquitectura desacoplada (UI-Only)

Siguiendo estrictamente `AGENTS.md`:
- `core/` **no** añade base de datos, ORM, modelos ni autenticación.
- Para simular un backend externo real (equivalente a consumir una API REST de Laravel, Symfony o **ASP.NET Core**), los datos de la demo vivirán en un repositorio JSON/archivo de ejemplo externo al `core/` (o un pequeño endpoint HTTP simulado), consumido por las páginas PHP igual que un frontend React consume una API.

---

## 3. Capacidades SPA a demostrar

1. **Navegación SPA instantánea y Layout persistente:**
   - Barra lateral y cabecera en `layouts/app.php` que no se destruyen ni reinician al cambiar entre `/`, `/tasks`, `/tasks/[id]` y `/settings`.
   - Morphing de `#stardato-page` mediante Datastar, actualización de `<title>`, `View Transitions API` y restauración de scroll en `popstate`.
2. **Reactividad y filtrado en vivo con Datastar (SSE):**
   - Barra de búsqueda (`data-bind` + `data-on:input__debounce`) y botones de filtro que consultan a PHP y actualizan únicamente la lista de tareas vía `datastar-patch-elements` y contadores vía `datastar-patch-signals`.
3. **Formularios Hypermedia con validación:**
   - Crear o actualizar una tarea enviando datos al servidor PHP; si hay errores (ej. título vacío), PHP devuelve únicamente el bloque de errores vía SSE sin perder lo escrito ni recargar la página.
4. **Web Component nativo práctico (`60 FPS`):**
   - Un componente aislado (ej. `<stardato-priority-slider>` o `<stardato-board-notes data-ignore-morph>`) con estado interno fluido que sobrevive a las actualizaciones SSE de Datastar y emite `CustomEvent`s consumidos por `data-on:*` (*Props down, events up*).
5. **Progressive Enhancement (Fallback sin JavaScript):**
   - Desactivando JavaScript en el navegador, los enlaces entre rutas y la visualización/envío básico de páginas siguen funcionando mediante peticiones HTTP tradicionales.

---

## 4. Criterios de éxito y comparativa

1. **Tests automatizados (`tests/`):**
   - Pruebas PHPUnit en `ApplicationTest` cubriendo las nuevas rutas (`/tasks`, `/tasks/[id]`), creación/validación y respuestas SSE de filtrado.
2. **Métricas verificables en navegador (DevTools):**
   - Peso total de JavaScript cargado en el cliente (Datastar + `navigation.js` + Web Component) comparado frente a un bundle base equivalente en React.
   - Cero errores en consola, cero recargas completas en navegación interna y cero dependencias de Node.js en producción.
