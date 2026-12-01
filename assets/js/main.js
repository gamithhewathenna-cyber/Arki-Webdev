/* ARKI Environments – front-end behaviour (no dependencies) */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    var header = document.querySelector('.site-header');

    /* Mobile menu ------------------------------------------------------ */
    var toggle = document.querySelector('.nav-toggle');
    if (toggle && header) {
        toggle.addEventListener('click', function () {
            var open = header.classList.toggle('nav-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && header.classList.contains('nav-open')) {
                header.classList.remove('nav-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });
    }

    /* Dropdown sub-menus ------------------------------------------------ */
    document.querySelectorAll('.main-nav__subtoggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var item = btn.closest('.has-sub');
            var open = item.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.has-sub.is-open').forEach(function (item) {
            if (!item.contains(e.target) && window.innerWidth > 900) {
                item.classList.remove('is-open');
                item.querySelector('.main-nav__subtoggle').setAttribute('aria-expanded', 'false');
            }
        });
    });

    /* Brand logo slider ------------------------------------------------- */
    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        var track = slider.querySelector('[data-slider-track]');
        var prev = slider.querySelector('[data-slider-prev]');
        var next = slider.querySelector('[data-slider-next]');
        if (!track) return;

        function update() {
            var max = track.scrollWidth - track.clientWidth - 2;
            var scrollable = max > 0;
            [prev, next].forEach(function (b) { if (b) b.hidden = !scrollable; });
            if (prev) prev.disabled = track.scrollLeft <= 2;
            if (next) next.disabled = track.scrollLeft >= max;
        }
        function go(dir) { track.scrollBy({ left: dir * track.clientWidth, behavior: 'smooth' }); }

        if (prev) prev.addEventListener('click', function () { go(-1); });
        if (next) next.addEventListener('click', function () { go(1); });
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });

    /* Homepage gallery – the image drifts gently with the mouse (feels "live") ---- */
    if (window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches
        && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('[data-gallery-live]').forEach(function (item) {
            var frame = 0;
            item.addEventListener('mousemove', function (e) {
                if (frame) return;
                frame = window.requestAnimationFrame(function () {
                    frame = 0;
                    var r = item.getBoundingClientRect();
                    var x = (e.clientX - r.left) / r.width - 0.5;   // -0.5 … 0.5
                    var y = (e.clientY - r.top) / r.height - 0.5;
                    item.style.setProperty('--px', (x * -3).toFixed(2) + '%');
                    item.style.setProperty('--py', (y * -3).toFixed(2) + '%');
                });
            });
            item.addEventListener('mouseleave', function () {
                item.style.setProperty('--px', '0%');
                item.style.setProperty('--py', '0%');
            });
        });
    }

    /* Top notification bar – messages slide slowly across in an endless loop ---- */
    document.querySelectorAll('[data-topbar]').forEach(function (bar) {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return; // stays still, scrollable
        var track = bar.querySelector('.topbar__track');
        var group = track && track.querySelector('.topbar__group');
        if (!group) return;
        var originals = Array.prototype.slice.call(group.children);
        var quiet = function (el) { // copies are for the eye only
            el.setAttribute('aria-hidden', 'true');
            el.querySelectorAll('a').forEach(function (a) { a.setAttribute('tabindex', '-1'); });
            return el;
        };
        // repeat the messages until one set is wider than the bar (so there is never a gap)
        for (var n = 0; group.scrollWidth < bar.clientWidth * 1.1 && n < 20; n++) {
            originals.forEach(function (li) { group.appendChild(quiet(li.cloneNode(true))); });
        }
        track.appendChild(quiet(group.cloneNode(true))); // second identical set → seamless loop at -50%
        var speed = +bar.dataset.speed || 35;
        var setDuration = function () { track.style.setProperty('--topbar-dur', Math.max(8, group.scrollWidth / speed) + 's'); };
        setDuration();
        window.addEventListener('resize', setDuration);
        bar.classList.add('is-ready');
    });

    /* Promo popup (CMS → Promo Popup) – opens once the visitor scrolls N% of the page ---- */
    var promo = document.querySelector('[data-promo]');
    if (promo && typeof promo.showModal === 'function') {
        var pFreq = promo.dataset.promoFreq || 'session';
        var pKey = 'arki-promo-' + (promo.dataset.promoKey || '');
        var pAt = Math.min(0.9, Math.max(0.01, (+promo.dataset.promoAt || 15) / 100));
        var pTtl = { day: 864e5, week: 6048e5 }[pFreq] || 0;
        var pStore = function () { try { return pFreq === 'session' ? window.sessionStorage : window.localStorage; } catch (e) { return null; } };
        var pSeen = function () {
            if (pFreq === 'always') return false;
            try {
                var s = pStore(), v = s && s.getItem(pKey);
                return !!v && (!pTtl || Date.now() - (+v) < pTtl);
            } catch (e) { return false; }
        };
        var pRemember = function () { try { var s = pStore(); if (s && pFreq !== 'always') s.setItem(pKey, String(Date.now())); } catch (e) { /* private mode */ } };
        var pBack = null;
        var pCheck = function () {
            var max = document.documentElement.scrollHeight - window.innerHeight;
            if (max > 0 && window.pageYOffset / max >= pAt) pOpen();
        };
        var pOpen = function () {
            window.removeEventListener('scroll', pCheck);
            if (promo.open || document.querySelector('dialog[open]')) return;
            pBack = document.activeElement;
            promo.showModal();
            pRemember();
        };
        var pClose = function () {
            if (!promo.open || promo.classList.contains('is-closing')) return;
            promo.classList.add('is-closing');
            setTimeout(function () { promo.classList.remove('is-closing'); promo.close(); }, reduceMotion ? 0 : 220);
        };
        promo.querySelector('[data-promo-close]').addEventListener('click', pClose);
        promo.addEventListener('click', function (e) { if (e.target === promo) pClose(); });   // click outside the image
        promo.addEventListener('cancel', function (e) { e.preventDefault(); pClose(); });       // Esc key
        promo.addEventListener('close', function () { if (pBack && pBack.focus) pBack.focus(); });
        if (!pSeen()) {
            window.addEventListener('scroll', pCheck, { passive: true });
            pCheck(); // e.g. page reloaded half-way down
        }
    }

    /* About page – team row glides slowly sideways on its own ("live"), back and forth ---- */
    document.querySelectorAll('[data-team]').forEach(function (track) {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var SPEED = 0.025;            // pixels per millisecond (≈ 25 px a second)
        var dir = 1, pos = track.scrollLeft, last = 0, visible = false, holdUntil = 0, hovering = false, running = false;
        var hold = function (ms) { holdUntil = Math.max(holdUntil, performance.now() + ms); };
        var step = function (now) {
            running = false;
            if (!visible) return;
            var max = track.scrollWidth - track.clientWidth;
            var dt = last ? Math.min(now - last, 64) : 0;
            last = now;
            if (max > 2 && !hovering && now >= holdUntil) {
                if (Math.abs(track.scrollLeft - pos) > 2) pos = track.scrollLeft;   // someone scrolled by hand
                pos += dir * SPEED * dt;
                if (pos >= max) { pos = max; dir = -1; hold(1500); }              // short pause at each end
                else if (pos <= 0) { pos = 0; dir = 1; hold(1500); }
                track.scrollLeft = pos;
            } else {
                pos = track.scrollLeft;
            }
            running = true;
            window.requestAnimationFrame(step);
        };
        var start = function () { if (!running && visible) { running = true; last = 0; window.requestAnimationFrame(step); } };
        track.classList.add('is-auto');                                          // no snapping while it glides
        track.addEventListener('mouseenter', function () { hovering = true; });
        track.addEventListener('mouseleave', function () { hovering = false; hold(600); });
        track.addEventListener('focusin', function () { hovering = true; });
        track.addEventListener('focusout', function () { hovering = false; hold(600); });
        ['pointerdown', 'touchstart', 'wheel'].forEach(function (ev) {
            track.addEventListener(ev, function () { hold(4000); }, { passive: true });
        });
        var box = track.closest('[data-slider]');
        if (box) box.querySelectorAll('[data-slider-prev], [data-slider-next]').forEach(function (b) {
            b.addEventListener('click', function () { hold(5000); });          // let the arrow click finish
        });
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                visible = entries[0].isIntersecting;
                if (visible) start();
            }).observe(track);
        } else {
            visible = true;
            start();
        }
    });

    /* About page – team cards: the selected card shows the person's details ---- */
    document.querySelectorAll('[data-team]').forEach(function (team) {
        var cards = team.querySelectorAll('[data-team-card]');
        var hover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
        var select = function (card) {
            cards.forEach(function (c) { c.classList.toggle('is-active', c === card); });
        };
        cards.forEach(function (card) {
            if (hover) card.addEventListener('mouseenter', function () { select(card); });
            card.addEventListener('click', function () { if (!team.classList.contains('is-dragging')) select(card); });
            card.addEventListener('focusin', function () { select(card); });
            card.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { if (e.target === card) { e.preventDefault(); select(card); } }
            });
        });
    });

    /* =================================================================
     *  Product listing: filters
     * ================================================================= */
    var filterForm = document.querySelector('[data-shop-filters]');
    if (filterForm) {
        var submitFilters = function () {
            // Leave untouched price sliders out of the URL.
            filterForm.querySelectorAll('[data-price-range]').forEach(function (r) {
                var lo = r.querySelector('[data-price-min]'), hi = r.querySelector('[data-price-max]');
                if (+lo.value <= +r.dataset.min) lo.disabled = true;
                if (+hi.value >= +r.dataset.max) hi.disabled = true;
            });
            filterForm.querySelectorAll('input[type=search]').forEach(function (i) { if (!i.value.trim()) i.disabled = true; });
            filterForm.querySelectorAll('input[name=section][value=all]:checked').forEach(function (i) { i.disabled = true; }); // "All Products" = no section
            filterForm.querySelectorAll('select').forEach(function (s) { if (!s.value || (s.name === 'sort' && s.value === 'featured')) s.disabled = true; });
            document.querySelectorAll('select[form="' + filterForm.id + '"]').forEach(function (s) { if (s.value === 'featured') s.disabled = true; });
            filterForm.submit();
        };
        filterForm.addEventListener('submit', function (e) { e.preventDefault(); submitFilters(); });
        var autoSubmit = window.matchMedia('(min-width: 1101px)');
        document.addEventListener('change', function (e) {
            var t = e.target;
            if (!t.matches('[data-autosubmit]')) return;
            // On phones/tablets the panel has an Apply button; sort always applies at once.
            if (autoSubmit.matches || t.name === 'sort') submitFilters();
        });

        // Expand / collapse subcategories
        filterForm.querySelectorAll('[data-filter-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var item = btn.closest('.filter-item');
                var open = item.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });

        // Dual price slider
        filterForm.querySelectorAll('[data-price-range]').forEach(function (r) {
            var lo = r.querySelector('[data-price-min]'), hi = r.querySelector('[data-price-max]');
            var out = r.querySelector('[data-price-output]'), cur = r.dataset.currency || '$', max = +r.dataset.max;
            var fmt = function (n) { return cur + ' ' + Number(n).toLocaleString('en-AU'); };
            var sync = function (e) {
                if (+lo.value > +hi.value) { if (e && e.target === lo) hi.value = lo.value; else lo.value = hi.value; }
                out.textContent = fmt(lo.value) + ' - ' + fmt(hi.value) + (+hi.value >= max ? '+' : '');
            };
            lo.addEventListener('input', sync);
            hi.addEventListener('input', sync);
            [lo, hi].forEach(function (i) { i.addEventListener('change', function () { if (autoSubmit.matches) submitFilters(); }); });
        });

        // Slide-in filter panel on tablets / phones
        var openBtn = document.querySelector('[data-filters-open]');
        var panel = document.getElementById('shop-filters');
        var setOpen = function (open) {
            document.body.classList.toggle('filters-open', open);
            if (open) { var f = panel.querySelector('input, select, button'); if (f) f.focus(); } else if (openBtn) { openBtn.focus(); }
        };
        if (openBtn) openBtn.addEventListener('click', function () { setOpen(true); });
        panel.querySelectorAll('[data-filters-close]').forEach(function (b) { b.addEventListener('click', function () { setOpen(false); }); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.body.classList.contains('filters-open')) setOpen(false); });
        document.addEventListener('click', function (e) {
            if (document.body.classList.contains('filters-open') && !panel.contains(e.target) && e.target !== openBtn && !openBtn.contains(e.target)) setOpen(false);
        });
    }

    /* =================================================================
     *  Product page
     * ================================================================= */
    var mainBox = document.querySelector('[data-gallery-main]');
    var galleryCalm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var setMain = function (src, webp, alt) {
        if (!mainBox || !src) return;
        var img = mainBox.querySelector('img');
        if (!img) return;
        if (img.getAttribute('src') === src) return; // already showing this image
        var media = img.closest('picture') || img;
        // Smooth switch: a copy of the current picture stays on top while the new one loads,
        // then fades away as the new image settles in with a gentle zoom.
        var ghost = null;
        if (!galleryCalm) {
            mainBox.querySelectorAll('.product-gallery__ghost').forEach(function (g) { g.remove(); });
            ghost = media.cloneNode(true);
            ghost.classList.add('product-gallery__ghost');
            ghost.setAttribute('aria-hidden', 'true');
            mainBox.appendChild(ghost);
        }
        var source = mainBox.querySelector('picture:not(.product-gallery__ghost) source');
        if (source) { if (webp) source.srcset = webp; else source.remove(); }
        img.removeAttribute('width');
        img.removeAttribute('height');
        img.src = src;
        if (alt !== undefined) img.alt = alt;
        if (!ghost) return;
        var done = false;
        var reveal = function () {
            if (done) return;
            done = true;
            mainBox.classList.remove('is-switching');
            void mainBox.offsetWidth; // restart the animation on quick repeated clicks
            mainBox.classList.add('is-switching');
            ghost.classList.add('is-leaving');
            setTimeout(function () { ghost.remove(); }, 650);
        };
        if (img.decode) img.decode().then(reveal, reveal); else img.addEventListener('load', reveal, { once: true });
        setTimeout(reveal, 500); // never wait longer than this (slow connection / odd browsers)
    };
    var thumbs = document.querySelectorAll('.product-gallery__thumb');
    thumbs.forEach(function (t) {
        t.addEventListener('click', function () {
            thumbs.forEach(function (x) { x.classList.remove('is-active'); x.setAttribute('aria-pressed', 'false'); });
            t.classList.add('is-active');
            t.setAttribute('aria-pressed', 'true');
            setMain(t.dataset.src, t.dataset.webp, t.dataset.alt);
        });
    });

    // Colour swatches (inline styles are blocked by the security policy, so set them here)
    document.querySelectorAll('.swatch__chip[data-hex]').forEach(function (c) {
        if (c.dataset.hex && /^#[0-9a-f]{3,6}$/i.test(c.dataset.hex)) c.style.backgroundColor = c.dataset.hex;
    });

    // Options → matching variant updates SKU, price, stock and image
    var variantData = document.getElementById('product-variants');
    var optionsBox = document.querySelector('[data-product-options]');
    if (variantData && optionsBox) {
        var variants = [];
        try { variants = JSON.parse(variantData.textContent) || []; } catch (e) { variants = []; }
        var skuEl = document.querySelector('[data-variant-sku]');
        var priceEl = document.querySelector('[data-variant-price]');
        var stockEl = document.querySelector('[data-variant-stock]');
        var base = {
            sku: skuEl ? skuEl.textContent : '',
            price: priceEl ? priceEl.innerHTML : '',
            stockKey: stockEl ? stockEl.dataset.key : '',
            stockLabel: stockEl ? stockEl.querySelector('.stock__label').textContent : ''
        };
        var firstThumb = document.querySelector('.product-gallery__thumb');
        var baseImg = mainBox && mainBox.querySelector('img') ? mainBox.querySelector('img').getAttribute('src') : null;
        var selected = function () {
            var get = function (sel) { var el = optionsBox.querySelector(sel); return el && el.value ? +el.value : null; };
            return {
                size: get('input[name=opt_size]:checked'),
                colour: get('input[name=opt_colour]:checked'),
                material: get('input[name=opt_material]:checked')
            };
        };
        var apply = function () {
            var s = selected(), best = null, bestScore = 0;
            variants.forEach(function (v) {
                var score = 0, ok = true;
                ['size', 'colour', 'material'].forEach(function (k) {
                    if (v[k] === null) return;
                    if (s[k] === v[k]) score++; else ok = false;
                });
                if (ok && score > bestScore) { best = v; bestScore = score; }
            });
            if (skuEl) skuEl.textContent = (best && best.sku) || base.sku;
            if (priceEl) priceEl.innerHTML = (best && best.price) || base.price;
            if (stockEl) {
                var a = best && best.avail;
                stockEl.dataset.key = a ? a.key : base.stockKey;
                stockEl.querySelector('.stock__label').textContent = a ? a.label : base.stockLabel;
            }
            if (best && best.image) {
                setMain(best.image, best.webp);
            } else if (baseImg) {
                setMain(firstThumb ? firstThumb.dataset.src : baseImg, firstThumb ? firstThumb.dataset.webp : '');
            }
        };
        optionsBox.addEventListener('change', apply);
    }

    // Quantity stepper
    document.querySelectorAll('[data-qty]').forEach(function (q) {
        var input = q.querySelector('input');
        q.querySelectorAll('[data-qty-step]').forEach(function (b) {
            b.addEventListener('click', function () {
                var v = Math.min(999, Math.max(1, (parseInt(input.value, 10) || 1) + (+b.dataset.qtyStep)));
                input.value = v;
            });
        });
    });

    // Information tabs (without JavaScript all panels simply show)
    document.querySelectorAll('[data-tabs]').forEach(function (box) {
        var tabs = Array.prototype.slice.call(box.querySelectorAll('[role=tab]'));
        var show = function (tab, focus) {
            tabs.forEach(function (t) {
                var on = t === tab;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.tabIndex = on ? 0 : -1;
                var p = document.getElementById(t.getAttribute('aria-controls'));
                if (p) p.hidden = !on;
            });
            if (focus) tab.focus();
        };
        tabs.forEach(function (t, i) {
            t.addEventListener('click', function () { show(t); });
            t.addEventListener('keydown', function (e) {
                var n = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : null;
                if (n === null) return;
                e.preventDefault();
                show(tabs[(n + tabs.length) % tabs.length], true);
            });
        });
        if (tabs.length) show(tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0] || tabs[0]);
    });

    // Product video: load only when played
    document.querySelectorAll('[data-video]').forEach(function (box) {
        var btn = box.querySelector('.product-video__play');
        if (!btn) return;
        btn.addEventListener('click', function () {
            var el;
            if (box.dataset.videoSrc) {
                el = document.createElement('video');
                el.src = box.dataset.videoSrc;
                el.controls = true;
                el.autoplay = true;
                el.playsInline = true;
            } else if (box.dataset.videoEmbed) {
                el = document.createElement('iframe');
                el.src = box.dataset.videoEmbed;
                el.allow = 'autoplay; fullscreen; picture-in-picture';
                el.allowFullscreen = true;
                el.title = 'Product video';
            }
            if (el) { box.appendChild(el); btn.remove(); }
        });
    });

    /* Password fields: Show / Hide */
    document.querySelectorAll('[data-reveal]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-reveal'));
        if (!input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
        btn.setAttribute('aria-label', 'Show password');
    });

    /* Cart: typing a new quantity updates the cart straight away */
    document.querySelectorAll('[data-cart-qty]').forEach(function (input) {
        input.addEventListener('change', function () { if (input.form) input.form.submit(); });
    });

    /* Contact form: after sending, move focus to the success / error message */
    var notice = document.querySelector('[data-focus]');
    if (notice) notice.focus({ preventScroll: true });

    /* Mouse drag-to-scroll for horizontal rows (touch scrolls natively) */
    document.querySelectorAll('[data-drag-scroll]').forEach(function (el) {
        var down = false, moved = false, startX = 0, startLeft = 0;

        el.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            down = true; moved = false; startX = e.clientX; startLeft = el.scrollLeft;
        });
        window.addEventListener('pointermove', function (e) {
            if (!down) return;
            var dx = e.clientX - startX;
            if (!moved && Math.abs(dx) > 5) { moved = true; el.classList.add('is-dragging'); }
            if (moved) { el.scrollLeft = startLeft - dx; e.preventDefault(); }
        });
        window.addEventListener('pointerup', function () {
            if (!down) return;
            down = false;
            setTimeout(function () { el.classList.remove('is-dragging'); }, 0);
        });
        el.addEventListener('dragstart', function (e) { e.preventDefault(); });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { el.scrollBy({ left: 300, behavior: 'smooth' }); }
            if (e.key === 'ArrowLeft') { el.scrollBy({ left: -300, behavior: 'smooth' }); }
        });
    });

    /* Sticky header ------------------------------------------------------ */
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (header) {
        var overlayHeader = header.classList.contains('site-header--overlay');
        var spacer = null;
        if (!overlayHeader) { // a normal header leaves a gap behind when it turns fixed – fill it
            spacer = document.createElement('div');
            spacer.className = 'site-header-spacer';
            spacer.setAttribute('aria-hidden', 'true');
            header.parentNode.insertBefore(spacer, header);
        }
        var naturalH = 0, naturalBottom = 0, stuck = false, ticking = false;
        var measure = function () {
            if (stuck) return;
            var r = header.getBoundingClientRect();
            naturalH = header.offsetHeight;
            naturalBottom = r.bottom + window.pageYOffset;
        };
        var setStuck = function (on) {
            if (on === stuck) return;
            stuck = on;
            if (spacer) {
                spacer.style.height = naturalH + 'px';
                spacer.classList.toggle('is-on', on);
            }
            header.classList.remove('header-intro');
            header.classList.toggle('is-stuck', on);
            document.documentElement.style.setProperty('--stuck-h', on ? header.offsetHeight + 'px' : '0px');
            if (!on) measure();
        };
        var onScroll = function () {
            ticking = false;
            var y = window.pageYOffset;
            if (!stuck && y > naturalBottom + 40) setStuck(true);
            else if (stuck && y <= 2) setStuck(false);
        };
        measure();
        onScroll();
        window.addEventListener('scroll', function () {
            if (!ticking) { ticking = true; window.requestAnimationFrame(onScroll); }
        }, { passive: true });
        window.addEventListener('resize', function () {
            if (stuck) document.documentElement.style.setProperty('--stuck-h', header.offsetHeight + 'px');
            else measure();
        });
        if (!reduceMotion && !stuck) {
            header.classList.add('header-intro');
            setTimeout(function () { header.classList.remove('header-intro'); }, 900);
        }
    }

    /* Reveal-on-scroll animations ---------------------------------------- */
    if (!reduceMotion && 'IntersectionObserver' in window) {
        var main = document.querySelector('main');
        var blocks = [];
        if (main) {
            main.querySelectorAll(':scope > section, :scope > div > section, :scope > .container > section, :scope > div > .container > section').forEach(function (el) { blocks.push(el); });
        }
        var footer = document.querySelector('.site-footer');
        if (footer) blocks.push(footer);

        // Cards inside grids / sliders come in one after another
        var items = [];
        document.querySelectorAll('.hero-grid, .category-grid, .product-grid, .family-grid, .solutions-grid, .inspiration-grid, .gallery-grid, .showroom-grid, .related-slider__track, .team-track, .project-grid, .cart-list').forEach(function (grid) {
            Array.prototype.forEach.call(grid.children, function (el, i) {
                el.style.setProperty('--reveal-delay', Math.min(i, 7) * 90 + 'ms');
                items.push(el);
            });
        });

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    en.target.classList.add('is-in');
                    io.unobserve(en.target);
                }
            });
        }, { rootMargin: '0px 0px -6% 0px', threshold: 0 });

        blocks.forEach(function (el) {
            // a section holding a card grid only fades – its cards do the moving
            if (el.querySelector('.hero-grid, .category-grid, .product-grid, .family-grid, .solutions-grid, .inspiration-grid, .gallery-grid, .showroom-grid, .related-slider__track, .team-track, .project-grid')) el.classList.add('reveal--fade');
            el.classList.add('reveal');
            io.observe(el);
        });
        items.forEach(function (el) { el.classList.add('reveal'); io.observe(el); });

        // Safety net: never leave anything hidden (e.g. very long pages, odd browsers)
        setTimeout(function () {
            document.querySelectorAll('.reveal:not(.is-in)').forEach(function (el) {
                var r = el.getBoundingClientRect();
                if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('is-in');
            });
        }, 2500);
    }
})();
