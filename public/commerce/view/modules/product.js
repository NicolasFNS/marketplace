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
            produtoCards.replaceChildren();
            exibirProdutos(produtosFiltrados, produtoCards);
        };
    } catch (error) {
        console.error("Erro ao carregar produtos:", error);
        const message = document.createElement('p');
        message.style.color = 'red';
        message.textContent = 'Erro ao carregar produtos. Verifique o console.';
        produtoCards.replaceChildren(message);
    }
}

function exibirProdutos(produtos, container) {
    produtos.forEach(produto => {
        const card = document.createElement('section');
        card.className = 'card-produto';
        if (produto.imagem) {
            const image = document.createElement('img');
            image.src = produto.imagem;
            image.alt = produto.nome || '';
            card.append(image);
        }
        const title = document.createElement('h1');
        title.textContent = produto.nome || '';
        const price = document.createElement('p');
        price.textContent = `Preço: R$ ${Number(produto.preco).toFixed(2)}`;
        const description = document.createElement('p');
        description.textContent = produto.descricao || '';
        const button = document.createElement('a');
        button.href = '#';
        button.className = 'button';
        button.textContent = 'Comprar';
        card.append(title, price, description, button);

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
