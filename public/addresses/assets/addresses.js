let csrfToken = '';
let previousFocus = null;
const addressRecords = new Map();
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
            document.getElementById('address-list').setAttribute('aria-busy', 'false');
            showAlert('Erro ao carregar token de segurança.', 'error');
        }
    })
    .catch(err => {
        console.error('Erro ao carregar CSRF:', err);
        document.getElementById('address-list').setAttribute('aria-busy', 'false');
        showAlert('Erro ao carregar token de segurança.', 'error');
    });
}

function loadAddresses() {
    const formData = new FormData();
    formData.append('action', 'list');
    formData.append('csrf_token', csrfToken);

    fetch(`${addressControllerPath}/manage-addresses.php`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && Array.isArray(data.addresses)) {
            renderAddresses(data.addresses);
        } else {
            document.getElementById('address-list').setAttribute('aria-busy', 'false');
            showAlert('Erro ao carregar endereços.', 'error');
        }
    })
    .catch(err => {
        console.error('Erro:', err);
        document.getElementById('address-list').setAttribute('aria-busy', 'false');
        showAlert('Erro ao carregar endereços.', 'error');
    });
}

function renderAddresses(addresses) {
    const container = document.getElementById('address-list');
    container.setAttribute('aria-busy', 'false');
    addressRecords.clear();
    if (addresses.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'empty-state';
        empty.textContent = 'Nenhum endereço cadastrado. Clique em "Adicionar Endereço" para começar.';
        container.replaceChildren(empty);
        return;
    }

    addresses.forEach(address => addressRecords.set(String(address.id), address));
    const fragment = document.createDocumentFragment();
    addresses.forEach(addr => {
        const card = document.createElement('div');
        card.className = `address-card ${addr.principal ? 'main' : ''}`.trim();
        const header = document.createElement('div');
        header.className = 'address-header';
        const title = document.createElement('div');
        title.className = 'address-title';
        title.textContent = formatAddressTitleText(addr);
        if (addr.principal) {
            const badge = document.createElement('span');
            badge.className = 'badge';
            badge.textContent = 'Principal';
            title.append(' ', badge);
        }
        header.append(title);

        const content = document.createElement('div');
        content.className = 'address-content';
        appendAddressFields(content, addr);

        const actions = document.createElement('div');
        actions.className = 'address-actions';
        if (!addr.principal) {
            const mainButton = document.createElement('button');
            mainButton.className = 'btn btn-main';
            mainButton.type = 'button';
            mainButton.dataset.action = 'main';
            mainButton.dataset.addressId = String(addr.id);
            mainButton.textContent = 'Marcar como Principal';
            actions.append(mainButton);
        }
        const editButton = document.createElement('button');
        editButton.className = 'btn btn-edit';
        editButton.type = 'button';
        editButton.dataset.action = 'edit';
        editButton.dataset.addressId = String(addr.id);
        editButton.textContent = 'Editar';
        const deleteButton = document.createElement('button');
        deleteButton.className = 'btn btn-delete';
        deleteButton.type = 'button';
        deleteButton.dataset.action = 'delete';
        deleteButton.dataset.addressId = String(addr.id);
        deleteButton.textContent = 'Remover';
        actions.append(editButton, deleteButton);
        card.append(header, content, actions);
        fragment.append(card);
    });
    container.replaceChildren(fragment);
}

function formatAddressTitleText(addr) {
    const parts = [];
    if (addr.logradouro) parts.push(addr.logradouro);
    if (addr.numero) parts.push(addr.numero);
    if (addr.cidade) parts.push(addr.cidade);
    return parts.join(', ') || `Endereço ${addr.id}`;
}

function appendAddressFields(container, addr) {
    const fields = [
        ['Rua:', addr.logradouro],
        ['Nº:', addr.numero],
        ['Bairro:', addr.bairro],
        ['Complemento:', addr.complemento],
        ['Cidade:', addr.cidade],
        ['Estado:', addr.estado],
        ['CEP:', addr.cep],
    ].filter(([, value]) => value);
    if (!fields.length) {
        container.textContent = 'Sem informações';
        return;
    }
    fields.forEach(([label, value], index) => {
        if (index > 0) container.append(document.createElement('br'));
        const strong = document.createElement('strong');
        strong.textContent = label;
        container.append(strong, document.createTextNode(` ${value}`));
    });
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

    previousFocus = document.activeElement;
    modal.classList.add('active');
    modal.setAttribute('aria-hidden', 'false');
    document.getElementById('address-logradouro').focus();
}

function closeModal() {
    const modal = document.getElementById('modal');
    modal.classList.remove('active');
    modal.setAttribute('aria-hidden', 'true');
    if (previousFocus instanceof HTMLElement) previousFocus.focus();
}

document.getElementById('address-list').addEventListener('click', event => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;

    const addressId = button.dataset.addressId;
    if (button.dataset.action === 'main') setMainAddress(addressId);
    if (button.dataset.action === 'delete') deleteAddress(addressId);
    if (button.dataset.action === 'edit') {
        const address = addressRecords.get(addressId);
        if (address) openModal('edit', addressId, address);
    }
});

document.getElementById('address-add-button').addEventListener('click', () => openModal('new'));
document.getElementById('modal-close-button').addEventListener('click', closeModal);
document.getElementById('modal-cancel-button').addEventListener('click', closeModal);

function setMainAddress(addressId) {
    const formData = new FormData();
    formData.append('action', 'set_main');
    formData.append('address_id', addressId);
    formData.append('csrf_token', csrfToken);

    fetch(`${addressControllerPath}/manage-addresses.php`, {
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

    fetch(`${addressControllerPath}/manage-addresses.php`, {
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

    fetch(`${addressControllerPath}/manage-addresses.php`, {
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

document.addEventListener('keydown', event => {
    const modal = document.getElementById('modal');
    if (!modal.classList.contains('active')) return;

    if (event.key === 'Escape') {
        closeModal();
        return;
    }

    if (event.key !== 'Tab') return;
    const focusable = [...modal.querySelectorAll('button:not(:disabled), input:not(:disabled):not([type="hidden"])')];
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});
