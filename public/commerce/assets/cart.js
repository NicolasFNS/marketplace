const cartNotice = document.getElementById('cart-notice');
const cartItems = document.getElementById('cart-items');
const cartLayout = document.getElementById('cart-layout');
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
        cartLayout.classList.add('is-empty');
        cartItems.classList.add('is-empty');
        checkoutPanel.hidden = true;
        setCartNotice('');
        const emptyCard = document.createElement('div');
        emptyCard.className = 'cart-empty-card';
        const emptyMessage = document.createElement('p');
        emptyMessage.className = 'cart-empty-message';
        emptyMessage.textContent = 'Seu carrinho está vazio. Explore o catálogo para adicionar produtos.';
        const explore = document.createElement('a');
        explore.className = 'button button-primary cart-empty-button';
        explore.href = './index.php#catalogo';
        explore.textContent = 'Explorar produtos';
        emptyCard.append(emptyMessage, explore);
        cartItems.replaceChildren(emptyCard);
        return;
    }

    cartLayout.classList.remove('is-empty');
    cartItems.classList.remove('is-empty');
    setCartNotice('');
    checkoutPanel.hidden = false;
    checkoutTotal.textContent = StoreClient.currency(cart.subtotal);
    items.forEach(item => {
        const row = document.createElement('article');
        row.className = 'cart-item';
        const imageContainer = document.createElement('div');
        imageContainer.className = 'cart-item-image';
        if (item.image) {
            const image = document.createElement('img');
            image.src = item.image;
            image.alt = '';
            imageContainer.append(image);
        } else {
            const placeholder = document.createElement('span');
            placeholder.className = 'image-placeholder';
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.textContent = 'V.';
            imageContainer.append(placeholder);
        }
        const info = document.createElement('div');
        info.className = 'cart-item-info';
        const title = document.createElement('h2');
        title.textContent = item.name || '';
        const price = document.createElement('p');
        price.textContent = `${StoreClient.currency(item.price)} cada · ${item.stock} em estoque`;
        const lineTotal = document.createElement('strong');
        lineTotal.textContent = StoreClient.currency(item.line_total);
        info.append(title, price, lineTotal);
        const quantityLabel = document.createElement('label');
        quantityLabel.className = 'quantity-control';
        quantityLabel.append(document.createTextNode('Quantidade'));
        const quantity = document.createElement('input');
        quantity.type = 'number';
        quantity.min = '1';
        quantity.max = String(item.stock);
        quantity.value = String(item.quantity);
        quantity.dataset.quantity = String(item.product_id);
        quantityLabel.append(quantity);
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'text-button';
        remove.dataset.remove = String(item.product_id);
        remove.textContent = 'Remover';
        row.append(imageContainer, info, quantityLabel, remove);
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
            cartLayout.classList.add('is-empty');
            cartItems.classList.add('is-empty');
            checkoutPanel.hidden = true;
            setCartNotice('Entre na sua conta de comprador para ver o carrinho.', 'error');
            const loginCard = document.createElement('div');
            loginCard.className = 'cart-empty-card';
            const loginMessage = document.createElement('p');
            loginMessage.className = 'cart-empty-message';
            loginMessage.textContent = 'Entre na sua conta de comprador para ver o carrinho.';
            const login = document.createElement('a');
            login.className = 'button button-primary';
            login.href = '../../login.php?next='
                + encodeURIComponent(window.location.pathname + window.location.search);
            login.textContent = 'Entrar';
            loginCard.append(loginMessage, login);
            cartItems.replaceChildren(loginCard);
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
