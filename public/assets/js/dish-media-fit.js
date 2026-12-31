/**
 * Auto-Fit Media Stage cho ảnh món ăn & đồ uống trong .dish-card-media
 * - Nhánh 1 (Fallback placeholder): giữ nguyên mặc định, không gắn class đặc biệt.
 * - Nhánh 2 (data-dish-type="drink" — 17/17 đồ uống PNG trong suốt): gắn .is-drink-studio
 *   (nền studio kem sáng #fef9ef -> #f5eee1, không ::before blur gây quầng xám tối).
 * - Nhánh 3 (Món ăn chụp dọc nền đặc, ratio < 0.92): gắn .is-portrait-fit + --dish-bg-img.
 * - Còn lại (Tô vuông & món ăn ngang >= 0.92): full-bleed object-fit: cover.
 */
(function (root) {
    'use strict';

    var PORTRAIT_FOOD_THRESHOLD = 0.92;

    function clearMediaFit(mediaBox) {
        mediaBox.classList.remove('is-drink-studio', 'is-portrait-fit');
        mediaBox.style.removeProperty('--dish-bg-img');
    }

    function escapeCssUrl(url) {
        return String(url || '').replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/\r|\n/g, '');
    }

    function evaluateImage(img) {
        if (!img || img.tagName !== 'IMG') {
            return;
        }
        var mediaBox = typeof img.closest === 'function' ? img.closest('.dish-card-media') : null;
        if (!mediaBox) {
            return;
        }

        if (img.dataset && img.dataset.fallbackApplied === '1') {
            clearMediaFit(mediaBox);
            return;
        }

        var w = img.naturalWidth || 0;
        var h = img.naturalHeight || 0;
        if (w <= 0 || h <= 0) {
            return;
        }

        var dishType = String(mediaBox.getAttribute('data-dish-type') || '').toLowerCase();
        if (dishType === 'drink') {
            mediaBox.classList.remove('is-portrait-fit');
            mediaBox.style.removeProperty('--dish-bg-img');
            mediaBox.classList.add('is-drink-studio');
            return;
        }

        var ratio = w / h;
        if (ratio < PORTRAIT_FOOD_THRESHOLD) {
            var src = img.currentSrc || img.getAttribute('src') || '';
            if (src) {
                mediaBox.style.setProperty('--dish-bg-img', 'url("' + escapeCssUrl(src) + '")');
            }
            mediaBox.classList.remove('is-drink-studio');
            mediaBox.classList.add('is-portrait-fit');
        } else {
            clearMediaFit(mediaBox);
        }
    }

    function scanAll() {
        var images = document.querySelectorAll('.dish-card-media img');
        for (var i = 0; i < images.length; i++) {
            var img = images[i];
            if (img.complete && img.naturalWidth > 0) {
                evaluateImage(img);
            }
        }
    }

    // Capture phase để bắt cả ảnh lazy-load lẫn ảnh mới render bởi Alpine x-for
    document.addEventListener('load', function (event) {
        var target = event.target;
        if (target && target.tagName === 'IMG') {
            evaluateImage(target);
        }
    }, true);

    document.addEventListener('error', function (event) {
        var target = event.target;
        if (!target || target.tagName !== 'IMG') {
            return;
        }
        var mediaBox = typeof target.closest === 'function' ? target.closest('.dish-card-media') : null;
        if (mediaBox) {
            clearMediaFit(mediaBox);
        }
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scanAll, { once: true });
    } else {
        scanAll();
    }

    document.addEventListener('alpine:initialized', function () {
        if (typeof root.requestAnimationFrame === 'function') {
            root.requestAnimationFrame(scanAll);
        } else {
            scanAll();
        }
    });

    root.BsvDishMediaFit = {
        evaluateImage: evaluateImage,
        scanAll: scanAll,
    };
})(typeof window !== 'undefined' ? window : this);
