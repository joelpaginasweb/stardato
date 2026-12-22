(() => {
    const PAGE_SELECTOR = '#stardato-page';
    let activeController = null;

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

    async function navigate(url, { push = true, state = null } = {}) {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        try {
            const response = await fetch(url, {
                headers: { 'X-Stardato-Navigation': '1' },
                signal: activeController.signal,
            });

            const sseText = await response.text();
            const rawTitle = response.headers.get('X-Stardato-Title');
            const title = rawTitle ? decodeURIComponent(rawTitle) : document.title;

            const container = document.querySelector(PAGE_SELECTOR);
            if (!container) {
                window.location.href = url;
                return;
            }

            const targetUrl = new URL(url, window.location.origin);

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
        }
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!shouldIntercept(link, event)) return;

        event.preventDefault();
        navigate(link.href, { push: true });
    });

    window.addEventListener('popstate', (event) => {
        navigate(window.location.href, { push: false, state: event.state });
    });
})();
