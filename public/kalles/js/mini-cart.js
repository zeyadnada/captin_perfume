/**
 * AJAX helpers for the Kalles cart offcanvas.
 *
 * - Add from PDP (form[data-add-to-cart]): open sidebar with updated HTML, no flash
 * - Remove in sidebar (form[data-mini-cart-remove]): keep sidebar open, show spinner
 *
 * Full cart page forms are left alone (normal redirect + flash).
 */
(function () {
    var offcanvasEl = document.getElementById('shoppingCartOffcanvas');
    var panelEl = document.getElementById('mini-cart-panel');
    var loadingEl = document.querySelector('[data-mini-cart-loading]');

    // Layout must include the offcanvas shell; otherwise nothing to wire.
    if (!offcanvasEl || !panelEl) {
        return;
    }

    // Laravel CSRF token from <meta name="csrf-token"> in the storefront layout.
    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    // Spinner overlay while add/remove requests are in flight.
    function setLoading(isLoading) {
        if (!loadingEl) {
            return;
        }

        if (isLoading) {
            loadingEl.removeAttribute('hidden');
            offcanvasEl.classList.add('is-loading');
        } else {
            loadingEl.setAttribute('hidden', 'hidden');
            offcanvasEl.classList.remove('is-loading');
        }
    }

    // Sync header (.tcount) and mobile footer (.tag) badges with server count.
    function updateBadges(count) {
        var value = String(count);
        document.querySelectorAll('[data-bs-toggle="offcanvas"][href="#shoppingCartOffcanvas"] .tcount').forEach(function (badge) {
            badge.textContent = value;
        });
        document.querySelectorAll('a[href="#shoppingCartOffcanvas"] .tag, a[aria-controls="shoppingCartOffcanvas"] .tag').forEach(function (badge) {
            badge.textContent = value;
        });
    }

    // Replace mini-cart body/footer with HTML returned by CartController.
    function replacePanel(html) {
        panelEl.innerHTML = html;
    }

    function openOffcanvas() {
        if (typeof bootstrap === 'undefined' || !bootstrap.Offcanvas) {
            return;
        }

        bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
    }

    // Show 422 validation messages under the PDP add-to-cart form (no flash banner).
    function showAddToCartErrors(form, errors) {
        form.querySelectorAll('[data-cart-ajax-error]').forEach(function (node) {
            node.remove();
        });

        Object.keys(errors || {}).forEach(function (field) {
            (errors[field] || []).forEach(function (message) {
                var error = document.createElement('p');
                error.className = 'text-danger mt-2 mb-0 w-100';
                error.setAttribute('data-cart-ajax-error', field);
                error.textContent = message;
                form.insertAdjacentElement('afterend', error);
            });
        });
    }

    function clearAddToCartErrors(form) {
        var parent = form.parentElement;
        if (!parent) {
            return;
        }

        parent.querySelectorAll('[data-cart-ajax-error]').forEach(function (node) {
            node.remove();
        });
    }

    async function requestJson(url, options) {
        var response = await fetch(url, options);
        var data = null;

        try {
            data = await response.json();
        } catch (error) {
            data = null;
        }

        return { response: response, data: data };
    }

    // Sidebar delete: POST + _method=DELETE, expect JSON panel HTML back.
    async function handleMiniCartRemove(event) {
        var form = event.target.closest('form[data-mini-cart-remove]');
        if (!form || !panelEl.contains(form)) {
            return;
        }

        event.preventDefault();
        setLoading(true);

        try {
            var result = await requestJson(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: new FormData(form),
            });

            if (!result.response.ok || !result.data || !result.data.ok) {
                return;
            }

            replacePanel(result.data.html);
            updateBadges(result.data.count);
        } finally {
            setLoading(false);
        }
    }

    // PDP add: open sidebar early, then refresh it with the server response.
    async function handleAddToCart(event) {
        var form = event.target.closest('form[data-add-to-cart]');
        if (!form) {
            return;
        }

        event.preventDefault();
        clearAddToCartErrors(form);
        setLoading(true);
        openOffcanvas();

        try {
            var result = await requestJson(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: new FormData(form),
            });

            if (result.response.status === 422 && result.data && result.data.errors) {
                showAddToCartErrors(form, result.data.errors);
                return;
            }

            if (!result.response.ok || !result.data || !result.data.ok) {
                return;
            }

            replacePanel(result.data.html);
            updateBadges(result.data.count);
            openOffcanvas();
        } finally {
            setLoading(false);
        }
    }

    // Single delegated submit listener for both AJAX cart forms.
    document.addEventListener('submit', function (event) {
        if (event.target.matches('form[data-mini-cart-remove]')) {
            handleMiniCartRemove(event);
            return;
        }

        if (event.target.matches('form[data-add-to-cart]')) {
            handleAddToCart(event);
        }
    });
})();
