//colaboradores
const colabs = [
    {
        nome: "Sample Games",
        descricao: "Desenvolvimento de jogos.",
        imagem: "../images/logos/sample.png"
    },
    {
        nome: "Tião Cervejas",
        descricao: "Malte de qualidade.",
        imagem: "../images/logos/tiao.png"
    },
    {
        nome: "Tecnologia",
        descricao: "Acessoria e tecnologia.",
        imagem: "../images/logos/tec.png"
    }
];

function exibircolabs() {
    const colabCards = document.getElementById('colabs');

    colabs.forEach(colab => {
        const card = document.createElement('section');
        card.className = 'card-colab';
        const image = document.createElement('img');
        image.src = colab.imagem;
        image.alt = colab.nome;
        const title = document.createElement('h1');
        title.textContent = colab.nome;
        const description = document.createElement('p');
        description.textContent = colab.descricao;
        card.append(image, title, description);
        colabCards.appendChild(card);
    });
}

document.addEventListener('DOMContentLoaded', exibircolabs);