const productList = document.getElementById('product-list');
const productModal = document.getElementById('product-modal');
const productForm = document.getElementById('product-form');
const alertBox = document.getElementById('alert');
const csrfToken = productForm.elements.csrf_token.value;

const productApi = {
    list: '../model/listar-produto.php',
    categories: '../../commerce/api/store.php?action=categories',
    create: '../controller/salvar-produto.php',
    update: '../controller/atualizar-produto.php',
    remove: '../controller/excluir-produto.php'
};

async function loadCategories() {
    const select = document.getElementById('category_id');
    const data = await request(productApi.categories);
    select.replaceChildren(new Option('Selecione uma categoria', ''));
    data.categories.forEach(category => {
        select.add(new Option(category.name, category.id));
    });
    if (data.categories.length === 0) {
        select.replaceChildren(new Option('Nenhuma categoria disponível', ''));
        throw new Error('As categorias ainda não foram configuradas no banco.');
    }
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function showAlert(message, type) {
    alertBox.textContent = message;
    alertBox.className = `alert ${type} active`;
    setTimeout(() => alertBox.classList.remove('active'), 5000);
}

async function request(url, options = {}) {
    const response = await fetch(url, { credentials: 'same-origin', ...options });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.success) {
        throw new Error(data.message || 'Não foi possível concluir a operação.');
    }
    return data;
}

async function loadProducts() {
    productList.innerHTML = '<div class="loading">Carregando produtos...</div>';
    try {
        const data = await request(productApi.list);
        renderProducts(data.products || []);
    } catch (error) {
        productList.innerHTML = '<p class="empty-state">Não foi possível carregar os produtos.</p>';
        showAlert(error.message, 'error');
    }
}

function renderProducts(products) {
    if (products.length === 0) {
        productList.innerHTML = '<p class="empty-state">Nenhum produto cadastrado.</p>';
        return;
    }

    productList.innerHTML = products.map(product => `
        <article class="product-card">
            <div class="product-image">
                ${product.imagem ? `<img src="${escapeHtml(product.imagem)}" alt="${escapeHtml(product.nome)}">` : '<span>Sem imagem</span>'}
            </div>
            <div class="product-content">
                <div class="product-heading">
                    <h2>${escapeHtml(product.nome)}</h2>
                    <span class="status-badge status-${escapeHtml(product.status)}">${escapeHtml(product.status)}</span>
                </div>
                <p class="product-description">${escapeHtml(product.descricao)}</p>
                <div class="product-meta">
                    <strong>R$ ${Number(product.preco).toFixed(2)}</strong>
                    <span>Estoque: ${escapeHtml(product.estoque)}</span>
                </div>
                <div class="product-actions">
                    <button class="btn btn-edit" type="button" data-action="edit" data-id="${product.id}">Editar</button>
                    <button class="btn btn-delete" type="button" data-action="delete" data-id="${product.id}">Excluir</button>
                </div>
            </div>
        </article>
    `).join('');
}

function openModal(product = null) {
    productForm.reset();
    document.getElementById('produto_id').value = product?.id || '';
    document.getElementById('modal-title').textContent = product ? 'Editar Produto' : 'Novo Produto';
    document.getElementById('submit-product').textContent = product ? 'Salvar Alterações' : 'Salvar Produto';
    document.getElementById('image-required').hidden = Boolean(product);
    document.getElementById('imagem').required = !product;
    document.getElementById('image-help').textContent = product ? 'Deixe vazio para manter a imagem atual.' : 'JPEG ou PNG, até 9 MB.';

    if (product) {
        document.getElementById('nome').value = product.nome || '';
        document.getElementById('preco').value = product.preco || '';
        document.getElementById('estoque').value = product.estoque ?? 0;
        document.getElementById('descricao').value = product.descricao || '';
        document.getElementById('status').value = product.status || 'ativo';
        document.getElementById('category_id').value = product.category_id || '';
    }

    productModal.classList.add('active');
    productModal.setAttribute('aria-hidden', 'false');
    document.getElementById('nome').focus();
}

function closeModal() {
    productModal.classList.remove('active');
    productModal.setAttribute('aria-hidden', 'true');
}

async function handleSubmit(event) {
    event.preventDefault();
    const submitButton = document.getElementById('submit-product');
    submitButton.disabled = true;

    const formData = new FormData(productForm);
    formData.set('csrf_token', csrfToken);
    const productId = formData.get('produto_id');
    const endpoint = productId ? productApi.update : productApi.create;

    try {
        const data = await request(endpoint, { method: 'POST', body: formData });
        closeModal();
        showAlert(data.message, 'success');
        await loadProducts();
    } catch (error) {
        showAlert(error.message, 'error');
    } finally {
        submitButton.disabled = false;
    }
}

async function deleteProduct(productId) {
    if (!window.confirm('Tem certeza que deseja excluir este produto?')) return;
    const formData = new FormData();
    formData.append('excluir', productId);
    formData.append('csrf_token', csrfToken);

    try {
        const data = await request(productApi.remove, { method: 'POST', body: formData });
        showAlert(data.message, 'success');
        await loadProducts();
    } catch (error) {
        showAlert(error.message, 'error');
    }
}

const categoriesReady = loadCategories();
categoriesReady.catch(error => showAlert(error.message, 'error'));

productList.addEventListener('click', async event => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const productId = Number(button.dataset.id);

    if (button.dataset.action === 'delete') {
        await deleteProduct(productId);
        return;
    }

    try {
        await categoriesReady;
        const data = await request(`${productApi.list}?id=${productId}`);
        openModal(data.product);
    } catch (error) {
        showAlert(error.message, 'error');
    }
});

document.getElementById('add-product').addEventListener('click', async () => {
    try {
        await categoriesReady;
        openModal();
    } catch (error) {
        showAlert(error.message, 'error');
    }
});
document.getElementById('close-modal').addEventListener('click', closeModal);
document.getElementById('cancel-modal').addEventListener('click', closeModal);
productForm.addEventListener('submit', handleSubmit);
productModal.addEventListener('click', event => {
    if (event.target === productModal) closeModal();
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeModal();
});

loadProducts();
