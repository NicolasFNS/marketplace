const grid = document.getElementById('product-grid');
const catalogStatus = document.getElementById('catalog-status');
const categoryList = document.getElementById('category-list');
const searchInput = document.getElementById('product-search');
const sortSelect = document.getElementById('product-sort');
let activeCategory = '';
let searchTimer;

function showCatalogStatus(message, type = '') {
    catalogStatus.textContent = message;
    catalogStatus.className = `notice${type ? ` ${type}` : ''}`;
    catalogStatus.hidden = !message;
}

function renderCategories(categories) {
    categoryList.replaceChildren();
    const allButton = document.createElement('button');
    allButton.className = 'category-chip is-active';
    allButton.type = 'button';
    allButton.dataset.category = '';
    allButton.textContent = 'Todas';
    categoryList.append(allButton);

    categories.forEach(category => {
        const button = document.createElement('button');
        button.className = 'category-chip';
        button.type = 'button';
        button.dataset.category = String(category.id);
        button.textContent = category.name;
        categoryList.append(button);
    });
}

function renderProducts(products) {
    grid.replaceChildren();
    if (!products.length) {
        showCatalogStatus('Nenhum produto encontrado. Tente mudar a busca ou a categoria.', 'empty');
        return;
    }
    showCatalogStatus('');

    products.forEach(product => {
        const card = document.createElement('article');
        card.className = 'product-card';
        const imageMarkup = product.image
            ? `<img src="${StoreClient.escape(product.image)}" alt="" loading="lazy">`
            : '<span class="image-placeholder" aria-hidden="true">V.</span>';
        card.innerHTML = `
            <a class="product-card-link" href="./product.php?id=${product.id}" aria-label="Ver ${StoreClient.escape(product.name)}">
                <div class="product-image">${imageMarkup}<span class="product-category">${StoreClient.escape(product.category)}</span></div>
                <div class="product-card-body">
                    <p class="product-seller">${StoreClient.escape(product.seller || 'Vendedor independente')}</p>
                    <h3>${StoreClient.escape(product.name)}</h3>
                    <p class="product-description">${StoreClient.escape(product.description)}</p>
                    <p class="product-price">${StoreClient.currency(product.price)}</p>
                    <p class="stock-note">${product.stock > 0 ? `${product.stock} disponível(is)` : 'Sem estoque'}</p>
                </div>
            </a>
            <div class="product-card-actions">
                <a class="button button-outline button-small" href="./product.php?id=${product.id}">Ver detalhes</a>
                <button class="button button-primary button-small" type="button" data-add="${product.id}" ${product.stock < 1 ? 'disabled' : ''}>Adicionar</button>
            </div>`;
        grid.append(card);
    });
}

async function loadProducts() {
    showCatalogStatus('Carregando produtos…');
    grid.setAttribute('aria-busy', 'true');
    const query = {
        q: searchInput.value.trim(),
        sort: sortSelect.value,
    };
    if (activeCategory) query.category = activeCategory;

    try {
        const data = await StoreClient.get('products', query);
        renderCategories(data.categories || []);
        categoryList.querySelectorAll('[data-category]').forEach(button => {
            const selected = button.dataset.category === activeCategory;
            button.classList.toggle('is-active', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        renderProducts(data.products || []);
    } catch (error) {
        showCatalogStatus(error.message || 'Não foi possível carregar o catálogo.', 'error');
    } finally {
        grid.removeAttribute('aria-busy');
    }
}

categoryList.addEventListener('click', event => {
    const button = event.target.closest('button[data-category]');
    if (!button) return;
    activeCategory = button.dataset.category;
    loadProducts();
});

searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProducts, 250);
});
sortSelect.addEventListener('change', loadProducts);

grid.addEventListener('click', async event => {
    const button = event.target.closest('button[data-add]');
    if (!button) return;
    button.disabled = true;
    try {
        await StoreClient.post('cart_add', { product_id: button.dataset.add, quantity: 1 });
        await StoreClient.refreshCartCount();
        button.textContent = 'Adicionado';
        window.setTimeout(() => {
            button.textContent = 'Adicionar';
            button.disabled = false;
        }, 1200);
    } catch (error) {
        button.disabled = false;
        if (error.status === 401) {
            window.location.href = `../../login.php?next=${encodeURIComponent(window.location.pathname + window.location.search)}`;
            return;
        }
        showCatalogStatus(error.message, 'error');
    }
});

loadProducts();
StoreClient.refreshCartCount();
