# Stardato

> **A Hypermedia-first UI framework for building next-generation Single Page Applications (SPAs) with PHP 8.3+, Datastar, native browser APIs, and native Web Components.**

[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Datastar](https://img.shields.io/badge/Hypermedia-Datastar-4F46E5)](https://data-star.dev/)
[![Status](https://img.shields.io/badge/status-early%20prototype-orange)](#roadmap--status)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

> **Status:** Early Prototype (`v0.2.0-dev`). The minimal core, Datastar SSE integration, SPA morphing navigation, Web Component isolation demo, and PHPUnit test suite are up and running. Looking for contributors!

---

## Why Stardato?

Modern SPA development often forces teams into heavy client-side stacks—Virtual DOM reconciliation, JSON-to-HTML hydration, client-side routers, state libraries, and mandatory Node.js build pipelines.

**Stardato** takes a different path, returning to the **Hypermedia paradigm**:
- **The server renders HTML**; the browser updates only what changed.
- **React/Next.js-like developer experience** (file-based routing, persistent layouts, reusable components with props & slots, instant SPA navigation, reactive UI) without React, Virtual DOM, or Node.js in production.
- **Frontend / UI-only by design:** Stardato is **not** a full-stack backend framework. It has no ORM, no database layer, no authentication system, and no generic middleware pipeline. Your pages consume data from any PHP library (Laravel, Symfony, vanilla PHP) or any external API (ASP.NET Core, Go, Rust, Node)—just like React consumes an API.

---

## Architecture & Minimal Stack

**Golden Rule:** Datastar is the **only** mandatory browser library. Everything else relies on native web standards or minimal, transparent PHP code.

| Layer | Technology | Responsibility |
|---|---|---|
| **Server UI Engine** | PHP 8.3+ & [`starfederation/datastar-php`](https://github.com/starfederation/datastar-php) | File-based UI routing (`pages/`), persistent & nested layouts (`layouts/`), isolated PHP components (`components/`), and SSE responses (`datastar-patch-elements`, `datastar-patch-signals`). |
| **Browser Hypermedia Engine** | [Datastar](https://data-star.dev/) | Declarative requests (`@get`, `@post`), reactive signals (`data-signals`), SSE streams, and DOM morphing. |
| **SPA Navigation** | Vanilla JS (`public/assets/navigation.js`) | Link interception, `History API` (`pushState` / `popstate`), scroll restoration, `AbortController`, and optional `View Transitions API`. |
| **60 FPS Complex Controls** | Native Web Components | Isolated Custom Elements (`CustomEvent`, optional Shadow DOM) used **only on demand** (editors, canvas, charts, drag-and-drop), protected from morphing via `data-ignore-morph`. |
| **Styling & Bundling** | Modern CSS + optional Vite | Native CSS / Tailwind v4. Vite is strictly optional; **Node.js is never required in production**. |

### Three Server Response Modes
1. **Full Document:** Direct URL load, refresh, or JS disabled → complete HTML wrapped in `layouts/app.php`.
2. **SPA Navigation (`X-Stardato-Navigation: 1`):** Streams `datastar-patch-elements` targeting `#stardato-page` + `X-Stardato-Title`, keeping the `#stardato-app` persistent shell intact.
3. **Datastar Interaction:** Returns SSE (`datastar-patch-elements` / `datastar-patch-signals`) via `DatastarAdapter`.

---

## Quick Start

### Requirements
- **PHP 8.3+**
- **Composer 2.x**

### Installation & Local Run

```bash
git clone https://github.com/stardato/stardato.git
cd stardato
composer install
```

Run with PHP's built-in server:

```bash
php -S localhost:8000 -t public
```

Then open `http://localhost:8000` in your browser.

*(If using **WAMP / Apache**, make sure `mod_rewrite` is enabled—`public/.htaccess` handles clean URL routing automatically, including subdirectory setups.)*

### Run Automated Tests

```bash
vendor/bin/phpunit
```
*(Windows: `vendor\bin\phpunit`)*

---

## Project Structure

```text
stardato/
├── core/               # Minimal PHP UI core (7 focused classes)
│   ├── Application.php
│   ├── Router.php
│   ├── Request.php
│   ├── Response.php
│   ├── Renderer.php
│   ├── DatastarAdapter.php
│   └── HttpException.php
├── pages/              # File-based UI routes (index.php, products/[id].php, api/server-ping.php)
├── layouts/            # Persistent HTML shells (app.php with #stardato-app & #stardato-page)
├── components/         # Reusable PHP UI components (props + slots)
├── public/             # Web root (index.php, .htaccess, assets/navigation.js, assets/stardato-pad.js)
├── config/             # Minimal UI configuration (app.php)
├── tests/              # PHPUnit Unit & Feature suites
└── .agents/            # Architectural RFCs (rfc-001..003) & technical review notes
```

---

## How It Works

A page in `pages/index.php` combines PHP components, Datastar reactive signals, and an isolated native Web Component:

```php
<?php $setTitle('Inicio — Stardato SPA'); ?>

<div data-signals="{ count: 0 }">
    <p>Contador: <strong data-text="$count"></strong></p>
    <button data-on:click="$count++">+1 Local</button>
    <button data-on:click="@get('<?= $e($url('/api/server-ping')) ?>')">
        Ping PHP Server (SSE)
    </button>
    <div id="server-output">Waiting for server...</div>
</div>

<!-- Stateful 60 FPS Web Component protected from DOM morphing ("Props down, events up") -->
<div data-signals="{ padNote: '' }" data-on:pad-change="$padNote = evt.detail.note">
    <stardato-pad data-ignore-morph label="Estado local 60 FPS"></stardato-pad>
    <strong data-text="$padNote"></strong>
</div>
```

And `pages/api/server-ping.php` streams DOM & signal patches using the official Datastar PHP SDK:

```php
<?php
$signals = $datastar->readSignals();
$next = (int) ($signals['count'] ?? 0) + 1;
$time = date('H:i:s');

return $datastar->sse(static function ($sse) use ($next, $time): void {
    $sse->patchElements("<div id=\"server-output\">PHP SSE at <strong>$time</strong> · count: <strong>$next</strong></div>");
    $sse->patchSignals(['count' => $next]);
});
```

---

## Contributing

We welcome contributors who share a passion for **Hypermedia, clean PHP, and web standards over bloat**.

Before making changes, please read:
1. [`AGENTS.md`](AGENTS.md) — Core rules, strict boundaries (what Stardato is and is not), and coding conventions.
2. [`.agents/rfc-001.md`](.agents/rfc-001.md), [`.agents/rfc-002.md`](.agents/rfc-002.md), [`.agents/rfc-003.md`](.agents/rfc-003.md) — Vision, technical contracts, and MVP specification.

### Roadmap & Status
- [x] Minimal PHP UI core (file-based routing with `[param]`, `404`/`405`, isolated `Renderer`, safe output buffering)
- [x] Official `starfederation/datastar-php` SSE integration (`datastar-patch-elements` & `datastar-patch-signals`)
- [x] SPA navigation engine (`navigation.js`) with Datastar morphing on `#stardato-page`, `History API`, scroll restoration & `View Transitions`
- [x] Native Web Components contract (`data-ignore-morph` + `CustomEvent` *"Props down, events up"*)
- [x] PHPUnit Unit & Feature test suite (`Application::handle()`)
- [ ] **P3 Hardening & Packaging** ([`plan-close-clean-p3.md`](plan-close-clean-p3.md)): `Vary: X-Stardato-Navigation`, strict `realpath` prefix guards, Composer library packaging
- [ ] **Reference Demo SPA** ([`plan-build-demoSPA.md`](plan-build-demoSPA.md)): TaskBoard/Workspace SPA with live Datastar filtering, reactive validation & external API consumption
- [ ] **Browser E2E Tests:** Playwright suite covering navigation, layout persistence, morphing protection & no-JS fallback
- [ ] **Future Multi-Backend Adapters:** Reuse the `navigation.js` + `#stardato-page` client contract for **Go**, **Rust**, or **ASP.NET Core**

### Pull Requests
1. Fork the repository and create a branch for your change.
2. Run the tests with `vendor/bin/phpunit`.
3. Open a Pull Request describing what changed and why.

---

## License

Released under the [MIT License](LICENSE).
