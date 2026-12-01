# ProjetoWeb - E-commerce Seguro

Projeto educacional de e-commerce com autenticação robusta e controle de acesso por role.

## Estrutura de pastas
```
ProjetoWeb/
├── public/                          # Arquivos acessíveis via HTTP
│   ├── index.php                    # Router principal
│   ├── login.php                    # Página de login/registro
│   ├── logout.php                   # Logout
│   ├── admin/                       # Painel administrativo
│   │   ├── assets/
│   │   │   ├── css/index.css
│   │   │   └── js/ProductCrud.js
│   │   ├── controller/              # Operações de produto
│   │   ├── images/products/         # Imagens dos produtos
│   │   ├── model/ListarProduto.php  # API JSON autenticada
│   │   └── pages/                   # Páginas PHP do painel
│   ├── addresses/                   # Módulo compartilhado por buyer/seller
│   │   ├── api/ManageAddresses.php
│   │   ├── assets/
│   │   │   ├── Addresses.js
│   │   │   └── addresses.css
│   │   └── index.html
│   ├── api/csrf-token.php           # API compartilhada de CSRF
│   └── commerce/                    # Loja pública
│       ├── pages/
│       │   ├── index.html
│       │   └── product.html
│       ├── css/
│       ├── images/
│       └── view/                    # Scripts da loja
│
├── public/assets/css/crud.css      # Base visual compartilhada
│
├── src/                             # Código-fonte (não acessível via HTTP)
│   ├── model/
│   │   ├── conecta.php              # Conexão com banco de dados
│   │   ├── auth.php                 # Autenticação e autorização
│   │   └── security.php             # CSRF e segurança
│   └── cli/
│       ├── create_admin.php         # Script para criar admin inicial
│       └── add_user.php             # Utilitário para adicionar usuários
│
├── config/
│   ├── .env                         # Variáveis de ambiente (gitignored)
│   └── .env.example                 # Template de variáveis
│
├── vendor/                          # Dependências (Composer)
├── composer.json
└── STRUCTURE.md                     # Este arquivo
```

## Segurança Implementada até o momento
- ✅ Autenticação com `password_hash()` / `password_verify()`
- ✅ Proteção CSRF com tokens de 32 bytes
- ✅ SQL Injection prevention com prepared statements
- ✅ Validação de upload (MIME type, tamanho, extensões)
- ✅ Isolamento de dados por role (sellers veem só seus produtos)
- ✅ Session hijacking prevention com `session_regenerate_id()`

## Roles e Permissões

| Role | Admin | Seller | Buyer |
|------|:-----:|:------:|:-----:|
| Criar produto | ✓ | ✓ | ✗ |
| Ver todos produtos | ✓ | ✗ | ✗ |
| Ver só seus produtos | - | ✓ | ✗ |
| Deletar qualquer produto | ✓ | ✗ | ✗ |
| Deletar seus produtos | - | ✓ | ✗ |
| Comprar | ✗ | ✗ | ✓ |

### Iniciar com novo admin:
```bash
src/cli/create_admin.php
```

### Adicionar novo usuário:
```bash
src/cli/add_user.php "Nome" "email@domain" "senha" "role"
```

### Acessar aplicação local:
- **Admin**: http://localhost/ProjetoWeb/public/admin/pages/index.php
- **Loja**: http://localhost/ProjetoWeb/public/commerce/pages/index.php
- **Endereços**: http://localhost/ProjetoWeb/public/addresses/index.html
- **Login**: http://localhost/ProjetoWeb/public/login.php

## 📝 Configuração

Copie `.env.example` para `.env` e ajuste

## 🔧 Tecnologias

- **Backend**: PHP 8.2+ (MySQLi)
- **Banco de Dados**: MySQL
- **Dependências**: vlucas/phpdotenv (gerenciamento de variáveis de ambiente)
- **Segurança**: PHP built-in (password_hash, session_regenerate_id, etc)

## 📋 Banco de Dados

Executar o script SQL:
```bash
mysql -u root -p < banco/set2.sql
mysql -u root -p < banco/migration_add_principal.sql
mysql -u root -p < banco/migration_normalize_principal.sql
```

**Tabelas principais:**
- `usuarios` - Usuários do sistema
- `roles` - Roles (admin, seller, buyer)
- `usuario_roles` - Relação usuários ↔ roles
- `produtos` - Catálogo de produtos
- `produto_imagens` - Imagens dos produtos

## erros

**Erro: "Unknown column 'fornecedor_id'"**
- Verifique se executou o script `banco/set2.sql`
- Certifique-se que o banco está com as tabelas corretas

**Arquivos de imagem não aparecem**
- Verifique permissões da pasta `public/admin/images/products/` (755 ou 775)
- Confirme que o arquivo foi salvo com a sintaxe correta