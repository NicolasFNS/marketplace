USE marketplace;

ALTER TABLE pedidos
    ADD COLUMN metodo_entrega ENUM('padrao', 'retirada') NOT NULL DEFAULT 'padrao',
    ADD COLUMN subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN frete DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN total DECIMAL(10,2) NOT NULL DEFAULT 0.00;

INSERT INTO categorias (nome, descricao)
SELECT 'Eletrônicos', 'Dispositivos e equipamentos eletrônicos.'
WHERE NOT EXISTS (SELECT 1 FROM categorias WHERE nome = 'Eletrônicos');

INSERT INTO categorias (nome, descricao)
SELECT 'Informática', 'Computadores, componentes e acessórios de informática.'
WHERE NOT EXISTS (SELECT 1 FROM categorias WHERE nome = 'Informática');

INSERT INTO categorias (nome, descricao)
SELECT 'Acessórios', 'Acessórios e periféricos.'
WHERE NOT EXISTS (SELECT 1 FROM categorias WHERE nome = 'Acessórios');

INSERT INTO categorias (nome, descricao)
SELECT 'Casa e escritório', 'Produtos para casa e ambiente de trabalho.'
WHERE NOT EXISTS (SELECT 1 FROM categorias WHERE nome = 'Casa e escritório');

INSERT INTO categorias (nome, descricao)
SELECT 'Outros', 'Produtos de outras categorias.'
WHERE NOT EXISTS (SELECT 1 FROM categorias WHERE nome = 'Outros');

INSERT INTO produto_categorias (produto_id, categoria_id)
SELECT p.id, c.id
FROM produtos p
JOIN (SELECT MIN(id) AS id FROM categorias WHERE nome = 'Outros') c
WHERE c.id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM produto_categorias pc WHERE pc.produto_id = p.id
  );
