CREATE DATABASE IF NOT EXISTS marketplace
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE marketplace;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_login TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL

) ENGINE=InnoDB;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(50) NOT NULL UNIQUE,
    descricao VARCHAR(255)

) ENGINE=InnoDB;

CREATE TABLE usuario_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,

    usuario_id INT NOT NULL,
    role_id INT NOT NULL,

    UNIQUE(usuario_id, role_id),

    FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (role_id)
        REFERENCES roles(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE enderecos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    usuario_id INT NOT NULL,

    logradouro VARCHAR(255),
    numero VARCHAR(20),
    bairro VARCHAR(100),
    complemento VARCHAR(100),

    cidade VARCHAR(100),
    estado CHAR(2),
    cep CHAR(8),

    FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    fornecedor_id INT NOT NULL,

    nome VARCHAR(150) NOT NULL,
    descricao TEXT,

    preco DECIMAL(10,2) NOT NULL,

    estoque INT DEFAULT 0 CHECK (estoque >= 0),

    status ENUM('ativo','inativo','excluido')
        DEFAULT 'ativo',

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,

    FOREIGN KEY (fornecedor_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE produto_imagens (
    id INT AUTO_INCREMENT PRIMARY KEY,

    produto_id INT NOT NULL,

    url VARCHAR(255) NOT NULL,
    legenda VARCHAR(255),
    ordem INT DEFAULT 0,

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE carrinhos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    cliente_id INT NOT NULL,

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE itens_carrinho (
    id INT AUTO_INCREMENT PRIMARY KEY,

    carrinho_id INT NOT NULL,
    produto_id INT NOT NULL,

    quantidade INT NOT NULL CHECK (quantidade > 0),

    detalhes TEXT,

    UNIQUE(carrinho_id, produto_id),

    FOREIGN KEY (carrinho_id)
        REFERENCES carrinhos(id)
        ON DELETE CASCADE,

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    cliente_id INT NOT NULL,
    endereco_id INT NOT NULL,

    status ENUM(
        'pendente',
        'confirmado',
        'enviado',
        'cancelado'
    ) DEFAULT 'pendente',

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,

    FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id),

    FOREIGN KEY (endereco_id)
        REFERENCES enderecos(id)

) ENGINE=InnoDB;

CREATE TABLE itens_pedido (
    id INT AUTO_INCREMENT PRIMARY KEY,

    pedido_id INT NOT NULL,
    produto_id INT NOT NULL,

    quantidade INT NOT NULL CHECK (quantidade > 0),

    preco_unitario DECIMAL(10,2) NOT NULL,

    observacao TEXT,

    FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id)
        ON DELETE CASCADE,

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)

) ENGINE=InnoDB;

CREATE TABLE historico_status (
    id INT AUTO_INCREMENT PRIMARY KEY,

    pedido_id INT NOT NULL,

    status ENUM(
        'pendente',
        'confirmado',
        'enviado',
        'cancelado'
    ) NOT NULL,

    observacao TEXT,

    data_alteracao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE favoritos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    cliente_id INT NOT NULL,
    produto_id INT NOT NULL,

    UNIQUE(cliente_id, produto_id),

    FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,

    pedido_id INT NOT NULL,

    metodo ENUM(
        'cartao',
        'pix',
        'boleto',
        'paypal'
    ) NOT NULL,

    valor DECIMAL(10,2) NOT NULL,

    transacao_id VARCHAR(255),

    status ENUM(
        'pendente',
        'aprovado',
        'recusado',
        'estornado'
    ) DEFAULT 'pendente',

    data_pagamento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE cupons (
    id INT AUTO_INCREMENT PRIMARY KEY,

    codigo VARCHAR(50) UNIQUE NOT NULL,

    tipo ENUM('percentual','valor') NOT NULL,

    valor DECIMAL(10,2) NOT NULL,

    validade DATE NOT NULL,

    uso_maximo INT DEFAULT 1,
    usos INT DEFAULT 0,

    ativo BOOLEAN DEFAULT TRUE

) ENGINE=InnoDB;

CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,

    nome VARCHAR(100) NOT NULL,
    descricao TEXT,

    parent_id INT NULL,

    FOREIGN KEY (parent_id)
        REFERENCES categorias(id)
        ON DELETE SET NULL

) ENGINE=InnoDB;

CREATE TABLE produto_categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,

    produto_id INT NOT NULL,
    categoria_id INT NOT NULL,

    UNIQUE(produto_id, categoria_id),

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)
        ON DELETE CASCADE,

    FOREIGN KEY (categoria_id)
        REFERENCES categorias(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,

    produto_id INT NOT NULL,
    cliente_id INT NOT NULL,

    nota INT CHECK (nota BETWEEN 1 AND 5),

    comentario TEXT,

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE(produto_id, cliente_id),

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)
        ON DELETE CASCADE,

    FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,

    usuario_id INT NOT NULL,

    acao VARCHAR(100) NOT NULL,
    tabela_afetada VARCHAR(100),

    registro_id INT,

    detalhes TEXT,

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

CREATE TABLE estoque_movimentacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,

    produto_id INT NOT NULL,

    tipo ENUM(
        'entrada',
        'saida',
        'ajuste'
    ) NOT NULL,

    quantidade INT NOT NULL,

    observacao TEXT,

    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (produto_id)
        REFERENCES produtos(id)
        ON DELETE CASCADE

) ENGINE=InnoDB;

-- índices

CREATE INDEX idx_produtos_fornecedor
ON produtos(fornecedor_id);

CREATE INDEX idx_produtos_nome
ON produtos(nome);

CREATE INDEX idx_produtos_status
ON produtos(status);

CREATE INDEX idx_produtos_preco
ON produtos(preco);

CREATE INDEX idx_pedidos_cliente
ON pedidos(cliente_id);

CREATE INDEX idx_pedidos_status
ON pedidos(status);

CREATE INDEX idx_itens_pedido_pedido
ON itens_pedido(pedido_id);

CREATE INDEX idx_itens_carrinho_carrinho
ON itens_carrinho(carrinho_id);

CREATE INDEX idx_favoritos_cliente
ON favoritos(cliente_id);

CREATE INDEX idx_pagamentos_status
ON pagamentos(status);

CREATE INDEX idx_produto_imagens_produto
ON produto_imagens(produto_id);