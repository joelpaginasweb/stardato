ks.md
### Tasks

### Roadmap & Status
- [x] Minimal PHP UI core (file-based routing with `[param]`, `404`/`405`, isolated `Renderer`, safe output buffering)
- [x] Official `starfederation/datastar-php` SSE integration (`datastar-patch-elements` & `datastar-patch-signals`)
- [x] SPA navigation engine (`navigation.js`) with Datastar morphing on `#stardato-page`, `History API`, scroll restoration & `View Transitions`
- [x] Native Web Components contract (`data-ignore-morph` + `CustomEvent` *"Props down, events up"*)
- [x] PHPUnit Unit & Feature test suite (`Application::handle()`)
- [x] **P3 Hardening & Packaging** ([`plan-close-clean.md`](../archive-done/plan-close-clean.md)): `Vary: X-Stardato-Navigation`, strict `realpath` prefix guards, pinned `starfederation/datastar-php ^1.0.3`, safe error fallback — 38 tests OK (2026-12-23)

- [x] **Reference Demo SPA** ([`plan-build-demoSPA.md`](../archive-done/plan-build-demoSPA.md)): TaskBoard/Workspace SPA with live Datastar filtering, reactive validation & external API consumption — 53 PHPUnit tests OK, 14 Playwright E2E passed (2026-12-24)
- [x] **Browser E2E Tests:** Playwright suite ([`tests/e2e/stardato.spec.js`](../../tests/e2e/stardato.spec.js)) covering navigation, layout persistence, morphing protection & no-JS fallback — 7 passed (2026-12-23); 500 evidenced via PHPUnit (`ApplicationTest::testInternalServerError*`)
- [x] **Upgrade v2 — Next-Gen DX & Multi-Backend BFF** ([`plan-upgrade-v2.md`](../archive-done/plan-upgrade-v2.md)): `ApiClient` concurrente (Laravel/Symfony/ASP.NET), nested layouts, Streaming SSR, prefetch, ergonomía de componentes/Web Components y seguridad CSRF/CSP — Fases 1–5 done 2026-12-24 (117 PHPUnit OK, 25 Playwright passed)
- [x] **Streaming `$defer` frontier & BFF `Set-Cookie` relay** ([`plan-streaming-BFF.md`](../archive-done/plan-streaming-BFF.md)): document sequential `$defer` producers with internal `$api->concurrent()` fan-out, and opt-in `api.forward_set_cookie` relay of API `Set-Cookie` to the browser (default off) — 131 PHPUnit OK, 25 Playwright passed (2026-12-24)


- [ ] **Future Multi-Backend Adapters:** Reuse the `navigation.js` + `#stardato-page` client contract for **Go**, **Rust**, or **ASP.NET Core**

**Execution order:**  1) `plan-build-demoSPA.md` (reference Demo SPA, done and archived 2026-12-24) → 2) `plan-upgrade-v2.md` (Fases 1–5, done and archived 2026-12-24) → 3) `plan-streaming-BFF.md` (Streaming/BFF fixes, done and archived 2026-12-24) → 4) Future Multi-Backend Adapters. (`plan-close-clean.md` done and archived 2026-12-23; Browser E2E tests done, see above.)