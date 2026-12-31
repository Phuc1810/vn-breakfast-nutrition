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

    function initAdaptiveHeader() {
        var header = document.querySelector('[data-adaptive-header="1"]');
        if (!header || header.dataset.adaptiveBound === '1') {
            return;
        }
        header.dataset.adaptiveBound = '1';

        var syncHeight = function () {
            var h = Math.max(56, Math.round(header.getBoundingClientRect().height));
            document.documentElement.style.setProperty('--bsv-header-h', h + 'px');
        };

        // Hysteresis (bật ở > 56px, chỉ tắt khi < 24px) + rAF throttle chống giật rung tại ranh giới cuộn
        var isScrolled = false;
        var scrollTicking = false;
        var applyScrollState = function () {
            scrollTicking = false;
            var y = window.scrollY || window.pageYOffset || 0;
            if (!isScrolled && y > 56) {
                isScrolled = true;
                header.classList.add('is-scrolled');
            } else if (isScrolled && y < 24) {
                isScrolled = false;
                header.classList.remove('is-scrolled');
            }
        };

        var onScroll = function () {
            if (scrollTicking) return;
            scrollTicking = true;
            if (typeof window.requestAnimationFrame === 'function') {
                window.requestAnimationFrame(applyScrollState);
            } else {
                applyScrollState();
            }
        };

        var navCollapse = document.getElementById('mainNavbar');
        if (navCollapse) {
            navCollapse.addEventListener('show.bs.collapse', function () {
                header.classList.add('is-menu-open');
            });
            navCollapse.addEventListener('hidden.bs.collapse', function () {
                header.classList.remove('is-menu-open');
            });
        }

        syncHeight();
        applyScrollState();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', syncHeight, { passive: true });
    }

    function initAll() {
        initScrollReveal();
        initAdaptiveHeader();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll, { once: true });
    } else {
        initAll();
    }
})();
