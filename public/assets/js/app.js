// Confirmation prompt for destructive forms (delete / clear cart)
document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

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

// Storefront mobile navigation toggle
document.addEventListener('click', function (event) {
    const navToggle = event.target.closest('[data-nav-toggle]');
    if (!navToggle) {
        return;
    }

    const panel = document.getElementById('site-nav-panel');
    if (!panel) {
        return;
    }

    const isOpen = panel.classList.toggle('is-open');
    navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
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
