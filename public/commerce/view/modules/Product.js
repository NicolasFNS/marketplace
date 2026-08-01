async function listarProdutos() {
    const produtoCards = document.getElementById('produtos');
    const pesquisa = document.getElementById('pesquisa');
    
    let produtos = [];
    
    try {
        const response = await fetch('../controller/produtos.php');
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        produtos = await response.json();
        
        if (!Array.isArray(produtos)) {
            console.error("Resposta não é um array:", produtos);
            throw new Error("Formato inválido da API");
        }

        exibirProdutos(produtos, produtoCards);

        pesquisa.oninput = () => {
            const valor = pesquisa.value.toLowerCase();
            const produtosFiltrados = produtos.filter(produto => 
                produto.nome.toLowerCase().includes(valor) ||
                produto.descricao.toLowerCase().includes(valor) ||
                String(produto.preco).includes(valor)
            );
            produtoCards.innerHTML = ''; 
            exibirProdutos(produtosFiltrados, produtoCards);
        };
    } catch (error) {
        console.error("Erro ao carregar produtos:", error);
        produtoCards.innerHTML = '<p style="color: red;">Erro ao carregar produtos. Verifique o console.</p>';
    }
}

function exibirProdutos(produtos, container) {
    produtos.forEach(produto => {
        const card = document.createElement('section');
        card.className = 'card-produto';
        card.innerHTML = `
            <img src="${produto.imagem}" alt="${produto.nome}">
            <h1>${produto.nome}</h1>
            <p>Preço: R$ ${produto.preco}</p>
            <p>${produto.descricao}</p>
            <a href="#" class="button">Comprar</a>
        `;//cria o card do produto na pagina principal

        const button = card.querySelector('.button');
        button.addEventListener('click', (event) => {
            event.preventDefault();
            localStorage.setItem('produtoSelecionado', JSON.stringify(produto));
            /*envia as informações do produto para o localStorage em string no formato JSON
            o plano é usar para a página de detalhes do produto*/
            window.location.href = './product.php';
        });

        container.appendChild(card);
    });
}

document.addEventListener('DOMContentLoaded', listarProdutos);
