# ProjetoWeb - E-commerce Seguro

Projeto educacional de e-commerce com autenticação robusta e controle de acesso por role.

**Desenvolvido por:** [Seu nome] + [Colaborador]

## 🚀 Início Rápido

### 1. Configurar variáveis de ambiente

```bash
cp config/.env.example config/.env
# Editar config/.env com suas credenciais de banco de dados
```

### 2. Criar usuário admin

```bash
cd C:\xampp\htdocs\ProjetoWeb\Main\ProjetoWeb
C:\xampp\php\php.exe src/cli/create_admin.php
```

### 3. Acessar a aplicação

- **Área administrativa**: http://localhost/ProjetoWeb/public/admin/pages/index.php
- **Loja pública**: http://localhost/ProjetoWeb/public/commerce/pages/index.php
- **Endereços**: acessível por `/public/addresses/index.html` para compradores e vendedores
- **Login**: http://localhost/ProjetoWeb/public/login.php

## 📂 Estrutura do Projeto

Ver detalhes completos em [STRUCTURE.md](STRUCTURE.md)

```
public/            → Arquivos acessíveis via HTTP
src/               → Código-fonte protegido
  ├── model/       → Autenticação, BD, segurança
  └── cli/         → Scripts de administração
config/            → Configurações (.env)
vendor/            → Dependências (Composer)
```

## 🔐 Segurança Implementada

- ✅ Autenticação com `password_hash()` / `password_verify()`
- ✅ Proteção CSRF com tokens de 32 bytes
- ✅ SQL Injection prevention com prepared statements
- ✅ Validação de upload (MIME type, tamanho, extensões)
- ✅ Isolamento de dados por role (sellers veem só seus produtos)
- ✅ Session hijacking prevention com `session_regenerate_id()`

## 👥 Roles e Permissões

| Role | Admin | Seller | Buyer |
|------|:-----:|:------:|:-----:|
| Criar produto | ✓ | ✓ | ✗ |
| Ver todos produtos | ✓ | - | ✗ |
| Ver só seus produtos | - | ✓ | ✗ |
| Deletar qualquer produto | ✓ | ✗ | ✗ |
| Deletar seus produtos | - | ✓ | ✗ |
| Comprar | ✗ | ✗ | ✓ |

## 📝 Adicionar novo usuário

```bash
C:\xampp\php\php.exe src/cli/add_user.php "Nome" "email@domain" "senha" "admin|seller|buyer"
```

## 🔧 Tecnologias

- **Backend**: PHP 8.2+ (MySQLi)
- **Banco de Dados**: MySQL/MariaDB
- **Dependências**: vlucas/phpdotenv (gerenciamento de variáveis de ambiente)
- **Segurança**: PHP built-in (password_hash, session_regenerate_id, etc)

## 📋 Banco de Dados

Executar o script SQL:
```bash
mysql -u root -p < banco/set2.sql
```

**Tabelas principais:**
- `usuarios` - Usuários do sistema
- `roles` - Roles (admin, seller, buyer)
- `usuario_roles` - Relação usuários ↔ roles
- `produtos` - Catálogo de produtos
- `produto_imagens` - Imagens dos produtos

## 🐛 Troubleshooting

**Erro: "Unknown column 'fornecedor_id'"**
- Verifique se executou o script `banco/set2.sql`
- Certifique-se que o banco está com as tabelas corretas

**Erro: "Cannot open input file"**
- Use o php da XAMPP: `C:\xampp\php\php.exe` (não o do PATH do sistema)

**Arquivos de imagem não aparecem**
- Verifique permissões da pasta `public/admin/images/products/` (755 ou 775)
- Confirme que o arquivo foi salvo com a sintaxe correta

## 📚 Documentação Adicional

- [STRUCTURE.md](STRUCTURE.md) - Detalhes da organização de pastas
- `banco/set2.sql` - Script SQL com tabelas e schema

---
**Última atualização**: 27/06/2026 | **Versão**: 2.0 (Refatorada)
