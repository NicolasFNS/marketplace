const produtoSelecionado = JSON.parse(localStorage.getItem('produtoSelecionado')) || {};
/*recebe o localstorage setado no arquivo product.js e transforma em objeto novamente
já que não dá pra usar em formato string*/

const enderecosNormais = Array.isArray(produtoSelecionado.enderecos)
    ? produtoSelecionado.enderecos
    : (typeof produtoSelecionado.entrega === 'string' && produtoSelecionado.entrega.trim() !== ''
        ? [{ id: 0, endereco: produtoSelecionado.entrega.trim() }]
        : []);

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

    // Formatar opções de endereços para o dropdown
    const enderecosOptions = enderecos.length > 0
        ? enderecos.map(end => `<option value="${end.id}">${end.endereco}</option>`).join('')
        : '<option value="">Nenhuma área de entrega cadastrada</option>';

    const detalhesHTML = `
        <section class="detalhes-produto">
            <img src="${produtoSelecionado.imagem}" alt="${produtoSelecionado.nome}">
            <h1>${produtoSelecionado.nome}</h1>
            <p>Preço: R$ ${produtoSelecionado.preco}</p>
            <p>${produtoSelecionado.descricao}</p>
                    <a href="index.php" class="button">Voltar</a>
        </section>

        <section class="info-adicional">
            <h2>Informações Adicionais</h2>

            <div class="contato">
                <h3>Contato do Vendedor</h3>
                <p><span>Email:</span> ${vendedorEmail}</p>
                <p><span>Telefone:</span> ${telefone}</p>
                ${userEmail ? `
                    <form id="contactForm">
                        <label>Área de Entrega (Endereço do Vendedor):</label>
                        <select id="enderecoEntrega" name="enderecoEntrega" required ${enderecos.length === 0 ? 'disabled' : ''}>
                            ${enderecosOptions}
                        </select>
                        <br><br>

                        <label>Endereço para Entrega (Seu Endereço):</label>
                        <select id="enderecoComprador" name="enderecoComprador" required>
                            <option value="">Carregando seus endereços...</option>
                        </select>
                        <br><br>

                        <label>Mensagem para o Vendedor:</label>
                        <textarea id="compradorMensagem" name="compradorMensagem" required></textarea>
                        <br>
                        <button type="submit" class="button">Enviar Email para o Vendedor</button>
                    </form>
                ` : `
                    <p class="login-required">Faça login como comprador para enviar mensagem ao vendedor.</p>
                    <a href="../pages/index.php" class="button">Ir para login</a>
                `}
            </div>
        </section>
    `;

    produtoDetalhes.innerHTML = detalhesHTML;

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
                enderecosSelectElement.innerHTML = addresses
                    .map(addr => `<option value="${addr.id}">${addr.logradouro}, ${addr.numero} - ${addr.bairro}, ${addr.cidade}, ${addr.estado}</option>`)
                    .join('');
            } else {
                enderecosSelectElement.innerHTML = '<option value="">Você não tem endereços cadastrados. Vá para "Meus Endereços" para adicionar.</option>';
                enderecosSelectElement.disabled = true;
            }
        } catch (err) {
            console.error('Erro ao carregar endereços do comprador:', err);
            const enderecosSelectElement = document.getElementById('enderecoComprador');
            if (enderecosSelectElement) {
                enderecosSelectElement.innerHTML = '<option value="">Não foi possível carregar seus endereços.</option>';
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
