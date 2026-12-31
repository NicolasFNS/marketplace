const cartNotice = document.getElementById('cart-notice');
const cartItems = document.getElementById('cart-items');
const checkoutPanel = document.getElementById('checkout-panel');
const checkoutTotal = document.getElementById('checkout-total');
let csrfToken;

function setCartNotice(message, type = '') {
    cartNotice.textContent = message;
    cartNotice.className = `notice${type ? ` ${type}` : ''}`;
    cartNotice.hidden = !message;
}

function renderCart(cart) {
    cartItems.replaceChildren();
    const items = cart.items || [];
    if (!items.length) {
        checkoutPanel.hidden = true;
        setCartNotice('Seu carrinho está vazio. Explore o catálogo para adicionar produtos.', 'empty');
        cartItems.innerHTML = '<a class="button button-primary" href="./index.php#catalogo">Explorar produtos</a>';
        return;
    }

    setCartNotice('');
    checkoutPanel.hidden = false;
    checkoutTotal.textContent = StoreClient.currency(cart.subtotal);
    items.forEach(item => {
        const row = document.createElement('article');
        row.className = 'cart-item';
        row.innerHTML = `
            <div class="cart-item-image">
                ${item.image ? `<img src="${StoreClient.escape(item.image)}" alt="">` : '<span class="image-placeholder" aria-hidden="true">V.</span>'}
            </div>
            <div class="cart-item-info">
                <h2>${StoreClient.escape(item.name)}</h2>
                <p>${StoreClient.currency(item.price)} cada · ${item.stock} em estoque</p>
                <strong>${StoreClient.currency(item.line_total)}</strong>
            </div>
            <label class="quantity-control">Quantidade
                <input type="number" min="1" max="${item.stock}" value="${item.quantity}" data-quantity="${item.product_id}" aria-label="Quantidade de ${StoreClient.escape(item.name)}">
            </label>
            <button type="button" class="text-button" data-remove="${item.product_id}">Remover</button>`;
        cartItems.append(row);
    });
}

async function loadAddresses() {
    const data = await fetch('../../addresses/api/manage-addresses.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: new URLSearchParams({ action: 'list', csrf_token: csrfToken }),
    }).then(async response => {
        const body = await response.json().catch(() => ({}));
        if (!response.ok || !body.success) throw new Error(body.message || 'Não foi possível carregar os endereços.');
        return body;
    });
    const select = document.getElementById('checkout-address');
    select.replaceChildren(new Option('Selecione um endereço', ''));
    data.addresses.forEach(address => {
        const label = [address.logradouro, address.numero, address.cidade, address.estado].filter(Boolean).join(', ');
        select.add(new Option(`${address.principal ? 'Principal · ' : ''}${label}`, address.id));
    });
    if (!data.addresses.length) {
        select.replaceChildren(new Option('Cadastre um endereço para continuar', ''));
        setCartNotice('Cadastre um endereço antes de finalizar o pedido.', 'error');
    }
}

async function loadCart() {
    try {
        const tokenData = await fetch('../../api/csrf-token.php', { credentials: 'same-origin' }).then(response => response.json());
        csrfToken = tokenData.csrf_token;
        if (!csrfToken) throw new Error('Não foi possível iniciar a sessão segura.');
        const { cart } = await StoreClient.get('cart');
        renderCart(cart);
        if (cart.items.length) await loadAddresses();
        await StoreClient.refreshCartCount();
    } catch (error) {
        if (error.status === 401) {
            setCartNotice('Entre na sua conta de comprador para ver o carrinho.', 'error');
            cartItems.innerHTML = '<a class="button button-primary" href="../../login.php">Entrar</a>';
            return;
        }
        setCartNotice(error.message || 'Não foi possível carregar o carrinho.', 'error');
    }
}

cartItems.addEventListener('change', async event => {
    const input = event.target.closest('[data-quantity]');
    if (!input) return;
    const quantity = Number(input.value);
    if (!Number.isInteger(quantity) || quantity < 1) {
        setCartNotice('A quantidade precisa ser pelo menos 1.', 'error');
        await loadCart();
        return;
    }
    try {
        const { cart } = await StoreClient.post('cart_set', {
            product_id: input.dataset.quantity,
            quantity,
            csrf_token: csrfToken,
        });
        renderCart(cart);
    } catch (error) {
        setCartNotice(error.message, 'error');
        await loadCart();
    }
});

cartItems.addEventListener('click', async event => {
    const button = event.target.closest('[data-remove]');
    if (!button) return;
    try {
        const { cart } = await StoreClient.post('cart_remove', {
            product_id: button.dataset.remove,
            csrf_token: csrfToken,
        });
        renderCart(cart);
        await StoreClient.refreshCartCount();
    } catch (error) {
        setCartNotice(error.message, 'error');
    }
});

document.getElementById('checkout-form').addEventListener('submit', async event => {
    event.preventDefault();
    const button = document.getElementById('checkout-submit');
    button.disabled = true;
    try {
        const formData = new FormData(event.currentTarget);
        const result = await StoreClient.post('checkout', {
            address_id: formData.get('address_id'),
            delivery_method: formData.get('delivery_method'),
            payment_method: formData.get('payment_method'),
            csrf_token: csrfToken,
        });
        const successMessage = `${result.message} Número do pedido: ${result.order_id}.`;
        await loadCart();
        setCartNotice(successMessage, 'success');
    } catch (error) {
        setCartNotice(error.message || 'Não foi possível registrar o pedido.', 'error');
    } finally {
        button.disabled = false;
    }
});

loadCart();
