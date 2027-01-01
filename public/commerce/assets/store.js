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
        const link = document.createElement('a');
        link.className = 'product-card-link';
        link.href = `./product.php?id=${encodeURIComponent(product.id)}`;
        link.setAttribute('aria-label', `Ver ${product.name}`);

        const imageContainer = document.createElement('div');
        imageContainer.className = 'product-image';
        if (product.image) {
            const image = document.createElement('img');
            image.src = product.image;
            image.alt = '';
            image.loading = 'lazy';
            imageContainer.append(image);
        } else {
            const placeholder = document.createElement('span');
            placeholder.className = 'image-placeholder';
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.textContent = 'V.';
            imageContainer.append(placeholder);
        }
        const category = document.createElement('span');
        category.className = 'product-category';
        category.textContent = product.category;
        imageContainer.append(category);

        const body = document.createElement('div');
        body.className = 'product-card-body';
        const seller = document.createElement('p');
        seller.className = 'product-seller';
        seller.textContent = product.seller || 'Vendedor independente';
        const title = document.createElement('h3');
        title.textContent = product.name;
        const description = document.createElement('p');
        description.className = 'product-description';
        description.textContent = product.description;
        const price = document.createElement('p');
        price.className = 'product-price';
        price.textContent = StoreClient.currency(product.price);
        const stock = document.createElement('p');
        stock.className = 'stock-note';
        stock.textContent = product.stock > 0 ? `${product.stock} disponível(is)` : 'Sem estoque';
        body.append(seller, title, description, price, stock);
        link.append(imageContainer, body);

        const actions = document.createElement('div');
        actions.className = 'product-card-actions';
        const details = document.createElement('a');
        details.className = 'button button-outline button-small';
        details.href = `./product.php?id=${encodeURIComponent(product.id)}`;
        details.textContent = 'Ver detalhes';
        const add = document.createElement('button');
        add.className = 'button button-primary button-small';
        add.type = 'button';
        add.dataset.add = String(product.id);
        add.disabled = product.stock < 1;
        add.textContent = 'Adicionar';
        actions.append(details, add);
        card.append(link, actions);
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
            const loginUrl = '../../login.php?next='
                + encodeURIComponent(window.location.pathname + window.location.search);
            showCatalogStatus('Entre como comprador para adicionar produtos ao carrinho.', 'error');
            window.setTimeout(() => {
                window.location.href = loginUrl;
            }, 800);
            return;
        }
        showCatalogStatus(error.message, 'error');
    }
});

loadProducts();
StoreClient.refreshCartCount();
