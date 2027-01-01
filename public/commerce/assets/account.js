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
    const fragment = document.createDocumentFragment();
    orders.forEach(order => {
        const card = document.createElement('article');
        card.className = 'order-card';
        const heading = document.createElement('div');
        heading.className = 'order-card-heading';
        const headingInfo = document.createElement('div');
        const orderNumber = document.createElement('p');
        orderNumber.className = 'eyebrow';
        orderNumber.textContent = `PEDIDO #${order.id}`;
        const status = document.createElement('h3');
        status.textContent = formatOrderStatus(order.status);
        headingInfo.append(orderNumber, status);
        const total = document.createElement('strong');
        total.textContent = StoreClient.currency(order.total);
        heading.append(headingInfo, total);

        const details = document.createElement('p');
        details.textContent = `${new Date(order.created_at).toLocaleDateString('pt-BR')} · Pagamento ${order.payment_status || 'pendente'}`;
        const items = document.createElement('ul');
        (order.items || []).forEach(item => {
            const li = document.createElement('li');
            li.textContent = `${item.quantity} × ${item.name}`;
            items.append(li);
        });
        const note = document.createElement('p');
        note.className = 'order-note';
        note.textContent = 'Pagamento pendente neste protótipo. Nenhuma cobrança foi processada.';
        card.append(heading, details, items, note);
        fragment.append(card);
    });
    container.replaceChildren(fragment);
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
