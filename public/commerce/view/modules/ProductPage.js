const produtoSelecionado = JSON.parse(localStorage.getItem('produtoSelecionado'));
/*recebe o localstorage setado no arquivo product.js e transforma em objeto novamente
já que não dá pra usar em formato string*/

//console.log(produtoSelecionado)
//console.log(window.EMAILJS_CONFIG);

async function exibirDetalhesProduto() {
    const produtoDetalhes = document.getElementById('produto-detalhes');

    if (!produtoSelecionado) {
        alert('Nenhum produto encontrado!');
        window.location.href = 'index.html';
        return;
    }

    let userEmail = null;
    try {
        const response = await fetch('../controller/buyerAuth.php?auth=1');
        if (!response.ok) {
            throw new Error('Nao foi possivel carregar a sessao.');
        }

        const session = await response.json();
        userEmail = session.userEmail;
        
    } catch (err) {
        console.error('Erro ao carregar usuario:', err);
    }

    const detalhesHTML = `
        <section class="detalhes-produto">
            <img src="${produtoSelecionado.imagem}" alt="${produtoSelecionado.nome}">
            <h1>${produtoSelecionado.nome}</h1>
            <p>Preço: R$ ${produtoSelecionado.preco}</p>
            <p>${produtoSelecionado.descricao}</p>
            <a href="index.html" class="button">Voltar</a>
        </section>

        <section class="info-adicional">
            <h2>Informações Adicionais</h2>
    
            <div class="contato">
                <h3>Contato do Vendedor</h3>
                <p><span>Email:</span> ${produtoSelecionado.email}</p>
                <p><span>Telefone:</span> ${produtoSelecionado.numero}</p>
                <form id="contactForm">
                    <label>Mensagem para o Vendedor:</label>
                    <textarea id="compradorMensagem" name="compradorMensagem" required></textarea>
                    <br>
                    <button type="submit" class="button">Enviar Email para o Vendedor</button>
                </form>
            </div>
    
            <div class="entrega">
                <h3>Área de Entrega</h3>
                <p>${produtoSelecionado.entrega}</p>
            </div>
        </section>
    `;

    produtoDetalhes.innerHTML = detalhesHTML;

    document.getElementById("contactForm").addEventListener("submit", (event) => {
        event.preventDefault();
    
        const compradorMensagem = document.getElementById("compradorMensagem").value.trim();
    
        if ( compradorMensagem === "") {
            alert("Por favor, preencha todos os campos.");
            return;
        }

        const emailjsConfig = window.EMAILJS_CONFIG || {};
        const serviceId = emailjsConfig.serviceId || window.EMAILJS_SERVICE_ID;
        const templateId = emailjsConfig.templateId || window.EMAILJS_TEMPLATE_ID;

        console.log('EmailJS config:', { serviceId, templateId, publicKey: emailjsConfig.publicKey || window.EMAILJS_PUBLIC_KEY });

        if (!serviceId || !templateId) {
            alert("EmailJS não está configurado corretamente. Defina EMAILJS_SERVICE_ID e EMAILJS_TEMPLATE_ID no .env.");
            return;
        }

        const emailData = {
            vendedor_email: produtoSelecionado.email, 
            comprador_email: userEmail,
            produto_nome: produtoSelecionado.nome,
            produto_preco: produtoSelecionado.preco,
            mensagem: compradorMensagem,
        };
    
        emailjs.send(serviceId, templateId, emailData)
            .then(response => {
                alert("Email enviado com sucesso!");
            })
            .catch(error => {
                alert("Erro ao enviar o email: " + JSON.stringify(error));
            });
    });
    
}

document.addEventListener('DOMContentLoaded', exibirDetalhesProduto);
