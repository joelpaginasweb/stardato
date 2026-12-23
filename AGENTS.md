# AGENTS.md — Stardato Framework Guidelines

> **Stardato** is a Hypermedia-first UI framework for building next-generation Single Page Applications (SPAs) with **PHP 8.3+**, **Datastar**, **native browser APIs**, and **native Web Components**.

---

## 1. Project Vision & Core Paradigm

Stardato aims to deliver the practical developer experience and SPA fluidity of **React + Next.js** (file-based routes, persistent layouts, reusable components, instant navigation, reactive state, and escapes for rich interactive controls) under the **Hypermedia paradigm**—where the server generates HTML and the client updates only what changed.

**Golden Rule:** Datastar is the **only** mandatory browser library. Everything else relies on native web standards or minimal server-side PHP under our control.

---

## 2. Minimal Stack (No Redundant Pieces)

| Layer | Technology | Responsibility |
|---|---|---|
| **Server UI Engine** | PHP 8.3+ & `starfederation/datastar-php` | File-based UI routing (`pages/`), layouts (`layouts/`), PHP components with props & slots (`components/`), and SSE responses (`datastar-patch-elements`, `datastar-patch-signals`). |
| **Browser Hypermedia Engine** | Datastar | Declarative server requests, local reactive signals (`data-signals`), SSE consumption, and DOM morphing. |
| **SPA Navigation** | Vanilla JS (`navigation.js`) | Link interception, `History API` (`pushState` / `popstate`), scroll handling, and optional `View Transitions API`. |
| **60 FPS Complex Controls** | Native Web Components | Isolated Custom Elements (`CustomEvent`, optional Shadow DOM) used **only on demand** (editors, canvas, charts, complex drag-and-drop). |
| **Styling & Bundling** | Modern CSS + optional Vite | Native CSS / Tailwind v4. Vite is strictly optional; **Node.js is never required in production**. |

---

## 3. Strict Boundaries (Do Not Violate)

### What Stardato IS
- A **frontend / UI-only Hypermedia SPA framework** where PHP acts strictly as the server-side UI rendering engine.

### What Stardato IS NOT (Out of Scope)
Agents **must not** add or design:
- Databases, ORMs, or query builders.
- Models, business-logic controllers, or service providers.
- Authentication systems, user management, or session frameworks.
- Generic backend middleware pipelines or job queues.
- A second reactivity engine, custom Signals system, Virtual DOM, or proprietary template compiler.
- Any competing frontend library (**no HTMX, Alpine.js, Livewire, React, or Vue**).
- A hand-rolled SSE protocol implementation (always use the official `starfederation/datastar-php` SDK).

Business data and persistence live outside Stardato (consumed via external APIs or external PHP libraries, just as React consumes an API).

---

## 4. Architecture & Key Contracts

1. **Three Server Response Modes:**
   - **Full Document:** Direct URL load, refresh, or JS disabled → full HTML wrapped in `layouts/app.php`.
   - **SPA Navigation (`X-Stardato-Navigation: 1`):** Updates `#stardato-page` and `document.title` while preserving the `#stardato-app` persistent shell.
   - **Datastar Interaction:** Returns SSE (`datastar-patch-elements` / `datastar-patch-signals`) via `DatastarAdapter`.
2. **Progressive Enhancement:** All routes use real URLs and must remain functional with JavaScript disabled.
3. **Pure PHP Components:** Plain PHP files rendered in isolated scopes (no raw `extract()`, no Blade-like compilers), with explicit HTML escaping (`htmlspecialchars` UTF-8).
4. **Web Components Contract:** *Props down, events up.* Stateful Custom Elements must be protected from Datastar morphing (e.g., `data-ignore-morph`) and cleanly implement `connectedCallback`, `disconnectedCallback`, and `attributeChangedCallback`.

---

## 5. Repository Map

- `core/` — Minimal PHP UI core (`Application`, `Router`, `Request`, `Response`, `Renderer`, `DatastarAdapter`, `HttpException`). Keep this core small.
- `pages/` — File-based UI routes (`index.php`, `products/[id].php`, etc.).
- `layouts/` — Persistent HTML layout shells (`app.php` with `#stardato-app` and `#stardato-page`).
- `components/` — Reusable PHP UI components.
- `public/` — Web root (`index.php`, `.htaccess`, `assets/`).
- `config/` — Minimal UI configuration (`app.php`).
- `.agents/` — Agent knowledge base. **Every agent must read and review `.agents/` before making any structural change** (see rule 4 in §6):
  - `.agents/rfcs/` — RFCs (`rfc-001.md`, `rfc-002.md`, `rfc-003.md`): vision, technical contracts, and MVP specification.
  - `.agents/specs/` — Pending work plans (to-do): `plan-close-clean.md` (P3 hardening & repo hygiene), `plan-opencode-stardato.md` (pending gaps & decisions from the v1 review), and `plan-build-demoSPA.md` (reference Demo SPA).
  - `.agents/specs/tasks.md` — Task list and framework build roadmap: done/pending status and the order in which the `specs/` plans should be executed.
  - `.agents/archive-done/` — Archived/completed documents (done): superseded material kept for history (e.g. `AGENTS-idea-inicial-stardato-hypermedia.md`), not pending work.

---

## 6. Rules for AI Agents Working in This Repo

1. **Keep the core minimal:** Do not introduce over-engineered abstractions, unnecessary helper classes, or backend framework boilerplate.
2. **Respect security basics:** Always escape dynamic HTML output, prevent path traversal in file resolution, and close output buffers safely (`try/finally`).
3. **Test without a live server when possible:** Use `Application::handle(Request)` for automated PHP tests and `php -l` for syntax verification.
4. **Read and review `.agents/` before structural changes:** Every agent must review the `.agents/` knowledge base before making structural changes — consult `.agents/rfcs/rfc-003.md` for technical specs, `.agents/specs/plan-opencode-stardato.md` for known gaps and pending decisions, `.agents/specs/tasks.md` for the task list and framework build roadmap, and `.agents/specs/plan-close-clean.md` before any P3 hardening/packaging work. Treat `.agents/archive-done/` as historical context only, not as pending work. When a plan is completed, move it from `specs/` to `archive-done/` and update `specs/tasks.md` accordingly.
5. **Spec Driven Development (SDD), minimal loop:** (a) *Spec first* — no structural or behavioral change without a task in `.agents/specs/tasks.md` linked to a plan/spec that authorizes it; (b) *Spec wins* — if code and spec diverge, the spec prevails: update the spec in the same change and note the deviation, never silently drift; (c) *Light traceability* — task → plan (`specs/`, from `.agents/specs/_template.md`) → RFC clause (`rfcs/`), no extra matrices; (d) *Verify against acceptance* — every acceptance criterion needs executable evidence (test or command) recorded in the plan before it is checked; (e) *Evidence-based closure* — a plan only earns `Status: verified`, moves to `archive-done/`, and gets checked in `tasks.md` once its acceptance criteria pass with evidence.



