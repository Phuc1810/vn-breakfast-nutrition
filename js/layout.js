(function (global) {
  'use strict';

  const PAGE_MAP = {
    'index.html': 'home',
    'menus.html': 'menus',
    'gallery.html': 'gallery',
    'about.html': 'about',
    'checkout.html': 'checkout',
    'order-tracking.html': 'tracking',
    'account.html': 'account',
  };

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function detectCurrentPage() {
    if (document.body && document.body.dataset && document.body.dataset.page) {
      return document.body.dataset.page;
    }
    const cleanPath = String(
      (global.location && global.location.pathname) || ''
    )
      .replace(/\\/g, '/')
      .toLowerCase();
    const fileName = cleanPath.split('/').pop() || 'index.html';
    return PAGE_MAP[fileName] || 'home';
  }

  function navLinkClass(isActive, paddingClass) {
    return isActive
      ? `nav-link active text-warning fw-bold ${paddingClass}`
      : `nav-link text-light ${paddingClass}`;
  }

  function navAriaCurrent(isActive) {
    return isActive ? ' aria-current="page"' : '';
  }

  function getDataStore() {
    return global.FoodLoverData || null;
  }

  function formatPrice(amount) {
    const store = getDataStore();
    if (store && typeof store.formatVND === 'function') {
      return store.formatVND(amount);
    }
    const value = Math.round(Number(amount) || 0);
    const sign = value < 0 ? '-' : '';
    return `${sign}${Math.abs(value)
      .toString()
      .replace(/\B(?=(\d{3})+(?!\d))/g, '.')}đ`;
  }

  function readCartFallback() {
    try {
      if (global.localStorage) {
        const raw = global.localStorage.getItem('fl_cart');
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
      }
    } catch (_err) {
      // Ignore storage access errors
    }
    return [];
  }

  function getCartSnapshot() {
    const store = getDataStore();
    if (store && typeof store.getCart === 'function' && typeof store.calculateCartSummary === 'function') {
      const cart = store.getCart();
      return { cart, summary: store.calculateCartSummary(cart) };
    }

    const cart = readCartFallback();
    let itemCount = 0;
    let foodQty = 0;
    let drinkQty = 0;
    let subtotal = 0;

    cart.forEach((item) => {
      const qty = Math.max(0, Number(item.quantity) || 0);
      const modPrice = Array.isArray(item.modifiers)
        ? item.modifiers.reduce((s, m) => s + (Number(m && m.price) || 0), 0)
        : 0;
      itemCount += qty;
      subtotal += ((Number(item.price) || 0) + modPrice) * qty;
      if (item.category === 'noodles' || item.category === 'bread-rice') {
        foodQty += qty;
      } else if (item.category === 'drinks') {
        drinkQty += qty;
      }
    });

    const comboPairs = Math.min(foodQty, drinkQty);
    const comboDiscount = comboPairs * 15000;
    return {
      cart,
      summary: {
        itemCount,
        foodQty,
        drinkQty,
        subtotal,
        comboPairs,
        comboDiscount,
        total: Math.max(0, subtotal - comboDiscount),
      },
    };
  }

  function saveCartFallback(nextCart) {
    try {
      if (global.localStorage) {
        global.localStorage.setItem('fl_cart', JSON.stringify(nextCart));
      }
    } catch (_err) {
      // Ignore storage write errors
    }
    syncCartUI();
  }

  function mutateCartItemQty(cartItemId, newQty) {
    const store = getDataStore();
    if (store && typeof store.updateCartItemQty === 'function') {
      store.updateCartItemQty(cartItemId, newQty);
      return;
    }
    const qty = Math.floor(Number(newQty) || 0);
    const current = readCartFallback();
    const next = qty <= 0
      ? current.filter((item) => item.cartItemId !== cartItemId)
      : current.map((item) => (item.cartItemId === cartItemId ? { ...item, quantity: qty } : item));
    saveCartFallback(next);
  }

  function removeCartEntry(cartItemId) {
    const store = getDataStore();
    if (store && typeof store.removeFromCart === 'function') {
      store.removeFromCart(cartItemId);
      return;
    }
    const next = readCartFallback().filter((item) => item.cartItemId !== cartItemId);
    saveCartFallback(next);
  }

  function buildHeaderTop(currentPage) {
    const isHome = currentPage === 'home';
    const isMenus = currentPage === 'menus';
    const isTracking = currentPage === 'tracking';
    const isGallery = currentPage === 'gallery';
    const isAbout = currentPage === 'about';
    const isAccount = currentPage === 'account';

    const accountBtnClass = isAccount
      ? 'btn btn-warning text-dark btn-sm fw-semibold text-nowrap px-3 py-2'
      : 'btn btn-outline-light btn-sm fw-semibold text-nowrap px-3 py-2';

    return `
      <!-- Ảnh nền lớp dưới (mau.jpg) và lớp phủ điều chỉnh độ sáng/bóng phía trên (3.png) -->
      <img src="./img/mau.jpg" alt="" aria-hidden="true"
           class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover z-0">
      <img src="./img/3.png" alt="" aria-hidden="true"
           class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover z-1"
           style="opacity: 0.88; filter: brightness(0.9);">

      <!-- Navbar (Trái: Logo | Giữa: 5 mục đều nhau | Phải: Tài khoản + Giỏ) -->
      <nav class="navbar navbar-expand-lg navbar-dark position-relative z-2 py-2 py-lg-3 border-bottom border-light border-opacity-10" aria-label="Primary navigation">
        <div class="container">
          <!-- Brand Logo -->
          <a class="navbar-brand navbar-brand-logo m-0 flex-shrink-0" href="./index.html" title="Food Lover — Bếp Sáng Việt">
            <img src="./img/1.png" alt="Food Lover — Bếp Sáng Việt">
          </a>

          <!-- Mobile Cart + Toggle Controls -->
          <div class="d-flex d-lg-none align-items-center gap-2 ms-auto">
            <button type="button" class="btn btn-outline-warning btn-sm position-relative fw-semibold"
                    data-bs-toggle="offcanvas" data-bs-target="#globalCartOffcanvas"
                    aria-controls="globalCartOffcanvas" aria-label="Mở giỏ món">
              <i class="fa-solid fa-basket-shopping"></i>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark cart-count-badge">0</span>
            </button>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
              <span class="navbar-toggler-icon"></span>
            </button>
          </div>

          <div class="collapse navbar-collapse" id="mainNavbar">
            <!-- 5 Center Navigation Items -->
            <ul class="navbar-nav nav-main-list mx-lg-auto align-items-lg-center text-end text-lg-center py-2 py-lg-0">
              <li class="nav-item">
                <a href="./index.html" data-nav="home" class="${navLinkClass(isHome, 'px-0')}"${navAriaCurrent(isHome)}>TRANG CHỦ</a>
              </li>
              <li class="nav-item">
                <a href="./menus.html" data-nav="menus" class="${navLinkClass(isMenus, 'px-0')}"${navAriaCurrent(isMenus)}>THỰC ĐƠN</a>
              </li>
              <li class="nav-item">
                <a href="./order-tracking.html" data-nav="tracking" class="${navLinkClass(isTracking, 'px-0')}"${navAriaCurrent(isTracking)}>THEO DÕI ĐƠN</a>
              </li>
              <li class="nav-item">
                <a href="./gallery.html" data-nav="gallery" class="${navLinkClass(isGallery, 'px-0')}"${navAriaCurrent(isGallery)}>THƯ VIỆN</a>
              </li>
              <li class="nav-item">
                <a href="./about.html" data-nav="about" class="${navLinkClass(isAbout, 'px-0')}"${navAriaCurrent(isAbout)}>GIỚI THIỆU</a>
              </li>
            </ul>

            <!-- Right Action Group -->
            <div class="d-flex align-items-center justify-content-end gap-2 mt-2 mt-lg-0 flex-shrink-0">
              <a href="./account.html" data-nav="account" class="${accountBtnClass}"${navAriaCurrent(isAccount)}>
                <i class="fa-regular fa-user me-1"></i>Tài khoản
              </a>
              <button type="button" id="navCartBtn"
                      class="d-none d-lg-inline-flex btn btn-warning btn-sm fw-bold align-items-center gap-2 px-3 py-2 text-nowrap"
                      data-bs-toggle="offcanvas" data-bs-target="#globalCartOffcanvas"
                      aria-controls="globalCartOffcanvas" aria-label="Mở giỏ món">
                <i class="fa-solid fa-basket-shopping"></i>
                <span>Giỏ</span>
                <span id="navCartBadge" class="badge rounded-pill bg-dark text-warning cart-count-badge">0</span>
              </button>
            </div>
          </div>
        </div>
      </nav>
    `;
  }

  function buildOffcanvasShell() {
    return `
      <div class="offcanvas offcanvas-end bg-dark text-light border-start border-warning border-opacity-50"
           tabindex="-1" id="globalCartOffcanvas" aria-labelledby="globalCartOffcanvasLabel">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
          <div>
            <h5 class="offcanvas-title text-warning fw-bold mb-0" id="globalCartOffcanvasLabel">
              <i class="fa-solid fa-basket-shopping me-2"></i>Giỏ món sáng
            </h5>
            <small class="text-white-50">Food Lover — Bếp Sáng Việt</small>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column p-3">
          <div id="globalCartItems" class="flex-grow-1 overflow-auto pe-1"></div>

          <div id="globalCartSummary" class="border-top border-secondary border-opacity-25 pt-3 mt-3"></div>
        </div>
      </div>
    `;
  }

  function renderCartContent() {
    const { cart, summary } = getCartSnapshot();

    // Update all cart count badges (desktop #navCartBadge + mobile)
    const badges = document.querySelectorAll('.cart-count-badge');
    if (badges && typeof badges.forEach === 'function') {
      badges.forEach((badge) => {
        badge.textContent = String(summary.itemCount);
      });
    }

    const itemsEl = document.getElementById('globalCartItems');
    const summaryEl = document.getElementById('globalCartSummary');
    if (!itemsEl || !summaryEl) return;

    if (!cart.length) {
      itemsEl.innerHTML = `
        <div class="text-center py-5 text-white-50">
          <i class="fa-solid fa-bowl-food fs-1 text-warning opacity-50 mb-3 d-block"></i>
          <p class="mb-2 fw-semibold text-light">Giỏ món của bạn đang trống</p>
          <p class="small mb-4">Chọn phở nóng, bánh mì giòn hoặc cà phê sữa đá để ghép combo giảm 15.000đ.</p>
          <a href="./menus.html" class="btn btn-outline-warning btn-sm fw-semibold">
            <i class="fa-solid fa-utensils me-1"></i>Xem thực đơn
          </a>
        </div>
      `;
      summaryEl.innerHTML = `
        <div class="d-grid">
          <a href="./menus.html" class="btn btn-warning fw-bold">
            Khám phá thực đơn sáng
          </a>
        </div>
      `;
      return;
    }

    itemsEl.innerHTML = cart
      .map((item) => {
        const qty = Math.max(1, Number(item.quantity) || 1);
        const modTotal = Array.isArray(item.modifiers)
          ? item.modifiers.reduce((s, m) => s + (Number(m && m.price) || 0), 0)
          : 0;
        const unitPrice = (Number(item.price) || 0) + modTotal;
        const lineTotal = unitPrice * qty;
        const modLabels = Array.isArray(item.modifiers) && item.modifiers.length
          ? item.modifiers
              .map((m) => {
                const extra = Number(m && m.price) > 0 ? ` (+${formatPrice(m.price)})` : '';
                return escapeHtml((m && m.labelVi) || '') + extra;
              })
              .join(', ')
          : '';
        const noteHtml = item.note
          ? `<div class="small text-warning-emphasis fst-italic mt-1"><i class="fa-regular fa-note-sticky me-1"></i>${escapeHtml(item.note)}</div>`
          : '';

        return `
          <div class="d-flex gap-2 p-2 mb-2 rounded-3 bg-black bg-opacity-25 border border-secondary border-opacity-25">
            <img src="${escapeHtml(item.image || './img/pho_bo.jpg')}"
                 alt="${escapeHtml(item.nameVi || '')}"
                 loading="lazy"
                 class="rounded flex-shrink-0" style="width: 60px; height: 60px; object-fit: contain; padding: 4px; background: rgba(255,255,255,0.05);">
            <div class="flex-grow-1 min-w-0">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="fw-bold text-warning small">${escapeHtml(item.nameVi || '')}</div>
                <button type="button" class="btn btn-link btn-sm text-danger p-0 lh-1"
                        data-cart-action="remove" data-cart-id="${escapeHtml(item.cartItemId)}"
                        aria-label="Xóa món">
                  <i class="fa-solid fa-trash-can"></i>
                </button>
              </div>
              ${item.nameEn ? `<div class="subtitle-en small" style="font-size: 0.7rem;">${escapeHtml(item.nameEn)}</div>` : ''}
              ${modLabels ? `<div class="small text-white-50 mt-1" style="font-size: 0.75rem;">${modLabels}</div>` : ''}
              ${noteHtml}
              <div class="d-flex justify-content-between align-items-center mt-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="Điều chỉnh số lượng">
                  <button type="button" class="btn btn-outline-secondary text-light px-2 py-0"
                          data-cart-action="dec" data-cart-id="${escapeHtml(item.cartItemId)}" data-cart-qty="${qty - 1}">−</button>
                  <span class="btn btn-dark border-secondary text-white px-2 py-0 disabled">${qty}</span>
                  <button type="button" class="btn btn-outline-secondary text-light px-2 py-0"
                          data-cart-action="inc" data-cart-id="${escapeHtml(item.cartItemId)}" data-cart-qty="${qty + 1}">+</button>
                </div>
                <span class="fw-bold text-white small">${formatPrice(lineTotal)}</span>
              </div>
            </div>
          </div>
        `;
      })
      .join('');

    const comboHintHtml =
      summary.comboPairs > 0
        ? `
          <div class="d-flex justify-content-between small text-success fw-semibold mb-1">
            <span><i class="fa-solid fa-tag me-1"></i>Morning Combo (${summary.comboPairs} cặp)</span>
            <span>−${formatPrice(summary.comboDiscount)}</span>
          </div>
        `
        : `
          <div class="small text-warning bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded-2 px-2 py-1 mb-2">
            <i class="fa-solid fa-sparkles me-1"></i>Thêm 1 món ăn + 1 đồ uống để được giảm ngay <strong>15.000đ</strong>.
          </div>
        `;

    summaryEl.innerHTML = `
      <div class="d-flex justify-content-between small text-white-50 mb-1">
        <span>Tạm tính (${summary.itemCount} món)</span>
        <span>${formatPrice(summary.subtotal)}</span>
      </div>
      ${comboHintHtml}
      <div class="d-flex justify-content-between align-items-baseline fw-bold fs-5 text-white border-top border-secondary border-opacity-25 pt-2 mt-2 mb-3">
        <span>Tổng cộng</span>
        <span class="text-warning">${formatPrice(summary.total)}</span>
      </div>
      <div class="d-grid gap-2">
        <a href="./checkout.html" class="btn btn-warning fw-bold py-2">
          <i class="fa-regular fa-calendar-check me-2"></i>Chọn giờ &amp; Đặt bàn
        </a>
        <a href="./menus.html" class="btn btn-outline-light btn-sm">
          Chọn thêm món
        </a>
      </div>
    `;
  }

  function syncCartUI() {
    renderCartContent();
  }

  function bindCartEvents() {
    const offcanvasEl = document.getElementById('globalCartOffcanvas');
    if (offcanvasEl && typeof offcanvasEl.addEventListener === 'function') {
      offcanvasEl.addEventListener('click', (event) => {
        const target = event.target && typeof event.target.closest === 'function'
          ? event.target.closest('[data-cart-action]')
          : null;
        if (!target) return;
        const action = target.dataset.cartAction;
        const cartItemId = target.dataset.cartId;
        if (!cartItemId) return;

        if (action === 'remove') {
          removeCartEntry(cartItemId);
        } else if (action === 'inc' || action === 'dec') {
          mutateCartItemQty(cartItemId, Number(target.dataset.cartQty));
        }
      });
    }

    if (global && typeof global.addEventListener === 'function') {
      global.addEventListener('fl:cart-updated', syncCartUI);
      global.addEventListener('storage', (event) => {
        if (!event || !event.key || event.key === 'fl_cart') {
          syncCartUI();
        }
      });
    }
  }

  function buildFooter(currentPage) {
    const linkCls = (page) =>
      currentPage === page
        ? 'text-warning fw-semibold text-decoration-none'
        : 'text-white text-decoration-none';

    return `
      <div class="container">
        <!-- Logo & Brand -->
        <div class="mb-3">
          <a href="./index.html" class="d-inline-block text-decoration-none">
            <img src="./img/24.png" alt="Food Lover — Bếp Sáng Việt" loading="lazy" class="img-fluid mb-2" style="max-height: 60px;">
            <div class="text-warning fw-bold">Food Lover — Bếp Sáng Việt</div>
          </a>
        </div>

        <!-- Serving Hours -->
        <p class="small text-white-50 mb-4">
          <i class="fa-regular fa-clock text-warning me-1"></i>Giờ phục vụ bữa sáng: <strong class="text-light">06:30 – 11:00</strong> hằng ngày
          <span class="mx-2 text-secondary">|</span>
          <i class="fa-solid fa-fire text-warning me-1"></i>Cao điểm: <strong class="text-light">07:00 – 08:45</strong>
        </p>

        <!-- Menu Footer -->
        <ul class="list-unstyled d-flex flex-wrap justify-content-center mb-4">
          <li class="px-2 px-md-3 py-1"><a href="./index.html" class="${linkCls('home')}">TRANG CHỦ</a></li>
          <li class="px-2 px-md-3 py-1"><a href="./menus.html" class="${linkCls('menus')}">THỰC ĐƠN</a></li>
          <li class="px-2 px-md-3 py-1"><a href="./order-tracking.html" class="${linkCls('tracking')}">THEO DÕI ĐƠN</a></li>
          <li class="px-2 px-md-3 py-1"><a href="./gallery.html" class="${linkCls('gallery')}">THƯ VIỆN</a></li>
          <li class="px-2 px-md-3 py-1"><a href="./about.html" class="${linkCls('about')}">GIỚI THIỆU</a></li>
          <li class="px-2 px-md-3 py-1"><a href="./account.html" class="${linkCls('account')}">TÀI KHOẢN</a></li>
        </ul>

        <div class="d-flex justify-content-center">
          <a href="https://www.facebook.com/" target="_blank" rel="noopener" class="text-white mx-2 mx-md-3 fs-4" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
          <a href="https://x.com/" target="_blank" rel="noopener" class="text-white mx-2 mx-md-3 fs-4" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
          <a href="https://www.instagram.com/" target="_blank" rel="noopener" class="text-white mx-2 mx-md-3 fs-4" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
          <a href="https://www.pinterest.com/" target="_blank" rel="noopener" class="text-white mx-2 mx-md-3 fs-4" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
        </div>
      </div>
    `;
  }

  function initScrollReveal(root) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    if (!scope || typeof scope.querySelectorAll !== 'function') return;

    const found = Array.from(scope.querySelectorAll('[data-reveal-section]'));
    if (scope !== document && typeof scope.matches === 'function' && scope.matches('[data-reveal-section]')) {
      found.unshift(scope);
    }
    if (!found.length) return;

    function revealSection(section) {
      if (section.dataset) section.dataset.revealDone = '1';
      section
        .querySelectorAll('.reveal-from-left, .reveal-from-right, .reveal-from-up')
        .forEach((el) => el.classList.add('is-revealed'));
    }

    const pending = [];
    found.forEach((section) => {
      if (section.dataset && section.dataset.revealDone === '1') {
        revealSection(section);
        return;
      }
      if (section.dataset && section.dataset.revealBound === '1') {
        return;
      }
      if (section.dataset) section.dataset.revealBound = '1';
      pending.push(section);
    });

    if (!pending.length) return;

    if (typeof IntersectionObserver !== 'function') {
      pending.forEach(revealSection);
      return;
    }

    const observer = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          revealSection(entry.target);
          obs.unobserve(entry.target);
        });
      },
      { threshold: 0.15 }
    );

    pending.forEach((section) => observer.observe(section));
  }

  global.FoodLoverLayout = {
    refreshScrollReveal: initScrollReveal,
  };

  function renderLayout() {
    const currentPage = detectCurrentPage();
    const header = document.getElementById('site-header');
    if (header) {
      header.className = 'bg-dark position-relative overflow-hidden';
      header.insertAdjacentHTML('afterbegin', buildHeaderTop(currentPage));
    }

    const footer = document.getElementById('footer');
    if (footer) {
      footer.className = 'bg-dark text-center py-5 border-top border-secondary border-opacity-25';
      footer.innerHTML = buildFooter(currentPage);
    }

    if (document.body && !document.getElementById('globalCartOffcanvas')) {
      document.body.insertAdjacentHTML('beforeend', buildOffcanvasShell());
    }

    bindCartEvents();
    syncCartUI();
    initScrollReveal();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderLayout);
  } else {
    renderLayout();
  }
})(typeof window !== 'undefined' ? window : globalThis);
