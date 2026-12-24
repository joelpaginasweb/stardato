(() => {
    const PAGE_SELECTOR = '#stardato-page';
    const LOADING_ATTRIBUTE = 'data-stardato-loading';
    let activeController = null;
    let navigationSequence = 0;

    function setLoading(sequence, loading) {
        // Only the latest navigation owns the attribute; a superseded one
        // must not clear the state of its replacement.
        if (loading) {
            document.documentElement.setAttribute(LOADING_ATTRIBUTE, 'true');
        } else if (sequence === navigationSequence) {
            document.documentElement.removeAttribute(LOADING_ATTRIBUTE);
        }
    }

    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    function saveScrollPosition() {
        history.replaceState(
            { ...history.state, scrollX: window.scrollX, scrollY: window.scrollY },
            '',
            window.location.href,
        );
    }

    let scrollTicking = false;
    window.addEventListener('scroll', () => {
        if (scrollTicking) return;
        scrollTicking = true;
        requestAnimationFrame(() => {
            scrollTicking = false;
            saveScrollPosition();
        });
    }, { passive: true });

    function scrollToTarget(url, savedState) {
        const target = new URL(url, window.location.origin);

        if (savedState && typeof savedState.scrollY === 'number') {
            window.scrollTo({
                left: typeof savedState.scrollX === 'number' ? savedState.scrollX : 0,
                top: savedState.scrollY,
                behavior: 'instant',
            });
            return;
        }

        if (target.hash) {
            let el = null;
            try {
                el = document.getElementById(decodeURIComponent(target.hash.slice(1)));
            } catch {
                el = null;
            }
            if (el) {
                el.scrollIntoView();
                return;
            }
        }

        window.scrollTo({ top: 0, behavior: 'instant' });
    }

    // Feeds each SSE event to Datastar's own watcher plugins via the same
    // 'datastar-fetch' custom event its fetch action dispatches internally,
    // so morphing stays entirely inside Datastar (no local morph engine).
    function dispatchDatastarPatches(text, container) {
        let applied = 0;

        for (const block of text.split(/\r?\n\r?\n/)) {
            if (!block.trim()) continue;

            let eventType = '';
            const linesByKey = {};

            for (const line of block.split(/\r?\n/)) {
                if (line.startsWith('event:')) {
                    eventType = line.slice('event:'.length).trim();
                    continue;
                }
                if (!line.startsWith('data:')) continue;

                let content = line.slice('data:'.length);
                if (content.startsWith(' ')) content = content.slice(1);

                const sep = content.indexOf(' ');
                const key = sep === -1 ? content : content.slice(0, sep);
                const value = sep === -1 ? '' : content.slice(sep + 1);
                (linesByKey[key] ??= []).push(value);
            }

            if (!eventType.startsWith('datastar')) continue;

            const argsRaw = {};
            for (const [key, lines] of Object.entries(linesByKey)) {
                argsRaw[key] = lines.join('\n');
            }

            document.dispatchEvent(new CustomEvent('datastar-fetch', {
                detail: { type: eventType, el: container, argsRaw },
            }));
            applied++;
        }

        return applied;
    }

    function shouldIntercept(link, event) {
        if (!link || event.defaultPrevented) return false;
        if (event.button !== 0) return false;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
        if (link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return false;

        const target = link.getAttribute('target');
        if (target && target !== '_self') return false;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return false;
        }

        const url = new URL(link.href, window.location.origin);
        if (url.origin !== window.location.origin) return false;

        // Same-page anchor jump
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
            return false;
        }

        return true;
    }

    // Fase 3 prefetching: intent-based (hover/focus) warming of a short
    // in-memory cache keyed by absolute URL. Skipped for save-data users
    // and for the page already being displayed.
    const prefetchCache = new Map();
    const PREFETCH_TTL_MS = 30_000;

    function isPrefetchable(url) {
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin
                && (parsed.protocol === 'http:' || parsed.protocol === 'https:')
                && parsed.href !== window.location.href;
        } catch {
            return false;
        }
    }

    function prefetch(url) {
        if (navigator.connection?.saveData || !isPrefetchable(url)) return;

        const href = new URL(url, window.location.origin).href;
        const existing = prefetchCache.get(href);
        if (existing && existing.expires > Date.now()) return;

        const entry = {
            expires: Date.now() + PREFETCH_TTL_MS,
            promise: (async () => {
                try {
                    const response = await fetch(href, {
                        headers: { 'X-Stardato-Navigation': '1' },
                    });
                    if (response.headers.get('X-Stardato-Redirect')) return null;
                    const rawTitle = response.headers.get('X-Stardato-Title');
                    return {
                        text: await response.text(),
                        title: rawTitle ? decodeURIComponent(rawTitle) : document.title,
                    };
                } catch {
                    return null;
                }
            })(),
        };
        entry.promise.then((data) => {
            if (data === null && prefetchCache.get(href) === entry) {
                prefetchCache.delete(href);
            }
        });
        prefetchCache.set(href, entry);
    }

    // Speculation Rules API complement (Chromium): moderate eagerness
    // prefetches on hover in the browser's own cache. Harmless elsewhere.
    function injectSpeculationRules() {
        if (document.querySelector('script[type="speculationrules"]')) return;

        const urls = [...new Set(
            [...document.querySelectorAll('a[href]')]
                .map((link) => link.href)
                .filter((href) => isPrefetchable(href)),
        )].slice(0, 10);

        if (urls.length === 0) return;

        const script = document.createElement('script');
        script.type = 'speculationrules';
        script.textContent = JSON.stringify({
            prefetch: [{ source: 'document', urls, eagerness: 'moderate' }],
        });
        document.head.appendChild(script);
    }

    // Fase 3 Streaming SSR consumption: apply each SSE block as it
    // arrives instead of buffering the whole response, so deferred
    // regions patch in progressively. Title/URL/scroll settle on the
    // first applied block; falls back to a full navigation when the
    // stream carried no usable patches.
    async function consumeStream(response, targetUrl, { push, state, title }) {
        const container = document.querySelector(PAGE_SELECTOR);
        if (!container) {
            window.location.href = targetUrl.href;
            return;
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder();
        const beforeHtml = container.innerHTML;
        let buffer = '';
        let applied = 0;
        let firstBlock = true;

        const applyChunk = (block) => {
            if (!block.trim()) return;
            if (firstBlock && push) {
                saveScrollPosition();
            }
            try {
                applied += dispatchDatastarPatches(block, container);
            } catch {
                // Counted below; zero/invalid patches trigger the fallback.
            }
            if (firstBlock && applied > 0) {
                firstBlock = false;
                document.title = title;
                if (push) {
                    history.pushState({ url: targetUrl.href }, '', targetUrl.href);
                }
                scrollToTarget(targetUrl.href, push ? null : state);
            }
        };

        for (;;) {
            const { done, value } = await reader.read();
            if (done) break;
            buffer += decoder.decode(value, { stream: true });

            let boundary;
            while ((boundary = /\r?\n\r?\n/.exec(buffer)) !== null) {
                const block = buffer.slice(0, boundary.index);
                buffer = buffer.slice(boundary.index + boundary[0].length);

                if (firstBlock && typeof document.startViewTransition === 'function') {
                    const transition = document.startViewTransition(() => applyChunk(block));
                    await transition.updateCallbackDone.catch(() => {});
                } else {
                    applyChunk(block);
                }
            }
        }

        buffer += decoder.decode();
        if (buffer.trim()) {
            applyChunk(buffer);
        }

        const isDifferentPage = targetUrl.pathname + targetUrl.search
            !== window.location.pathname + window.location.search;

        if (applied === 0 || (isDifferentPage && container.innerHTML === beforeHtml)) {
            window.location.href = targetUrl.href;
        }
    }

    async function navigate(url, { push = true, state = null, method = 'GET', body = null } = {}) {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        const sequence = ++navigationSequence;
        setLoading(sequence, true);
        const targetUrl = new URL(url, window.location.origin);

        try {
            let sseText = null;
            let title = document.title;

            if (method === 'GET' && body === null) {
                const hit = prefetchCache.get(targetUrl.href);
                if (hit && hit.expires > Date.now()) {
                    const data = await hit.promise;
                    if (data !== null) {
                        sseText = data.text;
                        title = data.title;
                    }
                } else if (hit) {
                    prefetchCache.delete(targetUrl.href);
                }
                if (sequence !== navigationSequence) return;
            }

            if (sseText === null) {
                const response = await fetch(url, {
                    method,
                    body,
                    headers: { 'X-Stardato-Navigation': '1' },
                    signal: activeController.signal,
                });

                // Server-driven SPA redirect (Fase 2): a page answering a
                // navigation/submit with this header sends the SPA there
                // instead of patching this response.
                const redirect = response.headers.get('X-Stardato-Redirect');
                if (redirect) {
                    const target = new URL(redirect, window.location.origin).href;
                    if (target !== targetUrl.href) {
                        await navigate(target, { push: true });
                        return;
                    }
                }

                const rawTitle = response.headers.get('X-Stardato-Title');
                title = rawTitle ? decodeURIComponent(rawTitle) : title;

                if (response.body && typeof response.body.getReader === 'function') {
                    await consumeStream(response, targetUrl, { push, state, title });
                    return;
                }

                sseText = await response.text();
            }

            const container = document.querySelector(PAGE_SELECTOR);
            if (!container) {
                window.location.href = url;
                return;
            }

            const applyUpdate = () => {
                const beforeHtml = container.innerHTML;
                if (push) {
                    saveScrollPosition();
                }

                let applied = 0;
                try {
                    applied = dispatchDatastarPatches(sseText, container);
                } catch {
                    applied = 0;
                }

                const isDifferentPage = targetUrl.pathname + targetUrl.search
                    !== window.location.pathname + window.location.search;

                // No patch parsed, or Datastar did not morph (bundle missing):
                // fall back to a traditional full navigation.
                if (applied === 0 || (isDifferentPage && container.innerHTML === beforeHtml)) {
                    window.location.href = url;
                    return;
                }

                document.title = title;

                if (push) {
                    history.pushState({ url }, '', url);
                }

                scrollToTarget(url, push ? null : state);
            };

            if (typeof document.startViewTransition === 'function') {
                document.startViewTransition(applyUpdate);
            } else {
                applyUpdate();
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            window.location.href = url;
        } finally {
            setLoading(sequence, false);
        }
    }

    // Fase 2 form interception (progressive enhancement): plain GET/POST
    // forms become SPA navigations/submits. Forms already handled by
    // Datastar (`data-on:submit*`, which preventDefault themselves) and
    // opted-out or cross-origin forms keep their native behavior; with
    // JavaScript disabled every form still submits classically.
    function shouldInterceptForm(form, event) {
        if (!form || event.defaultPrevented) return false;
        if (form.hasAttribute('data-no-spa')) return false;
        if (form.getAttributeNames().some((name) => name.startsWith('data-on:submit'))) return false;

        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'get' && method !== 'post') return false;

        const target = form.getAttribute('target');
        if (target && target !== '_self') return false;

        return new URL(form.action, window.location.origin).origin === window.location.origin;
    }

    document.addEventListener('submit', (event) => {
        const form = event.target.closest ? event.target.closest('form') : null;
        if (!shouldInterceptForm(form, event)) return;

        event.preventDefault();

        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') {
            const url = new URL(form.action, window.location.origin);
            url.search = new URLSearchParams(new FormData(form)).toString();
            navigate(url.href, { push: true });
        } else {
            navigate(form.action, { push: true, method: 'POST', body: new FormData(form) });
        }
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!shouldIntercept(link, event)) return;

        event.preventDefault();
        navigate(link.href, { push: true });
    });

    // Prefetch intent: hover (mouseover into a link) and keyboard focus.
    const prefetchFromEvent = (event) => {
        const link = event.target.closest ? event.target.closest('a') : null;
        if (!link || link.hasAttribute('data-no-prefetch')) return;
        prefetch(link.href);
    };
    document.addEventListener('mouseover', prefetchFromEvent);
    document.addEventListener('focusin', prefetchFromEvent);

    injectSpeculationRules();
    document.querySelectorAll('a[data-prefetch]').forEach((link) => prefetch(link.href));

    window.addEventListener('popstate', (event) => {
        navigate(window.location.href, { push: false, state: event.state });
    });
})();
