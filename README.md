# Help Desk — Sistema de Chamados + Portal do Cliente

Sistema web para uma equipe de suporte atender os clientes por **chamados** (tickets).
O cliente abre um chamado pelo portal descrevendo o problema; a equipe de suporte recebe,
distribui entre os analistas, conversa com o cliente pelo próprio chamado, anexa arquivos e
encerra quando está resolvido. Tudo fica registrado em histórico, e os gestores acompanham
a operação por um dashboard e por relatórios exportáveis.

API REST em **PHP 8.3 (Slim 4) + MySQL 8** e frontend em **Angular 20 + Angular Material**,
em português do Brasil e utilizável no celular.

## O que o sistema faz

### Fluxo de um chamado

1. **O cliente abre o chamado** no portal: assunto, descrição, categoria, prioridade e anexos.
2. **A equipe recebe e atribui** o chamado a um analista.
3. **Cliente e analista conversam por comentários.** O status muda sozinho:
   resposta do analista → *Em andamento*; resposta do cliente → *Aguardando cliente*.
4. **O chamado é fechado** pelo cliente ou pela equipe. Fechado, ele não aceita mais
   alterações, comentários nem anexos, mas continua consultável com todo o histórico.

### Por perfil

| Perfil | O que pode fazer |
|---|---|
| **Cliente** | Abrir chamados, acompanhar, comentar, anexar arquivos e fechar — **somente os próprios** chamados. |
| **Analista** | Ver todos os chamados, atribuir, comentar, editar, fechar; cadastrar e desativar clientes; dashboard e relatórios. |
| **Administrador** | Tudo do analista, mais: usuários (criar, editar, desativar, reativar) e categorias. |

### Funcionalidades

- **Chamados:** número sequencial (HD-000001), prioridade, categoria, prazo, analista responsável,
  histórico completo de cada alteração; busca por texto e filtros por status, prioridade e cliente;
  paginação.
- **Anexos:** até 10 MB (imagens, PDF, Office, texto, CSV, ZIP); o tipo é conferido pelo conteúdo
  real do arquivo; download só para quem tem acesso ao chamado.
- **Clientes:** cadastro com validação de CPF/CNPJ (dígitos verificadores) e, opcionalmente, um
  login no portal; desativar e reativar sem perder o histórico.
- **Categorias:** categorias e subcategorias (ex.: Telefonia › Ramais); categoria desativada deixa de
  aparecer em chamados novos, mas os antigos continuam com ela.
- **Usuários:** perfis admin, analista e cliente; desativar/reativar com efeito imediato.
- **Dashboard:** chamados abertos, em andamento, abertos e resolvidos hoje, distribuição por status,
  carga por analista e chamados recentes.
- **Relatórios:** por status, prioridade (com tempo médio de atendimento), categoria e analista,
  com filtro de período e exportação **CSV pronta para o Excel** (acentos e vírgula decimal).
- **Auditoria:** logins, falhas de login e ações administrativas ficam registrados (`audit_logs`).
- **Segurança:** veja [Segurança](#segurança) — e há uma suíte de testes que repete os ataques
  conhecidos contra a API.

## Tecnologias

- **Backend:** PHP 8.3, Slim 4, PHP-DI, PDO/MySQL 8, JWT (`firebase/php-jwt`), Monolog
- **Frontend:** Angular 20 (standalone components, signals), Angular Material, RxJS
- **Documentação da API:** OpenAPI em [`docs/openapi.yaml`](docs/openapi.yaml)

## Como rodar localmente

### Pré-requisitos

- PHP ≥ 8.3 (extensões: `pdo_mysql`, `json`, `mbstring`, `fileinfo`)
- Composer
- MySQL 8
- Node.js ≥ 20

### Backend

```bash
cd backend
composer install

# 0) ambiente local: sem APP_ENV=dev a API se trata como produção e exige JWT_SECRET
export APP_ENV=dev            # PowerShell: $env:APP_ENV = 'dev'

# 1) crie o schema
mysql -u root -p < database/schema.sql

# 2) seed (usuários iniciais + categorias)
#    dev: usa as senhas da tabela abaixo
#    produção: informe as seis credenciais (as senhas da tabela são recusadas)
#    php bin/seed.php <admin-email> <admin-senha> <analista-email> <analista-senha> <cliente-email> <cliente-senha>
php bin/seed.php

# 3) servidor local
# (index.php como router: sem ele o servidor embutido trata /api/reports/export.csv como arquivo estático;
#  os -d liberam anexos de até 10 MB — o padrão do PHP é 2 MB)
php -d upload_max_filesize=10M -d post_max_size=12M -S localhost:8080 -t public public/index.php
```

Usuários criados pelo seed **em dev** (nunca use estas senhas em produção):

| Perfil    | E-mail                      | Senha          |
|-----------|-----------------------------|----------------|
| Admin     | admin@helpdesk.local        | Admin@12345    |
| Analista  | analista@helpdesk.local     | Analista@12345 |
| Cliente   | cliente@helpdesk.local      | Cliente@12345  |

> Configurações (banco, JWT, CORS, uploads, fuso horário) ficam em `backend/config/app.php` e são
> sobrescritas por variáveis de ambiente (`APP_ENV`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`,
> `JWT_SECRET`, `CORS_ORIGIN`, `APP_TIMEZONE`, ...).

### Frontend

```bash
cd frontend
npm install
npm start        # ng serve  -> http://localhost:4200
```

O proxy de desenvolvimento envia `/api` para `http://localhost:8080` (`frontend/proxy.conf.json`).

### Testes de segurança

Repetem contra a API local os ataques da auditoria (token forjado, força bruta, sessão após troca
de senha, upload disfarçado, acesso a dados de outro cliente) e falham se algum voltar a funcionar.
Criam os próprios dados e apagam tudo no fim.

```bash
cd backend
APP_ENV=dev php tests/security.php     # API rodando em http://127.0.0.1:8080
```

## Arquitetura

O backend é um **Modular Monolith**: cada funcionalidade é um módulo vertical com
`Application`, `Domain` e `Infra`.

```
backend/
└── src/
    ├── ApplicationBase/          # camada compartilhada de infraestrutura
    │   ├── Abstracts/            #   ControllerAbstract, DTOAbstract, RepositoryAbstract
    │   ├── Attributes/           #   #[OptionalAttribute] para campos opcionais do DTO
    │   ├── Audit/                #   AuditLogger (audit_logs)
    │   ├── Auth/                 #   JWT (emissão/validação), AuthenticatedUser
    │   ├── Database/             #   Database (conexão estática + transação), PdoDatabase (PDO/MySQL)
    │   ├── DTO/                  #   IdDTO (rotas que só recebem o {id})
    │   ├── Exceptions/           #   hierarquia de exceções HTTP-aware
    │   ├── Middleware/           #   DTOBuilder, Erro global, Auth, Permissão, CORS
    │   ├── Response/             #   envelope JSON (ApiResponse, Page)
    │   ├── Routing/              #   ControllerInvoker (chama run() com o DTO)
    │   ├── Security/             #   PasswordHasher (password_hash, PASSWORD_DEFAULT/bcrypt)
    │   └── Validator/            #   validação por regras (inclui CPF/CNPJ e datas)
    └── Modules/
        ├── Auth/                 # login, refresh, me
        ├── User/                 # usuários (admin)
        ├── Customer/             # clientes
        ├── Ticket/               # chamados: criar, editar, buscar, fechar, atribuir, comentar + histórico
        ├── Category/             # categorias e subcategorias
        ├── Dashboard/            # indicadores
        ├── Report/               # relatórios + exportação CSV
        └── Attachment/           # upload/download de anexos
```

Cada caso de uso é uma pasta com **Controller + DTO**:

```
Modules/<Feature>/
├── Application/
│   └── <CasoDeUso>/                  # Create, Search, Update, Delete...
│       ├── <CasoDeUso>Controller.php # extends ControllerAbstract; único método run(<CasoDeUso>DTO $dto)
│       └── <CasoDeUso>DTO.php        # extends DTOAbstract; propriedades públicas tipadas + validate()
├── Domain/
│   ├── <Entidade>.php                # entidade com `use Actions;`
│   ├── Actions.php                   # trait: <Entidade>::getById(), ->save()... delegam ao repositório
│   └── Enums / Value Objects / policies
├── Infra/
│   └── <Entidade>Repository.php      # métodos estáticos com o SQL (extends RepositoryAbstract)
└── Router.php                        # rotas do módulo
```

Fluxo de uma requisição:

```php
// Router.php
$app->post('', [CreateController::class, 'run'])
    ->add(new DTOBuilder(CreateDTO::class));   // monta e valida o DTO a partir do corpo/rota

// CreateController.php
public function run(CreateDTO $dto): ResponseInterface
{
    if (Customer::getByEmail($dto->email) !== null) {   // trait Actions -> CustomerRepository
        throw new ConflictException('Já existe um cliente com este e-mail.');
    }
    $customer = Customer::create(...);
    $id = $customer->save();

    return $this->replyRequest($customer->toArray(), 201);
}
```

- **DTO:** o `DTOBuilder` lê a query string (GET/DELETE) ou o corpo, junta os parâmetros da rota
  (`{id}`) por cima e preenche as propriedades (`snake_case` do JSON → `camelCase` do DTO), convertendo
  para o tipo declarado (int, bool, enum, `DateTimeImmutable`). Campo sem valor padrão e sem
  `#[OptionalAttribute]` é obrigatório. Regras extras (tamanho, e-mail, CPF/CNPJ) ficam em `validate()`.
- **Buscas:** as propriedades do `SearchDTO` têm os mesmos nomes dos parâmetros da busca, então o
  controller só espalha: `Customer::search(...$this->getQueryFiltersFromDTO($dto))`.
- **Persistência:** repositórios estáticos sobre uma conexão única (`Database`); transações com
  `Database::transaction(fn () => ...)`. Serviços (JWT, hash de senha, auditoria, arquivos) continuam
  injetados pelo PHP-DI no construtor do controller.
- **Saída:** `replyRequest()` monta o envelope `ApiResponse` (`{ success, data, meta }`); status 201
  para criação, 204 sem corpo, e `Page` vira lista paginada.

Troca consciente: a entidade conhece o repositório (estilo Active Record), o que simplifica o código
mas acopla `Domain` à `Infra` e dificulta testes unitários com mock do banco.

### Frontend

Pastas por tipo; cada componente (standalone) separado em `.ts` + `.html` + `.scss`:

```
frontend/src/app/
├── components/shell/          # layout autenticado: menu lateral + barra superior
├── modules/                   # uma pasta por página (rotas lazy em app.routes.ts)
│   ├── login/  dashboard/  report-list/
│   ├── ticket-list/  ticket-form/  ticket-detail/
│   └── customer-list/  category-list/  user-list/
├── modals/                    # diálogos MatDialog abertos pelas listas
│   └── customer-form/  category-form/  user-form/
├── services/
│   ├── api/                   # um service HTTP por recurso (customer-service.ts ...)
│   ├── auth/                  # auth-service, auth-guard, role-guard, auth-interceptor (Bearer)
│   └── error-handler/         # error-interceptor (401 → refresh/logout) + error-handler-service (snackbar)
└── shared/                    # MaterialModule e modelos da API
```

## Rotas da API

| Método | Rota | Perfil | Descrição |
|---|---|---|---|
| POST | `/api/auth/login` | público | Login (JWT) |
| POST | `/api/auth/refresh` | público | Renovar tokens |
| GET | `/api/auth/me` | autenticado | Usuário logado |
| GET | `/api/users` | admin (analista: só analistas ativos) | Listar usuários |
| POST | `/api/users` | admin | Criar usuário |
| GET/PUT/DELETE | `/api/users/{id}` | admin | Detalhe / atualizar / desativar |
| POST | `/api/users/{id}/activate` | admin | Reativar usuário |
| GET/POST | `/api/customers` | admin, analista | Listar / criar clientes |
| GET/PUT/DELETE | `/api/customers/{id}` | admin, analista | Detalhe / atualizar / desativar |
| POST | `/api/customers/{id}/activate` | admin, analista | Reativar cliente |
| GET | `/api/categories` | todos | Listar categorias |
| POST | `/api/categories` | admin | Criar categoria |
| GET/PUT/DELETE | `/api/categories/{id}` | leitura: todos; escrita: admin | Detalhe / atualizar / desativar |
| POST | `/api/categories/{id}/activate` | admin | Reativar categoria |
| GET/POST | `/api/tickets` | todos | Listar (com filtros) / abrir chamado |
| GET | `/api/tickets/{id}` | todos (cliente: só os próprios) | Detalhe + histórico |
| PUT | `/api/tickets/{id}` | admin, analista | Editar chamado |
| POST | `/api/tickets/{id}/close` | todos (cliente: só os próprios) | Fechar chamado |
| POST | `/api/tickets/{id}/assign` | admin, analista | Atribuir a analista |
| POST | `/api/tickets/{id}/comments` | todos (cliente: só os próprios) | Comentar |
| GET | `/api/tickets/{id}/attachments` | todos (cliente: só os próprios) | Listar anexos |
| POST | `/api/attachments` | todos (cliente: só os próprios) | Upload (multipart) |
| GET | `/api/attachments/{id}/download` | todos (cliente: só os próprios) | Download |
| GET | `/api/dashboard/indicators` | admin, analista | Indicadores |
| GET | `/api/reports` | admin, analista | Relatório (JSON) |
| GET | `/api/reports/export.csv` | admin, analista | Exportação CSV |

Detalhes de parâmetros e respostas em [`docs/openapi.yaml`](docs/openapi.yaml).

### Exemplos

```bash
# Login
curl -X POST http://localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@helpdesk.local","password":"Admin@12345"}'

# Listar chamados com filtros (Bearer <access_token>)
curl "http://localhost:8080/api/tickets?status=open&priority=high&page=1&per_page=10" \
  -H "Authorization: Bearer <access_token>"

# Abrir chamado (para clientes, customer_id é ignorado — usa o vínculo do usuário)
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

## Segurança

- `JWT_SECRET` é obrigatório fora de dev (mínimo 32 caracteres; a API não sobe sem ele).
  Gere com: `php -r "echo bin2hex(random_bytes(32));"`
- Fora de dev o debug fica desligado: erros internos não expõem mensagens.
- Login: após 5 falhas para o mesmo e-mail (ou 20 do mesmo IP) em 15 min, responde 429.
- Desativar um usuário ou trocar a senha dele encerra as sessões abertas na hora.
- O cliente só acessa os próprios chamados e anexos; a regra é aplicada no backend.
- Anexos ficam fora da pasta pública, com o tipo conferido pelo conteúdo do arquivo.
- Em produção, sirva a API atrás de HTTPS. Atrás de proxy ou balanceador, configure a leitura do IP
  real antes de confiar no limite de tentativas por IP.
- O `LocalFileStorage` grava em disco local; para produção com vários servidores, implemente um
  storage S3 (ou compatível) mantendo a mesma interface.
