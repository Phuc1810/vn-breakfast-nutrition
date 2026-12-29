/**
 * Scroll Reveal Utility (Task 1A.1 — PROJECT_SPEC §9.2)
 * Gắn class .is-revealed khớp 100% với CSS .reveal-from-* và [data-reveal-section].
 */
(function () {
    'use strict';

    const SELECTOR = '.reveal-from-left, .reveal-from-right, .reveal-from-up, [data-reveal-section]';

    function revealAll(elements) {
        elements.forEach(function (el) {
            el.classList.add('is-revealed');
        });
    }

    function initScrollReveal() {
        const targets = Array.from(document.querySelectorAll(SELECTOR));
        if (targets.length === 0) {
            return;
        }

        const reducedMotion =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reducedMotion || typeof window.IntersectionObserver !== 'function') {
            revealAll(targets);
            return;
        }

        const observer = new IntersectionObserver(
            function (entries, obs) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        obs.unobserve(entry.target);
                    }
                });
            },
            {
                threshold: 0.12,
                rootMargin: '0px 0px -24px 0px',
            }
        );

        targets.forEach(function (el) {
            observer.observe(el);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScrollReveal, { once: true });
    } else {
        initScrollReveal();
    }
})();
