const detail = document.getElementById('product-detail');
const detailStatus = document.getElementById('product-detail-status');
const productId = new URLSearchParams(window.location.search).get('id');
const emailjsConfig = window.EMAILJS_CONFIG || {};

if (window.emailjs && emailjsConfig.publicKey) {
    window.emailjs.init({ publicKey: emailjsConfig.publicKey });
}

async function loadProductDetail() {
    if (!productId || !/^\d+$/.test(productId)) {
        detailStatus.textContent = 'Produto inválido.';
        detailStatus.classList.add('error');
        return;
    }

    try {
        const { product } = await StoreClient.get('product', { id: productId });
        const image = product.images?.[0] || product.image;
        let buyerEmail = '';
        let contactLoadError = '';
        if (product.can_contact_seller) {
            try {
                const { profile } = await StoreClient.get('profile');
                buyerEmail = profile.email;
            } catch (error) {
                contactLoadError = error.message || 'Não foi possível carregar sua conta.';
            }
        }
        const loginUrl = '../../login.php';
        const imageContainer = document.createElement('div');
        imageContainer.className = 'detail-image';
        if (image) {
            const productImage = document.createElement('img');
            productImage.src = image;
            productImage.alt = product.name || '';
            imageContainer.append(productImage);
        } else {
            const placeholder = document.createElement('span');
            placeholder.className = 'image-placeholder';
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.textContent = 'V.';
            imageContainer.append(placeholder);
        }
        const copy = document.createElement('div');
        copy.className = 'detail-copy';
        const category = document.createElement('p');
        category.className = 'eyebrow';
        category.textContent = product.category;
        const title = document.createElement('h1');
        title.textContent = product.name;
        const seller = document.createElement('p');
        seller.className = 'detail-seller';
        seller.textContent = `Vendido por ${product.seller || 'Vendedor independente'}`;
        const price = document.createElement('p');
        price.className = 'detail-price';
        price.textContent = StoreClient.currency(product.price);
        const stock = document.createElement('p');
        stock.className = 'detail-stock';
        stock.textContent = product.stock > 0 ? `${product.stock} unidade(s) disponíveis` : 'Produto sem estoque';
        const description = document.createElement('p');
        description.className = 'detail-description';
        description.textContent = product.description;

        const actions = document.createElement('div');
        actions.className = 'detail-actions';
        const quantityLabel = document.createElement('label');
        quantityLabel.htmlFor = 'detail-quantity';
        quantityLabel.textContent = 'Quantidade';
        const quantityInput = document.createElement('input');
        quantityInput.id = 'detail-quantity';
        quantityInput.type = 'number';
        quantityInput.min = '1';
        quantityInput.max = String(product.stock);
        quantityInput.value = '1';
        quantityInput.disabled = product.stock < 1;
        const addButton = document.createElement('button');
        addButton.className = 'button button-primary';
        addButton.id = 'detail-add';
        addButton.type = 'button';
        addButton.disabled = product.stock < 1;
        addButton.textContent = 'Adicionar ao carrinho';
        actions.append(quantityLabel, quantityInput, addButton);

        const message = document.createElement('p');
        message.id = 'detail-message';
        message.className = 'inline-message';
        message.setAttribute('role', 'status');
        message.setAttribute('aria-live', 'polite');

        const sellerContact = document.createElement('section');
        sellerContact.className = 'seller-contact';
        sellerContact.setAttribute('aria-labelledby', 'seller-contact-title');
        const contactTitle = document.createElement('h2');
        contactTitle.id = 'seller-contact-title';
        contactTitle.textContent = 'Fale com o vendedor';
        sellerContact.append(contactTitle);
        if (product.can_contact_seller && product.seller_email) {
            const form = document.createElement('form');
            form.id = 'seller-contact-form';
            form.className = 'seller-contact-form';
            const label = document.createElement('label');
            label.htmlFor = 'seller-message';
            label.textContent = 'Sua mensagem';
            const textarea = document.createElement('textarea');
            textarea.id = 'seller-message';
            textarea.name = 'message';
            textarea.maxLength = 2000;
            textarea.required = true;
            const status = document.createElement('p');
            status.id = 'seller-contact-status';
            status.className = 'inline-message';
            status.setAttribute('role', 'status');
            status.setAttribute('aria-live', 'polite');
            status.textContent = contactLoadError;
            const submit = document.createElement('button');
            submit.className = 'button button-outline';
            submit.id = 'seller-contact-submit';
            submit.type = 'submit';
            submit.textContent = 'Enviar mensagem por e-mail';
            form.append(label, textarea, status, submit);
            sellerContact.append(form);
        } else if (product.can_contact_seller) {
            const unavailable = document.createElement('p');
            unavailable.className = 'inline-message error';
            unavailable.textContent = 'Este vendedor não tem um e-mail de contato disponível.';
            sellerContact.append(unavailable);
        } else {
            const loginMessage = document.createElement('p');
            loginMessage.textContent = 'Entre como comprador para enviar uma mensagem sobre este produto.';
            const loginLink = document.createElement('a');
            loginLink.className = 'button button-outline';
            loginLink.href = loginUrl;
            loginLink.textContent = 'Entrar na conta';
            sellerContact.append(loginMessage, loginLink);
        }
        copy.append(category, title, seller, price, stock, description, actions, message, sellerContact);
        detail.replaceChildren(imageContainer, copy);
        detail.hidden = false;
        detailStatus.hidden = true;

        document.getElementById('detail-add').addEventListener('click', async event => {
            const button = event.currentTarget;
            const quantityInput = document.getElementById('detail-quantity');
            const quantity = Number(quantityInput.value);
            const message = document.getElementById('detail-message');
            if (!Number.isInteger(quantity) || quantity < 1 || quantity > product.stock) {
                message.textContent = 'Informe uma quantidade dentro do estoque disponível.';
                message.className = 'inline-message error';
                return;
            }
            button.disabled = true;
            try {
                await StoreClient.post('cart_add', { product_id: product.id, quantity });
                await StoreClient.refreshCartCount();
                message.textContent = 'Produto adicionado ao carrinho.';
                message.className = 'inline-message success';
            } catch (error) {
                message.textContent = error.message;
                message.className = 'inline-message error';
                if (error.status === 401) {
                    const loginUrl = '../../login.php?next='
                        + encodeURIComponent(window.location.pathname + window.location.search);
                    message.replaceChildren();
                    const loginLink = document.createElement('a');
                    loginLink.className = 'inline-message-link';
                    loginLink.href = loginUrl;
                    loginLink.textContent = 'Entre como comprador para adicionar ao carrinho.';
                    message.append(loginLink);
                }
            } finally {
                button.disabled = false;
            }
        });

        const contactForm = document.getElementById('seller-contact-form');
        if (contactForm) {
            contactForm.addEventListener('submit', async event => {
                event.preventDefault();
                const status = document.getElementById('seller-contact-status');
                const button = document.getElementById('seller-contact-submit');
                const config = window.EMAILJS_CONFIG || {};
                const message = document.getElementById('seller-message').value.trim();
                if (!message) {
                    status.textContent = 'Escreva uma mensagem antes de enviar.';
                    status.className = 'inline-message error';
                    return;
                }
                if (!buyerEmail) {
                    status.textContent = contactLoadError || 'Não foi possível confirmar sua conta.';
                    status.className = 'inline-message error';
                    return;
                }
                if (!window.emailjs || !config.publicKey || !config.serviceId || !config.templateId) {
                    status.textContent = 'O envio de e-mail não está configurado. Confira as variáveis EMAILJS_* no .env.';
                    status.className = 'inline-message error';
                    return;
                }

                button.disabled = true;
                try {
                    await window.emailjs.send(config.serviceId, config.templateId, {
                        vendedor_email: product.seller_email,
                        comprador_email: buyerEmail,
                        produto_nome: product.name,
                        produto_preco: StoreClient.currency(product.price),
                        endereco_vendedor: 'Combinar diretamente com o vendedor',
                        endereco_comprador: 'Combinar durante a finalização do pedido',
                        mensagem: message,
                    });
                    status.textContent = 'Mensagem enviada ao vendedor.';
                    status.className = 'inline-message success';
                    contactForm.reset();
                } catch (error) {
                    console.error('EmailJS send failed:', error);
                    status.textContent = 'Não foi possível enviar a mensagem. Tente novamente mais tarde.';
                    status.className = 'inline-message error';
                } finally {
                    button.disabled = false;
                }
            });
        }
    } catch (error) {
        detailStatus.textContent = error.message || 'Não foi possível carregar o produto.';
        detailStatus.classList.add('error');
    }
}

loadProductDetail();
StoreClient.refreshCartCount();
