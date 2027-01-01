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
    const loading = document.createElement('div');
    loading.className = 'loading';
    loading.textContent = 'Carregando produtos...';
    productList.replaceChildren(loading);
    try {
        const data = await request(productApi.list);
        renderProducts(data.products || []);
    } catch (error) {
        const empty = document.createElement('p');
        empty.className = 'empty-state';
        empty.textContent = 'Não foi possível carregar os produtos.';
        productList.replaceChildren(empty);
        showAlert(error.message, 'error');
    }
}

function renderProducts(products) {
    if (products.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'empty-state';
        empty.textContent = 'Nenhum produto cadastrado.';
        productList.replaceChildren(empty);
        return;
    }

    const fragment = document.createDocumentFragment();
    products.forEach(product => {
        const card = document.createElement('article');
        card.className = 'product-card';

        const imageContainer = document.createElement('div');
        imageContainer.className = 'product-image';
        if (product.imagem) {
            const image = document.createElement('img');
            image.src = product.imagem;
            image.alt = product.nome || '';
            imageContainer.append(image);
        } else {
            const placeholder = document.createElement('span');
            placeholder.textContent = 'Sem imagem';
            imageContainer.append(placeholder);
        }

        const content = document.createElement('div');
        content.className = 'product-content';
        const heading = document.createElement('div');
        heading.className = 'product-heading';
        const title = document.createElement('h2');
        title.textContent = product.nome || '';
        const status = document.createElement('span');
        status.className = `status-badge status-${product.status}`;
        status.textContent = product.status || '';
        heading.append(title, status);

        const description = document.createElement('p');
        description.className = 'product-description';
        description.textContent = product.descricao || '';
        const meta = document.createElement('div');
        meta.className = 'product-meta';
        const price = document.createElement('strong');
        price.textContent = `R$ ${Number(product.preco).toFixed(2)}`;
        const stock = document.createElement('span');
        stock.textContent = `Estoque: ${product.estoque}`;
        meta.append(price, stock);

        const actions = document.createElement('div');
        actions.className = 'product-actions';
        const edit = document.createElement('button');
        edit.className = 'btn btn-edit';
        edit.type = 'button';
        edit.dataset.action = 'edit';
        edit.dataset.id = String(product.id);
        edit.textContent = 'Editar';
        const remove = document.createElement('button');
        remove.className = 'btn btn-delete';
        remove.type = 'button';
        remove.dataset.action = 'delete';
        remove.dataset.id = String(product.id);
        remove.textContent = 'Excluir';
        actions.append(edit, remove);

        content.append(heading, description, meta, actions);
        card.append(imageContainer, content);
        fragment.append(card);
    });
    productList.replaceChildren(fragment);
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
