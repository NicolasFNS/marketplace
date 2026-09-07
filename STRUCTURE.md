# 📁 Estrutura do Projeto ProjetoWeb

## Nova Organização (Refatorada)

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

## 🔑 Mudanças Principais

1. **Sem espaços em nomes de pasta**: `admin products/` → `admin/`
2. **Separação clara de acesso**:
   - `public/` = acessível via HTTP (ponto de entrada)
   - `src/` = código protegido (não acessível diretamente)
3. **Organização de configs**: `.env` movido para `config/`
4. **Scripts CLI**: Separados em `src/cli/` para ferramentas de linha de comando

## 🚀 Como Usar

### Iniciar com novo admin:
```bash
cd C:\xampp\htdocs\ProjetoWeb\Main\ProjetoWeb
C:\xampp\php\php.exe src/cli/create_admin.php
```

### Adicionar novo usuário:
```bash
C:\xampp\php\php.exe src/cli/add_user.php "Nome" "email@domain" "senha" "role"
```

### Acessar aplicação:
- **Admin**: http://localhost/ProjetoWeb/public/admin/pages/index.php
- **Loja**: http://localhost/ProjetoWeb/public/commerce/pages/index.php
- **Endereços**: http://localhost/ProjetoWeb/public/addresses/index.html
- **Login**: http://localhost/ProjetoWeb/public/login.php

## 🔐 Roles Disponíveis

- **admin**: Acesso total ao painel, vê todos os produtos
- **seller**: Vendedor, gerencia apenas seus produtos
- **buyer**: Comprador, acessa apenas a loja

## 📝 Configuração

Copie `.env.example` para `.env` em `config/` e ajuste:

```env
DB_HOST=127.0.0.1
DB_USER=root
DB_PASS=seu_password
DB_NAME=marketplace
```
