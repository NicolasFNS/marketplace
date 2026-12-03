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
        detail.innerHTML = `
            <div class="detail-image">
                ${image ? `<img src="${StoreClient.escape(image)}" alt="${StoreClient.escape(product.name)}">` : '<span class="image-placeholder" aria-hidden="true">V.</span>'}
            </div>
            <div class="detail-copy">
                <p class="eyebrow">${StoreClient.escape(product.category)}</p>
                <h1>${StoreClient.escape(product.name)}</h1>
                <p class="detail-seller">Vendido por ${StoreClient.escape(product.seller || 'Vendedor independente')}</p>
                <p class="detail-price">${StoreClient.currency(product.price)}</p>
                <p class="detail-stock">${product.stock > 0 ? `${product.stock} unidade(s) disponíveis` : 'Produto sem estoque'}</p>
                <p class="detail-description">${StoreClient.escape(product.description)}</p>
                <div class="detail-actions">
                    <label for="detail-quantity">Quantidade</label>
                    <input id="detail-quantity" type="number" min="1" max="${product.stock}" value="1" ${product.stock < 1 ? 'disabled' : ''}>
                    <button class="button button-primary" id="detail-add" type="button" ${product.stock < 1 ? 'disabled' : ''}>Adicionar ao carrinho</button>
                </div>
                <p id="detail-message" class="inline-message" role="status" aria-live="polite"></p>
                <section class="seller-contact" aria-labelledby="seller-contact-title">
                    <h2 id="seller-contact-title">Fale com o vendedor</h2>
                    ${product.can_contact_seller && product.seller_email ? `
                        <form id="seller-contact-form" class="seller-contact-form">
                            <label for="seller-message">Sua mensagem</label>
                            <textarea id="seller-message" name="message" maxlength="2000" required></textarea>
                            <p id="seller-contact-status" class="inline-message" role="status" aria-live="polite">${StoreClient.escape(contactLoadError)}</p>
                            <button class="button button-outline" id="seller-contact-submit" type="submit">Enviar mensagem por e-mail</button>
                        </form>
                    ` : product.can_contact_seller ? `
                        <p class="inline-message error">Este vendedor não tem um e-mail de contato disponível.</p>
                    ` : `
                        <p>Entre como comprador para enviar uma mensagem sobre este produto.</p>
                        <a class="button button-outline" href="${StoreClient.escape(loginUrl)}">Entrar na conta</a>
                    `}
                </section>
            </div>`;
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
