let csrfToken = '';
const addressContext = new URLSearchParams(window.location.search).get('context') === 'admin' ? 'admin' : 'commerce';
const addressControllerPath = './api';

document.addEventListener('DOMContentLoaded', () => {
    configureAddressPage();
    loadCsrfToken();
});

function configureAddressPage() {
    const isSeller = addressContext === 'admin';
    const backLink = document.getElementById('address-back-link');
    const requiredFields = ['logradouro', 'numero', 'bairro', 'cidade', 'estado', 'cep'];

    backLink.href = addressContext === 'admin' ? '../admin/pages/index.php' : '../commerce/pages/index.php';
    requiredFields.forEach(fieldName => {
        const isRequired = !isSeller || ['cidade', 'estado'].includes(fieldName);
        const input = document.querySelector(`input[name="${fieldName}"]`);
        const indicator = input.closest('.form-group').querySelector('.required');

        input.required = isRequired;
        indicator.hidden = !isRequired;
    });
}

function loadCsrfToken() {
    fetch('../api/csrf-token.php', {
        method: 'GET',
        credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
        if (data.csrf_token) {
            csrfToken = data.csrf_token;
            document.getElementById('csrf_token').value = csrfToken;
            loadAddresses();
        } else {
            showAlert('Erro ao carregar token de segurança.', 'error');
        }
    })
    .catch(err => {
        console.error('Erro ao carregar CSRF:', err);
        showAlert('Erro ao carregar token de segurança.', 'error');
    });
}

function loadAddresses() {
    const formData = new FormData();
    formData.append('action', 'list');
    formData.append('csrf_token', csrfToken);

    fetch(`${addressControllerPath}/ManageAddresses.php`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && Array.isArray(data.addresses)) {
            renderAddresses(data.addresses);
        } else {
            showAlert('Erro ao carregar endereços.', 'error');
        }
    })
    .catch(err => {
        console.error('Erro:', err);
        showAlert('Erro ao carregar endereços.', 'error');
    });
}

function renderAddresses(addresses) {
    const container = document.getElementById('address-list');
    if (addresses.length === 0) {
        container.innerHTML = '<p style="color: #999; text-align: center;">Nenhum endereço cadastrado. Clique em "Adicionar Endereço" para começar.</p>';
        return;
    }

    container.innerHTML = addresses.map(addr => `
        <div class="address-card ${addr.principal ? 'main' : ''}">
            <div class="address-header">
                <div class="address-title">
                    ${formatAddressTitle(addr)}
                    ${addr.principal ? '<span class="badge">Principal</span>' : ''}
                </div>
            </div>
            <div class="address-content">
                ${formatAddressContent(addr)}
            </div>
            <div class="address-actions">
                ${!addr.principal ? `<button class="btn btn-main" onclick="setMainAddress(${addr.id})">Marcar como Principal</button>` : ''}
                <button class="btn btn-edit" onclick="openModal('edit', ${addr.id}, ${escapeHtml(JSON.stringify(addr))})">Editar</button>
                <button class="btn btn-delete" onclick="deleteAddress(${addr.id})">Deletar</button>
            </div>
        </div>
    `).join('');
}

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatAddressTitle(addr) {
    const parts = [];
    if (addr.logradouro) parts.push(addr.logradouro);
    if (addr.numero) parts.push(addr.numero);
    if (addr.cidade) parts.push(addr.cidade);
    return escapeHtml(parts.join(', ') || `Endereço ${addr.id}`);
}

function formatAddressContent(addr) {
    const parts = [];
    if (addr.logradouro) parts.push(`<strong>Rua:</strong> ${escapeHtml(addr.logradouro)}`);
    if (addr.numero) parts.push(`<strong>Nº:</strong> ${escapeHtml(addr.numero)}`);
    if (addr.bairro) parts.push(`<strong>Bairro:</strong> ${escapeHtml(addr.bairro)}`);
    if (addr.complemento) parts.push(`<strong>Complemento:</strong> ${escapeHtml(addr.complemento)}`);
    if (addr.cidade) parts.push(`<strong>Cidade:</strong> ${escapeHtml(addr.cidade)}`);
    if (addr.estado) parts.push(`<strong>Estado:</strong> ${escapeHtml(addr.estado)}`);
    if (addr.cep) parts.push(`<strong>CEP:</strong> ${escapeHtml(addr.cep)}`);
    return parts.join('<br>') || 'Sem informações';
}

function openModal(mode, addressId = null, addressData = null) {
    const modal = document.getElementById('modal');
    const form = document.getElementById('address-form');
    const title = document.getElementById('modal-title');

    form.reset();
    document.getElementById('address_id').value = '';
    document.querySelector('input[name="action"]').value = mode === 'new' ? 'create' : 'update';

    if (mode === 'new') {
        title.textContent = 'Novo Endereço';
    } else if (mode === 'edit' && addressData) {
        title.textContent = 'Editar Endereço';
        document.getElementById('address_id').value = addressId;
        document.querySelector('input[name="logradouro"]').value = addressData.logradouro || '';
        document.querySelector('input[name="numero"]').value = addressData.numero || '';
        document.querySelector('input[name="bairro"]').value = addressData.bairro || '';
        document.querySelector('input[name="complemento"]').value = addressData.complemento || '';
        document.querySelector('input[name="cidade"]').value = addressData.cidade || '';
        document.querySelector('input[name="estado"]').value = addressData.estado || '';
        document.querySelector('input[name="cep"]').value = addressData.cep || '';
    }

    modal.classList.add('active');
}

function closeModal() {
    document.getElementById('modal').classList.remove('active');
}

function setMainAddress(addressId) {
    const formData = new FormData();
    formData.append('action', 'set_main');
    formData.append('address_id', addressId);
    formData.append('csrf_token', csrfToken);

    fetch(`${addressControllerPath}/ManageAddresses.php`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAlert('Endereço marcado como principal.', 'success');
            loadAddresses();
        } else {
            showAlert(data.message || 'Erro ao atualizar endereço.', 'error');
        }
    })
    .catch(err => showAlert('Erro ao processar.', 'error'));
}

function deleteAddress(addressId) {
    if (!confirm('Tem certeza que deseja deletar este endereço?')) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('address_id', addressId);
    formData.append('csrf_token', csrfToken);

    fetch(`${addressControllerPath}/ManageAddresses.php`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAlert('Endereço deletado com sucesso.', 'success');
            loadAddresses();
        } else {
            showAlert(data.message || 'Erro ao deletar.', 'error');
        }
    })
    .catch(err => showAlert('Erro ao processar.', 'error'));
}

document.getElementById('address-form').addEventListener('submit', (e) => {
    e.preventDefault();

    const formData = new FormData(document.getElementById('address-form'));
    const addressId = document.getElementById('address_id').value;
    const action = addressId ? 'update' : 'create';

    formData.set('action', action);
    if (addressId) {
        formData.set('address_id', addressId);
    }
    formData.set('csrf_token', csrfToken);

    fetch(`${addressControllerPath}/ManageAddresses.php`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            closeModal();
            loadAddresses();
        } else {
            showAlert(data.message || 'Erro ao salvar.', 'error');
        }
    })
    .catch(err => showAlert('Erro ao processar.', 'error'));
});

function showAlert(message, type) {
    const alert = document.getElementById('alert');
    alert.textContent = message;
    alert.className = `alert ${type} active`;
    setTimeout(() => alert.classList.remove('active'), 5000);
}

//fechar modal ao clicar fora
document.getElementById('modal').addEventListener('click', (e) => {
    if (e.target.id === 'modal') closeModal();
});
