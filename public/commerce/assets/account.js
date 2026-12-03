const accountNotice = document.getElementById('account-notice');
const profileForm = document.getElementById('profile-form');
let accountCsrfToken;

function accountMessage(message, type = '') {
    accountNotice.textContent = message;
    accountNotice.className = `notice${type ? ` ${type}` : ''}`;
    accountNotice.hidden = !message;
}

function formatOrderStatus(status) {
    return ({
        pendente: 'Pendente',
        confirmado: 'Confirmado',
        enviado: 'Enviado',
        cancelado: 'Cancelado',
    })[status] || status;
}

async function loadAccount() {
    try {
        const [profileData, csrfData] = await Promise.all([
            StoreClient.get('profile'),
            fetch('../../api/csrf-token.php', { credentials: 'same-origin' }).then(response => response.json()),
        ]);
        accountCsrfToken = csrfData.csrf_token;
        document.getElementById('profile-name').value = profileData.profile.name;
        document.getElementById('profile-email').value = profileData.profile.email;

        try {
            const { orders } = await StoreClient.get('orders');
            renderOrders(orders);
        } catch (error) {
            const ordersList = document.getElementById('orders-list');
            ordersList.textContent = error.status === 403
                ? 'O histórico de pedidos está disponível para contas de comprador.'
                : error.message;
        }
    } catch (error) {
        accountMessage(error.message || 'Não foi possível carregar sua conta.', 'error');
    }
}

function renderOrders(orders) {
    const container = document.getElementById('orders-list');
    if (!orders.length) {
        container.textContent = 'Você ainda não tem pedidos.';
        return;
    }
    container.innerHTML = orders.map(order => `
        <article class="order-card">
            <div class="order-card-heading">
                <div><p class="eyebrow">PEDIDO #${order.id}</p><h3>${formatOrderStatus(order.status)}</h3></div>
                <strong>${StoreClient.currency(order.total)}</strong>
            </div>
            <p>${new Date(order.created_at).toLocaleDateString('pt-BR')} · Pagamento ${StoreClient.escape(order.payment_status || 'pendente')}</p>
            <ul>${order.items.map(item => `<li>${item.quantity} × ${StoreClient.escape(item.name)}</li>`).join('')}</ul>
            <p class="order-note">Pagamento pendente neste protótipo. Nenhuma cobrança foi processada.</p>
        </article>`).join('');
}

profileForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = profileForm.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const data = await StoreClient.post('profile_update', {
            name: profileForm.elements.name.value.trim(),
            email: profileForm.elements.email.value.trim(),
            csrf_token: accountCsrfToken,
        });
        accountMessage(data.message, 'success');
    } catch (error) {
        accountMessage(error.message, 'error');
    } finally {
        button.disabled = false;
    }
});

loadAccount();
