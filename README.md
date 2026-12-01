# Help Desk — Sistema de Chamados + Portal do Cliente

Sistema corporativo completo de Help Desk com **API RESTful** (PHP 8.3 + Slim 4) e
**frontend SPA** (Angular 20 + Angular Material), organizado como **Modular Monolith**:
cada feature é um módulo vertical com `Application`, `Domain` e `Infra`.

## Arquitetura

```
backend/
└── src/
    ├── ApplicationBase/          # camada compartilhada de infraestrutura
    │   ├── Auth/                 #   JWT (emissão/validação), AuthenticatedUser
    │   ├── Database/             #   DatabaseInterface + PdoDatabase (PDO/MySQL)
    │   ├── Exceptions/           #   hierarquia de exceções HTTP-aware
    │   ├── Middleware/           #   Erro global, Auth, Permissão, CORS
    │   ├── Response/             #   envelope JSON (ApiResponse, Page)
    │   ├── Security/             #   PasswordHasher (Argon2id)
    │   └── Validator/            #   validação fluente por regras
    └── Modules/
        ├── Auth/                 # login, refresh, me
        ├── User/                 # CRUD de usuários (admin)
        ├── Customer/             # CRUD de clientes
        ├── Ticket/               # create, update, search, close, assign, comment + histórico
        ├── Category/             # CRUD hierárquico de categorias
        ├── Dashboard/            # indicadores agregados
        ├── Report/               # relatórios + exportação CSV
        └── Attachment/           # upload/download de anexos
```

Cada módulo segue **Vertical Slice**:

```
Modules/<Feature>/
├── Application/
│   └── <CasoDeUso>/
│       ├── <CasoDeUso>Controller.php    # HTTP, DTO, resposta
│       ├── <CasoDeUso>RequestDto.php    # DTO de entrada
│       ├── <CasoDeUso>UseCase.php       # orquestração do caso de uso (independe de HTTP)
│       └── <CasoDeUso>Validator.php     # validação de entrada (quando necessário)
├── Domain/
│   ├── <Entidade>.php
│   ├── <Entidade>Repository.php         # interface (porta)
│   ├── Enums / Value Objects / policies
└── Infra/
    ├── Pdo<Entidade>Repository.php      # implementação (adaptador)
    ├── <Serviço>Storage/Services        # upload, notificação, exportação
└── Router.php                           # rotas exclusivas do módulo
```

### Princípios aplicados

- **SOLID** — dependência na abstração (`UserRepository` interface), não na implementação.
- **Clean Architecture** — `Domain` sem dependência de HTTP/banco; `Application` orquestra;
  `Infra` adapta. As setas de dependência apontam para dentro.
- **Repository Pattern** — persistência encapsulada atrás de interfaces (`DatabaseInterface`,
  `UserRepository`, `TicketRepository`, ...).
- **Dependency Injection** — contêiner **PHP-DI** (autowiring) injeta use cases nos controllers
  e repositórios nos use cases.
- **DTO Pattern** — entrada sempre via DTO imutável; saída normalizada pelo envelope `ApiResponse`.
- **Vertical Slice** — cada caso de uso é uma fatia vertical independente.

## Funcionalidades

- Autenticação JWT (`access` + `refresh`) com `firebase/php-jwt`.
- Controle de permissões por perfil: **Administrador**, **Analista**, **Cliente**.
- Portal do cliente: chamados restritos ao próprio cliente.
- Máquina de estados do chamado com transições validadas no Domain
  (comentário de cliente → `waiting_customer`; resposta de analista → `in_progress`).
- Histórico completo de alterações do chamado.
- Upload de anexos (10 MB, whitelist de MIME) com download autenticado.
- Dashboard com indicadores (abertos, por status/prioridade/categoria, por analista, recentes).
- Filtros avançados + paginação em todas as listagens.
- Logs de auditoria (`audit_logs`) e de aplicação (`var/logs/app.log`).
- Tratamento global de exceções com envelope JSON consistente.
- Documentação OpenAPI em `docs/openapi.yaml`.

## Pré-requisitos

- PHP ≥ 8.3 (extensões: `pdo_mysql`, `json`, `mbstring`)
- Composer
- MySQL 8
- Node.js ≥ 20 (para o frontend Angular)

## Backend — instalação

```bash
cd backend
composer install

# 1) crie o schema
mysql -u root -p < database/schema.sql

# 2) seed (usuários iniciais + categorias)
php bin/seed.php admin@helpdesk.local Admin@12345

# 3) servidor local
# (index.php como router: sem ele o servidor embutido trata /api/reports/export.csv como arquivo estático;
#  os -d liberam anexos de até 10 MB — o padrão do PHP é 2 MB)
php -d upload_max_filesize=10M -d post_max_size=12M -S localhost:8080 -t public public/index.php
```

Usuários criados pelo seed:

| Perfil    | E-mail                      | Senha          |
|-----------|-----------------------------|----------------|
| Admin     | admin@helpdesk.local        | Admin@12345    |
| Analista  | analista@helpdesk.local     | Analista@12345 |
| Cliente   | cliente@helpdesk.local      | Cliente@12345  |

> Configurações (banco, JWT, CORS, uploads) ficam em `backend/config/app.php` e podem ser
> sobrescritas por variáveis de ambiente (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`,
> `JWT_SECRET`, `CORS_ORIGIN`, ...).

## Frontend — instalação

```bash
cd frontend
npm install
npm start        # ng serve  -> http://localhost:4200
```

O proxy dev envia `/api` para `http://localhost:8080` (`frontend/proxy.conf.json`).

## Rotas principais

| Método | Rota                        | Perfil            | Descrição                        |
|--------|-----------------------------|-------------------|----------------------------------|
| POST   | `/api/auth/login`           | público           | Login (JWT)                      |
| POST   | `/api/auth/refresh`         | público           | Renovar tokens                   |
| GET    | `/api/auth/me`              | autenticado       | Perfil do usuário logado         |
| GET/POST | `/api/users`              | admin             | Listar/criar usuários            |
| PUT/DELETE | `/api/users/{id}`        | admin             | Atualizar/desativar usuário      |
| GET/POST | `/api/customers`          | admin/analista    | Listar/criar clientes            |
| GET/POST | `/api/tickets`            | todos             | Listar (com filtros)/abrir       |
| GET/PUT | `/api/tickets/{id}`        | todos             | Detalhe(+histórico)/editar       |
| POST   | `/api/tickets/{id}/close`  | todos(prop autor) | Fechar chamado                   |
| POST   | `/api/tickets/{id}/assign` | admin/analista    | Atribuir a analista              |
| POST   | `/api/tickets/{id}/comments` | todos           | Comentar + transição automática  |
| POST   | `/api/attachments`         | todos             | Upload (multipart)               |
| GET    | `/api/attachments/{id}/download` | todos       | Download autenticado             |
| GET    | `/api/dashboard/indicators`| admin/analista    | Indicadores                      |
| GET    | `/api/reports`             | admin/analista    | Relatórios (JSON)                |
| GET    | `/api/reports/export.csv`  | admin/analista    | Exportação CSV                   |

## Exemplos de chamadas

```bash
# Login
curl -X POST http://localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@helpdesk.local","password":"Admin@12345"}'

# Listar chamados com filtros (Bearer <access_token>)
curl "http://localhost:8080/api/tickets?status=open&priority=high&page=1&per_page=10" \
  -H "Authorization: Bearer <access_token>"

# Abrir chamado (customer_id ignorado para clientes — usa o vínculo do usuário)
curl -X POST http://localhost:8080/api/tickets \
  -H "Authorization: Bearer <access_token>" \
  -H "Content-Type: application/json" \
  -d '{"subject":"Impressora não conecta","description":"A impressora do 3º andar está offline.","category_id":2,"priority":"high"}'

# Upload de anexo
curl -X POST http://localhost:8080/api/attachments \
  -H "Authorization: Bearer <access_token>" \
  -F "ticket_id=1" \
  -F "file=@evidencia.png"
```

## Notas de segurança em produção

- Troque `JWT_SECRET` por um valor aleatório longo.
- Sirva a API atrás de HTTPS (o middleware CORS já é configurável por origem).
- `APP_DEBUG=false` oculta mensagens internas de erro.
- O `LocalFileStorage` é uma porta simples; para produção, implemente storage S3
  (S3-compatible) mantendo a mesma assinatura.