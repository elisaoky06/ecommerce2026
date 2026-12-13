/* AngelMotors front-end behaviour. Vanilla JS, no dependencies.
   Every feature checks for its elements first, so this one file is safe on every page. */
(function () {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  /* ---------- Mobile main nav ---------- */
  const navToggle = $('.nav-toggle');
  const mainNav = $('#main-nav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', () => {
      const open = mainNav.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', String(open));
    });
  }

  /* ---------- Full-screen menu (opened from the dark rail) ---------- */
  const menu = $('#site-menu');
  const menuOpen = $('[data-menu-open]');
  if (menu && menuOpen) {
    const setMenu = (open) => {
      if (open) menu.hidden = false;
      requestAnimationFrame(() => menu.classList.toggle('is-open', open));
      if (!open) setTimeout(() => { menu.hidden = true; }, 300);
      document.body.classList.toggle('minicart-locked', open);
      menuOpen.setAttribute('aria-expanded', String(open));
      if (open) $('[data-menu-close]', menu).focus(); else menuOpen.focus();
    };
    menuOpen.addEventListener('click', () => setMenu(true));
    $('[data-menu-close]', menu).addEventListener('click', () => setMenu(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) setMenu(false); });
  }

  /* ---------- Top bar search: the icon opens the field; with text in it, it searches ---------- */
  $$('[data-search]').forEach((form) => {
    const input = $('input', form);
    $('[data-search-toggle]', form).addEventListener('click', () => {
      if (form.classList.contains('is-open') && input.value.trim() !== '') { form.submit(); return; }
      form.classList.toggle('is-open');
      if (form.classList.contains('is-open')) input.focus();
    });
    if (input.value) form.classList.add('is-open');
  });

  /* ---------- Account dropdown (click to open; Esc / outside click closes) ---------- */
  $$('[data-dropdown]').forEach((dd) => {
    const btn = $('[data-dropdown-btn]', dd);
    const panel = $('[data-dropdown-panel]', dd);
    const set = (open) => { panel.hidden = !open; btn.setAttribute('aria-expanded', String(open)); dd.classList.toggle('is-open', open); };
    btn.addEventListener('click', (e) => { e.stopPropagation(); set(panel.hidden); if (!panel.hidden) $('a, button', panel)?.focus(); });
    document.addEventListener('click', (e) => { if (!dd.contains(e.target)) set(false); });
    dd.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { set(false); btn.focus(); }
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        const items = $$('[role="menuitem"]', panel); const i = items.indexOf(document.activeElement);
        e.preventDefault(); items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
      }
    });
  });

  /* ---------- Admin sidebar (mobile) ---------- */
  const adminToggle = $('.admin-nav-toggle');
  const adminSidebar = $('#admin-sidebar');
  if (adminToggle && adminSidebar) {
    adminToggle.addEventListener('click', () => {
      const open = adminSidebar.classList.toggle('is-open');
      adminToggle.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', (e) => {
      if (adminSidebar.classList.contains('is-open') && !adminSidebar.contains(e.target) && !adminToggle.contains(e.target)) {
        adminSidebar.classList.remove('is-open');
        adminToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ---------- Flash messages ---------- */
  $$('.flash__close').forEach((btn) => btn.addEventListener('click', () => btn.closest('.flash').remove()));

  /* ---------- Hero slider (01/03 counter, autoplay, pauses on hover/focus) ---------- */
  const slider = $('[data-slider]');
  if (slider) {
    const slides = $$('[data-slide]', slider);
    const current = $('[data-slide-current]', slider);
    const progress = $('[data-slide-progress]', slider);
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let index = 0;
    let timer = null;

    const restartProgress = () => {
      if (!progress) return;
      progress.classList.remove('is-running');
      void progress.offsetWidth; // restart CSS animation
      if (!reduceMotion) progress.classList.add('is-running');
    };

    const show = (i) => {
      index = (i + slides.length) % slides.length;
      slides.forEach((s, n) => {
        s.classList.toggle('is-active', n === index);
        s.setAttribute('aria-hidden', String(n !== index));
      });
      if (current) current.textContent = String(index + 1).padStart(2, '0');
      const num = $('[data-slide-num]', slider);
      if (num) num.textContent = String(index + 1).padStart(2, '0');
      restartProgress();
    };

    const play = () => {
      if (reduceMotion || slides.length < 2) return;
      stop();
      timer = setInterval(() => show(index + 1), 6000);
      restartProgress();
    };
    const stop = () => { clearInterval(timer); timer = null; if (progress) progress.classList.remove('is-running'); };

    $('[data-slide-next]', slider)?.addEventListener('click', () => { show(index + 1); play(); });
    $('[data-slide-prev]', slider)?.addEventListener('click', () => { show(index - 1); play(); });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', play);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', play);
    play();
  }

  /* ---------- Vehicle finder: make -> model -> year ---------- */
  $$('[data-finder]').forEach((form) => {
    const dataEl = $('[data-finder-data]', form);
    const make = $('[data-finder-make]', form);
    const model = $('[data-finder-model]', form);
    const year = $('[data-finder-year]', form);       // optional (shop finder)
    const yearFrom = $('[data-year-from]', form);     // optional (admin fitment form)
    const yearTo = $('[data-year-to]', form);
    if (!dataEl || !make || !model) return;

    let models = {};
    try { models = JSON.parse(dataEl.textContent || '{}'); } catch (e) { return; }

    const fill = (select, placeholder, options) => {
      select.innerHTML = '';
      select.append(new Option(placeholder, ''));
      options.forEach(([value, label]) => select.append(new Option(label, value)));
      select.disabled = options.length === 0;
    };

    make.addEventListener('change', () => {
      const list = models[make.value] || [];
      fill(model, 'Model', list.map((m) => [m.id, m.name]));
      if (year) fill(year, 'Year', []);
    });

    model.addEventListener('change', () => {
      const list = models[make.value] || [];
      const m = list.find((x) => String(x.id) === model.value);
      if (year) {
        const years = [];
        if (m) for (let y = m.to; y >= m.from; y--) years.push([y, y]);
        fill(year, 'Year', years);
      }
      // Admin fitment: prefill the model's production years.
      if (m && yearFrom && yearTo) {
        if (!yearFrom.value) yearFrom.value = m.from;
        if (!yearTo.value) yearTo.value = m.to;
      }
    });
  });

  /* ---------- Sort dropdown submits on change ---------- */
  $$('select[data-autosubmit]').forEach((sel) => sel.addEventListener('change', () => sel.form.submit()));

  /* ---------- Shop filters drawer (mobile) ---------- */
  const filters = $('#shop-filters');
  const openFilters = $('.filters-open');
  const closeFilters = $('.filters-close');
  if (filters && openFilters) {
    const setOpen = (open) => {
      filters.classList.toggle('is-open', open);
      document.body.classList.toggle('filters-locked', open);
      openFilters.setAttribute('aria-expanded', String(open));
    };
    openFilters.addEventListener('click', () => setOpen(true));
    closeFilters?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    document.addEventListener('click', (e) => {
      if (filters.classList.contains('is-open') && !filters.contains(e.target) && !openFilters.contains(e.target)) setOpen(false);
    });
  }

  /* ---------- Quantity steppers ---------- */
  $$('[data-qty]').forEach((wrap) => {
    const input = $('input', wrap);
    $$('[data-qty-step]', wrap).forEach((btn) => btn.addEventListener('click', () => {
      const min = Number(input.min || 1);
      const max = Number(input.max || 99);
      const next = Math.min(max, Math.max(min, (Number(input.value) || min) + Number(btn.dataset.qtyStep)));
      input.value = String(next);
    }));
  });

  /* ---------- Show / hide password ---------- */
  $$('.password-toggle').forEach((btn) => btn.addEventListener('click', () => {
    const input = btn.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('is-on', show);
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  }));

  /* ---------- New password + confirm: live, separate messages ----------
     Rules message belongs to the password; "do not match" only to the confirm box,
     and only once something has been typed there. Old server errors clear as you type. */
  const pw = $('#password[autocomplete="new-password"]');
  const pw2 = $('#password_confirm');
  if (pw && pw2) {
    const rules = (v) => v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /\d/.test(v) && /[^A-Za-z0-9]/.test(v);
    const say = (input, msg) => {
      const field = input.closest('.field');
      let p = field.querySelector('.field-error');
      if (!msg) { if (p) p.remove(); field.classList.remove('has-error'); return; }
      if (!p) { p = document.createElement('p'); p.className = 'field-error'; field.appendChild(p); }
      p.textContent = msg;
      field.classList.add('has-error');
    };
    const rulesMsg = 'Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol (e.g. ! @ # ?).';
    const checkMatch = () => say(pw2, pw2.value && pw2.value !== pw.value ? 'Passwords do not match.' : '');
    // While typing: clear the rules message as soon as the password is good (no nagging mid-word).
    pw.addEventListener('input', () => { if (!pw.value || rules(pw.value)) say(pw, ''); checkMatch(); });
    // On leaving the box: show the rules message if it still isn't good.
    pw.addEventListener('blur', () => say(pw, pw.value && !rules(pw.value) ? rulesMsg : ''));
    pw2.addEventListener('input', checkMatch);
  }

  /* ---------- Confirm before destructive actions ----------
     <form data-confirm="Remove this?" data-confirm-ok="Remove"> or the same attributes on a submit button.
     Shows the site's own dialog; works for forms added later too (e.g. inside the cart drawer). */
  const confirmDialog = (() => {
    let box = null;
    return (message, okLabel) => new Promise((resolve) => {
      if (!box) {
        box = document.createElement('div');
        box.className = 'confirm';
        box.hidden = true;
        box.innerHTML = '<div class="confirm__backdrop" data-confirm-cancel></div>'
          + '<div class="confirm__box" role="alertdialog" aria-modal="true" aria-labelledby="confirm-msg">'
          + '<p class="confirm__title">Are you sure?</p><p id="confirm-msg" class="confirm__msg"></p>'
          + '<div class="confirm__actions"><button type="button" class="confirm__cancel" data-confirm-cancel>Keep it</button>'
          + '<button type="button" class="confirm__ok" data-confirm-ok></button></div></div>';
        document.body.append(box);
      }
      $('.confirm__msg', box).textContent = message;
      $('[data-confirm-ok]', box).textContent = okLabel || 'Yes, continue';
      const lastFocus = document.activeElement;
      const done = (result) => {
        box.classList.remove('is-open');
        box.hidden = true;
        box.removeEventListener('click', onClick);
        document.removeEventListener('keydown', onKey, true);
        lastFocus?.focus?.({ preventScroll: true });
        resolve(result);
      };
      const onClick = (e) => {
        if (e.target.closest('[data-confirm-ok]')) done(true);
        else if (e.target.closest('[data-confirm-cancel]')) done(false);
      };
      const onKey = (e) => {
        if (e.key === 'Escape') { e.stopPropagation(); done(false); }
        if (e.key === 'Tab') { // keep focus inside the dialog
          const btns = $$('button', box); const i = btns.indexOf(document.activeElement);
          e.preventDefault(); btns[(i + (e.shiftKey ? -1 : 1) + btns.length) % btns.length].focus();
        }
      };
      box.addEventListener('click', onClick);
      document.addEventListener('keydown', onKey, true);
      box.hidden = false;
      requestAnimationFrame(() => { box.classList.add('is-open'); $('[data-confirm-cancel].confirm__cancel', box).focus(); });
    });
  })();

  document.addEventListener('submit', (e) => {
    const form = e.target;
    const trigger = (e.submitter && e.submitter.dataset.confirm) ? e.submitter : (form.dataset.confirm ? form : null);
    if (!trigger) return;
    if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; } // already confirmed: let it through
    e.preventDefault();
    e.stopImmediatePropagation();
    const submitter = e.submitter;
    confirmDialog(trigger.dataset.confirm, trigger.dataset.confirmOk).then((ok) => {
      if (!ok) return;
      form.dataset.confirmed = '1';
      if (form.requestSubmit) form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
      else form.submit();
    });
  }, true);

  /* ---------- Show chosen file names on upload inputs ---------- */
  $$('input[type="file"][data-file-label]').forEach((input) => input.addEventListener('change', () => {
    const out = input.parentElement.querySelector('[data-file-names]');
    if (out) out.textContent = Array.from(input.files).map((f) => f.name).join(', ');
  }));

  /* ---------- Submit on change (admin date picker) ---------- */
  $$('[data-autosubmit-change]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

  /* ---------- Team carousel: centred active card, greyscale neighbours ---------- */
  $$('[data-team]').forEach((root) => {
    const track = $('[data-team-track]', root);
    const cards = $$('[data-team-card]', root);
    const progress = $('[data-team-progress]', root);
    const profiles = $$('[data-team-profile]');
    if (!track || !cards.length) return;
    let index = Number(root.dataset.start || 0);
    let scrollTimer = null;
    let programmatic = false;

    const centre = (card, smooth) => {
      const left = card.offsetLeft - (track.clientWidth - card.offsetWidth) / 2;
      programmatic = true;
      track.scrollTo({ left, behavior: smooth ? 'smooth' : 'auto' });
      setTimeout(() => { programmatic = false; }, smooth ? 450 : 0);
    };

    const select = (i, smooth = true) => {
      index = Math.max(0, Math.min(cards.length - 1, i));
      cards.forEach((c, n) => {
        const on = n === index;
        c.classList.toggle('is-active', on);
        c.setAttribute('aria-current', on ? 'true' : 'false');
        $$('a', c).forEach((a) => { a.tabIndex = on ? 0 : -1; });
      });
      profiles.forEach((p) => { p.hidden = Number(p.dataset.teamProfile) !== index; });
      if (progress) progress.style.width = ((index + 1) / cards.length * 100) + '%';
      centre(cards[index], smooth);
    };

    cards.forEach((card, n) => {
      card.addEventListener('click', (e) => { if (!e.target.closest('a')) select(n); });
      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(n); }
      });
    });
    $('[data-team-prev]', root)?.addEventListener('click', () => select(index - 1));
    $('[data-team-next]', root)?.addEventListener('click', () => select(index + 1));
    root.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') { e.preventDefault(); select(index - 1); cards[index].focus({ preventScroll: true }); }
      if (e.key === 'ArrowRight') { e.preventDefault(); select(index + 1); cards[index].focus({ preventScroll: true }); }
    });

    // When the visitor swipes/scrolls the row, activate whichever card ends up in the middle.
    track.addEventListener('scroll', () => {
      if (programmatic) return;
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(() => {
        const mid = track.scrollLeft + track.clientWidth / 2;
        let best = 0;
        cards.forEach((c, n) => {
          const d = Math.abs(c.offsetLeft + c.offsetWidth / 2 - mid);
          if (d < Math.abs(cards[best].offsetLeft + cards[best].offsetWidth / 2 - mid)) best = n;
        });
        if (best !== index) select(best);
      }, 120);
    }, { passive: true });

    window.addEventListener('resize', () => centre(cards[index], false));
    select(index, false);
  });

  /* ---------- Toast messages ---------- */
  const toast = (message, ok = true) => {
    let box = $('.toast-stack');
    if (!box) { box = document.createElement('div'); box.className = 'toast-stack'; box.setAttribute('role', 'status'); document.body.append(box); }
    const t = document.createElement('div');
    t.className = 'toast ' + (ok ? 'toast--ok' : 'toast--error');
    t.textContent = message;
    box.append(t);
    setTimeout(() => t.classList.add('is-leaving'), 3200);
    setTimeout(() => t.remove(), 3700);
  };

  /* ---------- Slide-in cart drawer (shared cart panel, loaded from cart_panel.php) ---------- */
  const cartBase = ($('.cart-link')?.getAttribute('href') || 'views/cart.php').replace(/cart\.php.*$/, '');
  const setCount = (n) => $$('[data-cart-count]').forEach((el) => { el.textContent = n; el.hidden = n < 1; el.classList.remove('is-bump'); void el.offsetWidth; el.classList.add('is-bump'); });

  const cartDrawer = (() => {
    let root = null, body = null, lastFocus = null;
    const close = () => {
      if (!root) return;
      root.classList.remove('is-open');
      document.body.classList.remove('minicart-locked');
      setTimeout(() => { if (root) root.hidden = true; }, 300);
      lastFocus?.focus?.();
    };
    const build = () => {
      root = document.createElement('div');
      root.className = 'cart-drawer'; root.hidden = true;
      root.innerHTML = '<div class="cart-drawer__backdrop" data-cart-close></div><aside class="cart-drawer__panel" role="dialog" aria-modal="true" aria-label="Cart"><div class="cart-drawer__body" data-drawer-body></div></aside>';
      document.body.append(root);
      body = $('[data-drawer-body]', root);
      root.addEventListener('click', (e) => { if (e.target.closest('[data-cart-close]')) close(); });
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && root && !root.hidden) close(); });
      // Quantity, remove and "ADD" buttons inside the drawer: post, then reload the panel.
      root.addEventListener('submit', async (e) => {
        const form = e.target.closest('[data-cart-panel-form]');
        if (!form) return;
        e.preventDefault();
        const fd = new FormData(form);
        if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
        $$('button', form).forEach((b) => { b.disabled = true; });
        try {
          const res = await fetch(form.action, { method: 'POST', body: fd, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
          const data = await res.json();
          setCount(data.count);
          if (!data.ok) toast(data.message, false);
        } catch (err) { /* reload below shows the real state */ }
        await load();
      });
    };
    const load = async () => {
      const res = await fetch(cartBase + 'cart_panel.php', { credentials: 'same-origin', headers: { Accept: 'text/html' } });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      body.innerHTML = await res.text();
    };
    const open = async () => {
      if (!root) build();
      lastFocus = document.activeElement;
      try { await load(); } catch (err) { window.location.href = cartBase + 'cart.php'; return; }
      root.hidden = false;
      document.body.classList.add('minicart-locked');
      requestAnimationFrame(() => { root.classList.add('is-open'); ($('.cartp__cta', root) || $('.cartp__close', root))?.focus({ preventScroll: true }); });
    };
    return { open };
  })();

  // Header cart icon opens the drawer (except on the cart and checkout pages themselves).
  const onCartPages = /\/(cart|checkout)\.php/.test(window.location.pathname);
  $$('.cart-link').forEach((a) => a.addEventListener('click', (e) => {
    if (onCartPages || e.metaKey || e.ctrlKey) return;
    e.preventDefault();
    cartDrawer.open();
  }));

  /* ---------- Back arrow (phones): previous page on this site, else a sensible parent ---------- */
  $$('[data-back]').forEach((b) => b.addEventListener('click', () => {
    let sameSite = false;
    try { sameSite = document.referrer && new URL(document.referrer).origin === location.origin; } catch (e) { sameSite = false; }
    if (sameSite && history.length > 1) history.back(); else location.href = b.dataset.fallback;
  }));

  /* ---------- Product cards: swipe / arrow through photos, dots follow ---------- */
  $$('[data-zcard]').forEach((card) => {
    const track = $('[data-zcard-track]', card);
    const dots = $$('.zcard__dots i', card);
    if (!track || dots.length < 2) return;
    const index = () => Math.round(track.scrollLeft / track.clientWidth);
    track.addEventListener('scroll', () => { const i = index(); dots.forEach((d, n) => d.classList.toggle('is-on', n === i)); }, { passive: true });
    $$('[data-zcard-step]', card).forEach((b) => b.addEventListener('click', (e) => {
      e.preventDefault();
      const next = (index() + Number(b.dataset.zcardStep) + dots.length) % dots.length;
      track.scrollTo({ left: next * track.clientWidth });
    }));
  });

  /* ---------- Product page photos on phones: "2 / 4" counter ---------- */
  $$('[data-zpdp-shots]').forEach((shots) => {
    const count = shots.parentElement.querySelector('[data-zpdp-count]');
    if (!count) return;
    const total = shots.children.length;
    shots.addEventListener('scroll', () => { count.textContent = (Math.round(shots.scrollLeft / shots.clientWidth) + 1) + ' / ' + total; }, { passive: true });
  });

  /* ---------- Add to cart without leaving the page ---------- */
  $$('form[data-cart-add]').forEach((form) => form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('[type="submit"]');
    const label = btn.querySelector('span');
    const original = label ? label.textContent : '';
    btn.disabled = true;
    btn.classList.add('is-loading');
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      setCount(data.count);
      if (data.ok) {
        btn.classList.add('is-added');
        if (label) label.textContent = 'Added';
        setTimeout(() => { btn.classList.remove('is-added'); if (label) label.textContent = original; }, 2200);
        cartDrawer.open();
      } else {
        toast(data.message, false);
      }
    } catch (err) {
      form.submit(); // fall back to a normal form post
      return;
    } finally {
      btn.disabled = false;
      btn.classList.remove('is-loading');
    }
  }));

  /* ---------- Maps (Leaflet + OpenStreetMap tiles; loaded only on pages with maps) ---------- */
  // Standard OpenStreetMap tiles: free, no API key. The "light" style is the same
  // tiles shown in greyscale via CSS (.map--light) so the red pin stands out.
  const tileLayer = () => window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
  });
  const pinIcon = () => window.L.divIcon({ className: 'map-pin', html: '<span></span>', iconSize: [34, 44], iconAnchor: [17, 42], popupAnchor: [0, -38] });

  if (window.L) {
    // Static map with one pin: <div data-map data-lat data-lng data-zoom data-label data-style>
    $$('[data-map]').forEach((el) => {
      const lat = Number(el.dataset.lat), lng = Number(el.dataset.lng);
      if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
      const map = window.L.map(el, { scrollWheelZoom: false, zoomControl: true }).setView([lat, lng], Number(el.dataset.zoom || 15));
      if (el.dataset.style === 'light') el.classList.add('map--light');
      tileLayer().addTo(map);
      const marker = window.L.marker([lat, lng], { icon: pinIcon(), title: el.dataset.label || '' }).addTo(map);
      if (el.dataset.label) marker.bindTooltip(el.dataset.label, { permanent: true, direction: 'right', offset: [14, -24], className: 'map-label' });
    });

    // Delivery pin picker on checkout
    $$('[data-map-picker]').forEach((wrap) => {
      const canvas = $('[data-map-canvas]', wrap);
      const latIn = $('[data-lat-input]', wrap), lngIn = $('[data-lng-input]', wrap);
      const status = $('[data-map-status]', wrap);
      const hasPin = latIn.value !== '' && lngIn.value !== '';
      const start = hasPin ? [Number(latIn.value), Number(lngIn.value)] : [Number(wrap.dataset.lat), Number(wrap.dataset.lng)];
      const map = window.L.map(canvas, { scrollWheelZoom: false }).setView(start, hasPin ? 17 : 13);
      tileLayer().addTo(map);
      let marker = null;

      const setPin = (latlng, zoom) => {
        const p = window.L.latLng(latlng);
        if (!marker) {
          marker = window.L.marker(p, { icon: pinIcon(), draggable: true }).addTo(map);
          marker.on('dragend', () => setPin(marker.getLatLng()));
        } else {
          marker.setLatLng(p);
        }
        latIn.value = p.lat.toFixed(6);
        lngIn.value = p.lng.toFixed(6);
        status.textContent = 'Pin set. Drag it to adjust.';
        if (zoom) map.setView(p, zoom);
        describePin(p);
        compare();
        wrap.closest('form')?.dispatchEvent(new Event('pinchange'));
      };

      /* ---- Address <-> pin check (OpenStreetMap Nominatim, free, max ~1 request/second) ---- */
      const form = wrap.closest('form');
      const field = (n) => form && form.querySelector('[name="' + n + '"]');
      const mismatchBox = document.createElement('div');
      mismatchBox.className = 'map-check'; mismatchBox.hidden = true;
      status.after(mismatchBox);
      let addrPoint = null; // where the typed address is, if found
      let addrName = '';    // short name of the typed address, as found on the map
      let pinName = '';     // short name of the place under the pin
      let lastQuery = '';
      const nominatim = 'https://nominatim.openstreetmap.org/';
      const km = (a, b) => a.distanceTo(b) / 1000;
      const typedAddress = () => [field('delivery_address')?.value, field('delivery_city')?.value, field('delivery_region')?.value]
        .map((s) => (s || '').trim()).filter(Boolean).join(', ');

      const describePin = async (p) => {
        try {
          const r = await fetch(nominatim + 'reverse?format=jsonv2&zoom=17&lat=' + p.lat + '&lon=' + p.lng, { headers: { Accept: 'application/json' } });
          const d = await r.json();
          if (d && d.display_name && marker && marker.getLatLng().equals(p)) {
            pinName = d.display_name.split(',').slice(0, 2).join(',').trim();
            const place = $('[data-pin-place]', wrap);
            if (place) place.value = d.display_name.split(',').slice(0, 4).join(',').trim();
            compare();
            status.textContent = 'Pin is near: ' + d.display_name.split(',').slice(0, 4).join(',') + '. Drag it to adjust.';
          }
        } catch (e) { /* offline or rate limited: keep the plain message */ }
      };

      const compare = () => {
        mismatchBox.hidden = true;
        wrap.dataset.mismatch = '';
        if (!addrPoint || !marker) return;
        const d = km(addrPoint, marker.getLatLng());
        if (d <= 2) return;
        wrap.dataset.mismatch = d.toFixed(1);
        mismatchBox.hidden = false;
        mismatchBox.innerHTML = '';
        const msg = document.createElement('p');
        msg.textContent = 'Your pin and your address don\'t match. The pin is ' + (pinName ? 'at ' + pinName : 'on the map')
          + ', but the address you typed' + (addrName ? ' (' + addrName + ')' : '') + ' is about ' + d.toFixed(1) + ' km away. '
          + 'Our rider goes to the pin, and the delivery fee is based on the pin. Where should we deliver?';
        const keep = document.createElement('button'); keep.type = 'button'; keep.textContent = 'Deliver to the pin';
        keep.addEventListener('click', () => { addrPoint = marker.getLatLng(); compare(); status.textContent = 'OK, we\'ll deliver to the pin. Please update the address fields to match it.'; });
        const move = document.createElement('button'); move.type = 'button'; move.textContent = 'Move the pin to my typed address';
        move.addEventListener('click', () => setPin(addrPoint, 16));
        mismatchBox.append(msg, keep, move);
      };

      const geocode = async () => {
        const q = typedAddress();
        if (q.length < 6 || q === lastQuery) return;
        lastQuery = q;
        try {
          const r = await fetch(nominatim + 'search?format=jsonv2&limit=1&countrycodes=gh&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
          const res = await r.json();
          if (!res.length) {
            addrPoint = null; compare();
            if (!marker) status.textContent = 'We couldn\'t find that address on the map. Please drop a pin where you are.';
            return;
          }
          addrPoint = window.L.latLng(Number(res[0].lat), Number(res[0].lon));
          addrName = (res[0].display_name || '').split(',').slice(0, 2).join(',').trim();
          if (!marker) { setPin(addrPoint, 16); status.textContent = 'Pin placed at your address. Drag it to your exact spot.'; }
          else compare();
        } catch (e) { /* lookup unavailable: no check */ }
      };
      let gTimer = null;
      ['delivery_address', 'delivery_city', 'delivery_region'].forEach((n) => {
        const el = field(n);
        el?.addEventListener('change', geocode);
        el?.addEventListener('input', () => { clearTimeout(gTimer); gTimer = setTimeout(geocode, 1200); });
      });

      // Before placing the order, confirm if the pin and address still disagree.
      form?.addEventListener('submit', (e) => {
        const delivery = form.querySelector('[data-fulfilment]:checked')?.value === 'delivery';
        if (!delivery || !wrap.dataset.mismatch || form.dataset.addrConfirmed === '1') return;
        e.preventDefault();
        confirmDialog('Your map pin is about ' + wrap.dataset.mismatch + ' km from the address you typed. Our rider will deliver to the pin, and the fee is based on the pin. Place the order anyway?', 'Place order')
          .then((ok) => { if (ok) { form.dataset.addrConfirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); } else mismatchBox.scrollIntoView({ block: 'center' }); });
      });

      /* ---- Search box, like Google Maps: suggestions while typing, pick one to move the pin ----
         Photon (photon.komoot.io, OpenStreetMap data, made for search-as-you-type), limited to Ghana
         and ranked by distance from the shop. Falls back to Nominatim when Photon is unavailable. */
      const search = $('[data-map-search]', wrap);
      if (search) {
        const input = $('input', search), list = $('ul', search);
        const ghana = '-3.26,4.74,1.20,11.17';
        let results = [], active = -1, sTimer = null, seq = 0;
        const close = () => { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; };
        const label = (p) => {
          const main = p.name || [p.housenumber, p.street].filter(Boolean).join(' ') || p.city || p.state || 'Unnamed place';
          const sub = [p.street && p.name ? p.street : '', p.district || p.locality || '', p.city && p.city !== main ? p.city : '', p.state || '']
            .filter(Boolean).filter((v, i, a) => a.indexOf(v) === i).join(', ');
          return { main, sub };
        };
        const render = () => {
          list.innerHTML = '';
          if (!results.length) {
            const li = document.createElement('li'); li.className = 'map-search__empty';
            li.textContent = 'No places found in Ghana. Try a nearby landmark, or tap the map.';
            list.append(li);
          }
          results.forEach((r, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option'); li.id = 'map-search-opt-' + i;
            li.className = 'map-search__item' + (i === active ? ' is-active' : '');
            const b = document.createElement('strong'); b.textContent = r.main;
            const s = document.createElement('span'); s.textContent = r.sub;
            li.append(b, s);
            li.addEventListener('mousedown', (e) => { e.preventDefault(); choose(i); });
            list.append(li);
          });
          list.hidden = false; input.setAttribute('aria-expanded', 'true');
          input.setAttribute('aria-activedescendant', active >= 0 ? 'map-search-opt-' + active : '');
        };
        const choose = (i) => {
          const r = results[i]; if (!r) return;
          input.value = r.main + (r.sub ? ', ' + r.sub : '');
          close();
          setPin([r.lat, r.lng], 17);
          // Fill the address fields if the customer hasn't typed them yet.
          const addr = field('delivery_address'), city = field('delivery_city');
          if (addr && !addr.value.trim()) addr.value = r.main;
          if (city && !city.value.trim() && r.city) city.value = r.city;
        };
        const photon = async (q) => {
          const url = 'https://photon.komoot.io/api/?limit=6&lang=en&bbox=' + ghana
            + '&lat=' + wrap.dataset.lat + '&lon=' + wrap.dataset.lng + '&q=' + encodeURIComponent(q);
          const d = await (await fetch(url)).json();
          return (d.features || []).filter((f) => (f.properties.countrycode || 'GH') === 'GH').map((f) => {
            const p = f.properties;
            return { ...label(p), city: p.city || p.district || '', lat: f.geometry.coordinates[1], lng: f.geometry.coordinates[0] };
          });
        };
        const nominatimSearch = async (q) => {
          const d = await (await fetch(nominatim + 'search?format=jsonv2&limit=6&countrycodes=gh&addressdetails=1&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
          return d.map((x) => {
            const parts = (x.display_name || '').split(',').map((s) => s.trim());
            return { main: x.name || parts[0], sub: parts.slice(1, 4).join(', '), city: x.address?.city || x.address?.town || x.address?.suburb || '', lat: Number(x.lat), lng: Number(x.lon) };
          });
        };
        const lookup = async () => {
          const q = input.value.trim();
          if (q.length < 3) { close(); return; }
          const mine = ++seq;
          let found = [];
          try { found = await photon(q); } catch (e) { try { found = await nominatimSearch(q); } catch (e2) { found = []; } }
          if (mine !== seq) return; // a newer search is on its way
          results = found; active = found.length ? 0 : -1; render();
        };
        input.addEventListener('input', () => { clearTimeout(sTimer); sTimer = setTimeout(lookup, 300); });
        input.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') { e.preventDefault(); if (!list.hidden && active >= 0) choose(active); else lookup(); return; } // never submits the order
          if (list.hidden) return;
          if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, results.length - 1); render(); }
          if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); render(); }
          if (e.key === 'Escape') close();
        });
        input.addEventListener('blur', () => setTimeout(close, 150));
        input.addEventListener('focus', () => { if (results.length && input.value.trim().length >= 3) render(); });
      }

      if (hasPin) setPin(start);
      if (typedAddress()) geocode();
      map.on('click', (e) => setPin(e.latlng));

      $('[data-locate]', wrap)?.addEventListener('click', () => {
        if (!navigator.geolocation) { status.textContent = 'Your browser cannot share location. Tap the map instead.'; return; }
        status.textContent = 'Finding your location…';
        navigator.geolocation.getCurrentPosition(
          (pos) => setPin([pos.coords.latitude, pos.coords.longitude], 17),
          () => { status.textContent = 'Could not get your location. Tap the map to drop a pin instead.'; },
          { enableHighAccuracy: true, timeout: 10000 }
        );
      });
      wrap.leafletMap = map;
    });
  }

  /* ---------- Checkout: pickup vs delivery ---------- */
  $$('[data-checkout]').forEach((form) => {
    // Delivery fee from the distance between the shop and the customer's pin (same formula as delivery_fee_for_km() in PHP).
    const rates = JSON.parse(form.dataset.deliveryRates || '{}');
    const shopLat = Number(form.dataset.shopLat), shopLng = Number(form.dataset.shopLng);
    const pinFee = () => {
      const lat = parseFloat(form.querySelector('[name="delivery_lat"]')?.value), lng = parseFloat(form.querySelector('[name="delivery_lng"]')?.value);
      if (Number.isNaN(lat) || Number.isNaN(lng)) return null;
      const rad = (d) => d * Math.PI / 180;
      const a = Math.sin(rad(lat - shopLat) / 2) ** 2 + Math.cos(rad(shopLat)) * Math.cos(rad(lat)) * Math.sin(rad(lng - shopLng) / 2) ** 2;
      const km = Math.round(2 * 6371 * Math.asin(Math.min(1, Math.sqrt(a))) * rates.road_factor * 10) / 10;
      if (rates.max_km > 0 && km > rates.max_km) return { km, fee: null };
      return { km, fee: Math.ceil(rates.base_fee + Math.max(0, km - rates.base_km) * rates.per_km) };
    };
    const subtotal = Number(form.dataset.subtotal || 0);
    const money = (n) => 'GHS ' + n.toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const update = () => {
      const delivery = form.querySelector('[data-fulfilment]:checked')?.value === 'delivery';
      $$('[data-show-for]', form).forEach((el) => { el.hidden = el.dataset.showFor !== (delivery ? 'delivery' : 'pickup'); });
      $$('[data-show-for="delivery"] input, [data-show-for="delivery"] select', form).forEach((i) => { if (i.type !== 'hidden') i.required = false; });
      const feeOut = $('[data-fee-out]', form), totalOut = $('[data-total-out]', form), step = $('[data-contact-step]', form);
      const pf = pinFee();
      const fee = pf && pf.fee !== null ? pf.fee : 0;
      const feeText = !pf ? 'Drop a pin' : pf.fee === null ? 'Out of range' : money(pf.fee) + ' (' + pf.km + ' km)';
      const opt = $('[data-fee-option]', form);
      if (opt) opt.textContent = pf && pf.fee !== null ? money(pf.fee) : 'From ' + money(rates.base_fee || 0);
      if (feeOut) feeOut.textContent = delivery ? feeText : 'Free';
      const explain = $('[data-fee-explain]', form);
      if (explain) {
        explain.hidden = !delivery || !pf;
        if (pf && pf.fee === null) explain.textContent = 'Your pin is about ' + pf.km + ' km from our shop. We only deliver up to ' + rates.max_km + ' km, so please choose pickup.';
        else if (pf) {
          const extra = Math.max(0, Math.round((pf.km - rates.base_km) * 10) / 10);
          explain.textContent = 'Delivery fee: your pin is about ' + pf.km + ' km by road from our shop. '
            + money(rates.base_fee) + ' covers the first ' + rates.base_km + ' km'
            + (extra > 0 ? ', plus ' + extra + ' km × ' + money(rates.per_km) + ' = ' + money(pf.fee) + '.' : ', so you pay ' + money(pf.fee) + '.');
        }
      }
      if (totalOut) totalOut.textContent = money(subtotal + (delivery ? fee : 0));
      if (step) step.textContent = delivery ? '3' : '2';
      const picker = $('[data-map-picker]', form);
      if (delivery && picker && picker.leafletMap) setTimeout(() => picker.leafletMap.invalidateSize(), 50);
    };
    $$('[data-fulfilment]', form).forEach((r) => r.addEventListener('change', update));
    form.addEventListener('pinchange', update);
    update();
  });

  /* ---------- Service booking: slots, vehicle choice, live summary ---------- */
  $$('[data-booking]').forEach((form) => {
    let data = { slots: {}, labels: {}, bays: 1 };
    try { data = JSON.parse($('[data-availability]', form).textContent); } catch (e) { /* keep defaults */ }
    const slotBox = $('[data-slots]', form);
    let selectedSlot = slotBox.dataset.selected || '';

    // Clock: each time slot sits at its position on a 12-hour dial; the hand points at the chosen one.
    const face = $('[data-clock-face]', form);
    const hand = $('[data-clock-hand]', form);
    const readout = $('[data-clock-readout] strong', form);
    const hint = $('[data-clock-hint]', form);
    const angleOf = (t) => { const [h, m] = t.split(':').map(Number); return ((h % 12) + m / 60) * 30; };
    const pointAt = (t) => {
      if (hand) { hand.style.setProperty('--a', (t ? angleOf(t) : 0) + 'deg'); hand.classList.toggle('is-set', !!t); }
      if (readout) readout.textContent = t ? (data.labels[t] || t.slice(0, 5)) : '--:--';
    };
    const renderSlots = () => {
      const date = form.querySelector('input[name="date"]:checked')?.value;
      $$('.clock__slot', face).forEach((n) => n.remove());
      face.style.setProperty('--r', Math.round(face.offsetWidth * 0.37) + 'px');
      pointAt('');
      if (!date) { hint.textContent = 'Choose a date to see available times.'; return; }
      const day = data.slots[date] || {};
      const times = Object.keys(day);
      if (!times.length) { hint.textContent = 'No times left on this day. Please pick another date.'; return; }
      hint.textContent = 'Tap a time on the clock. ' + (data.bays > 1 ? 'Numbers show free bays.' : '');
      times.forEach((t) => {
        const left = day[t];
        const label = document.createElement('label');
        label.className = 'clock__slot' + (left < 1 ? ' is-full' : left === 1 && data.bays > 1 ? ' is-few' : '');
        label.style.setProperty('--a', angleOf(t) + 'deg');
        label.title = (data.labels[t] || t) + (left < 1 ? ' · full' : ' · ' + left + ' free');
        const input = document.createElement('input');
        input.type = 'radio'; input.name = 'slot'; input.value = t; input.disabled = left < 1;
        input.checked = t === selectedSlot && left > 0;
        input.setAttribute('aria-label', label.title);
        input.addEventListener('change', () => { selectedSlot = t; pointAt(t); updateSummary(); });
        const span = document.createElement('span');
        const strong = document.createElement('strong'); strong.textContent = (data.labels[t] || t).replace(/:00/, '').replace(' ', '');
        const small = document.createElement('small'); small.textContent = left < 1 ? 'full' : (data.bays > 1 ? left + ' free' : '');
        span.append(strong, small); label.append(input, span); face.append(label);
        if (input.checked) pointAt(t);
      });
    };

    // Calendar month navigation
    const months = $$('[data-cal-month]', form);
    const chosen = form.querySelector('input[name="date"]:checked');
    if (chosen) months.forEach((m) => { m.hidden = !m.contains(chosen); });
    months.forEach((m, i) => {
      $('[data-cal-prev]', m)?.addEventListener('click', () => { m.hidden = true; months[i - 1].hidden = false; });
      $('[data-cal-next]', m)?.addEventListener('click', () => { m.hidden = true; months[i + 1].hidden = false; });
    });

    const vehicleNewFields = $('[data-vehicle-new-fields]', form);
    const updateVehicleFields = () => {
      const choice = form.querySelector('[data-vehicle-choice]:checked');
      if (vehicleNewFields && choice) vehicleNewFields.hidden = !choice.hasAttribute('data-vehicle-new');
    };

    const setText = (sel, text) => { const el = $(sel, form); if (el) el.textContent = text; };
    const updateSummary = () => {
      const svc = form.querySelector('input[name="service_id"]:checked');
      setText('[data-sum-service]', svc ? svc.dataset.serviceName : 'Not chosen yet');
      setText('[data-sum-price]', svc ? svc.dataset.servicePrice : '—');
      if (svc) {
        const m = Number(svc.dataset.serviceDuration);
        setText('[data-sum-duration]', m >= 60 ? (Math.round(m / 6) / 10) + ' hours' : m + ' minutes');
        const img = $('[data-sum-photo]', form), wrap = $('[data-sum-photo-wrap]', form);
        if (img && wrap) { img.src = svc.dataset.servicePhoto; wrap.hidden = false; }
      }
      const choice = form.querySelector('[data-vehicle-choice]:checked');
      let vehicle = '—';
      if (choice && !choice.hasAttribute('data-vehicle-new')) {
        vehicle = choice.dataset.vehicleLabel;
      } else {
        const pick = (name) => { const s = form.querySelector('select[name="' + name + '"]'); return s && s.value ? s.options[s.selectedIndex].text : ''; };
        const v = [pick('year'), pick('make'), pick('model')].filter(Boolean).join(' ');
        if (v) vehicle = v;
      }
      setText('[data-sum-vehicle]', vehicle);
      const date = form.querySelector('input[name="date"]:checked');
      const slot = form.querySelector('input[name="slot"]:checked');
      setText('[data-sum-when]', date ? date.dataset.dateLabel + (slot ? ', ' + (data.labels[slot.value] || slot.value) : ' (pick a time)') : '—');
    };

    $$('input[name="date"]', form).forEach((r) => r.addEventListener('change', () => { selectedSlot = ''; renderSlots(); updateSummary(); }));
    $$('input[name="service_id"], [data-vehicle-choice], select', form).forEach((el) => el.addEventListener('change', () => { updateVehicleFields(); updateSummary(); }));

    window.addEventListener('resize', () => face && face.style.setProperty('--r', Math.round(face.offsetWidth * 0.37) + 'px'));

    renderSlots();
    updateVehicleFields();
    updateSummary();
  });

  /* ---------- FAQ search ---------- */
  const faqSearch = $('[data-faq-search]');
  if (faqSearch) {
    const items = $$('[data-faq-item]');
    const groups = $$('[data-faq-group]');
    const empty = $('[data-faq-empty]');
    const count = $('[data-faq-count]');
    const originals = new Map(items.map((it) => [it, { q: $('summary', it).firstChild.textContent, a: $('.faq-item__answer p', it).innerHTML, open: it.open }]));
    const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const highlight = (node, words) => {
      // Wrap matches in <mark> inside text nodes only (safe: no HTML is built from user input).
      const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
      const re = new RegExp('(' + words.map(escapeRe).join('|') + ')', 'gi');
      const texts = []; while (walker.nextNode()) texts.push(walker.currentNode);
      texts.forEach((t) => {
        if (!re.test(t.nodeValue)) return; re.lastIndex = 0;
        const frag = document.createDocumentFragment();
        t.nodeValue.split(re).forEach((part, i) => { if (i % 2) { const m = document.createElement('mark'); m.textContent = part; frag.append(m); } else if (part) frag.append(part); });
        t.replaceWith(frag);
      });
    };
    const run = () => {
      const words = faqSearch.value.trim().toLowerCase().split(/\s+/).filter((w) => w.length > 1);
      let shown = 0;
      items.forEach((it) => {
        const o = originals.get(it);
        $('summary', it).firstChild.textContent = o.q;
        $('.faq-item__answer p', it).innerHTML = o.a;
        const text = (o.q + ' ' + $('.faq-item__answer', it).textContent).toLowerCase();
        const match = words.every((w) => text.includes(w));
        it.hidden = !match;
        if (match) shown++;
        if (words.length && match) { it.open = true; highlight($('.faq-item__answer', it), words); }
        else if (!words.length) it.open = o.open;
      });
      groups.forEach((g) => { g.hidden = !$$('[data-faq-item]', g).some((it) => !it.hidden); });
      if (empty) empty.hidden = shown > 0;
      if (count) count.textContent = words.length ? shown + ' matching question' + (shown === 1 ? '' : 's') : items.length + ' questions';
    };
    faqSearch.addEventListener('input', run);
  }

  /* ---------- Product gallery thumbnails ---------- */
  $$('[data-gallery]').forEach((gallery) => {
    const main = $('[data-gallery-main]', gallery);
    $$('[data-gallery-thumb]', gallery).forEach((thumb) => thumb.addEventListener('click', () => {
      if (main) main.src = thumb.dataset.galleryThumb;
      $$('[data-gallery-thumb]', gallery).forEach((t) => t.classList.toggle('is-active', t === thumb));
    }));
  });
})();
