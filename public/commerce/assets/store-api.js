(() => {
    let csrfTokenPromise;

    async function request(url, options = {}) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', ...(options.headers || {}) },
            ...options,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.success === false) {
            const error = new Error(data.message || `A solicitação falhou (${response.status}).`);
            error.status = response.status;
            throw error;
        }
        return data;
    }

    async function csrfToken() {
        if (!csrfTokenPromise) {
            csrfTokenPromise = request('../../api/csrf-token.php')
                .then(data => data.csrf_token)
                .catch(error => {
                    csrfTokenPromise = null;
                    throw error;
                });
        }
        return csrfTokenPromise;
    }

    async function post(action, values = {}) {
        const token = await csrfToken();
        const body = new URLSearchParams({ action, csrf_token: token });
        Object.entries(values).forEach(([key, value]) => body.set(key, String(value)));
        return request('../api/store.php', { method: 'POST', body });
    }

    window.StoreClient = {
        get(action, values = {}) {
            const query = new URLSearchParams({ action, ...values });
            return request(`../api/store.php?${query}`);
        },
        post,
        currency(value) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(value) || 0);
        },
        escape(value) {
            return String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
            })[character]);
        },
        async refreshCartCount() {
            const badge = document.getElementById('cart-count');
            if (!badge) return;
            try {
                const { cart } = await this.get('cart');
                const count = cart.items.reduce((sum, item) => sum + item.quantity, 0);
                badge.textContent = String(count);
                badge.hidden = count === 0;
            } catch (error) {
                badge.hidden = true;
            }
        },
    };
})();
