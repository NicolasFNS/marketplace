# Vitrine — Marketplace

Marketplace educacional em PHP e MySQL, com catálogo, contas de comprador e vendedor, gestão de produtos e endereços, carrinho e histórico de pedidos. A interface usa tema escuro com tons de cinza e destaque laranja, adaptada para celular e desktop.

## Requisitos

- PHP 8.2 ou superior com extensões `mysqli` e `mbstring`
- MySQL 8+
- Composer

## Executar localmente

1. Copie `.env.example` para `.env` e configure `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` e `DB_PORT` para o seu MySQL.
2. Instale as dependências:

   ```bash
   composer install
   ```

3. Crie o schema e aplique as migrations, em ordem:

   ```bash
   mysql -u SEU_USUARIO -p < banco/set2.sql
   mysql -u SEU_USUARIO -p marketplace < banco/migration_add_principal.sql
   mysql -u SEU_USUARIO -p marketplace < banco/migration_normalize_principal.sql
   mysql -u SEU_USUARIO -p marketplace < banco/migration_store_checkout.sql
   ```

   `migration_store_checkout.sql` deve ser aplicada **uma única vez** em cada banco: ela adiciona campos de checkout e categorias padrão. Se o schema e as duas migrations de endereço já estiverem aplicados, execute somente essa nova migration.

4. Inicie o servidor PHP:

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

   Acesse `http://127.0.0.1:8000`. O painel de produtos fica em `/admin/pages/index.php`.

## Funcionalidades

- Cadastro e login como comprador ou vendedor, com controle de acesso e proteção CSRF.
- Catálogo gerado a partir dos produtos cadastrados, com busca, filtro de categoria, ordenação e página de detalhes.
- Carrinho persistido no MySQL e checkout com endereço, entrega padrão ou retirada combinada e forma de pagamento.
- Mensagens do comprador ao vendedor enviadas via EmailJS e mapa de referência em Fortaleza com Leaflet/OpenStreetMap.
- Perfil, endereços e histórico/status de pedidos.
- Painel de vendedor/admin para criar, editar e remover produtos, incluindo categoria, estoque e imagem.

## Limites do protótipo

- O pedido e o pagamento ficam com status **pendente**. Não há cobrança real, integração com gateway, cálculo de frete ou integração com transportadora.
- As imagens ficam em `public/admin/images/products/`. Em hospedagens com disco efêmero, como uma implantação Railway sem volume persistente ou armazenamento de objetos, uploads podem desaparecer após uma nova implantação.
- O checkout usa as tabelas existentes e as colunas adicionadas por `migration_store_checkout.sql`. Aplique-a no banco de produção antes de usar o carrinho e finalizar pedidos.
