
### Tasks

### Roadmap & Status
- [x] Minimal PHP UI core (file-based routing with `[param]`, `404`/`405`, isolated `Renderer`, safe output buffering)
- [x] Official `starfederation/datastar-php` SSE integration (`datastar-patch-elements` & `datastar-patch-signals`)
- [x] SPA navigation engine (`navigation.js`) with Datastar morphing on `#stardato-page`, `History API`, scroll restoration & `View Transitions`
- [x] Native Web Components contract (`data-ignore-morph` + `CustomEvent` *"Props down, events up"*)
- [x] PHPUnit Unit & Feature test suite (`Application::handle()`)
- [ ] **P3 Hardening & Packaging** ([`plan-close-clean.md`](plan-close-clean.md)): `Vary: X-Stardato-Navigation`, strict `realpath` prefix guards, Composer library packaging
- [ ] **Pending Gaps & Decisions** ([`plan-opencode-stardato.md`](plan-opencode-stardato.md)): browser verification of the 6 mandatory scenarios, nested/selectable layouts decision, repo identity (library vs demo), unused config, SRI/local Datastar JS bundle
- [ ] **Reference Demo SPA** ([`plan-build-demoSPA.md`](plan-build-demoSPA.md)): TaskBoard/Workspace SPA with live Datastar filtering, reactive validation & external API consumption
- [x] **Browser E2E Tests:** Playwright suite ([`tests/e2e/stardato.spec.js`](../../tests/e2e/stardato.spec.js)) covering navigation, layout persistence, morphing protection & no-JS fallback — 7 passed (2026-12-23); 500 evidenced via PHPUnit (`ApplicationTest::testInternalServerError*`)
- [ ] **Future Multi-Backend Adapters:** Reuse the `navigation.js` + `#stardato-page` client contract for **Go**, **Rust**, or **ASP.NET Core**

**Execution order:** 1) `plan-close-clean.md` (hardening & hygiene) → 2) `plan-opencode-stardato.md` (pending gaps & decisions) → 3) `plan-build-demoSPA.md` (reference Demo SPA) → 4) Browser E2E tests.