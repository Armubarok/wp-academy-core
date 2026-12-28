(function () {
    'use strict';

    function setNotice(el, message, isError) {
        if (!el) return;
        el.textContent = message;
        el.className = 'wpa-alert ' + (isError ? 'wpa-alert-error' : 'wpa-alert-success');
        el.hidden = false;
    }

    function initAccordions() {
        document.querySelectorAll('.wpa-acc-trigger').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var expanded = btn.getAttribute('aria-expanded') === 'true';
                var panelId = btn.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;
                btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                if (panel) {
                    panel.hidden = expanded;
                }
            });
        });
    }

    function initDashboardTabs() {
        var tablists = document.querySelectorAll('[data-wpa-tabs]');
        tablists.forEach(function (wrap) {
            var tabs = wrap.querySelectorAll('[role="tab"]');
            var panels = wrap.querySelectorAll('[role="tabpanel"]');

            function activateTab(tab) {
                var target = tab.getAttribute('aria-controls');
                tabs.forEach(function (item) {
                    var active = item === tab;
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                    item.setAttribute('tabindex', active ? '0' : '-1');
                    item.classList.toggle('is-active', active);
                });
                panels.forEach(function (panel) {
                    panel.hidden = panel.id !== target;
                });
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    activateTab(tab);
                });
                tab.addEventListener('keydown', function (event) {
                    var index = Array.prototype.indexOf.call(tabs, tab);
                    var nextIndex = index;
                    if (event.key === 'ArrowRight') {
                        nextIndex = (index + 1) % tabs.length;
                    } else if (event.key === 'ArrowLeft') {
                        nextIndex = (index - 1 + tabs.length) % tabs.length;
                    } else if (event.key === 'Home') {
                        nextIndex = 0;
                    } else if (event.key === 'End') {
                        nextIndex = tabs.length - 1;
                    } else {
                        return;
                    }
                    event.preventDefault();
                    tabs[nextIndex].focus();
                    activateTab(tabs[nextIndex]);
                });
            });
        });
    }

    function initMobileNavigation() {
        var dialog = document.getElementById('wpa-mobile-navigation');
        var trigger = document.querySelector('[aria-controls="wpa-mobile-navigation"]');
        var closeButton = dialog ? dialog.querySelector('.wpa-mobile-menu-close') : null;
        if (!dialog || !trigger || !closeButton || typeof dialog.showModal !== 'function') return;

        trigger.addEventListener('click', function () {
            dialog.showModal();
            trigger.setAttribute('aria-expanded', 'true');
        });
        closeButton.addEventListener('click', function () {
            dialog.close();
        });
        dialog.addEventListener('close', function () {
            trigger.setAttribute('aria-expanded', 'false');
            trigger.focus();
        });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }

    function initFreeEnroll() {
        document.querySelectorAll('[data-wpa-enroll-free]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (typeof wpaFrontend === 'undefined') return;
                if (!wpaFrontend.is_logged_in) {
                    window.location.href = wpaFrontend.login_url;
                    return;
                }
                var courseId = parseInt(btn.getAttribute('data-course-id') || '0', 10);
                var notice = document.getElementById('wpa-checkout-notice') || document.getElementById('wpa-course-notice');
                btn.disabled = true;
                var prev = btn.textContent;
                btn.textContent = 'Enrolling...';

                fetch(wpaFrontend.rest_url + 'checkout/free', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': wpaFrontend.nonce
                    },
                    body: JSON.stringify({ course_id: courseId })
                })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                    .then(function (res) {
                        if (res.ok && res.data && res.data.redirect_url) {
                            window.location.href = res.data.redirect_url;
                        } else {
                            setNotice(notice, (res.data && res.data.message) ? res.data.message : 'Enrollment failed.', true);
                            btn.disabled = false;
                            btn.textContent = prev;
                        }
                    })
                    .catch(function () {
                        setNotice(notice, 'Network error while enrolling. Please try again.', true);
                        btn.disabled = false;
                        btn.textContent = prev;
                    });
            });
        });
    }

    function initPaidCheckout() {
        var form = document.getElementById('wpa-checkout-form');
        if (!form || typeof wpaFrontend === 'undefined') return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var notice = document.getElementById('wpa-checkout-notice');
            var btn = form.querySelector('button[type="submit"]');
            var providerInput = form.querySelector('input[name="provider"]:checked');
            var productType = form.getAttribute('data-product-type') || 'course';
            var productId = parseInt(form.getAttribute('data-product-id') || '0', 10);

            if (!providerInput) {
                setNotice(notice, 'Select a payment method to continue.', true);
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Redirecting to payment...';
            }

            fetch(wpaFrontend.rest_url + 'checkout', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': wpaFrontend.nonce
                },
                body: JSON.stringify({
                    product_type: productType,
                    product_id: productId,
                    provider: providerInput.value
                })
            })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                .then(function (res) {
                    if (res.ok && res.data && res.data.checkout_url) {
                        window.location.href = res.data.checkout_url;
                    } else {
                        setNotice(notice, (res.data && res.data.message) ? res.data.message : 'Unable to start payment session.', true);
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = 'Proceed to Payment';
                        }
                    }
                })
                .catch(function () {
                    setNotice(notice, 'Network error while connecting to payment gateway.', true);
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Proceed to Payment';
                    }
                });
        });
    }

    function initThankYouPolling() {
        var box = document.getElementById('wpa-order-status-poll');
        if (!box || typeof wpaFrontend === 'undefined' || !wpaFrontend.is_logged_in) return;

        var productType = box.getAttribute('data-product-type') || 'course';
        var productId = box.getAttribute('data-product-id') || '0';
        var reference = box.getAttribute('data-reference') || '';
        var attempts = 0;
        var maxAttempts = 10;

        function checkStatus() {
            attempts++;
            var params = new URLSearchParams({
                product_type: productType,
                product_id: productId
            });
            if (reference) {
                params.append('reference', reference);
            }
            fetch(wpaFrontend.rest_url + 'checkout/status?' + params.toString(), {
                credentials: 'same-origin',
                headers: { 'X-WP-Nonce': wpaFrontend.nonce }
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.access_active) {
                        window.location.reload();
                    } else if (attempts < maxAttempts) {
                        window.setTimeout(checkStatus, 3000);
                    } else {
                        var statusText = document.getElementById('wpa-poll-status-text');
                        if (statusText) {
                            statusText.textContent = 'Still waiting for payment confirmation. Refresh this page in a moment or check your Student Dashboard.';
                        }
                    }
                })
                .catch(function () {
                    if (attempts < maxAttempts) {
                        window.setTimeout(checkStatus, 4000);
                    }
                });
        }

        var refreshBtn = document.getElementById('wpa-refresh-order-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                window.location.reload();
            });
        }

        window.setTimeout(checkStatus, 2500);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initAccordions();
        initDashboardTabs();
        initMobileNavigation();
        initFreeEnroll();
        initPaidCheckout();
        initThankYouPolling();
    });
})();
