// Global Modal & Custom Confirmation Dialog Manager (replaces browser window.confirm)
(function () {
    let pendingConfirmForm = null;

    const openModal = function (modal) {
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        const firstInput = modal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
        if (firstInput) {
            setTimeout(function () { firstInput.focus(); }, 30);
        }
    };

    const closeModal = function (modal) {
        if (!modal) return;
        modal.hidden = true;
        if (!document.querySelector('.app-modal-backdrop:not([hidden])')) {
            const sidebar = document.getElementById('admin-sidebar');
            if (!sidebar || !sidebar.classList.contains('is-open')) {
                document.body.style.overflow = '';
            }
        }
    };

    window.AppModal = { open: openModal, close: closeModal };

    // Intercept destructive form submissions (data-confirm) with a styled modal popup
    const confirmModal = document.getElementById('app-confirm-modal');
    const confirmTitleEl = document.getElementById('app-confirm-title');
    const confirmMsgEl = document.getElementById('app-confirm-message');
    const confirmSubmitBtn = document.getElementById('app-confirm-submit');

    document.addEventListener('submit', function (event) {
        const form = event.target;
        const message = form.getAttribute('data-confirm');
        if (!message) return;

        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;
            return;
        }

        event.preventDefault();
        if (!confirmModal || !confirmMsgEl || !confirmSubmitBtn) {
            if (window.confirm(message)) {
                form.dataset.confirmed = '1';
                form.submit();
            }
            return;
        }

        const i18n = window.APP_I18N || {};
        pendingConfirmForm = form;
        if (confirmTitleEl) {
            confirmTitleEl.textContent = form.getAttribute('data-confirm-title') || i18n.confirmTitle || 'Confirm';
        }
        confirmMsgEl.textContent = message;
        confirmSubmitBtn.textContent = form.getAttribute('data-confirm-btn') || i18n.confirmDelete || 'Confirm';
        openModal(confirmModal);
    });

    if (confirmSubmitBtn) {
        confirmSubmitBtn.addEventListener('click', function () {
            if (!pendingConfirmForm) return;
            const formToSubmit = pendingConfirmForm;
            pendingConfirmForm = null;
            closeModal(confirmModal);
            formToSubmit.dataset.confirmed = '1';
            formToSubmit.submit();
        });
    }

    // Generic modal close handlers (close button, backdrop click, Escape key)
    document.addEventListener('click', function (event) {
        const closeTrigger = event.target.closest('[data-modal-close]');
        if (closeTrigger) {
            closeModal(closeTrigger.closest('.app-modal-backdrop'));
            return;
        }

        if (event.target.classList && event.target.classList.contains('app-modal-backdrop')) {
            closeModal(event.target);
            return;
        }

        const openTrigger = event.target.closest('[data-open-modal]');
        if (openTrigger) {
            const targetId = openTrigger.getAttribute('data-open-modal');
            openModal(document.getElementById(targetId));
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        const opened = document.querySelectorAll('.app-modal-backdrop:not([hidden])');
        if (opened.length) {
            closeModal(opened[opened.length - 1]);
        }
    });
})();

// Show / hide password toggle on auth forms
document.addEventListener('click', function (event) {
    const toggle = event.target.closest('[data-toggle-password]');
    if (!toggle) {
        return;
    }

    const input = document.getElementById(toggle.getAttribute('data-toggle-password'));
    if (!input) {
        return;
    }

    const i18n = window.APP_I18N || {};
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    toggle.textContent = show ? (i18n.hide || 'Hide') : (i18n.show || 'Show');
    toggle.setAttribute('aria-label', show ? (i18n.hide || 'Hide password') : (i18n.show || 'Show password'));
});

// Storefront mobile navigation toggle & account dropdown menu
document.addEventListener('click', function (event) {
    const navToggle = event.target.closest('[data-nav-toggle]');
    if (navToggle) {
        const panel = document.getElementById('site-nav-panel');
        if (!panel) return;
        const isOpen = panel.classList.toggle('is-open');
        navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        return;
    }

    const accountToggle = event.target.closest('[data-account-toggle]');
    if (accountToggle) {
        const wrap = accountToggle.closest('[data-account-menu]');
        const dropdown = wrap ? wrap.querySelector('.nav-account-dropdown') : null;
        if (!dropdown) return;
        const willOpen = dropdown.hidden;
        dropdown.hidden = !willOpen;
        accountToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        return;
    }

    if (!event.target.closest('[data-account-menu]')) {
        document.querySelectorAll('.nav-account-dropdown:not([hidden])').forEach(function (dd) {
            dd.hidden = true;
            const btn = dd.parentElement ? dd.parentElement.querySelector('[data-account-toggle]') : null;
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.nav-account-dropdown:not([hidden])').forEach(function (dd) {
        dd.hidden = true;
        const btn = dd.parentElement ? dd.parentElement.querySelector('[data-account-toggle]') : null;
        if (btn) btn.setAttribute('aria-expanded', 'false');
    });
});

// Admin mobile sidebar drawer
(function () {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.querySelector('.admin-backdrop');
    const openBtn = document.querySelector('[data-admin-open]');
    if (!sidebar || !backdrop || !openBtn) {
        return;
    }

    const setOpen = function (open) {
        sidebar.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
    };

    openBtn.addEventListener('click', function () {
        setOpen(true);
    });

    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-admin-close]')) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setOpen(false);
        }
    });
})();

// Admin dashboard Day / Week / Month / Year analytics chart
(function () {
    const dataEl = document.getElementById('admin-chart-data');
    const stage = document.getElementById('admin-analytics-chart');
    if (!dataEl || !stage) {
        return;
    }

    let chartData = {};
    try {
        chartData = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
        return;
    }

    const card = stage.closest('.chart-card');
    const currency = (card && card.getAttribute('data-currency')) || '$';
    const subtitleEl = card.querySelector('[data-chart-subtitle]');
    const legendEl = document.getElementById('admin-chart-legend');
    const tooltip = document.getElementById('admin-chart-tooltip');

    let activePeriod = 'week';
    let activeMetric = 'activity';

    const formatMoney = function (value) {
        return currency + Number(value || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    const escapeHtml = function (str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };

    const showTooltip = function (group, point) {
        if (!tooltip) {
            return;
        }
        const i18n = window.APP_I18N || {};
        tooltip.innerHTML =
            '<strong>' + escapeHtml(point.tooltip) + '</strong>' +
            escapeHtml(i18n.revenue || 'Revenue') + ': ' + escapeHtml(formatMoney(point.revenue)) + '<br>' +
            escapeHtml(i18n.orders || 'Orders') + ': ' + Number(point.orders) + '<br>' +
            escapeHtml(i18n.shoppingCarts || 'Shopping Carts') + ': ' + Number(point.carts);
        tooltip.hidden = false;

        const stageRect = stage.getBoundingClientRect();
        const groupRect = group.getBoundingClientRect();
        const centerX = groupRect.left - stageRect.left + groupRect.width / 2;
        const clampedX = Math.max(78, Math.min(stageRect.width - 78, centerX));
        tooltip.style.left = clampedX + 'px';
        tooltip.style.top = Math.max(8, groupRect.top - stageRect.top + 8) + 'px';
    };

    const hideTooltip = function () {
        if (tooltip) {
            tooltip.hidden = true;
        }
    };

    const render = function () {
        const dataset = chartData[activePeriod];
        if (!dataset) {
            return;
        }

        const points = dataset.points || [];
        if (subtitleEl) {
            subtitleEl.textContent = dataset.subtitle || '';
        }

        const revEl = card.querySelector('[data-chart-total="revenue"]');
        const ordEl = card.querySelector('[data-chart-total="orders"]');
        const crtEl = card.querySelector('[data-chart-total="carts"]');
        if (revEl) revEl.textContent = formatMoney(dataset.totals.revenue);
        if (ordEl) ordEl.textContent = Number(dataset.totals.orders || 0).toLocaleString();
        if (crtEl) crtEl.textContent = Number(dataset.totals.carts || 0).toLocaleString();

        if (legendEl) {
            const i18n = window.APP_I18N || {};
            legendEl.innerHTML = activeMetric === 'revenue'
                ? '<span class="legend-item"><span class="legend-dot legend-dot--revenue"></span> ' + escapeHtml(i18n.revenue || 'Revenue') + ' (' + escapeHtml(currency) + ')</span>'
                : '<span class="legend-item"><span class="legend-dot legend-dot--orders"></span> ' + escapeHtml(i18n.orders || 'Orders') + '</span>' +
                  '<span class="legend-item"><span class="legend-dot legend-dot--carts"></span> ' + escapeHtml(i18n.shoppingCarts || 'Shopping Carts') + '</span>';
        }

        let maxVal = 0;
        points.forEach(function (pt) {
            if (activeMetric === 'revenue') {
                maxVal = Math.max(maxVal, Number(pt.revenue || 0));
            } else {
                maxVal = Math.max(maxVal, Number(pt.orders || 0), Number(pt.carts || 0));
            }
        });

        const hasData = maxVal > 0;
        const scaleMax = activeMetric === 'revenue'
            ? (hasData ? Math.ceil(maxVal * 1.15) : 100)
            : (hasData ? Math.max(4, Math.ceil(maxVal * 1.2 / 4) * 4) : 4);

        const yTicks = [scaleMax, Math.round(scaleMax * 0.75), Math.round(scaleMax * 0.5), Math.round(scaleMax * 0.25), 0];
        const yHtml = yTicks.map(function (v) {
            return '<span>' + (activeMetric === 'revenue' ? escapeHtml(currency) + v.toLocaleString() : v) + '</span>';
        }).join('');

        const labelStep = points.length > 20 ? (window.innerWidth < 640 ? 5 : 3) : (points.length > 12 && window.innerWidth < 520 ? 2 : 1);

        let barsHtml = '';
        let labelsHtml = '';
        points.forEach(function (pt, idx) {
            if (activeMetric === 'revenue') {
                const h = pt.revenue > 0 ? Math.max(4, Math.round((pt.revenue / scaleMax) * 100)) : 2;
                const zeroCls = pt.revenue > 0 ? '' : ' is-zero';
                barsHtml += '<div class="chart-group" tabindex="0" data-point-idx="' + idx + '">' +
                    '<div class="chart-bar chart-bar--revenue' + zeroCls + '" style="height:' + h + '%"></div>' +
                    '</div>';
            } else {
                const hOrd = pt.orders > 0 ? Math.max(4, Math.round((pt.orders / scaleMax) * 100)) : 2;
                const hCrt = pt.carts > 0 ? Math.max(4, Math.round((pt.carts / scaleMax) * 100)) : 2;
                barsHtml += '<div class="chart-group" tabindex="0" data-point-idx="' + idx + '">' +
                    '<div class="chart-bar chart-bar--orders' + (pt.orders > 0 ? '' : ' is-zero') + '" style="height:' + hOrd + '%"></div>' +
                    '<div class="chart-bar chart-bar--carts' + (pt.carts > 0 ? '' : ' is-zero') + '" style="height:' + hCrt + '%"></div>' +
                    '</div>';
            }

            const showLabel = (idx % labelStep === 0) || idx === points.length - 1;
            labelsHtml += '<span class="chart-xlabel">' + (showLabel ? escapeHtml(pt.label) : '') + '</span>';
        });

        // Preserve tooltip element while refreshing plot
        Array.from(stage.children).forEach(function (child) {
            if (child !== tooltip) {
                child.remove();
            }
        });

        const plot = document.createElement('div');
        plot.className = 'chart-plot';
        plot.innerHTML =
            '<div class="chart-yaxis">' + yHtml + '</div>' +
            '<div class="chart-canvas">' +
                '<div class="chart-bars-area">' + barsHtml + '</div>' +
                '<div class="chart-xlabels">' + labelsHtml + '</div>' +
            '</div>';
        stage.appendChild(plot);

        if (!hasData) {
            const i18n = window.APP_I18N || {};
            const note = document.createElement('p');
            note.className = 'chart-empty-note';
            note.textContent = i18n.noActivity || 'No orders or cart activity recorded in this period yet.';
            stage.appendChild(note);
        }

        stage.querySelectorAll('.chart-group').forEach(function (group) {
            const idx = Number(group.getAttribute('data-point-idx'));
            const point = points[idx];
            if (!point) return;

            group.addEventListener('mouseenter', function () { showTooltip(group, point); });
            group.addEventListener('focus', function () { showTooltip(group, point); });
            group.addEventListener('click', function () { showTooltip(group, point); });
            group.addEventListener('mouseleave', hideTooltip);
            group.addEventListener('blur', hideTooltip);
        });
    };

    card.addEventListener('click', function (event) {
        const periodBtn = event.target.closest('[data-chart-period]');
        if (periodBtn) {
            activePeriod = periodBtn.getAttribute('data-chart-period');
            card.querySelectorAll('[data-chart-period]').forEach(function (btn) {
                btn.classList.toggle('active', btn === periodBtn);
            });
            hideTooltip();
            render();
            return;
        }

        const metricBtn = event.target.closest('[data-chart-metric]');
        if (metricBtn) {
            activeMetric = metricBtn.getAttribute('data-chart-metric');
            card.querySelectorAll('[data-chart-metric]').forEach(function (btn) {
                btn.classList.toggle('active', btn === metricBtn);
            });
            hideTooltip();
            render();
        }
    });

    window.addEventListener('resize', render);
    render();
})();

// Smooth scroll reveal animations, header scroll shadow, and back-to-top button
(function () {
    const header = document.querySelector('.site-header');
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const topBtn = document.createElement('button');
    topBtn.type = 'button';
    topBtn.className = 'scroll-top-btn';
    topBtn.setAttribute('aria-label', 'Scroll to top');
    topBtn.innerHTML = '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>';
    document.body.appendChild(topBtn);

    const onScroll = function () {
        const y = window.scrollY || window.pageYOffset || 0;
        if (header) {
            header.classList.toggle('is-scrolled', y > 12);
        }
        topBtn.classList.toggle('is-visible', y > 240);
    };

    topBtn.addEventListener('click', function () {
        window.scrollTo({
            top: 0,
            behavior: prefersReduced ? 'auto' : 'smooth',
        });
    });

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Smoothly reveal cards/sections as they enter the viewport
    const targets = document.querySelectorAll('.trust-strip, .section-header, .category-card, .product-card, .spotlight-card, .promo-banner, .product-detail, .stat-card, .chart-card, .admin-grid > .card');
    if (!targets.length || prefersReduced || !('IntersectionObserver' in window)) {
        return;
    }

    document.documentElement.classList.add('js-reveal-ready');
    targets.forEach(function (el, idx) {
        el.classList.add('reveal-item');
        el.style.transitionDelay = Math.min((idx % 4) * 55, 165) + 'ms';
    });

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.06, rootMargin: '0px 0px -16px 0px' });

    targets.forEach(function (el) {
        observer.observe(el);
    });
})();

// Admin CRUD Popup Modals (Products, Categories, Suppliers)
(function () {
    if (!window.AppModal) return;
    const i18n = window.APP_I18N || {};

    // SKU generator helper (used by Product Modal & standalone Product Form)
    const buildSkuCode = function (catSelect, nameInput) {
        let prefix = 'PROD';
        const catText = catSelect && catSelect.selectedIndex > 0
            ? (catSelect.options[catSelect.selectedIndex].text || '')
            : '';
        const cleanCat = catText.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
        if (cleanCat.length >= 2) {
            prefix = cleanCat.slice(0, 4);
        } else if (nameInput && nameInput.value) {
            const cleanName = nameInput.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
            if (cleanName.length >= 2) prefix = cleanName.slice(0, 4);
        }

        const existingSkus = new Set();
        document.querySelectorAll('table code').forEach(function (el) {
            existingSkus.add((el.textContent || '').trim().toUpperCase());
        });

        for (let i = 0; i < 20; i++) {
            const num = Math.floor(1000 + Math.random() * 9000);
            const candidate = prefix + '-' + num;
            if (!existingSkus.has(candidate)) {
                return candidate;
            }
        }
        return prefix + '-' + String(Date.now()).slice(-4);
    };

    document.addEventListener('click', function (event) {
        const genBtn = event.target.closest('[data-generate-sku]');
        if (!genBtn) return;
        const skuInput = document.getElementById(genBtn.getAttribute('data-sku-input'));
        const catSelect = document.getElementById(genBtn.getAttribute('data-cat-select'));
        const nameInput = document.getElementById(genBtn.getAttribute('data-name-input'));
        if (!skuInput) return;
        skuInput.value = buildSkuCode(catSelect, nameInput);
        delete skuInput.dataset.manualSku;
    });

    // 1. Product Add / Edit Popup Modal
    const prodModal = document.getElementById('product-modal');
    if (prodModal) {
        const form = document.getElementById('product-modal-form');
        const titleEl = document.getElementById('product-modal-title');
        const submitBtn = document.getElementById('product-modal-submit');
        const previewWrap = document.getElementById('pm-image-preview-wrap');
        const previewImg = document.getElementById('pm-image-preview');
        const fileInput = document.getElementById('pm-image');
        const pmSku = document.getElementById('pm-sku');
        const pmCategory = document.getElementById('pm-category');
        const pmName = document.getElementById('pm-name');
        const storeUrl = form.getAttribute('data-store-url');
        let currentModalMode = 'create';

        if (pmSku) {
            pmSku.addEventListener('input', function () {
                pmSku.dataset.manualSku = pmSku.value.trim() !== '' ? '1' : '';
            });
        }
        if (pmCategory && pmSku) {
            pmCategory.addEventListener('change', function () {
                if (currentModalMode === 'create' && !pmSku.dataset.manualSku) {
                    pmSku.value = buildSkuCode(pmCategory, pmName);
                }
            });
        }

        const openProductModal = function (mode, data) {
            form.reset();
            currentModalMode = mode === 'edit' ? 'edit' : 'create';
            if (pmSku) delete pmSku.dataset.manualSku;
            if (mode === 'edit' && data) {
                titleEl.textContent = i18n.editProductTitle || 'Edit Product';
                submitBtn.textContent = i18n.updateProductBtn || 'Update Product';
                form.action = data.update_url;
                document.getElementById('pm-name').value = data.name || '';
                document.getElementById('pm-category').value = data.category_id || '';
                document.getElementById('pm-sku').value = data.sku || '';
                if (pmSku) pmSku.dataset.manualSku = '1';
                document.getElementById('pm-price').value = data.price || '0.00';
                document.getElementById('pm-cost').value = data.cost_price || '0.00';
                document.getElementById('pm-stock').value = data.stock ?? '0';
                document.getElementById('pm-description').value = data.description || '';
                document.getElementById('pm-featured').checked = Boolean(Number(data.is_featured));
                document.getElementById('pm-active').checked = Boolean(Number(data.is_active));
                if (previewWrap && previewImg && data.image_url) {
                    previewImg.src = data.image_url;
                    previewWrap.hidden = false;
                } else if (previewWrap) {
                    previewWrap.hidden = true;
                }
            } else {
                titleEl.textContent = i18n.addProductTitle || 'Add New Product';
                submitBtn.textContent = i18n.createProductBtn || 'Create Product';
                form.action = storeUrl;
                if (pmSku) pmSku.value = buildSkuCode(pmCategory, pmName);
                document.getElementById('pm-featured').checked = false;
                document.getElementById('pm-active').checked = true;
                if (previewWrap) previewWrap.hidden = true;
            }
            window.AppModal.open(prodModal);
        };

        if (fileInput && previewWrap && previewImg) {
            fileInput.addEventListener('change', function () {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewWrap.hidden = false;
                };
                reader.readAsDataURL(file);
            });
        }

        document.addEventListener('click', function (event) {
            const btn = event.target.closest('[data-open-product-modal]');
            if (!btn) return;
            const mode = btn.getAttribute('data-open-product-modal');
            let payload = null;
            if (mode === 'edit') {
                try {
                    payload = JSON.parse(btn.getAttribute('data-product') || '{}');
                } catch (e) {
                    payload = null;
                }
            }
            openProductModal(mode, payload);
        });

        const params = new URLSearchParams(window.location.search);
        if (params.get('open') === 'create') {
            openProductModal('create', null);
        }
    }

    // 2. Category Add / Edit Popup Modal
    const catModal = document.getElementById('category-modal');
    if (catModal) {
        const form = document.getElementById('category-modal-form');
        const titleEl = document.getElementById('category-modal-title');
        const submitBtn = document.getElementById('category-modal-submit');
        const storeUrl = form.getAttribute('data-store-url');

        document.addEventListener('click', function (event) {
            const btn = event.target.closest('[data-open-category-modal]');
            if (!btn) return;
            const mode = btn.getAttribute('data-open-category-modal');
            form.reset();
            if (mode === 'edit') {
                let data = {};
                try { data = JSON.parse(btn.getAttribute('data-category') || '{}'); } catch (e) {}
                titleEl.textContent = i18n.editCategoryTitle || 'Edit Category';
                submitBtn.textContent = i18n.saveCategoryBtn || 'Save';
                form.action = data.update_url || storeUrl;
                document.getElementById('cm-name').value = data.name || '';
                document.getElementById('cm-description').value = data.description || '';
            } else {
                titleEl.textContent = i18n.addCategoryTitle || 'Add New Category';
                submitBtn.textContent = i18n.createCategoryBtn || 'Create Category';
                form.action = storeUrl;
            }
            window.AppModal.open(catModal);
        });
    }

    // 3. Supplier Add / Edit Popup Modal
    const supModal = document.getElementById('supplier-modal');
    if (supModal) {
        const form = document.getElementById('supplier-modal-form');
        const titleEl = document.getElementById('supplier-modal-title');
        const submitBtn = document.getElementById('supplier-modal-submit');
        const activeWrap = document.getElementById('sm-active-wrap');
        const storeUrl = form.getAttribute('data-store-url');

        document.addEventListener('click', function (event) {
            const btn = event.target.closest('[data-open-supplier-modal]');
            if (!btn) return;
            const mode = btn.getAttribute('data-open-supplier-modal');
            form.reset();
            if (mode === 'edit') {
                let data = {};
                try { data = JSON.parse(btn.getAttribute('data-supplier') || '{}'); } catch (e) {}
                titleEl.textContent = i18n.editSupplierTitle || 'Edit Supplier';
                submitBtn.textContent = i18n.saveSupplierBtn || 'Save Supplier';
                form.action = data.update_url || storeUrl;
                document.getElementById('supm-name').value = data.name || '';
                document.getElementById('supm-contact').value = data.contact_name || '';
                document.getElementById('supm-phone').value = data.phone || '';
                document.getElementById('supm-email').value = data.email || '';
                document.getElementById('supm-address').value = data.address || '';
                document.getElementById('supm-notes').value = data.notes || '';
                document.getElementById('supm-active').checked = Boolean(Number(data.is_active ?? 1));
                if (activeWrap) activeWrap.hidden = false;
            } else {
                titleEl.textContent = i18n.addSupplierTitle || 'Add Supplier';
                submitBtn.textContent = i18n.addSupplierTitle || 'Add Supplier';
                form.action = storeUrl;
                document.getElementById('supm-active').checked = true;
                if (activeWrap) activeWrap.hidden = true;
            }
            window.AppModal.open(supModal);
        });
    }
})();

// Admin Live Order Alert (counts open orders until delivered/cancelled + plays Web Audio chime)
(function () {
    const badge = document.getElementById('admin-orders-badge');
    const i18n = window.APP_I18N || {};
    if (!badge || !i18n.ordersPollUrl) {
        return;
    }

    const menuDot = document.getElementById('admin-menu-dot');
    const soundBtn = document.getElementById('admin-sound-toggle');
    const toast = document.getElementById('admin-order-toast');
    const toastMeta = document.getElementById('admin-order-toast-meta');
    const toastLink = document.getElementById('admin-order-toast-link');
    const toastClose = document.getElementById('admin-order-toast-close');

    const SOUND_KEY = 'shoplite_admin_order_sound';
    const SEEN_ID_KEY = 'shoplite_admin_seen_order_id';
    let soundEnabled = localStorage.getItem(SOUND_KEY) !== 'off';
    let audioCtx = null;
    let toastTimer = null;

    let lastSeenId = Number(badge.getAttribute('data-latest-order-id') || 0);
    const storedSeen = Number(sessionStorage.getItem(SEEN_ID_KEY) || 0);
    if (storedSeen > lastSeenId && lastSeenId > 0) {
        // Keep lastSeenId synced to initial snapshot so page refresh doesn't loop
    } else if (storedSeen > 0 && lastSeenId > storedSeen) {
        lastSeenId = storedSeen;
    } else if (lastSeenId > 0) {
        sessionStorage.setItem(SEEN_ID_KEY, String(lastSeenId));
    }

    const ensureAudioContext = function () {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        if (!audioCtx) {
            audioCtx = new AudioCtx();
        }
        if (audioCtx.state === 'suspended') {
            audioCtx.resume().catch(function () {});
        }
        return audioCtx;
    };

    const playOrderChime = function () {
        if (!soundEnabled) return;
        const ctx = ensureAudioContext();
        if (!ctx) return;

        const now = ctx.currentTime;
        const notes = [659.25, 830.61, 987.77, 1318.51];
        notes.forEach(function (freq, idx) {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(freq, now + idx * 0.11);

            gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
            gain.gain.exponentialRampToValueAtTime(0.22, now + idx * 0.11 + 0.025);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.34);

            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + idx * 0.11);
            osc.stop(now + idx * 0.11 + 0.36);
        });
    };

    const syncSoundBtn = function () {
        if (!soundBtn) return;
        soundBtn.classList.toggle('is-muted', !soundEnabled);
        soundBtn.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
        const label = soundEnabled ? (i18n.soundOn || 'Order sound alert: ON') : (i18n.soundOff || 'Order sound alert: MUTED');
        soundBtn.title = label;
        soundBtn.setAttribute('aria-label', label);
        const onIcon = soundBtn.querySelector('.sound-icon-on');
        const offIcon = soundBtn.querySelector('.sound-icon-off');
        if (onIcon) onIcon.hidden = !soundEnabled;
        if (offIcon) offIcon.hidden = soundEnabled;
    };

    if (soundBtn) {
        soundBtn.addEventListener('click', function () {
            soundEnabled = !soundEnabled;
            localStorage.setItem(SOUND_KEY, soundEnabled ? 'on' : 'off');
            syncSoundBtn();
            if (soundEnabled) {
                playOrderChime();
            }
        });
        syncSoundBtn();
    }

    const unlockOnce = function () {
        if (soundEnabled) ensureAudioContext();
        document.removeEventListener('pointerdown', unlockOnce);
        document.removeEventListener('keydown', unlockOnce);
    };
    document.addEventListener('pointerdown', unlockOnce, { passive: true });
    document.addEventListener('keydown', unlockOnce, { passive: true });

    if (toastClose && toast) {
        toastClose.addEventListener('click', function () {
            toast.hidden = true;
        });
    }

    const showOrderToast = function (order) {
        if (!toast || !order) return;
        if (toastMeta) {
            toastMeta.textContent = (order.order_number || '') + ' — ' + (order.shipping_name || '') + ' (' + (order.total_formatted || '') + ')';
        }
        if (toastLink && order.url) {
            toastLink.href = order.url;
        }
        toast.hidden = false;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.hidden = true;
        }, 9000);
    };

    const updateBadgeCount = function (openCount, isNewOrder) {
        const count = Number(openCount || 0);
        badge.textContent = String(count);
        badge.hidden = count <= 0;
        if (menuDot) {
            menuDot.hidden = count <= 0;
        }
        if (isNewOrder && count > 0) {
            badge.classList.remove('is-pulsing');
            void badge.offsetWidth;
            badge.classList.add('is-pulsing');
        }
    };

    const pollOrders = function () {
        if (document.hidden) return;
        fetch(i18n.ordersPollUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        })
            .then(function (resp) {
                return resp.ok ? resp.json() : null;
            })
            .then(function (data) {
                if (!data || !data.ok) return;
                const openCount = Number(data.open_count || 0);
                const latestId = Number(data.latest_id || 0);
                const isNewOrder = latestId > lastSeenId && openCount > 0;

                updateBadgeCount(openCount, isNewOrder);

                if (isNewOrder) {
                    lastSeenId = latestId;
                    sessionStorage.setItem(SEEN_ID_KEY, String(latestId));
                    playOrderChime();
                    if (data.latest_order) {
                        showOrderToast(data.latest_order);
                    }
                } else if (latestId > 0 && latestId !== lastSeenId) {
                    lastSeenId = latestId;
                    sessionStorage.setItem(SEEN_ID_KEY, String(latestId));
                }
            })
            .catch(function () {});
    };

    setInterval(pollOrders, 5000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            pollOrders();
        }
    });
})();
