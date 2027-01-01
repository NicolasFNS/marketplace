const produtoSelecionado = JSON.parse(localStorage.getItem('produtoSelecionado')) || {};
/*recebe o localstorage setado no arquivo product.js e transforma em objeto novamente
já que não dá pra usar em formato string*/

const enderecosNormais = Array.isArray(produtoSelecionado.enderecos)
    ? produtoSelecionado.enderecos
    : (typeof produtoSelecionado.entrega === 'string' && produtoSelecionado.entrega.trim() !== ''
        ? [{ id: 0, endereco: produtoSelecionado.entrega.trim() }]
        : []);

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);
}

//console.log(produtoSelecionado)
//console.log(window.EMAILJS_CONFIG);

async function exibirDetalhesProduto() {
    const produtoDetalhes = document.getElementById('produto-detalhes');

    if (!produtoSelecionado) {
        alert('Nenhum produto encontrado!');
        window.location.href = 'index.php';
        return;
    }

    let userEmail = null;
    try {
        const response = await fetch('../controller/buyer-auth.php?auth=1', {
            credentials: 'same-origin'
        });

        if (!response.ok) {
            const body = await response.json().catch(() => ({}));
            console.warn('Usuário não autenticado:', body.error || 'Sessão indisponível.');
        } else {
            const session = await response.json();
            userEmail = session.userEmail;
        }
    } catch (err) {
        console.error('Erro ao carregar usuario:', err);
    }

    const vendedorEmail = produtoSelecionado.email || 'Não informado';
    const telefone = produtoSelecionado.numero || 'Não informado';
    const enderecos = enderecosNormais.length > 0 ? enderecosNormais : [];

    const productSection = document.createElement('section');
    productSection.className = 'detalhes-produto';
    if (produtoSelecionado.imagem) {
        const image = document.createElement('img');
        image.src = produtoSelecionado.imagem;
        image.alt = produtoSelecionado.nome || '';
        productSection.append(image);
    }
    const title = document.createElement('h1');
    title.textContent = produtoSelecionado.nome || '';
    const price = document.createElement('p');
    price.textContent = `Preço: R$ ${Number(produtoSelecionado.preco).toFixed(2)}`;
    const description = document.createElement('p');
    description.textContent = produtoSelecionado.descricao || '';
    const backLink = document.createElement('a');
    backLink.href = 'index.php';
    backLink.className = 'button';
    backLink.textContent = 'Voltar';
    productSection.append(title, price, description, backLink);

    const additionalSection = document.createElement('section');
    additionalSection.className = 'info-adicional';
    const additionalTitle = document.createElement('h2');
    additionalTitle.textContent = 'Informações Adicionais';
    const contact = document.createElement('div');
    contact.className = 'contato';
    const contactTitle = document.createElement('h3');
    contactTitle.textContent = 'Contato do Vendedor';
    const email = document.createElement('p');
    const emailLabel = document.createElement('span');
    emailLabel.textContent = 'Email:';
    email.append(emailLabel, document.createTextNode(` ${vendedorEmail}`));
    const phone = document.createElement('p');
    const phoneLabel = document.createElement('span');
    phoneLabel.textContent = 'Telefone:';
    phone.append(phoneLabel, document.createTextNode(` ${telefone}`));
    contact.append(contactTitle, email, phone);

    if (userEmail) {
        const form = document.createElement('form');
        form.id = 'contactForm';
        const sellerAddressLabel = document.createElement('label');
        sellerAddressLabel.textContent = 'Área de Entrega (Endereço do Vendedor):';
        const sellerAddress = document.createElement('select');
        sellerAddress.id = 'enderecoEntrega';
        sellerAddress.name = 'enderecoEntrega';
        sellerAddress.required = true;
        sellerAddress.disabled = enderecos.length === 0;
        if (enderecos.length === 0) {
            sellerAddress.add(new Option('Nenhuma área de entrega cadastrada', ''));
        } else {
            enderecos.forEach(endereco => sellerAddress.add(new Option(endereco.endereco, String(endereco.id))));
        }
        const buyerAddressLabel = document.createElement('label');
        buyerAddressLabel.textContent = 'Endereço para Entrega (Seu Endereço):';
        const buyerAddress = document.createElement('select');
        buyerAddress.id = 'enderecoComprador';
        buyerAddress.name = 'enderecoComprador';
        buyerAddress.required = true;
        buyerAddress.add(new Option('Carregando seus endereços...', ''));
        const messageLabel = document.createElement('label');
        messageLabel.textContent = 'Mensagem para o Vendedor:';
        const message = document.createElement('textarea');
        message.id = 'compradorMensagem';
        message.name = 'compradorMensagem';
        message.required = true;
        const submit = document.createElement('button');
        submit.type = 'submit';
        submit.className = 'button';
        submit.textContent = 'Enviar Email para o Vendedor';
        form.append(sellerAddressLabel, sellerAddress, document.createElement('br'), document.createElement('br'), buyerAddressLabel, buyerAddress, document.createElement('br'), document.createElement('br'), messageLabel, message, document.createElement('br'), submit);
        contact.append(form);
    } else {
        const loginRequired = document.createElement('p');
        loginRequired.className = 'login-required';
        loginRequired.textContent = 'Faça login como comprador para enviar mensagem ao vendedor.';
        const loginLink = document.createElement('a');
        loginLink.href = '../pages/index.php';
        loginLink.className = 'button';
        loginLink.textContent = 'Ir para login';
        contact.append(loginRequired, loginLink);
    }
    additionalSection.append(additionalTitle, contact);
    produtoDetalhes.replaceChildren(productSection, additionalSection);

    const contactForm = document.getElementById('contactForm');
    if (!contactForm) {
        return;
    }

    // Carregar endereços do comprador
    if (userEmail) {
        try {
            const csrfResponse = await fetch('../../api/csrf-token.php', {
                credentials: 'same-origin'
            });

            if (!csrfResponse.ok) {
                throw new Error('Falha ao obter token CSRF');
            }

            const csrfData = await csrfResponse.json();
            const csrfToken = csrfData.csrf_token || '';

            if (!csrfToken) {
                throw new Error('Token CSRF vazio');
            }

            const addressResponse = await fetch('../../addresses/api/manage-addresses.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: new URLSearchParams({
                    action: 'list',
                    csrf_token: csrfToken
                })
            });

            if (!addressResponse.ok) {
                const responseText = await addressResponse.text();
                console.error('Erro ao carregar endereços do comprador:', responseText);
                throw new Error('Resposta inválida ao listar endereços');
            }

            const responseData = await addressResponse.json();
            const addresses = Array.isArray(responseData.addresses) ? responseData.addresses : [];
            const enderecosSelectElement = document.getElementById('enderecoComprador');

            if (addresses.length > 0) {
                enderecosSelectElement.replaceChildren();
                addresses.forEach(addr => {
                    const text = `${addr.logradouro}, ${addr.numero} - ${addr.bairro}, ${addr.cidade}, ${addr.estado}`;
                    enderecosSelectElement.add(new Option(text, String(addr.id)));
                });
            } else {
                enderecosSelectElement.replaceChildren(new Option('Você não tem endereços cadastrados. Vá para "Meus Endereços" para adicionar.', ''));
                enderecosSelectElement.disabled = true;
            }
        } catch (err) {
            console.error('Erro ao carregar endereços do comprador:', err);
            const enderecosSelectElement = document.getElementById('enderecoComprador');
            if (enderecosSelectElement) {
                enderecosSelectElement.replaceChildren(new Option('Não foi possível carregar seus endereços.', ''));
                enderecosSelectElement.disabled = true;
            }
        }
    }

    contactForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const compradorMensagem = document.getElementById('compradorMensagem').value.trim();
        const enderecoEntrega = document.getElementById('enderecoEntrega').value;
        const enderecoComprador = document.getElementById('enderecoComprador').value;

        if (compradorMensagem === '' || !enderecoComprador || !enderecoEntrega) {
            alert('Por favor, preencha todos os campos.');
            return;
        }

        if (!userEmail) {
            alert('Você precisa estar logado como comprador para enviar a mensagem.');
            return;
        }

        // Obter o texto do endereço do vendedor selecionado
        const enderecoVendedorSelect = document.getElementById('enderecoEntrega');
        const enderecoVendedorTexto = enderecoVendedorSelect.options[enderecoVendedorSelect.selectedIndex].text;

        // Obter o texto do endereço do comprador selecionado
        const enderecoCompradorSelect = document.getElementById('enderecoComprador');
        const enderecoCompradorTexto = enderecoCompradorSelect.options[enderecoCompradorSelect.selectedIndex].text;

        const emailjsConfig = window.EMAILJS_CONFIG || {};
        const serviceId = emailjsConfig.serviceId || window.EMAILJS_SERVICE_ID;
        const templateId = emailjsConfig.templateId || window.EMAILJS_TEMPLATE_ID;

        if (!serviceId || !templateId) {
            alert('EmailJS não está configurado corretamente. Defina EMAILJS_SERVICE_ID e EMAILJS_TEMPLATE_ID no .env.');
            return;
        }

        const emailData = {
            vendedor_email: vendedorEmail === 'Não informado' ? '' : vendedorEmail,
            comprador_email: userEmail || '',
            produto_nome: produtoSelecionado.nome,
            produto_preco: produtoSelecionado.preco,
            endereco_vendedor: enderecoVendedorTexto || 'Não especificado',
            endereco_comprador: enderecoCompradorTexto || 'Não especificado',
            mensagem: compradorMensagem,
        };

        if (!emailData.vendedor_email) {
            alert('Este produto não possui e-mail do vendedor cadastrado.');
            return;
        }

        emailjs.send(serviceId, templateId, emailData)
            .then(() => {
                alert('Email enviado com sucesso!');
            })
            .catch((error) => {
                alert('Erro ao enviar o email: ' + JSON.stringify(error));
            });
    });

}

document.addEventListener('DOMContentLoaded', exibirDetalhesProduto);
